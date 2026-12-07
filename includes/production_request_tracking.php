<?php
require_once __DIR__ . '/warehouse_request_history.php';

function productionTrackedRequests(PDO $db, string $actor, string $type = '', string $status = '', string $code = ''): array
{
    $outbound = warehouseRequestSource('xuat', false);
    $inbound = warehouseRequestSource('nhap', false);
    $sources = [
        'xuat' => "SELECT req.code, req.type, req.requested_on, req.requested_at, req.reviewed_at,
            CASE WHEN req.status <> 'Đã duyệt' THEN req.status
                 WHEN EXISTS (SELECT 1 FROM phieu_xuat_kho p WHERE p.MaPhieuYeuCau = req.code AND p.TrangThaiPhieu = 'Đã xuất')
                     THEN 'Đã hoàn thành'
                 ELSE 'Đã điều phối' END AS status
            FROM ($outbound) req WHERE req.sender_id = ? AND req.plan_id IS NOT NULL",
        'nhap' => "SELECT req.code, req.type, req.requested_on, req.requested_at, req.reviewed_at,
            CASE WHEN req.status <> 'Đã điều phối' THEN req.status
                 WHEN NOT EXISTS (
                     SELECT 1 FROM phieu_nhap_kho p JOIN chi_tiet_phieu_nhap_kho d USING (ma_phieu_nhap)
                     WHERE p.ma_phieu_yeu_cau = req.code AND d.so_luong_thuc_nhan > 0
                 ) THEN 'Đã điều phối'
                 WHEN EXISTS (
                     SELECT 1 FROM chi_tiet_yeu_cau_nhap_thanh_pham line
                     WHERE line.ma_yeu_cau = req.request_id AND line.so_luong > COALESCE((
                         SELECT SUM(d.so_luong_thuc_nhan)
                         FROM phieu_nhap_kho p JOIN chi_tiet_phieu_nhap_kho d USING (ma_phieu_nhap)
                         WHERE p.ma_phieu_yeu_cau = req.code AND d.so_thu_tu = line.thu_tu
                     ), 0)
                 ) THEN 'Nhập kho một phần'
                 ELSE 'Đã hoàn thành' END AS status
            FROM ($inbound) req WHERE req.sender_id = ?",
    ];
    $scope = $type === '' ? $sources : [$sources[$type]];
    $sql = 'SELECT * FROM (' . implode(' UNION ALL ', $scope) . ') AS tracking';
    $args = array_fill(0, count($scope), $actor);
    if ($code !== '') {
        $sql .= ' WHERE tracking.code = ?';
        $args[] = normalizeWarehouseReference($code);
    } elseif ($status !== '') {
        $sql .= ' WHERE tracking.status = ?';
        $args[] = $status;
    }
    $statement = $db->prepare($sql . ' ORDER BY requested_on DESC, requested_at DESC, code DESC');
    $statement->execute($args);
    return $statement->fetchAll();
}
