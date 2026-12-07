<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/finished_inbound.php';
requireLogin();

$canCreate = isProduction();
if (!$canCreate && !isManager()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$activePage = 'finished-inbound';
$path = appUrl('/pages/production/inbound_requests.php');
$title = $canCreate ? 'Lập yêu cầu nhập kho thành phẩm' : 'Yêu cầu nhập kho thành phẩm';
$sender = getRoleLabel('production');
$requestType = 'Nhập kho thành phẩm';
$origin = 'Sản xuất nội bộ';
$today = date('Y-m-d');
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$dateLabel = static fn (string $date) => implode('/', array_reverse(explode('-', $date)));
$number = static fn ($value) => number_format($value, 0, ',', '.');
$string = static fn ($value) => is_string($value) ? trim($value) : '';
$href = static fn (array $params = []) => $path . ($params ? '?' . http_build_query($params) : '');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = $id ? 'detail' : (($_GET['view'] ?? null) === 'new' && $canCreate ? 'new' : 'list');
$filters = [];
foreach (['q', 'warehouse', 'status', 'from', 'to'] as $filter) {
    $filters[$filter] = mb_substr($string($_GET[$filter] ?? ''), 0, 100);
}
$csrf = $_SESSION['finished_inbound_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['finished_inbound_notice'] ?? null;
unset($_SESSION['finished_inbound_notice']);
$formKey = bin2hex(random_bytes(16));
$warehouse = '';
$error = '';
$rows = $list = $warehouses = $products = $lots = [];
$detail = null;

try {
    $db = getDB();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$canCreate || !hash_equals($csrf, $string($_POST['csrf'] ?? null))) {
            http_response_code(403);
            throw new DomainException('Bạn không có quyền gửi yêu cầu hoặc phiên thao tác đã hết hạn.');
        }
        $page = 'new';
        $warehouse = $string($_POST['warehouse'] ?? '');
        $key = $string($_POST['submission_key'] ?? '');
        if (preg_match('/\A[0-9a-f]{32}\z/', $key)) {
            $formKey = $key;
        }
        $payload = $string($_POST['lines'] ?? '');
        try {
            $parsed = strlen($payload) <= 50000 ? json_decode($payload, true, 16) : null;
            $rows = is_array($parsed) && array_is_list($parsed) && count($parsed) <= FINISHED_INBOUND_LIMIT ? $parsed : [];
            $id = saveFinishedInbound($db, $user['id'], $warehouse, $key, $rows, $today);
            $_SESSION['finished_inbound_notice'] = ['id' => $id, 'message' => 'Đã lập yêu cầu và gửi đến Bộ phận quản lý kho.'];
            header('Location: ' . $href(['id' => $id]), true, 303);
            exit;
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            http_response_code(500);
            $error = 'Không thể lưu phiếu. Vui lòng thử lại.';
        }
    }

    if ($page === 'detail') {
        $detail = finishedInboundDetail($db, $id);
        if (!$detail) {
            http_response_code(404);
            $error = 'Không tìm thấy phiếu yêu cầu.';
            $page = 'list';
        }
    }
    if ($page === 'new') {
        $warehouses = array_filter(finishedInboundWarehouses($db), static fn ($row) => $row['active']);
        $products = finishedInboundProducts($db);
        $lots = finishedInboundLots($db, $today);
    }
    if ($page === 'list') {
        $warehouses = finishedInboundWarehouses($db);
        if (($filters['from'] !== '' && !finishedInboundDate($filters['from']))
            || ($filters['to'] !== '' && !finishedInboundDate($filters['to']))
            || ($filters['to'] !== '' && $filters['from'] > $filters['to'])) {
            $error = 'Vui lòng chọn khoảng ngày hợp lệ.';
        } elseif ($filters['status'] !== '' && !isset(FINISHED_INBOUND_STATUSES[$filters['status']])) {
            $error = 'Trạng thái tìm kiếm không hợp lệ.';
        } else {
            $list = finishedInboundList($db, $filters);
        }
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'Không thể tải dữ liệu yêu cầu nhập kho. Vui lòng thử lại.';
}

require __DIR__ . '/../../includes/finished_inbound_view.php';
