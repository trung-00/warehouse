<?php
/**
 * Truy vấn dữ liệu 5 thẻ trên Dashboard theo phân quyền vai trò
 * và bộ lọc kho (dành cho Bộ phận quản lý kho).
 */

// Trả về điều kiện SQL và giá trị truyền vào để giới hạn dữ liệu theo kho người dùng được xem.
function getWarehouseScopeFilter($user, $alias = 'w', $selectedWarehouseId = null) {
    $role = $user['role'] ?? '';
    $warehouseId = $user['warehouse_id'] ?? null;

    if ($role === 'staff' || ($role === 'stocktaking' && !empty($warehouseId))) {
        if (empty($warehouseId)) {
            return ['sql' => '1 = 0', 'params' => []];
        }
        return ['sql' => "{$alias}.id = ?", 'params' => [$warehouseId]];
    }

    // Bộ phận quản lý kho (manager) và các vai trò toàn hệ thống:
    // Phạm vi kho gồm Kho Nguyên liệu 1..5 và Kho Thành phẩm 1..5
    if (!empty($selectedWarehouseId) && $selectedWarehouseId !== 'all') {
        return [
            'sql' => "{$alias}.type IN ('nguyen_lieu', 'thanh_pham') AND {$alias}.id = ?",
            'params' => [$selectedWarehouseId],
        ];
    }

    return ['sql' => "{$alias}.type IN ('nguyen_lieu', 'thanh_pham')", 'params' => []];
}

// Đọc danh sách kho làm dữ liệu cho bộ lọc trên trang tổng quan.
function getManagedWarehousesList(PDO $db): array {
    $sql = "
        SELECT id, name, type
        FROM warehouses
        WHERE type IN ('nguyen_lieu', 'thanh_pham')
        ORDER BY type ASC, id ASC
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
                    w.name AS TenKho,
                    t.SoLuongTon,
                    t.TonToiThieu
                FROM tonkho t
                INNER JOIN hanghoa h ON t.MaHangHoa = h.MaHangHoa
                INNER JOIN warehouses w ON t.MaKho = w.id
                WHERE t.TonToiThieu IS NOT NULL
                  AND t.SoLuongTon < t.TonToiThieu
                  AND {$whereScope}
                ORDER BY (t.TonToiThieu - t.SoLuongTon) DESC, h.TenHangHoa ASC, w.id ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        case 'over_stock':
            $sql = "
                SELECT
                    h.TenHangHoa,
                    h.LoaiHang,
                    w.name AS TenKho,
                    t.SoLuongTon,
                    t.TonToiDa
                FROM tonkho t
                INNER JOIN hanghoa h ON t.MaHangHoa = h.MaHangHoa
                INNER JOIN warehouses w ON t.MaKho = w.id
                WHERE t.TonToiDa IS NOT NULL
                  AND t.SoLuongTon > t.TonToiDa
                  AND {$whereScope}
                ORDER BY (t.SoLuongTon - t.TonToiDa) DESC, h.TenHangHoa ASC, w.id ASC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        case 'expiring_soon':
            $sql = "
                SELECT
                    h.TenHangHoa,
                    h.LoaiHang,
                    w.name AS TenKho,
                    DATE_FORMAT(l.HanSuDung, '%d/%m/%Y') AS HanSuDung,
                    l.MaLo,
                    l.SoLuongTon AS SoLuong,
                    h.DonViTinh
                FROM lohang l
                INNER JOIN hanghoa h ON l.MaHangHoa = h.MaHangHoa
                INNER JOIN warehouses w ON l.MaKho = w.id
                WHERE l.SoLuongTon > 0
                  AND l.HanSuDung >= CURDATE()
                  AND l.HanSuDung <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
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
                    w.name AS TenKho,
                    DATE_FORMAT(l.HanSuDung, '%d/%m/%Y') AS HanSuDung,
                    l.MaLo,
                    l.SoLuongTon AS SoLuong,
                    h.DonViTinh
                FROM lohang l
                INNER JOIN hanghoa h ON l.MaHangHoa = h.MaHangHoa
                INNER JOIN warehouses w ON l.MaKho = w.id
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
                    w.id,
                    w.name AS TenKho,
                    CASE
                        WHEN w.type = 'nguyen_lieu' THEN 'Nguyên liệu'
                        WHEN w.type = 'thanh_pham' THEN 'Thành phẩm'
                        ELSE 'Khác'
                    END AS LoaiKho
                FROM warehouses w
                WHERE {$whereScope}
                ORDER BY w.type ASC, w.id ASC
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
