<?php
$pending = ($request['status'] ?? '') === 'Chờ duyệt';
$choosing = $pending && $step === 'warehouse';
$rejecting = $pending && $step === 'reject';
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
  <?php if ($choosing || $rejecting): ?><script src="<?= $e(appUrl('/assets/js/warehouse_dispatch.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($request ? [['label' => $title, 'url' => $listUrl], ['label' => $request['code']]] : [['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <h1 class="dash-section-title !mb-0"><?= $e($request ? 'Chi tiết phiếu yêu cầu ' . $flow : $title) ?></h1>
      <?php if ($code !== ''): ?><a class="btn-secondary" href="<?= $e($listUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại danh sách</a><?php endif; ?>
    </header>
    <?php if ($notice): ?><p class="mb-4 rounded bg-green-50 p-3 text-sm text-green-800" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error && !$rejecting): ?><p class="request-history-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if (!$request && $code === ''): ?>
      <section class="table-card">
        <div class="table-card-header">
          <h2 class="table-card-title">Phiếu yêu cầu <?= $e($flow) ?></h2>
          <span class="text-xs text-slate-500"><?= count($requests) ?> phiếu chờ duyệt</span>
        </div>
        <form class="p-4" method="get" action="<?= $e($path) ?>" data-auto-filter>
          <input type="hidden" name="type" value="<?= $e($direction) ?>">
          <label class="block max-w-xs text-sm">Mã phiếu yêu cầu
            <input class="form-control mt-1" name="q" type="search" maxlength="30" value="<?= $e($keyword) ?>">
          </label>
        </form>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>Mã phiếu yêu cầu</th><th>Ngày yêu cầu</th><th>Bộ phận gửi</th><th>Trạng thái yêu cầu</th><th>Người duyệt</th><th>Thời gian duyệt</th><th>Lý do từ chối</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $row): ?>
              <?php $rowUrl = $href(['kind' => $row['type'], 'code' => $row['code']] + $filters); ?>
              <tr>
                <td><a class="request-history-code" href="<?= $e($rowUrl) ?>"><?= $e($row['code']) ?></a></td>
                <td><?= $e($date($row['requested_on'])) ?></td><td><?= $e($row['sender']) ?></td>
                <td><span class="request-status request-status-waiting"><?= $e($row['status']) ?></span></td>
                <td>—</td><td>—</td><td>—</td>
                <td><a class="btn-secondary btn-sm" href="<?= $e($rowUrl) ?>">Xử lý</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?><tr><td colspan="8" class="py-8 text-center text-slate-500">Không có phiếu chờ duyệt phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($request): ?>
      <section class="table-card">
        <div class="table-card-header">
          <h2 class="table-card-title"><i class="fa-solid fa-file-lines text-blue-700" aria-hidden="true"></i> Phiếu yêu cầu <?= $e($request['code']) ?></h2>
          <span class="request-status <?= $pending ? 'request-status-waiting' : ($request['status'] === 'Từ chối' ? 'request-status-rejected' : 'request-status-reviewed') ?>"><?= $e($request['status']) ?></span>
        </div>
        <dl class="request-history-facts">
          <?php
          $facts = [
              'Mã phiếu yêu cầu' => $request['code'], 'Loại yêu cầu' => $kind === 'nguyen_lieu' ? 'Nhập kho nguyên liệu' : ucfirst($flow),
              'Ngày yêu cầu' => $date($request['requested_on']), 'Bộ phận gửi' => $request['sender'],
              $outbound ? 'Kho xuất' : 'Kho nhập' => $request['warehouse'],
          ];
          if ($request['plan_id']) $facts['Mã kế hoạch sản xuất'] = warehouseNumberedCode('KHSX', $request['plan_id']);
          if ($outbound && $request['plan_id']) $facts['Loại yêu cầu'] = 'Xuất kho nguyên liệu';
          if ($kind === 'nhap') $facts['Nguồn gốc'] = 'Sản xuất nội bộ';
          if (!$pending) {
              $facts['Người duyệt'] = $request['reviewer'];
              $facts['Thời gian duyệt'] = $request['reviewed_at'] ? date('d/m/Y H:i', strtotime($request['reviewed_at'])) : null;
          }
          if ($request['rejection']) $facts['Lý do từ chối'] = $request['rejection'];
          if ($request['note']) $facts['Ghi chú'] = $request['note'];
          foreach ($facts as $label => $value): ?>
            <div><dt><?= $e($label) ?></dt><dd><?= $e($value ?: '—') ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <div class="table-card-header"><h2 class="table-card-title">Chi tiết hàng hóa</h2><span class="text-xs text-slate-500"><?= count($request['items']) ?> dòng</span></div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>STT</th><th>Mã hàng hóa</th><th>Tên hàng hóa</th><th>Số lượng yêu cầu</th><th>Đơn vị tính</th></tr></thead>
            <tbody>
              <?php foreach ($request['items'] as $i => $item): ?>
                <tr><td><?= $i + 1 ?></td><td><?= $e($item['code']) ?></td><td><?= $e($item['name']) ?></td><td><?= $e($number($item['quantity'])) ?></td><td><?= $e($item['unit']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (!$request['items']): ?><tr><td colspan="5" class="text-center">Phiếu chưa có hàng hóa.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($pending && !$choosing): ?>
          <div class="amis-table-footer justify-end">
            <a class="btn-secondary text-red-700" href="<?= $e($href($detailParams + ['step' => 'reject'])) ?>">Từ chối</a>
            <a class="btn-primary" href="<?= $e($href($detailParams + ['step' => 'warehouse'])) ?>"><i class="fa-solid fa-check" aria-hidden="true"></i> Phê duyệt</a>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($choosing): ?>
      <?php $eligible = array_filter($warehouses, static fn ($row) => $row['eligible']); ?>
      <form class="table-card" method="post" action="<?= $e($href($detailParams + ['step' => 'warehouse'])) ?>" data-dispatch-warehouse>
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="action" value="dispatch">
        <div class="table-card-header">
          <h2 class="table-card-title"><i class="fa-solid fa-warehouse text-blue-700" aria-hidden="true"></i> Chọn kho điều phối</h2>
          <span class="text-xs text-slate-500"><?= count($eligible) ?> kho phù hợp</span>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>Chọn</th><th>Mã kho</th><th>Tên kho</th><th>Loại kho</th><th>Trạng thái</th><th>Tổng tồn kho</th><th>Nhân viên phụ trách</th><th>Khu vực</th><th>Khả năng điều phối</th><th>Sức chứa</th></tr></thead>
            <tbody>
              <?php foreach ($warehouses as $warehouse): ?>
                <tr>
                  <td><input type="radio" name="warehouse" value="<?= $e($warehouse['id']) ?>" data-warehouse-name="<?= $e($warehouse['name']) ?>"
                             aria-label="<?= $e('Chọn ' . $warehouse['name']) ?>"<?= $warehouse['eligible'] ? ' required' : ' disabled' ?>></td>
                  <td><?= $e($warehouse['id']) ?></td><td><?= $e($warehouse['name']) ?></td><td><?= $e($warehouse['type']) ?></td>
                  <td><?= $e($warehouse['status']) ?></td><td><?= $e($number($warehouse['stock'])) ?></td><td><?= $e($warehouse['employee'] ?: '—') ?></td>
                  <td><?= $e($warehouse['area'] ?: '—') ?></td>
                  <td><span class="request-status <?= $warehouse['eligible'] ? 'request-status-reviewed' : 'request-status-waiting' ?>"><?= $e($warehouse['reason']) ?></span></td>
                  <td><?= $e($number($warehouse['capacity'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($request['type'] === 'nguyen_lieu'): ?>
          <div class="grid gap-3 border-t border-slate-200 p-4 sm:grid-cols-2">
            <label class="grid gap-1 text-sm">Nhà cung cấp
              <input class="form-control" name="supplier" maxlength="150" value="<?= $e($supplier) ?>" required>
            </label>
            <label class="grid gap-1 text-sm">Hạn sử dụng của lô nguyên liệu
              <input class="form-control" name="expiry" type="date" min="<?= date('Y-m-d') ?>" value="<?= $e($expiry) ?>" required>
            </label>
          </div>
        <?php endif; ?>
        <div class="amis-table-footer">
          <span data-dispatch-selection aria-live="polite"><?= $eligible ? 'Chưa chọn kho.' : 'Không có kho đủ điều kiện điều phối.' ?></span>
          <div class="flex gap-2">
            <a class="btn-secondary" href="<?= $e($detailUrl) ?>">Hủy</a>
            <button class="btn-primary disabled:opacity-50" type="submit" disabled>Điều phối</button>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </main>
</div>
<?php if ($rejecting): ?>
  <dialog class="modal-box w-[min(440px,94vw)] p-0 backdrop:bg-slate-900/50" id="warehouse-rejection" aria-labelledby="warehouse-rejection-title" open>
    <form method="post" action="<?= $e($href($detailParams + ['step' => 'reject'])) ?>">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <input type="hidden" name="action" value="reject">
      <div class="modal-box-header"><h2 class="modal-box-title" id="warehouse-rejection-title">Từ chối yêu cầu</h2></div>
      <div class="modal-box-body space-y-3">
        <?php if ($error): ?><p class="request-history-error" role="alert"><?= $e($error) ?></p><?php endif; ?>
        <label class="block text-sm">Lý do từ chối
          <select class="form-control mt-1" name="reason" required>
            <option value="">Chọn lý do</option>
            <?php foreach (WAREHOUSE_REJECTION_REASONS as $option): ?><option value="<?= $e($option) ?>"<?= $reason === $option ? ' selected' : '' ?>><?= $e($option) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="block text-sm" data-dispatch-other<?= $reason === 'Lý do khác' ? '' : ' hidden' ?>>Nội dung lý do
          <textarea class="form-control mt-1" maxlength="255" rows="3" name="other_reason"><?= $e($otherReason) ?></textarea>
        </label>
      </div>
      <div class="modal-box-footer"><a class="btn-secondary" href="<?= $e($detailUrl) ?>" data-dispatch-close>Đóng</a><button class="btn-primary">Xác nhận từ chối</button></div>
    </form>
  </dialog>
<?php endif; ?>
</body>
</html>
