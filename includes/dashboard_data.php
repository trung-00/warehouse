<?php
const WAREHOUSE_EXPIRY_WARNING_DAYS = 30;
/**
 * Truy vấn dữ liệu 5 thẻ trên Dashboard theo phân quyền vai trò
 * và bộ lọc kho (dành cho Bộ phận quản lý kho).
 */

// Trả về điều kiện SQL và giá trị truyền vào để giới hạn dữ liệu theo kho người dùng được xem.
function getWarehouseScopeFilter($user, $alias = 'w', $selectedWarehouseId = null) {
    $role = $user['role'] ?? '';
    $warehouseId = $user['warehouse_id'] ?? null;

    if ($role === 'staff') {
        if (empty($warehouseId)) {
            return ['sql' => '1 = 0', 'params' => []];
        }
        return ['sql' => "{$alias}.ma_kho = ?", 'params' => [$warehouseId]];
    }

    // Bộ phận quản lý kho (manager) và các vai trò toàn hệ thống:
    // Phạm vi kho gồm Kho Nguyên liệu 1..5 và Kho Thành phẩm 1..5
    if (!empty($selectedWarehouseId) && $selectedWarehouseId !== 'all') {
        return [
            'sql' => "{$alias}.loai_kho IN ('nguyen_lieu', 'thanh_pham') AND {$alias}.ma_kho = ?",
            'params' => [$selectedWarehouseId],
        ];
    }

    return ['sql' => "{$alias}.loai_kho IN ('nguyen_lieu', 'thanh_pham')", 'params' => []];
}

// Đọc danh sách kho làm dữ liệu cho bộ lọc trên trang tổng quan.
function getManagedWarehousesList(PDO $db): array {
    $sql = "
        SELECT ma_kho AS id, ten_kho AS name, loai_kho AS type
        FROM danh_muc_kho
        WHERE loai_kho IN ('nguyen_lieu', 'thanh_pham')
        ORDER BY loai_kho ASC, ma_kho ASC
    ";
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Chọn truy vấn tương ứng với mã thẻ, rồi đọc dữ liệu trong phạm vi kho được phép.
function getDashboardCardData(PDO $db, array $user, string $cardKey, ?string $selectedWarehouseId = null): array {
    $scope = getWarehouseScopeFilter($user, 'w', $selectedWarehouseId);
    $whereScope = $scope['sql'];
    $params = $scope['params'];

    switch ($cardKey) {
        case 'low_stock':
            $sql = "
                SELECT
                    h.TenHangHoa,
                    h.LoaiHang,
                    w.ten_kho AS TenKho,
                    t.SoLuongTon,
                    t.TonToiThieu
                FROM ton_kho t
                INNER JOIN hang_hoa h ON t.MaHangHoa = h.MaHangHoa
                INNER JOIN danh_muc_kho w ON t.MaKho = w.ma_kho
                WHERE t.TonToiThieu IS NOT NULL
                  AND t.SoLuongTon < t.TonToiThieu
                  AND {$whereScope}
                ORDER BY (t.TonToiThieu - t.SoLuongTon) DESC, h.TenHangHoa ASC, w.ma_kho ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        case 'over_stock':
            $sql = "
                SELECT
                    h.TenHangHoa,
                    h.LoaiHang,
                    w.ten_kho AS TenKho,
                    t.SoLuongTon,
                    t.TonToiDa
                FROM ton_kho t
                INNER JOIN hang_hoa h ON t.MaHangHoa = h.MaHangHoa
                INNER JOIN danh_muc_kho w ON t.MaKho = w.ma_kho
                WHERE t.TonToiDa IS NOT NULL
                  AND t.SoLuongTon > t.TonToiDa
                  AND {$whereScope}
                ORDER BY (t.SoLuongTon - t.TonToiDa) DESC, h.TenHangHoa ASC, w.ma_kho ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        case 'expiring_soon':
            $warningDays = WAREHOUSE_EXPIRY_WARNING_DAYS;
            $sql = "
                SELECT
                    h.TenHangHoa,
                    h.LoaiHang,
                    w.ten_kho AS TenKho,
                    DATE_FORMAT(l.HanSuDung, '%d/%m/%Y') AS HanSuDung,
                    l.MaLo,
                    l.SoLuongTon AS SoLuong,
                    h.DonViTinh
                FROM lo_hang l
                INNER JOIN hang_hoa h ON l.MaHangHoa = h.MaHangHoa
                INNER JOIN danh_muc_kho w ON l.MaKho = w.ma_kho
                WHERE l.SoLuongTon > 0
                  AND l.HanSuDung >= CURDATE()
                  AND l.HanSuDung <= DATE_ADD(CURDATE(), INTERVAL {$warningDays} DAY)
                  AND {$whereScope}
                ORDER BY l.HanSuDung ASC, l.MaLo ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        case 'expired':
            $sql = "
                SELECT
                    h.TenHangHoa,
                    h.LoaiHang,
                    w.ten_kho AS TenKho,
                    DATE_FORMAT(l.HanSuDung, '%d/%m/%Y') AS HanSuDung,
                    l.MaLo,
                    l.SoLuongTon AS SoLuong,
                    h.DonViTinh
                FROM lo_hang l
                INNER JOIN hang_hoa h ON l.MaHangHoa = h.MaHangHoa
                INNER JOIN danh_muc_kho w ON l.MaKho = w.ma_kho
                WHERE l.SoLuongTon > 0
                  AND l.HanSuDung < CURDATE()
                  AND {$whereScope}
                ORDER BY l.HanSuDung ASC, l.MaLo ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        case 'assigned_warehouses':
            $sql = "
                SELECT
                    w.ma_kho AS id,
                    w.ten_kho AS TenKho,
                    CASE
                        WHEN w.loai_kho = 'nguyen_lieu' THEN 'Nguyên liệu'
                        WHEN w.loai_kho = 'thanh_pham' THEN 'Thành phẩm'
                        ELSE 'Khác'
                    END AS LoaiKho
                FROM danh_muc_kho w
                WHERE {$whereScope}
                ORDER BY w.loai_kho ASC, w.ma_kho ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        default:
            return [];
    }
}

// Gọi truy vấn cho từng thẻ để chuẩn bị toàn bộ dữ liệu trang tổng quan.
function getAllDashboardCards(PDO $db, array $user, ?string $selectedWarehouseId = null): array {
    return [
        'low_stock'           => getDashboardCardData($db, $user, 'low_stock', $selectedWarehouseId),
        'over_stock'          => getDashboardCardData($db, $user, 'over_stock', $selectedWarehouseId),
        'expiring_soon'       => getDashboardCardData($db, $user, 'expiring_soon', $selectedWarehouseId),
        'expired'             => getDashboardCardData($db, $user, 'expired', $selectedWarehouseId),
        'assigned_warehouses' => getDashboardCardData($db, $user, 'assigned_warehouses', $selectedWarehouseId),
    ];
}
