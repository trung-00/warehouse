<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/warehouse_request_history.php';
requireStaff();

$user = getCurrentUser();
$activePage = 'warehouse-requests';
$path = appUrl('/pages/warehouse_requests.php');
$title = 'Xem yêu cầu xuất/nhập kho';
$types = ['nhap' => 'Nhập kho', 'xuat' => 'Xuất kho'];
$requestTypes = $types + ['nguyen_lieu' => 'Nhập kho'];
$text = static fn ($value) => is_string($value) ? mb_substr(trim($value), 0, 100) : '';
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$query = $text($_GET['q'] ?? null);
$type = $text($_GET['loai'] ?? null);
$type = isset($types[$type]) ? $type : '';
$code = $text($_GET['ma'] ?? null);
$kind = $text($_GET['nhom'] ?? null);
$filters = array_filter(['q' => $query, 'loai' => $type], static fn ($value) => $value !== '');
$link = static fn (array $params = []) => $path . ($params ? '?' . http_build_query($params) : '');
$dateText = static fn ($date) => $date ? date('d/m/Y', strtotime($date)) : '—';
$timeText = static fn ($time) => $time ? substr($time, 0, 5) : '—';
$reviewText = static fn ($datetime) => $datetime ? date('d/m/Y H:i', strtotime($datetime)) : '—';
$badgeClass = static fn ($status) => match ($status) {
    'Chờ duyệt' => 'request-status-waiting',
    'Từ chối' => 'request-status-rejected',
    default => 'request-status-reviewed',
};
$error = '';
$requests = [];
$detail = null;

try {
    $warehouse = $user['warehouse_id'];
    if ($code !== '') {
        if ($warehouse && isset($requestTypes[$kind])) {
            $detail = readWarehouseRequest(getDB(), $warehouse, $kind, $code);
        }
        if (!$detail) {
            http_response_code(404);
            $error = 'Không tìm thấy yêu cầu trong kho được phân công.';
        }
    } elseif ($warehouse) {
        $requests = listWarehouseRequests(getDB(), $warehouse, $type, $query);
    } else {
        $error = 'Tài khoản chưa được phân công kho.';
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'Không thể tải yêu cầu xuất/nhập kho. Vui lòng thử lại.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($title) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $e(appUrl('/assets/css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= $e(appUrl('/assets/css/warehouse_requests.css')) ?>">
  <?php if ($code === ''): ?><script src="<?= $e(appUrl('/assets/js/warehouse_requests.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($detail ? [['label' => $title, 'url' => $link($filters)], ['label' => $detail['code']]] : [['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide request-history">
    <?php if ($error): ?><p class="request-history-error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <?php if ($code !== '' || $detail): ?>
      <div class="request-history-back"><a class="btn-secondary" href="<?= $e($link($filters)) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a></div>
    <?php endif; ?>
    <?php if ($detail): ?>
      <?php
      $isInbound = $detail['type'] !== 'xuat';
      $requestDate = $dateText($detail['requested_on']);
      if ($detail['requested_at'] !== null) {
          $requestDate .= ' ' . $timeText($detail['requested_at']);
      }
      $facts = [
          'Loại yêu cầu' => $requestTypes[$detail['type']],
          'Tên kho nhập' => $isInbound ? $detail['warehouse'] : '',
          'Tên kho xuất' => $isInbound ? '' : $detail['warehouse'],
          'Ngày tạo' => $requestDate,
          'Bộ phận gửi' => $detail['sender'],
          'Người duyệt' => $detail['reviewer'],
          'Thời gian duyệt' => $reviewText($detail['reviewed_at']),
      ];
      if ($detail['plan_id']) $facts['Mã kế hoạch sản xuất'] = warehouseNumberedCode('KHSX', $detail['plan_id']);
      if (!$isInbound && $detail['plan_id']) $facts['Loại yêu cầu'] = 'Xuất kho nguyên liệu';
      ?>
      <section class="table-card" aria-labelledby="request-detail-title">
        <header class="table-card-header">
          <h1 class="dash-section-title" id="request-detail-title">Chi tiết yêu cầu <?= $e($detail['code']) ?></h1>
          <span class="request-status <?= $e($badgeClass($detail['status'])) ?>"><?= $e($detail['status']) ?></span>
        </header>
        <dl class="request-history-facts">
          <?php foreach ($facts as $label => $value): ?>
            <div><dt><?= $e($label) ?></dt><dd><?= $e($value ?: '—') ?></dd></div>
          <?php endforeach; ?>
          <?php if ($detail['rejection']): ?>
            <div class="request-history-full"><dt>Lý do từ chối</dt><dd><?= $e($detail['rejection']) ?></dd></div>
          <?php endif; ?>
          <div class="request-history-full"><dt>Ghi chú</dt><dd><?= $e($detail['note'] ?: '—') ?></dd></div>
        </dl>
      </section>
      <section class="table-card" aria-labelledby="request-items-title">
        <header class="table-card-header"><h2 id="request-items-title" class="table-card-title">Hàng hóa</h2></header>
        <div class="request-history-scroll">
          <table class="custom-table">
            <thead><tr><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th><th scope="col">Dung tích</th><th scope="col">Hạn sử dụng</th><th scope="col">Số lượng</th><th scope="col">Đơn vị tính</th></tr></thead>
            <tbody>
              <?php foreach ($detail['items'] as $item): ?>
                <tr><td><?= $e($item['code']) ?></td><td><?= $e($item['name']) ?></td><td><?= $e($item['capacity'] ?: '—') ?></td>
                  <td><?= $e($item['expiry'] ?: '—') ?></td><td><?= $e(rtrim(rtrim(number_format($item['quantity'], 6, ',', '.'), '0'), ',')) ?></td><td><?= $e($item['unit']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (!$detail['items']): ?><tr><td class="request-history-empty" colspan="6">Phiếu chưa có dòng hàng hóa.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($code === ''): ?>
      <h1 class="dash-section-title"><?= $e($title) ?></h1>
      <section class="table-card" aria-label="Danh sách yêu cầu xuất nhập kho">
        <form class="request-history-filters" id="request-history-filters" method="get" action="<?= $e($path) ?>">
          <label>Tìm theo mã yêu cầu
            <input class="form-control" type="search" name="q" value="<?= $e($query) ?>" maxlength="100">
          </label>
          <label>Loại yêu cầu
            <select class="form-control" name="loai">
              <option value="">Tất cả</option>
              <?php foreach ($types as $key => $label): ?>
                <option value="<?= $key ?>"<?= $type === $key ? ' selected' : '' ?>><?= $e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </form>
        <p class="request-history-error" id="request-history-filter-error" role="alert" hidden></p>
        <p class="request-history-announcement" id="request-history-announcement" role="status"></p>
        <div class="request-history-scroll">
          <table class="custom-table">
            <thead><tr><th scope="col">Mã phiếu yêu cầu</th><th scope="col">Loại phiếu</th><th scope="col">Ngày yêu cầu</th><th scope="col">Bộ phận gửi</th>
              <th scope="col">Thời gian</th><th scope="col">Người duyệt</th><th scope="col">Thời gian duyệt</th><th scope="col">Lý do từ chối</th><th scope="col">Trạng thái</th></tr></thead>
            <tbody id="request-history-results" data-count="<?= count($requests) ?>">
              <?php foreach ($requests as $row): ?>
                <tr>
                  <td><a class="request-history-code" href="<?= $e($link(['nhom' => $row['type'], 'ma' => $row['code']] + $filters)) ?>"><?= $e($row['code']) ?></a></td>
                  <td><?= $e($requestTypes[$row['type']]) ?></td><td><?= $e($dateText($row['requested_on'])) ?></td><td><?= $e($row['sender']) ?></td>
                  <td><?= $e($timeText($row['requested_at'])) ?></td><td><?= $e($row['reviewer'] ?: '—') ?></td><td><?= $e($reviewText($row['reviewed_at'])) ?></td>
                  <td class="request-history-reason"><?= $e($row['rejection'] ?: '—') ?></td>
                  <td><span class="request-status <?= $e($badgeClass($row['status'])) ?>"><?= $e($row['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$requests): ?><tr><td class="request-history-empty" colspan="9"><?= $error ? 'Dữ liệu yêu cầu chưa hiển thị.' : 'Không tìm thấy yêu cầu phù hợp.' ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
