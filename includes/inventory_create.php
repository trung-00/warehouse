<?php
require_once __DIR__ . '/warehouse_codes.php';

const INVENTORY_MAX_QUANTITY = 2147483647;

function inventoryPlan(PDO $db, string $code, bool $lock = false): ?array
{
    $stmt = $db->prepare("
        SELECT k.MaKeHoachKiemKe, k.TenKeHoachKiemKe, k.PhamViKiemKe, k.MaKho,
               k.TrangThai, k.NgayDuKien, w.ten_kho AS TenKho
        FROM ke_hoach_kiem_ke k JOIN danh_muc_kho w ON w.ma_kho = k.MaKho
        WHERE k.MaKeHoachKiemKe = ?
    " . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

function inventoryPlanItems(PDO $db, array $plan, bool $lock = false): array
{
    $stmt = $db->prepare("
        SELECT d.MaLo, d.MaHangHoa, h.TenHangHoa, h.DonViTinh, l.SoLuongTon AS TonHeThong
        FROM chi_tiet_ke_hoach_kiem_ke d
        JOIN hang_hoa h ON h.MaHangHoa = d.MaHangHoa
        LEFT JOIN lo_hang l ON l.MaLo = d.MaLo AND l.MaHangHoa = d.MaHangHoa AND l.MaKho = ?
        WHERE d.MaKeHoachKiemKe = ?
        ORDER BY d.ma_chi_tiet
    " . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$plan['MaKho'], $plan['MaKeHoachKiemKe']]);
    return $stmt->fetchAll();
}

function inventorySnapshotLots(array $items): array
{
    if (!$items) {
        throw new DomainException('Kế hoạch chưa có lô hàng để kiểm kê.');
    }
    $lots = [];
    foreach ($items as $item) {
        if ($item['TonHeThong'] === null || (int)$item['TonHeThong'] < 0) {
            throw new DomainException('Vui lòng kiểm tra lại tồn kho và lô ' . $item['MaLo'] . ' trong kế hoạch.');
        }
        $lots[$item['MaLo']] = [$item['MaHangHoa'], (int)$item['TonHeThong']];
    }
    ksort($lots);
    return $lots;
}

function inventoryActualQuantity(mixed $value): ?int
{
    if (!is_string($value) || !preg_match('/\A[0-9]+\z/', trim($value)) || (int)$value > INVENTORY_MAX_QUANTITY) {
        return null;
    }
    return (int)$value;
}

function createInventoryReport(PDO $db, array $user, string $planCode, array $snapshot, array $quantities, string $note): array
{
    // Mã biên bản dùng chung một dãy số cho tất cả các kho.
    $sequenceLock = "CONCAT('warehouse.inventory.', LEFT(SHA2(DATABASE(), 256), 32))";
    if ((int)$db->query("SELECT GET_LOCK({$sequenceLock}, 5)")->fetchColumn() !== 1) {
        throw new DomainException('Hệ thống đang lưu một biên bản khác. Vui lòng thử lại.');
    }

    try {
        $db->beginTransaction();
        $plan = inventoryPlan($db, $planCode, true);
        if (!$plan || $plan['TrangThai'] !== 'Chờ thực hiện') {
            throw new DomainException('Kế hoạch không còn ở trạng thái chờ kiểm kê.');
        }

        $items = inventoryPlanItems($db, $plan, true);
        if ($snapshot['warehouse'] !== $plan['MaKho'] || $snapshot['lots'] !== inventorySnapshotLots($items)) {
            throw new DomainException('Tồn kho hoặc danh sách lô đã thay đổi. Vui lòng chốt lại số tồn và kiểm tra số lượng thực tế.');
        }

        $details = [];
        $hasDiscrepancy = false;
        foreach ($items as $item) {
            $lot = $item['MaLo'];
            $actual = inventoryActualQuantity($quantities[$lot] ?? null);
            if ($actual === null) {
                throw new DomainException("Số lượng thực tế của lô {$lot} phải là số nguyên từ 0 đến 2.147.483.647.");
            }
            $system = (int)$item['TonHeThong'];
            $difference = $actual - $system;
            $details[] = [$item['MaHangHoa'], $item['TenHangHoa'], $lot, $item['DonViTinh'], $system, $actual, $difference];
            $hasDiscrepancy = $hasDiscrepancy || $difference !== 0;
        }

        $sequence = $db->query("
            SELECT COALESCE(MAX(CAST(SUBSTRING(MaBienBanKiemKe, 5) AS UNSIGNED)), 0)
            FROM bien_ban_kiem_ke WHERE MaBienBanKiemKe REGEXP '^BBKK[0-9]+$'
        ");
        $code = warehouseNumberedCode('BBKK', (int)$sequence->fetchColumn() + 1);
        $status = $hasDiscrepancy ? 'Có chênh lệch' : 'Chờ phê duyệt';

        $report = $db->prepare("
            INSERT INTO bien_ban_kiem_ke
                (MaBienBanKiemKe, MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe,
                 MaKho, NgayLap, ThoiDiemChotTon, NguoiLap, TrangThai, GhiChu)
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)
        ");
        $report->execute([
            $code, $plan['MaKeHoachKiemKe'], $plan['TenKeHoachKiemKe'], $plan['PhamViKiemKe'],
            $plan['MaKho'], $snapshot['taken_at'], $user['name'], $status, $note === '' ? null : $note,
        ]);
        $detail = $db->prepare("
            INSERT INTO chi_tiet_bien_ban_kiem_ke
                (MaBienBanKiemKe, MatHang, TenHang, TenLo, DonViTinh, TonHeThong, ThucTe, ChenhLech)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($details as $detailRow) {
            $detail->execute([$code, ...$detailRow]);
        }
        $savePlan = $db->prepare("UPDATE ke_hoach_kiem_ke SET TrangThai = 'Đã thực hiện' WHERE MaKeHoachKiemKe = ?");
        $savePlan->execute([$planCode]);

        $recipient = $hasDiscrepancy ? 'manager' : 'director';
        $next = $hasDiscrepancy ? 'Cần giải trình chênh lệch.' : 'Số liệu khớp tồn và đang chờ phê duyệt.';
        if (!addNotification($recipient, null, null, "Biên bản kiểm kê {$code}", "{$plan['TenKho']} · {$next}", $db)) {
            throw new RuntimeException('Could not save stocktaking notification for ' . $code);
        }
        $db->commit();
        return ['code' => $code, 'has_discrepancy' => $hasDiscrepancy];
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    } finally {
        $db->query("SELECT RELEASE_LOCK({$sequenceLock})")->closeCursor();
    }
}
