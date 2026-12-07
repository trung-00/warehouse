<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/stock_receiving.php';
requireStaff();

$user = getCurrentUser();
$activePage = 'inbound-receipt';
$title = 'Lập phiếu nhập kho';
$path = appUrl('/pages/receipts/create.php');
$text = static fn ($value) => is_string($value) ? mb_substr(trim($value), 0, 80) : '';
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$date = static fn ($value) => date('d/m/Y', strtotime($value));
$number = static fn ($value) => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$warehouse = (string)$user['warehouse_id'];
$mode = $text($_GET['view'] ?? null) === 'history' ? 'history' : 'list';
$code = mb_strtoupper($text($_GET['request'] ?? null));
$voucherCode = mb_strtoupper($text($_GET['voucher'] ?? null));
$filters = [];
foreach (['q', 'source', 'warehouse', 'status'] as $key) {
    $value = $text($_GET[$key] ?? null);
    if ($value !== '') $filters[$key] = $value;
}
$statuses = ['Chờ nhập kho', 'Nhập kho một phần'];
$sources = ['Nhà cung cấp', 'Xưởng sản xuất'];
$page = max(1, (int)$text($_GET['page'] ?? null));
$href = static function (array $params = []) use ($path, $filters): string {
    $query = http_build_query($params + $filters);
    return $path . ($query ? '?' . $query : '');
};
$backUrl = $href($page > 1 ? ['page' => $page] : []);
$historyUrl = $href(['view' => 'history', 'page' => $page]);
$csrf = $_SESSION['stock_receiving_csrf'] ??= bin2hex(random_bytes(32));
$success = $_SESSION['stock_receiving_notice'] ?? null;
unset($_SESSION['stock_receiving_notice']);
$error = '';
$request = $location = $voucher = null;
$requests = $history = $stock = $draft = [];
$blocked = '';
$total = 0;
$last = 1;
try {
    if ($warehouse === '') throw new DomainException('Tài khoản chưa được phân công kho.');
    $db = getDB();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
                http_response_code(403);
                throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
            }
            $payload = $_POST['draft'] ?? '';
            $decoded = is_string($payload) ? json_decode($payload, true) : null;
            $draft = is_array($decoded) ? $decoded : [];
            $newVoucher = saveStockReceipt($db, $user, $code, $draft);
            $_SESSION['stock_receiving_notice'] = ['voucher' => $newVoucher, 'request' => $code];
            header('Location: ' . $backUrl, true, 303);
            exit;
        } catch (DomainException $exception) {
            if (http_response_code() !== 403) http_response_code(422);
            $error = $exception->getMessage();
        }
    }
    if ($mode === 'history') {
        $history = receivingHistory($db, $warehouse);
        $stock = receivingShelfStock($db, $warehouse);
        if ($voucherCode !== '') {
            $voucher = $history[$voucherCode] ?? null;
            if (!$voucher) {
                http_response_code(404);
                $error = 'Không tìm thấy phiếu nhập kho trong kho được phân công.';
            }
        }
    } elseif ($code !== '') {
        $request = receivingRequests($db, $warehouse, $code)[$code] ?? null;
        if (!$request && !$error) {
            http_response_code(404);
            $error = 'Không tìm thấy yêu cầu chờ nhập trong kho được phân công.';
        }
        $location = receivingCapacity($db, $warehouse);
        if ($request) {
            if (!$location) $blocked = 'Kho nhập hiện không hoạt động.';
            foreach ($request['lines'] as $line) {
                if (floor($line['remaining']) !== $line['remaining']) {
                    $blocked = 'Yêu cầu có số lượng lẻ. Cần điều chỉnh về số nguyên theo đơn vị tính trước khi lập phiếu.';
                    break;
                }
            }
        }
    } else {
        $requests = array_filter(receivingRequests($db, $warehouse), static function (array $row) use ($filters): bool {
            return (!isset($filters['q']) || mb_stripos($row['code'], $filters['q']) !== false)
                && (!isset($filters['source']) || $row['source'] === $filters['source'])
                && (!isset($filters['warehouse']) || $row['warehouse'] === $filters['warehouse'])
                && (!isset($filters['status']) || $row['status'] === $filters['status']);
        });
        $total = count($requests);
        $last = max(1, (int)ceil($total / 5));
        $page = min($page, $last);
        $requests = array_slice($requests, ($page - 1) * 5, 5);
        if ($success) $success['status'] = receivingHistory($db, $warehouse, $success['voucher'])[$success['voucher']]['status'] ?? '';
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Không thể xử lý dữ liệu nhập kho. Vui lòng thử lại.';
}
require __DIR__ . '/../../includes/stock_receiving_view.php';
