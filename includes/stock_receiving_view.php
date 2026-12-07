<?php
$control = 'w-full min-w-0 rounded border border-slate-300 bg-white px-3 py-2 text-sm';
$alert = 'mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800';
$badge = static fn (bool $done) => 'inline-flex whitespace-nowrap rounded px-2 py-1 text-xs '
    . ($done ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800');
$statusText = static fn ($status) => $status === 'completed' ? 'Đã hoàn thành' : 'Nhập kho một phần';
$heading = $mode === 'history' ? 'Danh sách phiếu nhập kho đã lập' : $title;
$steps = ['Nhập số lượng thực nhận', 'Chọn kho nhập', 'Chọn kệ lưu trữ'];
$dialog = 'm-auto w-[min(36rem,94vw)] max-h-[90vh] overflow-auto rounded-lg border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50';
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
  <script src="<?= $e(appUrl('/assets/js/stock_receiving.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
      <h1 class="dash-section-title !mb-0"><?= $e($heading) ?></h1>
      <?php if ($mode === 'history' || $code !== ''): ?>
        <a class="btn-secondary" <?= $request && !$blocked ? 'data-receiving-cancel' : '' ?> href="<?= $e($backUrl) ?>">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại
        </a>
      <?php else: ?>
        <a class="btn-secondary" href="<?= $e($historyUrl) ?>">Phiếu đã lập</a>
      <?php endif; ?>
    </div>
    <?php if ($error): ?><p role="alert" class="<?= $alert ?>"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($mode === 'history'): ?>
      <section class="table-card" aria-labelledby="receiving-history-title">
        <header class="table-card-header"><h2 class="table-card-title" id="receiving-history-title">Phiếu nhập kho <span class="text-sm text-slate-500">(<?= count($history) ?> phiếu)</span></h2></header>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[760px]">
            <thead><tr><th>Mã phiếu nhập</th><th>Mã yêu cầu</th><th>Ngày lập</th><th>Số lượng nhập</th><th>Trạng thái yêu cầu</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($history as $item):
                  $voucherUrl = $href(['view' => 'history', 'page' => $page, 'voucher' => $item['code']]);
                  $totals = [];
                  foreach ($item['totals'] as $unit => $sum) {
                      if ($sum > 0) $totals[] = $number($sum) . ' ' . $unit;
                  }
              ?>
                <tr>
                  <td><a class="text-blue-700 hover:underline" href="<?= $e($voucherUrl) ?>"><?= $e($item['code']) ?></a></td>
                  <td><?= $e($item['request']) ?></td><td><?= $date($item['created']) ?></td><td><?= $e(implode(' · ', $totals) ?: '—') ?></td>
                  <td><span class="<?= $badge($item['status'] === 'completed') ?>"><?= $statusText($item['status']) ?></span></td>
                  <td><a class="btn-secondary" href="<?= $e($voucherUrl) ?>">Xem chi tiết</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$history): ?><tr><td colspan="6" class="!py-8 text-center text-slate-500">Chưa có phiếu nhập kho.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
      <section class="table-card" aria-labelledby="receiving-stock-title">
        <header class="table-card-header"><h2 class="table-card-title" id="receiving-stock-title">Tồn kho theo kho và kệ</h2></header>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[550px]">
            <thead><tr><th>Kho</th><th>Kệ lưu trữ</th><th>Hàng hóa</th><th>SL tồn hiện tại</th></tr></thead>
            <tbody>
              <?php foreach ($stock as $item): ?>
                <tr><td><?= $e($item['warehouse']) ?></td><td><?= $e($item['shelf'] ?: '—') ?></td><td><?= $e($item['name']) ?></td><td><?= $number($item['quantity']) ?> <?= $e($item['unit']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (!$stock): ?><tr><td colspan="4" class="!py-8 text-center text-slate-500">Kho chưa có hàng tồn.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
      <?php if ($voucher): ?>
        <dialog class="<?= $dialog ?> !w-[min(62rem,94vw)]" open data-receiving-modal aria-labelledby="receiving-voucher-title">
          <header class="table-card-header"><h2 class="table-card-title" id="receiving-voucher-title">Chi tiết phiếu nhập kho <?= $e($voucher['code']) ?></h2>
            <a class="btn-secondary" href="<?= $e($historyUrl) ?>" aria-label="Đóng"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
          </header>
          <dl class="grid gap-3 p-4 text-sm sm:grid-cols-3">
            <?php foreach (['Mã yêu cầu' => $voucher['request'], 'Ngày lập' => $date($voucher['created']), 'Trạng thái yêu cầu' => $statusText($voucher['status'])] as $label => $value): ?>
              <div><dt class="mb-1 text-slate-500"><?= $label ?></dt><dd><?= $e($value) ?></dd></div>
            <?php endforeach; ?>
          </dl>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[650px]">
              <thead><tr><th>Hàng hóa</th><th>SL yêu cầu</th><th>SL nhập</th><th>Kho</th><th>Kệ</th><th>Lý do nhập thiếu</th></tr></thead>
              <tbody>
                <?php foreach ($voucher['lines'] as $line): ?>
                  <tr>
                    <td><?= $e($line['name']) ?></td><td><?= $number($line['requested']) ?> <?= $e($line['unit']) ?></td>
                    <td><?= $number($line['quantity']) ?> <?= $e($line['unit']) ?></td>
                    <td><?= $line['quantity'] > 0 ? $e($line['warehouse']) : '—' ?></td>
                    <td><?= $e($line['shelf'] ?: '—') ?></td><td class="whitespace-pre-wrap [overflow-wrap:anywhere]"><?= $e($line['reason'] ?: '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <footer class="flex justify-end border-t border-slate-200 p-4"><a class="btn-secondary" data-receiving-close href="<?= $e($historyUrl) ?>">Đóng</a></footer>
        </dialog>
      <?php endif; ?>

    <?php elseif ($request): ?>
      <section class="table-card" aria-labelledby="receiving-request-title">
        <header class="table-card-header">
          <h2 class="table-card-title" id="receiving-request-title">Thông tin yêu cầu nhập kho</h2>
          <span class="<?= $badge(false) ?>"><?= $e($request['status']) ?></span>
        </header>
        <dl class="grid gap-4 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
          <?php foreach (['Mã phiếu yêu cầu' => $request['code'], 'Bộ phận gửi' => $request['sender'],
            'Kho nhập dự kiến' => $request['warehouse_name'], 'Ngày yêu cầu' => $date($request['requested_on'])] as $label => $value): ?>
            <div><dt class="mb-1 text-slate-500"><?= $label ?></dt><dd><?= $e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </section>
      <?php if ($blocked): ?>
        <p role="alert" class="<?= $alert ?>"><?= $e($blocked) ?></p>
      <?php else: ?>
        <ol id="receiving-steps" class="table-card grid gap-2 p-3 text-sm sm:grid-cols-3" aria-label="Các bước lập phiếu">
          <?php foreach ($steps as $index => $step): ?>
            <li class="flex items-center gap-2 rounded px-3 py-2">
              <span class="grid size-6 shrink-0 place-items-center rounded-full border border-current"><?= $index + 1 ?></span><?= $step ?>
            </li>
          <?php endforeach; ?>
        </ol>
        <p class="<?= $alert ?>" id="receiving-error" role="alert" hidden></p>
        <form id="receiving-form" method="post" action="<?= $e($href(['request' => $code, 'page' => $page])) ?>">
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="draft">
          <section class="table-card" aria-labelledby="receiving-step-title">
            <header class="table-card-header"><h2 class="table-card-title" id="receiving-step-title">Số lượng hàng hóa thực nhận</h2><span class="text-sm text-slate-500">(<?= count($request['lines']) ?> mặt hàng)</span></header>
            <p class="px-4 py-3 text-sm text-slate-600" id="receiving-step-help"></p>
            <div class="overflow-x-auto"><table class="custom-table min-w-[830px]"><thead id="receiving-head"></thead><tbody id="receiving-lines"></tbody></table></div>
            <div class="flex flex-wrap gap-5 border-t border-slate-200 bg-slate-50 p-4 text-sm text-slate-700" id="receiving-summary" aria-live="polite"></div>
          </section>
          <div class="flex flex-wrap items-center justify-end gap-2">
            <p class="mr-auto text-sm text-slate-500">Các trường có dấu <span class="text-red-700">*</span> là bắt buộc.</p>
            <a class="btn-secondary" data-receiving-cancel href="<?= $e($backUrl) ?>">Hủy bỏ</a>
            <button class="btn-secondary" type="button" id="receiving-previous" hidden>Quay lại bước trước</button>
            <button class="btn-primary" type="submit" id="receiving-next">Xác nhận</button>
          </div>
        </form>
        <noscript><p class="mt-4 text-sm">Bật JavaScript để lập phiếu nhập kho.</p></noscript>
        <dialog id="receiving-shortage" class="<?= $dialog ?>" aria-labelledby="receiving-shortage-title">
          <header class="table-card-header"><h2 class="table-card-title" id="receiving-shortage-title">Nhập kho một phần</h2></header>
          <form id="receiving-shortage-form">
            <div class="space-y-3 p-4">
              <p class="rounded bg-amber-50 p-3 text-sm text-amber-800">Vui lòng nhập lý do nhập thiếu cho từng mặt hàng.</p>
              <div id="receiving-reasons" class="space-y-3"></div>
            </div>
            <footer class="flex justify-end gap-2 border-t border-slate-200 p-4">
              <button class="btn-secondary" type="button" id="receiving-close-shortage">Hủy bỏ</button><button class="btn-primary">Xác nhận</button>
            </footer>
          </form>
        </dialog>
        <dialog id="receiving-cancel" class="<?= $dialog ?>" aria-labelledby="receiving-cancel-title">
          <header class="table-card-header"><h2 class="table-card-title" id="receiving-cancel-title">Xác nhận hủy lập phiếu nhập kho</h2></header>
          <p class="p-4 text-sm">Bạn có chắc chắn muốn hủy việc lập phiếu nhập kho? Thông tin đã nhập sẽ không được lưu.</p>
          <form method="dialog" class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">
            <button class="btn-secondary">Tiếp tục lập phiếu</button><a class="btn-primary !bg-red-700" href="<?= $e($backUrl) ?>">Xác nhận hủy</a>
          </form>
        </dialog>
        <script type="application/json" id="receiving-data"><?= json_encode([
            'lines' => array_values($request['lines']), 'location' => $location, 'draft' => (object)$draft,
            'today' => date('Y-m-d'),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
      <?php endif; ?>

    <?php elseif ($code === ''): ?>
      <form class="table-card space-y-3 p-4" method="get" action="<?= $e($path) ?>" data-auto-filter>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <label class="grid gap-1 text-sm">Mã phiếu yêu cầu
            <input name="q" type="search" class="<?= $control ?>" maxlength="80" value="<?= $e($filters['q'] ?? '') ?>">
          </label>
          <label class="grid gap-1 text-sm">Bộ phận gửi
            <select name="source" class="<?= $control ?>"><option value="">Tất cả</option>
              <?php foreach ($sources as $source): ?><option<?= ($filters['source'] ?? '') === $source ? ' selected' : '' ?>><?= $e($source) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="grid gap-1 text-sm">Kho nhập
            <select name="warehouse" class="<?= $control ?>"><option value="">Tất cả kho</option>
              <option value="<?= $e($warehouse) ?>" <?= ($filters['warehouse'] ?? '') === $warehouse ? 'selected' : '' ?>><?= $e($user['warehouse_name']) ?></option>
            </select>
          </label>
          <label class="grid gap-1 text-sm">Trạng thái
            <select name="status" class="<?= $control ?>"><option value="">Tất cả</option>
              <?php foreach ($statuses as $status): ?><option<?= ($filters['status'] ?? '') === $status ? ' selected' : '' ?>><?= $e($status) ?></option><?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="submit" class="btn-secondary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm</button>
          <a class="btn-secondary" href="<?= $e($path) ?>"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Làm mới</a>
        </div>
      </form>
      <section class="table-card" aria-labelledby="receiving-list-title">
        <header class="table-card-header"><h2 class="table-card-title" id="receiving-list-title">Danh sách yêu cầu chờ nhập kho <span class="text-sm text-slate-500">(<?= $total ?> yêu cầu)</span></h2></header>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[740px]">
            <thead><tr><th>Mã phiếu yêu cầu</th><th>Bộ phận gửi</th><th>Kho nhập</th><th>Ngày yêu cầu</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($requests as $item): $requestUrl = $href(['request' => $item['code'], 'page' => $page]); ?>
                <tr>
                  <td><a class="text-blue-700 hover:underline" href="<?= $e($requestUrl) ?>"><?= $e($item['code']) ?></a></td>
                  <td><?= $e($item['source']) ?></td><td><?= $e($item['warehouse_name']) ?></td><td><?= $date($item['requested_on']) ?></td>
                  <td><span class="<?= $badge(false) ?>"><?= $e($item['status']) ?></span></td>
                  <td><a class="btn-secondary" href="<?= $e($requestUrl) ?>">Lập phiếu</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$requests): ?><tr><td colspan="6" class="!py-8 text-center text-slate-500">Không có yêu cầu nhập kho phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 p-4 text-sm text-slate-600">
          <span>Tổng số <?= $total ?> yêu cầu</span>
          <nav class="flex items-center gap-2" aria-label="Phân trang yêu cầu">
            <?php if ($page > 1): ?><a class="btn-secondary" href="<?= $e($href(['page' => $page - 1])) ?>">‹ Trước</a>
            <?php else: ?><button class="btn-secondary opacity-50" disabled>‹ Trước</button><?php endif; ?>
            <span><?= $page ?> / <?= $last ?></span>
            <?php if ($page < $last): ?><a class="btn-secondary" href="<?= $e($href(['page' => $page + 1])) ?>">Sau ›</a>
            <?php else: ?><button class="btn-secondary opacity-50" disabled>Sau ›</button><?php endif; ?>
          </nav>
        </footer>
      </section>
      <?php if ($success): ?>
        <p role="status" class="rounded border border-green-200 bg-green-50 p-3 text-sm text-green-800">Đã lập phiếu nhập kho <?= $e($success['voucher']) ?> thành công.</p>
        <dialog class="<?= $dialog ?>" data-receiving-modal aria-labelledby="receiving-success-title">
          <header class="table-card-header"><h2 id="receiving-success-title" class="table-card-title">Lập phiếu nhập kho thành công</h2></header>
          <div class="space-y-2 p-4 text-sm">
            <p>Đã lập phiếu nhập kho <?= $e($success['voucher']) ?> thành công.</p>
            <p>Yêu cầu <?= $e($success['request']) ?> chuyển sang <?= $statusText($success['status']) ?>.</p>
            <p>Số lượng tồn kho đã tăng theo số lượng thực nhận.</p>
          </div>
          <form method="dialog" class="flex justify-end border-t border-slate-200 p-4"><button class="btn-primary">Hoàn tất</button></form>
        </dialog>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
