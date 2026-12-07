<?php
require_once __DIR__ . '/warehouse_codes.php';

// Ghép tiền tố DMH với số thứ tự để tạo mã đơn mua hàng.
function purchaseOrderCode($id) {
    return warehouseNumberedCode('DMH', (int)$id);
}

// Chuyển một dòng MySQL thành mảng dùng ở trang PHP và giải mã các dòng yêu cầu từ JSON.
function readPurchaseOrder($row) {
    return [
        'id' => (int)$row['ma_don_mua'],
        'orderId' => purchaseOrderCode($row['ma_don_mua']),
        'planKey' => $row['khoa_ke_hoach'],
        'planCode' => $row['ma_ke_hoach'],
        'fileName' => $row['ten_tep'],
        'orderCreated' => date('d/m/Y', strtotime($row['ngay_tao'])),
        'requests' => json_decode($row['dong_yeu_cau'], true, 512, JSON_THROW_ON_ERROR),
    ];
}

// Đọc tất cả đơn hoặc lọc theo mã người lập kế hoạch nếu có truyền vào.
function listPurchaseOrders($db, $plannerId = null) {
    if ($plannerId === null) {
        $stmt = $db->query('SELECT * FROM purchase_orders ORDER BY ma_don_mua DESC');
    } else {
        $stmt = $db->prepare('SELECT * FROM purchase_orders WHERE ma_nguoi_lap = ? ORDER BY ma_don_mua DESC');
        $stmt->execute([$plannerId]);
    }
    return array_map('readPurchaseOrder', $stmt->fetchAll());
}
