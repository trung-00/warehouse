<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/inspection_reports.php';
requireLogin();
// Chỉ tài khoản thuộc bộ phận kiểm định được mở trang này.
if (!isInspector()) {
    header('Location: /warehouse/pages/dashboard.php');
    exit;
}

$user = getCurrentUser();
$activePage = 'inspection';
$url = '/warehouse/pages/inspection/inspection_reports.php';
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$_SESSION['inspection_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['inspection_csrf'];
$notice = $_SESSION['inspection_notice'] ?? '';
unset($_SESSION['inspection_notice']);
$error = '';
$orders = $reports = [];
$labels = ['' => '— Chọn kết quả —', 'dat' => 'Đạt', 'khong_dat' => 'Không đạt'];

try {
    $db = getDB();
    // Biểu mẫu POST dùng để lập biên bản mới, lưu kết quả hoặc hoàn tất kiểm định.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // So sánh mã CSRF từ biểu mẫu với mã phiên trước khi thay đổi dữ liệu.
            $token = $_POST['csrf'] ?? '';
            if (!is_string($token) || !hash_equals($csrf, $token)) {
                http_response_code(403);
                throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng thử lại.');
            }
            $action = $_POST['action'] ?? '';
            if ($action === 'create') {
                $ids = filter_var_array(['ids' => $_POST['order_ids'] ?? []], [
                    'ids' => ['filter' => FILTER_VALIDATE_INT, 'flags' => FILTER_REQUIRE_ARRAY, 'options' => ['min_range' => 1]],
                ])['ids'];
                if (!$ids || in_array(false, $ids, true)) throw new DomainException('Vui lòng chọn ít nhất một đơn mua hàng hợp lệ.');
                $id = createInspectionReport($db, array_unique($ids));
                $notice = 'Đã lập biên bản ' . inspectionCode($id) . '.';
            } elseif ($action === 'save' || $action === 'finish') {
                $id = filter_var($_POST['report_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $results = $_POST['results'] ?? [];
                if (!$id || !is_array($results)) throw new DomainException('Thông tin biên bản không hợp lệ.');
                saveInspectionResults($db, $id, $results, $action === 'finish');
                $notice = ($action === 'finish' ? 'Đã hoàn tất biên bản ' : 'Đã lưu kết quả biên bản ') . inspectionCode($id) . '.';
            } else {
                throw new DomainException('Thao tác không hợp lệ.');
            }
            $_SESSION['inspection_notice'] = $notice;
            header('Location: ' . $url . '#report-' . $id, true, 303);
            exit;
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        }
    }

    // Lấy các đơn có dòng đã duyệt và chưa được đưa vào biên bản.
    foreach (listPurchaseOrders($db) as $order) {
        $order['requests'] = array_filter($order['requests'], 'canInspectLine');
        if ($order['requests']) $orders[] = $order;
    }
    $reports = $db->query('SELECT * FROM inspection_reports ORDER BY id DESC')->fetchAll();
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $error = 'Không thể xử lý dữ liệu kiểm định. Vui lòng thử lại.';
}
$openCount = count(array_filter($reports, static fn ($report) => !$report['completed_at']));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kiểm định hàng mua — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => 'Kiểm định hàng mua']], getRoleLabel($user['role'])); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title">Kiểm định hàng mua</h1>
    <p class="mb-4 text-sm text-slate-600">Chọn một hoặc nhiều đơn mua hàng để lập chung biên bản kiểm định.</p>
    <dl class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
      <?php foreach ([['Đơn chờ lập biên bản', count($orders), 'text-amber-700'], ['Biên bản đang kiểm định', $openCount, 'text-blue-700'], ['Biên bản hoàn tất', count($reports) - $openCount, 'text-green-700']] as [$label, $count, $color]): ?>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
          <dt class="text-sm font-semibold text-slate-600"><?= $label ?></dt>
          <dd class="mt-1 text-2xl font-bold <?= $color ?>"><?= $count ?></dd>
        </div>
      <?php endforeach; ?>
    </dl>
    <?php if ($error): ?>
      <p role="alert" class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700"><?= $e($error) ?></p>
    <?php elseif ($notice): ?>
      <p role="status" class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700"><?= $e($notice) ?></p>
    <?php endif; ?>
    <form method="post" class="table-card" id="createInspection">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <div class="table-card-header flex-wrap gap-3">
        <h2 class="table-card-title">Đơn mua hàng chờ kiểm định</h2>
        <button class="btn-primary btn-sm disabled:opacity-50" name="action" value="create"<?= !$orders ? ' disabled' : '' ?>>Lập biên bản kiểm định</button>
      </div>
      <div class="overflow-x-auto">
        <table class="custom-table">
          <thead><tr><th>Chọn</th><th>Đơn mua hàng</th><th>Kế hoạch</th><th>Số dòng</th><th>Nguyên vật liệu</th></tr></thead>
          <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><input type="checkbox" name="order_ids[]" value="<?= $order['id'] ?>" aria-label="Chọn đơn <?= $e($order['orderId']) ?>"></td>
              <td><strong><?= $e($order['orderId']) ?></strong></td>
              <td><?= $e($order['planCode']) ?> · <?= $e($order['fileName']) ?></td>
              <td><?= count($order['requests']) ?></td>
              <td><?= $e(implode(', ', array_column($order['requests'], 'name'))) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$orders): ?><tr><td colspan="5" class="text-center text-slate-500">Chưa có đơn mua hàng nào chờ kiểm định.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>
    <?php foreach ($reports as $report): ?>
      <?php
      $groups = json_decode($report['order_groups'], true);
      $open = !$report['completed_at'];
      $code = inspectionCode($report['id']);
      ?>
      <form method="post" class="table-card inspection-report" id="report-<?= (int)$report['id'] ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="report_id" value="<?= (int)$report['id'] ?>">
        <div class="table-card-header flex-wrap gap-3">
          <div>
            <h2 class="table-card-title">Biên bản kiểm định <?= $e($code) ?></h2>
            <p class="mt-1 text-xs text-slate-500"><?= count($groups) ?> đơn mua hàng · Lập ngày <?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></p>
          </div>
          <span class="rounded px-2 py-1 text-xs font-semibold <?= $open ? 'bg-blue-50 text-blue-700' : 'bg-green-50 text-green-700' ?>">
            <?= $open ? 'Đang kiểm định' : 'Hoàn tất ' . date('d/m/Y H:i', strtotime($report['completed_at'])) ?>
          </span>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>Nguyên vật liệu</th><th>Số lượng</th><th>ĐVT</th><th>Ngày cần hàng</th><th>Kết quả kiểm định</th></tr></thead>
            <?php foreach ($groups as $groupIndex => $group): ?>
              <tbody>
                <tr class="bg-slate-50"><th colspan="5" scope="rowgroup">Đơn <?= $e($group['orderId']) ?> · Kế hoạch <?= $e($group['planCode']) ?> · <?= $e($group['fileName']) ?></th></tr>
                <?php foreach ($group['lines'] as $lineIndex => $line): ?>
                  <tr>
                    <td><?= $e($line['name']) ?></td>
                    <td><?= $e(rtrim(rtrim(number_format($line['qty'], 2, ',', '.'), '0'), ',')) ?></td>
                    <td><?= $e($line['unit']) ?></td>
                    <td><?= $e($line['need']) ?></td>
                    <td>
                      <?php if ($open): ?>
                        <select class="amis-filter-select" name="results[<?= $groupIndex ?>][<?= $lineIndex ?>]" aria-label="Kết quả <?= $e($line['name'] . ' trong đơn ' . $group['orderId']) ?>">
                          <?php foreach ($labels as $value => $label): ?>
                            <option value="<?= $value ?>"<?= $value === $line['result'] ? ' selected' : '' ?>><?= $label ?></option>
                          <?php endforeach; ?>
                        </select>
                      <?php else: ?>
                        <span class="font-semibold <?= $line['result'] === 'dat' ? 'text-green-700' : 'text-red-700' ?>"><?= $labels[$line['result']] ?></span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            <?php endforeach; ?>
          </table>
        </div>
        <?php if ($open): ?>
          <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 p-3">
            <p class="mr-auto text-xs text-slate-500" data-inspection-missing aria-live="polite"></p>
            <button class="btn-secondary btn-sm" name="action" value="save">Lưu kết quả</button>
            <button class="btn-primary btn-sm disabled:opacity-50" name="action" value="finish">Hoàn tất biên bản</button>
          </div>
        <?php endif; ?>
      </form>
    <?php endforeach; ?>
  </main>
</div>
<script>
  const createForm = document.getElementById('createInspection');
  function updateOrderSelection() {
    const selected = createForm.querySelectorAll('input:checked').length;
    const button = createForm.querySelector('button');
    button.disabled = !selected;
    button.textContent = selected ? `Lập biên bản kiểm định (${selected} đơn)` : 'Lập biên bản kiểm định';
  }
  createForm.addEventListener('change', updateOrderSelection);
  updateOrderSelection();
  document.querySelectorAll('.inspection-report').forEach((form) => {
    const finish = form.querySelector('button[value="finish"]');
    if (!finish) return;
    function updateMissing() {
      const missing = Array.from(form.querySelectorAll('select')).filter((field) => !field.value).length;
      finish.disabled = missing > 0;
      form.querySelector('[data-inspection-missing]').textContent = missing ? `Còn ${missing} dòng chưa có kết quả kiểm định.` : '';
    }
    form.addEventListener('change', updateMissing);
    updateMissing();
  });
</script>
</body>
</html>
