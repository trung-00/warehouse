<?php
// report.php và handle.php dùng chung màn hình, mỗi đường dẫn yêu cầu đúng vai trò.
if (!in_array($incidentRole ?? null, ['staff', 'manager'], true)) {
    http_response_code(404);
    return;
}
require_once __DIR__ . '/incidents.php';
requireLogin();

$user = getCurrentUser();
if ($user['role'] !== $incidentRole) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$isReporter = $incidentRole === 'staff';
$activePage = $isReporter ? 'incident-report' : 'incident-handle';
$title = $isReporter ? 'Báo cáo sự cố' : 'Xử lý sự cố';
$pageUrl = appUrl('/pages/incidents/') . ($isReporter ? 'report.php' : 'handle.php');
$e = static fn ($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formatDate = static fn (?string $value): string => $value ? date('d/m/Y', strtotime($value)) : '—';
$formatReportDate = static function (string $day, ?string $createdAt): string {
    if ($createdAt && substr($createdAt, 0, 10) === $day) {
        return date('j/n/Y - H\hi', strtotime($createdAt));
    }
    return date('j/n/Y', strtotime($day));
};
$formatQuantity = static fn ($value): string => number_format((int)$value, 0, ',', '.');
$id = incidentValue($_GET, 'id');
$mode = $id !== '' ? 'detail' : 'list';
if ($id === '' && $isReporter && incidentValue($_GET, 'mode') === 'create') {
    $mode = 'create';
}

$filters = [
    'q' => mb_substr(incidentValue($_GET, 'q'), 0, 150),
    'status' => incidentValue($_GET, 'status'),
    'type' => incidentValue($_GET, 'type'),
    'warehouse' => $isReporter ? '' : strtoupper(mb_substr(incidentValue($_GET, 'warehouse'), 0, 20)),
    'sort' => incidentValue($_GET, 'sort') === 'code' ? 'code' : 'date',
    'direction' => incidentValue($_GET, 'direction') === 'asc' ? 'asc' : 'desc',
];
if (!in_array($filters['status'], INCIDENT_STATUSES, true)) {
    $filters['status'] = '';
}
if (!in_array($filters['type'], INCIDENT_TYPES, true)) {
    $filters['type'] = '';
}
$url = static function (array $params = []) use ($pageUrl, $filters): string {
    $params += array_filter($filters, static fn (string $value): bool => $value !== '');
    if (($params['sort'] ?? '') === 'date' && ($params['direction'] ?? '') === 'desc') {
        unset($params['sort'], $params['direction']);
    }
    return $params ? $pageUrl . '?' . http_build_query($params) : $pageUrl;
};
$listUrl = $url();
$formUrl = match ($mode) {
    'create' => $url(['mode' => 'create']),
    'detail' => $url(['id' => $id]),
    default => $listUrl,
};

$_SESSION['incident_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['incident_csrf'];
$notice = $_SESSION['incident_notice'] ?? '';
unset($_SESSION['incident_notice']);
$error = '';
$input = [];
$db = getDB();

// Ghi thành công thì về danh sách. Dữ liệu đang nhập được giữ nếu máy chủ báo lỗi.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST;
    try {
        if (!hash_equals($csrf, incidentValue($input, 'csrf'))) {
            throw new DomainException('Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.');
        }
        $action = incidentValue($input, 'action');
        if ($mode === 'create' && $action === 'create_incident') {
            $newId = createIncident($db, $user, $input);
            $_SESSION['incident_notice'] = "Đã gửi báo cáo $newId cho Bộ phận quản lý kho.";
        } elseif ($mode === 'detail') {
            $input['incident_id'] = $id;
            $_SESSION['incident_notice'] = changeIncident($db, $user, $action, $input);
        } else {
            throw new DomainException('Thao tác sự cố không hợp lệ.');
        }
        header('Location: ' . $listUrl, true, 303);
        exit;
    } catch (DomainException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        http_response_code(500);
        error_log($exception->getMessage());
        $error = 'Không thể lưu thông tin sự cố. Vui lòng thử lại.';
    }
}

$lots = $rows = $incidentWarehouses = [];
$openCount = null;
$incident = null;
$solutionOptions = [];
try {
    if ($mode === 'create') {
        $lots = incidentLots($db, $user['warehouse_id'] ?? null);
    } else {
        $rows = readIncidents($db, $user, $id, $filters);
        if ($mode === 'list' && !$isReporter) {
            $incidentWarehouses = incidentWarehouseCounts($db);
            $countsByWarehouse = array_column($incidentWarehouses, 'open_count', 'ma_kho');
            $openCount = $filters['warehouse'] === ''
                ? array_sum($countsByWarehouse)
                : (int)($countsByWarehouse[$filters['warehouse']] ?? 0);
        } elseif ($mode === 'detail') {
            $incident = $rows[0] ?? null;
            if ($incident === null) {
                http_response_code(404);
                $error = 'Không tìm thấy sự cố trong phạm vi được phép xem.';
            } elseif (!$isReporter && $incident['status'] === 'Chờ duyệt') {
                $solutionOptions = incidentSolutionOptions($db, $incident);
            }
        }
    }
} catch (PDOException $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Không thể đọc dữ liệu sự cố. Vui lòng thử lại.';
}

require __DIR__ . '/incident_view.php';
