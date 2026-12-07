<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

// Chỉ nhận yêu cầu từ tài khoản đã đăng nhập.
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập'], JSON_UNESCAPED_UNICODE);
    exit;
}

$user = getCurrentUser();
if (($user['role'] ?? '') !== 'manager') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Chỉ Bộ phận quản lý kho được phép thiết lập định mức'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Chỉ xử lý POST vì chức năng này dùng để lưu định mức tồn kho.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Phương thức không hỗ trợ'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$maKho = trim((string)($input['ma_kho'] ?? ''));
$maHangHoa = trim((string)($input['ma_hang_hoa'] ?? ''));
$minRaw = $input['ton_toi_thieu'] ?? null;
$maxRaw = $input['ton_toi_da'] ?? null;

// Kiểm tra mã kho, mã hàng và số lượng trước khi ghi vào MySQL.
if ($maKho === '' || $maHangHoa === '' || !is_numeric($minRaw) || !is_numeric($maxRaw)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ: mức tồn kho phải là số.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$min = (int)round((float)$minRaw);
$max = (int)round((float)$maxRaw);

if ($min < 0 || $max < 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ: mức tồn kho không được là số âm.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Mức tồn tối thiểu phải nhỏ hơn hoặc bằng mức tồn tối đa.
if ($min > $max) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Mức tồn kho tối thiểu không được lớn hơn mức tồn kho tối đa.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = getDB();
    $stmt = $db->prepare("
        UPDATE ton_kho
        SET TonToiThieu = ?, TonToiDa = ?
        WHERE MaKho = ? AND MaHangHoa = ?
    ");
    $stmt->execute([$min, $max, $maKho, $maHangHoa]);

    if ($stmt->rowCount() === 0) {
        $chk = $db->prepare("SELECT COUNT(*) FROM ton_kho WHERE MaKho = ? AND MaHangHoa = ?");
        $chk->execute([$maKho, $maHangHoa]);
        if ((int)$chk->fetchColumn() === 0) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy mặt hàng trong kho này.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    echo json_encode([
        'success'       => true,
        'message'       => 'Thiết lập định mức thành công',
        'ma_kho'        => $maKho,
        'ma_hang_hoa'   => $maHangHoa,
        'ton_toi_thieu' => $min,
        'ton_toi_da'    => $max,
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
