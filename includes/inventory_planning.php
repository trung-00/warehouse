<?php
require_once __DIR__ . '/warehouse_codes.php';

const INVENTORY_PLAN_MODES = ['dinhky' => 'Kiểm kê định kỳ', 'dotxuat' => 'Kiểm kê đột xuất'];

function inventoryPlanningWarehouses(PDO $db, bool $lock = false): array
{
    $sql = "
        SELECT w.ma_kho AS code, w.ten_kho AS name, w.loai_kho AS kind
        FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
        WHERE k.TrangThai = 'Hoạt động' AND k.TrangThaiKho = 'Hoạt động'
        ORDER BY w.ma_kho
    ";
    return array_column($db->query($sql . ($lock ? ' FOR UPDATE' : ''))->fetchAll(), null, 'code');
}

function inventoryPlanningWorkers(PDO $db, bool $lock = false): array
{
    $sql = "
        SELECT ma_tai_khoan, ten_nhan_vien FROM tai_khoan
        WHERE vai_tro = 'stocktaking' AND dang_hoat_dong = 1 ORDER BY ten_nhan_vien, ma_tai_khoan
    ";
    return $db->query($sql . ($lock ? ' FOR UPDATE' : ''))->fetchAll(PDO::FETCH_KEY_PAIR);
}

function inventoryPlanningValidate(string $date, array $codes, array $warehouses): void
{
    $when = preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $date)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $date)
        : false;
    if (!$when || $when->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
        throw new DomainException('Chọn ngày dự kiến hợp lệ, từ hôm nay trở đi.');
    }
    if (!$codes || array_diff($codes, array_keys($warehouses))) {
        throw new DomainException('Chọn ít nhất một kho đang hoạt động.');
    }
}

function inventoryPlanningLots(PDO $db, array $codes, bool $lock = false): array
{
    if (!$codes) return [];
    $params = implode(', ', array_fill(0, count($codes), '?'));
    $stmt = $db->prepare("
        SELECT l.MaLo, l.MaKho, h.MaHangHoa, h.TenHangHoa, h.LoaiHang
        FROM lo_hang l JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
        WHERE l.MaKho IN ({$params}) AND l.SoLuongTon > 0
        ORDER BY l.MaKho, h.MaHangHoa, l.MaLo
    " . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute($codes);
    return $stmt->fetchAll();
}

function inventoryPlanningScope(array $rows, string $mode, array $codes, array $items): array
{
    if ($mode === 'dinhky') return $rows;
    if (array_diff(array_keys($items), $codes)) {
        throw new DomainException('Mặt hàng phải thuộc các kho đã chọn.');
    }
    $available = [];
    foreach ($rows as $row) {
        $available[$row['MaKho']][$row['MaHangHoa']] = true;
    }
    foreach ($codes as $code) {
        if (empty($items[$code])) throw new DomainException('Chọn ít nhất một mặt hàng tại mỗi kho đã chọn.');
        if (array_diff($items[$code], array_keys($available[$code] ?? []))) {
            throw new DomainException('Có mặt hàng không còn lô tồn trong kho đã chọn. Vui lòng chọn lại.');
        }
    }
    return array_values(array_filter($rows, static fn ($row) => in_array($row['MaHangHoa'], $items[$row['MaKho']], true)));
}

function saveInventoryPlans(PDO $db, string $actor, string $date, array $codes, string $mode, array $items, array $preview): array
{
    $sequenceLock = "CONCAT('warehouse.inventory.plan.', LEFT(SHA2(DATABASE(), 256), 32))";
    if ((int)$db->query("SELECT GET_LOCK({$sequenceLock}, 5)")->fetchColumn() !== 1) {
        throw new DomainException('Hệ thống đang lưu kế hoạch khác. Vui lòng thử lại.');
    }
    try {
        $db->beginTransaction();
        $warehouses = inventoryPlanningWarehouses($db, true);
        inventoryPlanningValidate($date, $codes, $warehouses);
        $rows = inventoryPlanningScope(inventoryPlanningLots($db, $codes, true), $mode, $codes, $items);
        if (!$rows || $preview['lots'] !== array_column($rows, 'MaLo')) {
            throw new DomainException('Danh sách lô đã thay đổi. Vui lòng lấy lại danh sách kiểm kê.');
        }
        $workers = inventoryPlanningWorkers($db, true);
        $worker = $preview['worker'];
        if (!isset($workers[$worker])) {
            throw new DomainException('Người được phân công không còn hoạt động. Vui lòng lấy lại danh sách kiểm kê.');
        }

        $next = (int)$db->query("
            SELECT COALESCE(MAX(CAST(SUBSTRING(MaKeHoachKiemKe, 5) AS UNSIGNED)), 0) + 1
            FROM ke_hoach_kiem_ke WHERE MaKeHoachKiemKe REGEXP '^KHKK[0-9]+$'
        ")->fetchColumn();
        $insert = $db->prepare("
            INSERT INTO ke_hoach_kiem_ke
                (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, NgayDuKien, ma_nguoi_lap, loai_kiem_ke)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $detail = $db->prepare("
            INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo, ma_nguoi_duoc_phan_cong)
            VALUES (?, ?, ?, ?)
        ");
        $plans = [];
        foreach ($rows as $lot) {
            $warehouse = $lot['MaKho'];
            if (!isset($plans[$warehouse])) {
                $code = warehouseNumberedCode('KHKK', $next++);
                $name = $warehouses[$warehouse]['name'];
                $insert->execute([$code, INVENTORY_PLAN_MODES[$mode] . ' - ' . $name, $name, $warehouse, $date, $actor, $mode]);
                $plans[$warehouse] = ['code' => $code, 'name' => $name];
            }
            $code = $plans[$warehouse]['code'];
            $detail->execute([$code, $lot['MaHangHoa'], $lot['MaLo'], $worker]);
        }
        if (!addNotification('stocktaking', $worker, null, 'Kế hoạch kiểm kê mới',
            'Ban giám đốc đã phân công các kế hoạch ' . implode(', ', array_column($plans, 'code')) . '.', $db)) {
            throw new RuntimeException('Could not save inventory planning notification.');
        }
        $db->commit();
        return [
            'plans' => $plans, 'goods' => array_column($rows, 'TenHangHoa', 'MaHangHoa'),
            'date' => $date, 'created' => date('Y-m-d'), 'worker' => $workers[$worker],
            'mode' => INVENTORY_PLAN_MODES[$mode], 'all' => count($plans) === count($warehouses),
        ];
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    } finally {
        $db->query("SELECT RELEASE_LOCK({$sequenceLock})")->closeCursor();
    }
}
