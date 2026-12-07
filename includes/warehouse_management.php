<?php

const WAREHOUSE_MANAGEMENT_TYPES = [
    'nguyen_lieu' => ['label' => 'Kho nguyên liệu', 'name' => 'Kho Nguyên Liệu', 'prefix' => 'KNL'],
    'thanh_pham' => ['label' => 'Kho thành phẩm', 'name' => 'Kho Thành Phẩm', 'prefix' => 'KTP'],
    'loi' => ['label' => 'Kho thành phẩm lỗi', 'name' => 'Kho Thành Phẩm Lỗi', 'prefix' => 'KL', 'legacy_prefix' => 'KTPL'],
];
const WAREHOUSE_MANAGEMENT_AREAS = ['Khu A', 'Khu B', 'Khu C', 'Khu D', 'Khu E'];

function warehouseIdentity(string $name): ?array
{
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    $normalized = mb_strtolower($name);
    $normalized = str_starts_with($normalized, 'kho ') ? substr($normalized, 4) : $normalized;
    // Nhận diện thành phẩm lỗi trước thành phẩm.
    foreach (array_reverse(WAREHOUSE_MANAGEMENT_TYPES) as $kind => $type) {
        $keyword = mb_strtolower(substr($type['label'], 4));
        if ($normalized === $keyword || str_starts_with($normalized, $keyword . ' ')) {
            $suffix = preg_match('/ ([0-9]+)\z/', $normalized, $parts) ? ltrim($parts[1], '0') : null;
            $code = $suffix === null ? null : '';
            if ($suffix !== null && $suffix !== '' && strlen($suffix) <= 20 - strlen($type['prefix'])) {
                $code = $type['prefix'] . str_pad($suffix, 2, '0', STR_PAD_LEFT);
            }
            return $type + ['kind' => $kind, 'input_name' => $name, 'generic' => $normalized === $keyword, 'code' => $code];
        }
    }
    return null;
}

function nextWarehouseCode(PDO $db, string $prefix, ?string $legacyPrefix = null): string
{
    $digits = 20 - strlen($prefix);
    $stmt = $db->prepare("
        SELECT COALESCE(MAX(CAST(SUBSTRING(ma_kho, ?) AS UNSIGNED)), 0)
        FROM danh_muc_kho WHERE ma_kho REGEXP ?
    ");
    $last = 0;
    foreach (array_filter([$prefix, $legacyPrefix]) as $format) {
        $stmt->execute([strlen($format) + 1, '^' . $format . '[0-9]{1,' . (20 - strlen($format)) . '}$']);
        $last = max($last, (int)$stmt->fetchColumn());
    }
    $next = $last + 1;
    return strlen((string)$next) <= $digits ? $prefix . str_pad((string)$next, 2, '0', STR_PAD_LEFT) : '';
}

function warehouseManagementSource(): string
{
    return "
        FROM danh_muc_kho w
        JOIN kho k ON k.MaKho = w.ma_kho
        LEFT JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach
    ";
}

function warehouseManagementColumns(): string
{
    return "
        w.ma_kho AS code, w.ten_kho AS name, w.loai_kho AS kind, k.KhuVuc AS area, k.SucChua AS capacity,
        k.NhanVienPhuTrach AS employee_id, u.ten_nhan_vien AS employee,
        k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động' AS active
    ";
}

function warehouseManagementDetail(PDO $db, string $code): ?array
{
    $stmt = $db->prepare('SELECT ' . warehouseManagementColumns() . warehouseManagementSource() . ' WHERE w.ma_kho = ?');
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

function warehouseManagementStock(PDO $db, string $code, bool $lock = false): int
{
    // Đối chiếu cả các lô và tồn tổng để thao tác không dựa vào số đã lưu từ lần xem trước.
    $suffix = $lock ? ' FOR UPDATE' : '';
    $lots = $db->prepare('SELECT SoLuongTon FROM lo_hang WHERE MaKho = ? AND SoLuongTon > 0' . $suffix);
    $lots->execute([$code]);
    $lotStock = array_sum($lots->fetchAll(PDO::FETCH_COLUMN));

    $stock = $db->prepare('SELECT SoLuongTon FROM ton_kho WHERE MaKho = ? AND SoLuongTon > 0' . $suffix);
    $stock->execute([$code]);
    return (int)max($lotStock, array_sum($stock->fetchAll(PDO::FETCH_COLUMN)));
}

function saveWarehouseManagement(PDO $db, string $action, string $code, string $name, string $area, string $capacity, string $employee): string
{
    if (!in_array($action, ['add', 'edit', 'stop'], true)) {
        throw new DomainException('Thao tác quản lý kho không hợp lệ.');
    }
    $adding = $action === 'add';
    $identity = $adding ? warehouseIdentity($name) : null;
    if ($adding && (!$identity || mb_strlen($identity['input_name']) > 100)) {
        throw new DomainException('Vui lòng nhập tên kho hợp lệ để xác định loại kho.');
    }
    if ($action !== 'stop') {
        if (!in_array($area, WAREHOUSE_MANAGEMENT_AREAS, true)) throw new DomainException('Vui lòng chọn khu vực hợp lệ.');
        if (!ctype_digit($capacity) || (int)$capacity < 1 || (int)$capacity > 2147483647) {
            throw new DomainException('Sức chứa phải là số nguyên dương trong giới hạn cho phép.');
        }
    }

    $sequenceLock = "CONCAT('warehouse.location.', LEFT(SHA2(DATABASE(), 256), 32))";
    if ($adding && (int)$db->query("SELECT GET_LOCK($sequenceLock, 5)")->fetchColumn() !== 1) {
        throw new DomainException('Hệ thống đang lưu kho khác. Vui lòng thử lại.');
    }
    try {
        $db->beginTransaction();
        if ($adding) {
            if ($identity['kind'] === 'loi' && $db->query("SELECT 1 FROM danh_muc_kho WHERE loai_kho = 'loi' LIMIT 1")->fetchColumn()) {
                throw new DomainException('Hệ thống chỉ có một kho thành phẩm lỗi.');
            }
            $code = $identity['code'] ?? nextWarehouseCode($db, $identity['prefix'], $identity['legacy_prefix'] ?? null);
            if ($code === '') {
                throw new DomainException('Không thể cấp mã kho. Nếu tên có số thứ tự, số đó phải lớn hơn 0 và vừa độ dài mã.');
            }
            $warehouseName = $identity['generic']
                ? $identity['name'] . ' ' . ltrim(substr($code, strlen($identity['prefix'])), '0')
                : $identity['input_name'];
            $duplicate = $db->prepare('SELECT 1 FROM danh_muc_kho WHERE ten_kho = ? LIMIT 1');
            $duplicate->execute([$warehouseName]);
            if ($duplicate->fetchColumn()) {
                if (!$identity['generic']) throw new DomainException('Tên kho đã tồn tại. Vui lòng nhập tên kho khác.');
                $warehouseName = $identity['name'] . ' (' . $code . ')';
            }
            $insert = $db->prepare('INSERT INTO danh_muc_kho (ma_kho, ten_kho, loai_kho) VALUES (?, ?, ?)');
            $insert->execute([$code, $warehouseName, $identity['kind']]);
            $insert = $db->prepare("
                INSERT INTO kho (MaKho, TenKho, LoaiKho, KhuVuc, SucChua)
                VALUES (?, ?, ?, ?, ?)
            ");
            $insert->execute([$code, $warehouseName, $identity['label'], $area, (int)$capacity]);
        } else {
            $lookup = $db->prepare('SELECT TrangThaiKho, TrangThai FROM kho WHERE MaKho = ? FOR UPDATE');
            $lookup->execute([$code]);
            $current = $lookup->fetch();
            if (!$current) throw new DomainException('Không tìm thấy kho.');
            $stock = warehouseManagementStock($db, $code, true);

            if ($action === 'stop') {
                if ($current['TrangThaiKho'] !== 'Hoạt động' || $current['TrangThai'] !== 'Hoạt động') {
                    throw new DomainException('Kho đã ngừng hoạt động.');
                }
                if ($stock > 0) throw new DomainException('Kho vẫn còn hàng. Vui lòng điều chuyển hết tồn kho trước khi ngừng hoạt động.');
                $save = $db->prepare("UPDATE kho SET TrangThaiKho = 'Ngừng hoạt động', TrangThai = 'Ngừng hoạt động' WHERE MaKho = ?");
                $save->execute([$code]);
            } elseif ((int)$capacity < $stock) {
                throw new DomainException('Sức chứa mới không được nhỏ hơn lượng hàng đang lưu trong kho.');
            }
        }

        if ($action !== 'stop') {
            // Người phụ trách có thể theo dõi nhiều kho. Quyền tác nghiệp lấy từ users.ma_kho.
            $assignment = $db->prepare("SELECT ma_tai_khoan FROM tai_khoan
                WHERE ma_tai_khoan = ? AND vai_tro = 'staff' AND dang_hoat_dong = 1 FOR UPDATE");
            $assignment->execute([$employee]);
            if (!$assignment->fetchColumn()) throw new DomainException('Vui lòng chọn nhân viên quản lý kho đang hoạt động.');
            $save = $db->prepare('UPDATE kho SET KhuVuc = ?, SucChua = ?, NhanVienPhuTrach = ? WHERE MaKho = ?');
            $save->execute([$area, (int)$capacity, $employee, $code]);
        }
        $db->commit();
        return $code;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        if ($adding && $exception instanceof PDOException && (int)($exception->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Mã kho đã tồn tại. Vui lòng chọn tên với số thứ tự khác hoặc bỏ số thứ tự.');
        }
        throw $exception;
    } finally {
        if ($adding) $db->query("SELECT RELEASE_LOCK($sequenceLock)")->closeCursor();
    }
}
