<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/production_request_tracking.php';
requireLogin();
if (!isProduction()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$activePage = 'production-request-tracking';
$title = 'Theo dõi trạng thái yêu cầu kho';
$path = appUrl('/pages/production/request_tracking.php');
$types = [
    'xuat' => 'Yêu cầu xuất kho nguyên liệu',
    'nhap' => 'Yêu cầu nhập kho thành phẩm',
];
$statuses = ['Chờ duyệt', 'Đã điều phối', 'Đã hoàn thành', 'Nhập kho một phần', 'Từ chối'];
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$type = $text($_GET['type'] ?? null);
$status = $text($_GET['status'] ?? null);
$code = mb_substr($text($_GET['request'] ?? null), 0, 30);
$type = isset($types[$type]) ? $type : '';
$status = in_array($status, $statuses, true) ? $status : '';
$filters = array_filter(['type' => $type, 'status' => $status]);
$href = static function (array $args = []) use ($path, $filters): string {
    $query = http_build_query($args + $filters);
    return $path . ($query === '' ? '' : '?' . $query);
};
$date = static fn ($value, $format = 'd/m/Y') => $value ? date($format, strtotime($value)) : '—';
$quantity = static fn ($value) => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$classFor = static fn ($value) => match ($value) {
    'Đã hoàn thành', 'Đã điều phối' => 'request-status-reviewed',
    'Từ chối' => 'request-status-rejected',
    default => 'request-status-waiting',
};

$error = '';
$rows = [];
$detail = null;
$empty = 'Không có yêu cầu nào phù hợp.';
try {
    $db = getDB();
    $rows = productionTrackedRequests($db, $user['id'], $type, $status);
    if (!$rows && $type !== '' && ($status === '' || !productionTrackedRequests($db, $user['id'], $type))) {
        $empty = 'Không có yêu cầu nào thuộc loại này.';
    }
    if ($code !== '') {
        $owned = productionTrackedRequests($db, $user['id'], '', '', $code)[0] ?? null;
        $detail = $owned ? readWarehouseRequest($db, null, $owned['type'], $owned['code']) : null;
        if (!$detail) {
            http_response_code(404);
            $error = 'Không tìm thấy yêu cầu kho của xưởng sản xuất.';
        }
    }
} catch (PDOException $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Không thể tải yêu cầu kho. Vui lòng thử lại.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($title) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/warehouse_requests.css')) ?>">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/production_request_tracking.css')) ?>">
  <?php if ($detail): ?><script src="<?= $escape(appUrl('/assets/js/production_request_tracking.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]], 'Xưởng sản xuất'); ?>
  <main class="dashboard-main dashboard-main-wide production-tracking">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($error): ?><p class="request-history-error" role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <section class="table-card" aria-labelledby="production-tracking-list">
      <header class="table-card-header"><h2 id="production-tracking-list" class="table-card-title">Danh sách yêu cầu kho</h2></header>
      <form method="get" action="<?= $escape($path) ?>" class="production-tracking-filters" aria-label="Bộ lọc yêu cầu kho" data-auto-filter>
        <label>Loại yêu cầu
          <select class="form-control" name="type">
            <option value="">Tất cả loại yêu cầu</option>
            <?php foreach ($types as $key => $label): ?>
              <option value="<?= $key ?>" <?= $key === $type ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Trạng thái
          <select class="form-control" name="status">
            <option value="">Tất cả</option>
            <?php foreach ($statuses as $value): ?>
              <option <?= $value === $status ? 'selected' : '' ?>><?= $value ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <noscript><button type="submit" class="btn-primary">Lọc</button></noscript>
      </form>
      <div class="overflow-x-auto">
        <table class="custom-table production-tracking-table">
          <colgroup><col style="width:15%"><col style="width:29%"><col style="width:13%"><col style="width:16%"><col style="width:14%"><col style="width:13%"></colgroup>
          <thead><tr><th scope="col">Mã yêu cầu</th><th scope="col">Loại yêu cầu</th><th scope="col">Ngày yêu cầu</th>
            <th scope="col">Thời gian duyệt</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): $detailUrl = $href(['request' => $row['code']]); ?>
              <tr>
                <td><a class="request-history-code" href="<?= $escape($detailUrl) ?>" data-tracking-open="<?= $escape($row['code']) ?>"><?= $escape($row['code']) ?></a></td>
                <td><?= $types[$row['type']] ?></td>
                <td><?= $date($row['requested_on']) ?></td>
                <td><?= in_array($row['status'], ['Chờ duyệt', 'Từ chối'], true) ? '—' : $date($row['reviewed_at'], 'd/m/Y H:i') ?></td>
                <td><span class="request-status <?= $classFor($row['status']) ?>"><?= $escape($row['status']) ?></span></td>
                <td><a class="btn-secondary production-tracking-view" href="<?= $escape($detailUrl) ?>" aria-label="<?= $escape('Xem chi tiết ' . $row['code']) ?>">Xem chi tiết</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="production-tracking-empty"><?= $escape($empty) ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="production-tracking-total" role="status">Tổng số <?= count($rows) ?> yêu cầu</div>
      <footer class="production-tracking-exit">
        <a class="btn-secondary" href="<?= $escape(appUrl('/pages/dashboard.php')) ?>">Thoát</a>
      </footer>
    </section>
  </main>
</div>
<?php if ($detail): ?>
  <dialog open id="production-tracking-detail" class="production-tracking-dialog" aria-labelledby="production-tracking-detail-title"
          data-request="<?= $escape($detail['code']) ?>" data-back-url="<?= $escape($href()) ?>">
    <header class="table-card-header">
      <h2 id="production-tracking-detail-title" class="table-card-title">Chi tiết yêu cầu kho</h2>
      <a href="<?= $escape($href()) ?>" class="production-tracking-close" data-tracking-close aria-label="Đóng chi tiết"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
    </header>
    <dl class="production-tracking-meta"><dt>Mã yêu cầu</dt><dd><?= $escape($detail['code']) ?></dd></dl>
    <div class="overflow-x-auto">
      <table class="custom-table production-tracking-detail-table">
        <thead><tr><th scope="col">Tên hàng hóa</th><th scope="col" class="production-tracking-number">Số lượng yêu cầu</th></tr></thead>
        <tbody>
          <?php foreach ($detail['items'] as $item): ?>
            <tr><td><?= $escape($item['name']) ?></td><td class="production-tracking-number"><?= $quantity($item['quantity']) ?> <?= $escape($item['unit']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$detail['items']): ?><tr><td colspan="2" class="production-tracking-empty">Yêu cầu chưa có hàng hóa.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <footer class="production-tracking-exit"><a class="btn-secondary" href="<?= $escape($href()) ?>" data-tracking-close>Đóng</a></footer>
  </dialog>
<?php endif; ?>
</body>
</html>
