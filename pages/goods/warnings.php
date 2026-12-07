<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_warnings.php';
requireManager();

$user = getCurrentUser();
$activePage = 'warnings';
$path = appUrl('/pages/goods/warnings.php');
$title = 'Xem cảnh báo hàng hóa';
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$date = static fn ($value) => $value ? date('d/m/Y', strtotime($value)) : '—';
$badge = static fn ($kind) => WAREHOUSE_WARNINGS[$kind]['badge'];
$q = mb_substr($text($_GET['q'] ?? null), 0, 100);
$type = $text($_GET['type'] ?? null);
$type = isset(WAREHOUSE_WARNINGS[$type]) ? $type : '';
$code = strtoupper(mb_substr($text($_GET['id'] ?? null), 0, 40));
$filters = array_filter(['q' => $q, 'type' => $type], static fn ($value) => $value !== '');
$link = static fn (array $params = []) => $path . ($params ? '?' . http_build_query($params) : '');
$listUrl = $link($filters);
$detailUrl = $link(['id' => $code] + $filters);
$csrf = $_SESSION['warehouse_warnings_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['warehouse_warnings_notice'] ?? '';
unset($_SESSION['warehouse_warnings_notice']);
$error = '';
$group = null;
$results = $groups = [];

try {
    $db = getDB();
    $groups = warehouseWarnings($db, $user);
    if ($code !== '') {
        $group = $groups[$code] ?? null;
        if (!$group) {
            http_response_code(404);
            throw new DomainException('Cảnh báo này không còn trong danh sách chưa xử lý.');
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
        }
        $selected = $_POST['evidence'] ?? [];
        $status = $text($_POST['action'] ?? null);
        if (!$group || !is_array($selected)) {
            throw new DomainException('Vui lòng chọn các dòng trong một cảnh báo.');
        }
        saveWarehouseWarningState($db, $user['id'], $group, $selected, $status);
        $_SESSION['warehouse_warnings_notice'] = $status === 'da_an' ? 'Đã ẩn các dòng được chọn.' : 'Đã đánh dấu các dòng được chọn là đã xem.';
        header('Location: ' . $listUrl, true, 303);
        exit;
    }
    foreach ($groups as $candidate) {
        if ($type !== '' && $candidate['kind'] !== $type) {
            continue;
        }
        $searchable = $candidate['code'] . ' ' . $candidate['warehouse_name'];
        foreach ($candidate['items'] as $item) {
            $searchable .= ' ' . $item['product_code'] . ' ' . $item['product_name'] . ' ' . ($item['lot'] ?? '');
        }
        if ($q === '' || mb_stripos($searchable, $q) !== false) {
            $results[] = $candidate;
        }
    }
} catch (DomainException $exception) {
    if (http_response_code() < 400) http_response_code(422);
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'Không thể tải hoặc lưu cảnh báo hàng hóa. Vui lòng thử lại.';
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
  <?php if ($group): ?><script src="<?= $e(appUrl('/assets/js/warehouse_warnings.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($group ? [['label' => $title, 'url' => $listUrl], ['label' => $group['code']]] : [['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <h1 class="dash-section-title !mb-0"><?= $e($group ? 'Chi tiết cảnh báo ' . $group['code'] : $title) ?></h1>
      <?php if ($code !== ''): ?><a class="btn-secondary" href="<?= $e($listUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại danh sách</a><?php endif; ?>
    </header>
    <?php if ($notice): ?><p class="mb-4 rounded bg-green-50 p-3 text-sm text-green-800" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="request-history-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($group): ?>
      <section class="table-card" aria-labelledby="warning-detail-title">
        <header class="table-card-header">
          <h2 class="table-card-title" id="warning-detail-title"><i class="fa-solid fa-triangle-exclamation text-blue-700" aria-hidden="true"></i> Cảnh báo <?= $e($group['code']) ?></h2>
          <span class="request-status <?= $e($badge($group['kind'])) ?>"><?= $e(WAREHOUSE_WARNINGS[$group['kind']]['label']) ?></span>
        </header>
        <dl class="request-history-facts">
          <div><dt>Kho</dt><dd><?= $e($group['warehouse_name']) ?></dd></div>
          <div><dt>Trạng thái</dt><dd>Chưa xử lý</dd></div>
        </dl>
        <form method="post" action="<?= $e($detailUrl) ?>" data-warning-selection>
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
          <div class="table-card-header"><h2 class="table-card-title">Hàng hóa liên quan</h2><span class="text-xs text-slate-500">Chọn những dòng cần cập nhật</span></div>
          <div class="overflow-x-auto">
            <table class="custom-table">
              <thead><tr>
                <th scope="col"><input type="checkbox" class="accent-blue-700" aria-label="Chọn tất cả các dòng" data-warning-all></th>
                <th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th><th scope="col">Loại hàng hóa</th><th scope="col">Mã lô</th>
                <th scope="col">Tình trạng hàng hóa</th><th scope="col">Số lượng tồn</th><th scope="col">Hạn sử dụng</th><th scope="col">Ngày sản xuất</th>
              </tr></thead>
              <tbody>
              <?php foreach ($group['items'] as $item): ?>
                <tr>
                  <td><input type="checkbox" class="accent-blue-700" name="evidence[]" value="<?= $e($item['evidence']) ?>" aria-label="<?= $e('Chọn ' . $item['product_name'] . ($item['lot'] ? ' lô ' . $item['lot'] : '')) ?>"></td>
                  <td><?= $e($item['product_code']) ?></td><td><?= $e($item['product_name']) ?></td><td><?= $e($item['product_type']) ?></td><td><?= $e($item['lot'] ?? '—') ?></td>
                  <td><span class="request-status <?= $e($badge($group['kind'])) ?>"><?= $e($item['condition']) ?></span></td>
                  <td><?= $e(number_format((int)$item['quantity'], 0, ',', '.') . ' ' . $item['unit']) ?></td>
                  <td><?= $e($date($item['expiry'])) ?></td><td><?= $e($date($item['manufactured'])) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php if ($group['kind'] === 'sap_het_han'): ?>
            <p class="border-t border-slate-200 p-4 text-sm text-slate-600">Ưu tiên xuất trước các lô cận hạn sử dụng.</p>
          <?php endif; ?>
          <div class="amis-table-footer">
            <span aria-live="polite" data-warning-count>Đã chọn 0 / <?= count($group['items']) ?> dòng</span>
            <div class="flex flex-wrap gap-2">
              <button type="submit" name="action" value="da_an" class="btn-secondary disabled:opacity-50" data-warning-action>Ẩn cảnh báo</button>
              <button type="submit" name="action" value="da_xem" class="btn-primary disabled:opacity-50" data-warning-action><i class="fa-solid fa-check" aria-hidden="true"></i> Đánh dấu đã xem</button>
            </div>
          </div>
        </form>
      </section>
    <?php elseif ($code === ''): ?>
      <section class="table-card" aria-labelledby="warning-list-title">
        <header class="table-card-header">
          <h2 class="table-card-title" id="warning-list-title">Danh sách cảnh báo</h2>
          <span class="text-xs text-slate-500"><?= count($groups) ?> cảnh báo chưa xử lý</span>
        </header>
        <form class="request-history-filters" method="get" action="<?= $e($path) ?>" data-auto-filter>
          <label>Mã cảnh báo, mã hoặc tên hàng
            <input class="form-control" name="q" type="search" maxlength="100" value="<?= $e($q) ?>">
          </label>
          <label>Loại cảnh báo
            <select class="form-control" name="type"><option value="">Tất cả</option>
              <?php foreach (WAREHOUSE_WARNINGS as $kind => $definition): ?>
                <option value="<?= $e($kind) ?>"<?= $type === $kind ? ' selected' : '' ?>><?= $e($definition['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </form>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th scope="col">Mã cảnh báo</th><th scope="col">Loại cảnh báo</th><th scope="col">Kho</th><th scope="col">Trạng thái</th><th scope="col">Số mặt hàng</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($results as $row): ?>
              <?php $url = $link(['id' => $row['code']] + $filters); ?>
              <tr>
                <td><a class="request-history-code" href="<?= $e($url) ?>"><?= $e($row['code']) ?></a></td>
                <td><span class="request-status <?= $e($badge($row['kind'])) ?>"><?= $e(WAREHOUSE_WARNINGS[$row['kind']]['label']) ?></span></td>
                <td><?= $e($row['warehouse_name']) ?></td><td><span class="request-status request-status-waiting">Chưa xử lý</span></td>
                <td><?= count(array_unique(array_column($row['items'], 'product_code'))) ?></td>
                <td><a class="btn-secondary btn-sm" href="<?= $e($url) ?>">Xem chi tiết</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$results): ?>
              <tr><td colspan="6" class="py-8 text-center text-slate-500"><?=
                  $error ? 'Dữ liệu cảnh báo chưa hiển thị.' : ($q !== '' || $type !== '' ? 'Không tìm thấy cảnh báo phù hợp.' : 'Hiện tại không có cảnh báo chưa xử lý.')
              ?></td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="amis-table-footer">Hiển thị <?= count($results) ?> / <?= count($groups) ?> cảnh báo</div>
      </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
