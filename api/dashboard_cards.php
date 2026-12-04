<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_data.php';

// Báo cho trình duyệt biết nội dung trả về được mã hóa dưới dạng JSON.
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập'], JSON_UNESCAPED_UNICODE);
    exit;
}

$user = getCurrentUser();
// Nhận mã thẻ trong URL để biết cần lấy nhóm dữ liệu nào.
$card = $_GET['card'] ?? '';
$warehouseId = trim($_GET['warehouse_id'] ?? 'all');
$allowed = ['low_stock', 'over_stock', 'expiring_soon', 'expired', 'assigned_warehouses', 'all'];

if (!in_array($card, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Thẻ không hợp lệ'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Lấy dữ liệu theo thẻ và phạm vi kho mà tài khoản được phép xem.
try {
    $db = getDB();
    if ($card === 'all') {
        $cards = getAllDashboardCards($db, $user, $warehouseId);
        echo json_encode([
            'success'    => true,
            'card'       => 'all',
            'updated_at' => date('H:i'),
            'cards'      => $cards,
        ], JSON_UNESCAPED_UNICODE);
    } else {
        $rows = getDashboardCardData($db, $user, $card, $warehouseId);
        echo json_encode([
            'success'    => true,
            'card'       => $card,
            'updated_at' => date('H:i'),
            'rows'       => $rows,
        ], JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi truy vấn dữ liệu: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
