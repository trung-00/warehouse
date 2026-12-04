<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/purchase_orders.php';
requireLogin();
// Yêu cầu tài khoản thuộc bộ phận mua hàng.
if (!isPurchaser()) {
    header('Location: /warehouse/pages/dashboard.php');
    exit;
}

$user = getCurrentUser();
$activePage = 'purchasing';
$url = '/warehouse/pages/purchasing/review_orders.php';
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$_SESSION['purchase_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['purchase_csrf'];
$notice = $_SESSION['purchase_notice'] ?? '';
unset($_SESSION['purchase_notice']);
$error = '';
$orders = [];

try {
    // Khi gửi biểu mẫu duyệt, kiểm tra mã phiên và mã đơn rồi gọi hàm cập nhật trạng thái.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        $id = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            $error = 'Phiên duyệt đơn đã hết hạn. Vui lòng thử lại.';
        } elseif (!$id || !approvePurchaseOrder(getDB(), $id)) {
            $error = 'Không tìm thấy đơn mua hàng.';
        } else {
            $_SESSION['purchase_notice'] = 'Đã duyệt đơn mua hàng ' . purchaseOrderCode($id) . '.';
            header('Location: ' . $url, true, 303);
            exit;
        }
    }
    $orders = listPurchaseOrders(getDB());
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Không thể xử lý đơn mua hàng. Vui lòng thử lại.';
}

// Đếm các đơn còn chờ xử lý để đưa lên giao diện.
$waitingOrders = 0;
foreach ($orders as &$order) {
    $order['waiting'] = count(array_filter($order['requests'], static fn ($line) => $line['status'] === 'cho_duyet'));
    if ($order['waiting']) $waitingOrders++;
}
unset($order);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mua hàng — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => 'Mua hàng']], getRoleLabel($user['role'])); ?>
  <main class="dashboard-main dashboard-main-wide">
    <div class="mb-4 flex items-start justify-between flex-wrap gap-3">
      <div>
        <h1 class="dash-section-title mb-1"><i class="fa-solid fa-cart-shopping text-[#1565C0] mr-2" aria-hidden="true"></i>Mua hàng</h1>
        <p class="text-sm text-slate-600">Xem các yêu cầu từ bộ phận lập kế hoạch và duyệt tất cả dòng hàng trong từng đơn.</p>
      </div>
      <a href="<?= $url ?>" class="btn-secondary btn-sm"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Làm mới</a>
    </div>

    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
      <?php foreach ([['Tổng đơn mua hàng', count($orders), 'text-slate-900'], ['Đơn chờ duyệt', $waitingOrders, 'text-amber-700'], ['Đơn đã duyệt', count($orders) - $waitingOrders, 'text-green-700']] as [$label, $count, $color]): ?>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
          <dt class="text-sm font-semibold text-slate-600"><?= $label ?></dt>
          <dd class="mt-1 text-2xl font-bold <?= $color ?>"><?= $count ?></dd>
        </div>
      <?php endforeach; ?>
    </dl>

    <?php if ($error): ?>
      <p role="alert" class="rounded border border-red-200 bg-red-50 p-3 mb-4 text-sm text-red-700"><?= $escape($error) ?></p>
    <?php elseif ($notice): ?>
      <p role="status" class="rounded border border-green-200 bg-green-50 p-3 mb-4 text-sm text-green-700"><?= $escape($notice) ?></p>
    <?php endif; ?>

    <?php if (!$orders && !$error): ?>
      <div class="table-card p-8 text-center text-sm text-slate-500">Chưa có đơn mua hàng nào từ bộ phận lập kế hoạch.</div>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
      <section class="table-card" aria-labelledby="order-<?= $order['id'] ?>">
        <div class="table-card-header flex-wrap gap-3">
          <div class="min-w-0">
            <h2 class="table-card-title" id="order-<?= $order['id'] ?>">Đơn mua hàng <?= $escape($order['orderId']) ?></h2>
            <p class="mt-1 text-xs text-slate-500 break-words">Kế hoạch <?= $escape($order['planCode']) ?> · <?= $escape($order['fileName']) ?></p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <?php if ($order['waiting']): ?>
              <span class="rounded bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">Chờ duyệt</span>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                <button type="submit" class="btn-primary btn-sm" aria-label="Duyệt đơn mua hàng <?= $escape($order['orderId']) ?>">
                  <i class="fa-solid fa-check" aria-hidden="true"></i> Duyệt đơn mua hàng (<?= $order['waiting'] ?> dòng chờ)
                </button>
              </form>
            <?php else: ?>
              <span class="rounded bg-green-50 px-2 py-1 text-xs font-semibold text-green-700">Đã duyệt</span>
            <?php endif; ?>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>STT</th><th>Nguyên vật liệu</th><th class="text-right">Số lượng cần mua</th><th>ĐVT</th><th>Ngày cần hàng</th><th>Ghi chú</th><th>Trạng thái dòng</th></tr></thead>
            <tbody>
              <?php foreach ($order['requests'] as $index => $line): ?>
                <?php $pending = $line['status'] === 'cho_duyet'; ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><strong><?= $escape($line['name']) ?></strong> <span class="text-xs text-slate-500"><?= $escape($line['code']) ?></span></td>
                  <td class="text-right"><?= $escape(rtrim(rtrim(number_format($line['qty'], 2, ',', '.'), '0'), ',')) ?></td>
                  <td><?= $escape($line['unit']) ?></td>
                  <td><?= $escape($line['need']) ?></td>
                  <td class="whitespace-normal break-words"><?= $escape($line['note'] !== '' ? $line['note'] : '—') ?></td>
                  <td><span class="rounded px-2 py-1 text-xs font-semibold <?= $pending ? 'bg-amber-50 text-amber-700' : 'bg-green-50 text-green-700' ?>"><?= $pending ? 'Chờ duyệt' : 'Đã duyệt' ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="border-t border-slate-200 px-4 py-2 text-xs text-slate-500">Ngày tạo <?= $escape($order['orderCreated']) ?> · <?= count($order['requests']) ?> dòng hàng</p>
      </section>
    <?php endforeach; ?>
  </main>
</div>
</body>
</html>
