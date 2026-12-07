<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/production_plans.php';
requireLogin();
if (!isPlanner()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$db = getDB();
$activePage = 'production-plan';
$pageUrl = appUrl('/pages/production_plan/plan_production.php');
$link = static fn (array $params = []): string => $pageUrl . ($params ? '?' . http_build_query($params) : '');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$pageMode = productionText($_GET['mode'] ?? null);
$mode = $id ? ($pageMode === 'work' ? 'work' : 'detail') : ($pageMode === 'import' ? 'import' : 'list');
$filters = [
    'q' => mb_substr(productionText($_GET['q'] ?? null), 0, 30),
    'month' => filter_var($_GET['month'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]) ?: 0,
    'year' => filter_var($_GET['year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 9999]]) ?: 0,
    'range' => productionText($_GET['range'] ?? null),
];
if (!in_array($filters['range'], ['today', 'week', 'month'], true)) {
    $filters['range'] = '';
}

$_SESSION['production_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['production_csrf'];
$notice = $_SESSION['production_notice'] ?? '';
unset($_SESSION['production_notice']);
$error = '';
$input = [];
$materialCode = productionText($_GET['material'] ?? null);

// Chỉ bộ phận lập kế hoạch được ghi kế hoạch và yêu cầu nhập nguyên liệu.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST;
    try {
        if (!hash_equals($csrf, productionText($input['csrf'] ?? null))) {
            throw new DomainException('Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.');
        }
        $action = productionText($input['action'] ?? null);
        if ($mode === 'import' && $action === 'import') {
            $result = importProductionPlan($db, $user['id'], $input);
            $destination = $link(['id' => $result['id'], 'mode' => 'work']);
            $_SESSION['production_notice'] = $result['reopened']
                ? 'Dữ liệu Excel đã có trong ' . productionCode($result['id']) . '. Đã mở lại kế hoạch.'
                : 'Đã nhập dữ liệu cho ' . productionCode($result['id']) . '.';
        } elseif ($mode === 'work' && in_array($action, ['send_request', 'confirm'], true)) {
            $materialCode = productionText($input['material'] ?? null);
            $_SESSION['production_notice'] = saveProductionStep($db, $user['id'], $id, $action, $input);
            $destination = $link($action === 'confirm' ? ['id' => $id] : ['id' => $id, 'mode' => 'work']);
        } else {
            throw new DomainException('Thao tác lập kế hoạch không hợp lệ.');
        }
        header('Location: ' . $destination, true, 303);
        exit;
    } catch (DomainException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        http_response_code(500);
        error_log($exception->getMessage());
        $error = 'Không thể lưu kế hoạch. Vui lòng thử lại.';
    }
}

$plan = null;
$plans = $history = $materials = $requests = $pending = [];
try {
    if ($mode === 'list') {
        $plans = productionPlanList($db, $user['id'], $filters);
    } elseif ($id) {
        $plan = productionPlan($db, $user['id'], $id);
        $materials = productionMaterials($db, $plan['items']);
        $requests = productionRequests($db, $id);
        $pending = pendingProductionMaterials($materials, $requests);
    }
    if ($mode === 'import' || $mode === 'work') {
        $history = productionPlanList($db, $user['id'], ['q' => '', 'month' => 0, 'year' => 0, 'range' => '']);
    }
} catch (DomainException $exception) {
    http_response_code($plan ? 422 : 404);
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Không thể đọc dữ liệu kế hoạch.';
}
require __DIR__ . '/../../includes/production_plan_view.php';
