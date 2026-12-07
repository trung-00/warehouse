<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_orders.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Gửi mã trạng thái HTTP cùng dữ liệu JSON, rồi kết thúc yêu cầu.
function respond($status, $payload) {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (!isLoggedIn()) respond(401, ['message' => 'Vui lòng đăng nhập lại.']);
if (!isPlanner()) respond(403, ['message' => 'Chức năng dành cho bộ phận lập kế hoạch.']);

$plannerId = $_SESSION['user_id'];
session_write_close();

try {
    // Giữ quyền đọc lịch sử cho người đã lập đơn.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        respond(200, ['orders' => listPurchaseOrders(getDB(), $plannerId)]);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') respond(410, ['message' => 'Luồng đơn mua hàng cũ đã dừng.']);
    respond(405, ['message' => 'Phương thức không hỗ trợ.']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['message' => 'Không thể đồng bộ đơn mua hàng. Vui lòng thử lại.']);
}
