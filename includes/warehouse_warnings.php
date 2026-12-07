<?php
require_once __DIR__ . '/dashboard_data.php';

const WAREHOUSE_WARNINGS = [
    'het_han' => ['label' => 'Hàng đã hết hạn', 'code' => 'HH', 'badge' => 'request-status-rejected'],
    'sap_het_han' => ['label' => 'Hàng sắp hết hạn', 'code' => 'SHH', 'badge' => 'request-status-waiting'],
    'kho_day' => ['label' => 'Cảnh báo kho đầy', 'code' => 'KD', 'badge' => 'bg-blue-50 text-blue-700'],
];
const WAREHOUSE_WARNING_CAPACITY_PERCENT = 90;

function warehouseWarnings(PDO $db, array $user): array
{
    $scope = getWarehouseScopeFilter($user);
    $rule = $scope['sql'];
    $days = WAREHOUSE_EXPIRY_WARNING_DAYS;
    $expiry = $db->prepare("
        SELECT CASE WHEN l.HanSuDung < CURDATE() THEN 'het_han' ELSE 'sap_het_han' END AS kind,
               w.ma_kho AS warehouse_id, w.ten_kho AS warehouse_name, l.MaLo AS row_key, l.MaLo AS lot,
               h.MaHangHoa AS product_code, h.TenHangHoa AS product_name, h.LoaiHang AS product_type,
               h.DonViTinh AS unit, l.SoLuongTon AS quantity, l.HanSuDung AS expiry, l.NgaySanXuat AS manufactured,
               DATEDIFF(l.HanSuDung, CURDATE()) AS remaining_days
        FROM lo_hang l
        JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
        JOIN danh_muc_kho w ON w.ma_kho = l.MaKho
        WHERE l.SoLuongTon > 0 AND l.HanSuDung <= DATE_ADD(CURDATE(), INTERVAL $days DAY) AND $rule
        ORDER BY w.ma_kho, l.HanSuDung, l.MaLo
    ");
    $expiry->execute($scope['params']);
    $expiryRows = $expiry->fetchAll();
    $percent = WAREHOUSE_WARNING_CAPACITY_PERCENT;
    $capacity = $db->prepare("
        SELECT 'kho_day' AS kind, w.ma_kho AS warehouse_id, w.ten_kho AS warehouse_name, h.MaHangHoa AS row_key, NULL AS lot,
               h.MaHangHoa AS product_code, h.TenHangHoa AS product_name, h.LoaiHang AS product_type, h.DonViTinh AS unit,
               t.SoLuongTon AS quantity, NULL AS expiry, NULL AS manufactured, k.SucChua AS capacity, totals.stock AS warehouse_stock
        FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
        JOIN (SELECT MaKho, SUM(SoLuongTon) AS stock FROM ton_kho GROUP BY MaKho) totals ON totals.MaKho = w.ma_kho
        JOIN ton_kho t ON t.MaKho = w.ma_kho AND t.SoLuongTon > 0
        JOIN hang_hoa h ON h.MaHangHoa = t.MaHangHoa
        WHERE k.SucChua > 0 AND totals.stock * 100 >= k.SucChua * $percent
          AND k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động' AND $rule
        ORDER BY w.ma_kho, t.SoLuongTon DESC, h.MaHangHoa
    ");
    $capacity->execute($scope['params']);

    $state = $db->prepare('SELECT loai_canh_bao, ma_kho, khoa_dong, dau_vet FROM trang_thai_canh_bao_hang_hoa WHERE ma_nguoi_dung = ?');
    $state->execute([$user['id']]);
    $handled = [];
    foreach ($state as $row) {
        $handled[$row['loai_canh_bao']][$row['ma_kho']][$row['khoa_dong']] = $row['dau_vet'];
    }

    $groups = [];
    foreach (array_merge($expiryRows, $capacity->fetchAll()) as $row) {
        $kind = $row['kind'];
        $warehouse = $row['warehouse_id'];
        $code = 'CB-' . WAREHOUSE_WARNINGS[$kind]['code'] . '-' . strtoupper($warehouse);
        // Giữ trạng thái khi số ngày còn lại giảm. Tạo lại cảnh báo nếu dữ liệu hàng hóa thay đổi.
        $evidence = [$kind, $warehouse, $row['row_key'], $row['product_code'], $row['quantity'],
            $row['expiry'], $row['manufactured'], $row['capacity'] ?? null];
        $row['evidence'] = hash('sha256', json_encode($evidence, JSON_THROW_ON_ERROR));
        if (($handled[$kind][$warehouse][$row['row_key']] ?? null) === $row['evidence']) {
            continue;
        }
        if ($kind === 'kho_day') {
            $row['condition'] = 'Kho đạt ' . number_format(100 * $row['warehouse_stock'] / $row['capacity'], 1, ',', '.') . '% sức chứa';
        } else {
            $remaining = (int)$row['remaining_days'];
            $row['condition'] = match (true) {
                $remaining < 0 => 'Quá hạn ' . abs($remaining) . ' ngày',
                $remaining === 0 => 'Hết hạn hôm nay',
                default => 'Còn ' . $remaining . ' ngày',
            };
        }
        $groups[$code] ??= ['code' => $code, 'kind' => $kind, 'warehouse_id' => $warehouse, 'warehouse_name' => $row['warehouse_name'], 'items' => []];
        $groups[$code]['items'][$row['evidence']] = $row;
    }
    $priority = array_flip(array_keys(WAREHOUSE_WARNINGS));
    uasort($groups, static fn (array $a, array $b): int =>
        [$priority[$a['kind']], $a['warehouse_id']] <=> [$priority[$b['kind']], $b['warehouse_id']]
    );
    return $groups;
}

function saveWarehouseWarningState(PDO $db, string $userId, array $group, array $selection, string $status): void
{
    if (!in_array($status, ['da_xem', 'da_an'], true) || !$selection) {
        throw new DomainException('Vui lòng chọn ít nhất một dòng cảnh báo.');
    }
    $selected = [];
    foreach ($selection as $evidence) {
        if (!is_string($evidence) || !isset($group['items'][$evidence])) {
            throw new DomainException('Danh sách cảnh báo đã thay đổi. Vui lòng chọn lại.');
        }
        $selected[$evidence] = $group['items'][$evidence]['row_key'];
    }
    asort($selected, SORT_STRING);
    $save = $db->prepare('
        INSERT INTO trang_thai_canh_bao_hang_hoa (ma_nguoi_dung, loai_canh_bao, ma_kho, khoa_dong, dau_vet, trang_thai)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE dau_vet = VALUES(dau_vet), trang_thai = VALUES(trang_thai)
    ');
    $db->beginTransaction();
    try {
        foreach ($selected as $evidence => $rowKey) {
            $save->execute([$userId, $group['kind'], $group['warehouse_id'], $rowKey, $evidence, $status]);
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}
