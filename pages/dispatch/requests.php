<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_dispatch.php';
requireManager();

$user = getCurrentUser();
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$number = static fn ($value) => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$date = static fn ($value) => $value ? date('d/m/Y', strtotime($value)) : '—';
$direction = ($_GET['type'] ?? null) === 'xuat' ? 'xuat' : 'nhap';
$outbound = $direction === 'xuat';
$flow = $outbound ? 'xuất kho' : 'nhập kho';
$title = 'Điều phối yêu cầu ' . $flow;
$activePage = $outbound ? 'dispatch-out' : 'dispatch-in';
$path = appUrl('/pages/dispatch/requests.php');
$href = static fn (array $params = []) => $path . '?' . http_build_query(['type' => $direction] + $params);
$kind = $text($_GET['kind'] ?? null);
$code = mb_substr($text($_GET['code'] ?? null), 0, 30);
$keyword = mb_substr($text($_GET['q'] ?? null), 0, 30);
$filters = $keyword === '' ? [] : ['q' => $keyword];
$detailParams = ['kind' => $kind, 'code' => $code] + $filters;
$listUrl = $href($filters);
$detailUrl = $href($detailParams);
$step = $text($_GET['step'] ?? null);
$csrf = $_SESSION['warehouse_dispatch_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['warehouse_dispatch_notice'] ?? '';
unset($_SESSION['warehouse_dispatch_notice']);
$error = '';
$request = null;
$requests = $warehouses = [];
$reason = $otherReason = $supplier = $expiry = '';

try {
    $db = getDB();
    if ($code !== '') {
        if (in_array($kind, $outbound ? ['xuat'] : ['nhap', 'nguyen_lieu'], true)) {
            $request = readWarehouseRequest($db, null, $kind, $code);
        }
        if (!$request) {
            http_response_code(404);
            throw new DomainException('Không tìm thấy phiếu yêu cầu.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
                    http_response_code(403);
                    throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
                }
                $action = $text($_POST['action'] ?? null);
                $reason = $text($_POST['reason'] ?? null);
                $otherReason = $text($_POST['other_reason'] ?? null);
                $supplier = $text($_POST['supplier'] ?? null);
                $expiry = $text($_POST['expiry'] ?? null);
                if ($action === 'reject' && !in_array($reason, WAREHOUSE_REJECTION_REASONS, true)) {
                    throw new DomainException('Vui lòng chọn lý do từ chối.');
                }
                decideWarehouseRequest($db, $request, $user['id'], $action, $text($_POST['warehouse'] ?? null),
                    $reason === 'Lý do khác' ? $otherReason : $reason, $supplier, $expiry);
                $_SESSION['warehouse_dispatch_notice'] = $action === 'dispatch'
                    ? 'Đã điều phối phiếu ' . $request['code'] . '.'
                    : 'Đã từ chối phiếu ' . $request['code'] . '.';
                header('Location: ' . $listUrl, true, 303);
                exit;
            } catch (DomainException $exception) {
                if (http_response_code() !== 403) http_response_code(422);
                $error = $exception->getMessage();
                $request = readWarehouseRequest($db, null, $kind, $code);
            }
        }
        if ($step === 'warehouse' && ($request['status'] ?? '') === 'Chờ duyệt') {
            $warehouses = dispatchWarehouses($db, $request);
        }
    } else {
        $requests = listWarehouseRequests($db, null, $direction, $keyword, true);
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Không thể xử lý dữ liệu điều phối. Vui lòng thử lại.';
}

require __DIR__ . '/../../includes/warehouse_dispatch_view.php';
