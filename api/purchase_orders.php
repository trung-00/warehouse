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
    // GET dùng để đọc đơn của người lập kế hoạch hiện tại. POST gửi yêu cầu mua.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        respond(200, ['orders' => listPurchaseOrders(getDB(), $plannerId)]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['message' => 'Phương thức không hỗ trợ.']);
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') respond(415, ['message' => 'Định dạng yêu cầu không hợp lệ.']);

    // Đọc nội dung JSON gửi từ trình duyệt thành mảng PHP.
    $data = json_decode(file_get_contents('php://input'), true);
    $key = $data['planKey'] ?? null;
    $planCode = $data['planCode'] ?? null;
    $fileName = $data['fileName'] ?? null;
    $requests = $data['requests'] ?? null;
    if (!is_string($key) || !preg_match('/\A[0-9a-f]{32}\z/', $key)
        || !is_string($planCode) || !preg_match('/\AKHSX\d{1,16}\z/', $planCode)
        || !is_string($fileName) || $fileName === '' || mb_strlen($fileName) > 255
        || !is_array($requests) || !$requests) {
        respond(400, ['message' => 'Thông tin kế hoạch hoặc yêu cầu mua hàng không hợp lệ.']);
    }

    // Kiểm tra và chuyển từng dòng nguyên liệu sang cấu trúc mà hàm lưu đơn cần.
    $lines = [];
    foreach ($requests as $line) {
        $code = $line['code'] ?? null;
        $name = $line['name'] ?? null;
        $qty = $line['qty'] ?? null;
        $unit = $line['unit'] ?? null;
        $need = $line['need'] ?? null;
        $note = $line['note'] ?? '';
        if (!is_string($code) || !preg_match('/\ANL\d{3}\z/', $code)
            || !is_string($name) || $name === '' || !is_numeric($qty) || !is_finite((float)$qty) || $qty <= 0
            || !is_string($unit) || $unit === '' || !is_string($note)
            || !is_string($need) || !preg_match('/\A(\d{2})\/(\d{2})\/(\d{4})\z/', $need, $date)
            || !checkdate((int)$date[2], (int)$date[1], (int)$date[3])) {
            respond(400, ['message' => 'Thông tin nguyên vật liệu hoặc ngày cần hàng không hợp lệ.']);
        }
        $qty = (float)$qty;
        $lines[] = compact('code', 'name', 'qty', 'unit', 'need', 'note');
    }

    respond(200, ['order' => savePurchaseRequests(getDB(), $plannerId, $key, $planCode, $fileName, $lines)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['message' => 'Không thể đồng bộ đơn mua hàng. Vui lòng thử lại.']);
}
