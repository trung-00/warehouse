<?php
$statusBadge = static fn (string $status) => match ($status) {
    'da_dieu_phoi' => 'status-completed',
    'tu_choi' => 'inbound-rejected',
    default => 'status-processing',
};
$editing = $page === 'new';
$pageTitle = $detail ? 'Chi tiết yêu cầu nhập kho thành phẩm' : $title;
$back = array_filter($filters, static fn ($value) => $value !== '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($pageTitle) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/dashboard.css') ?>">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/finished_inbound.css') ?>">
  <?php if ($editing): ?><script src="<?= appUrl('/assets/js/finished_inbound.js') ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]], getRoleLabel($user['role'])); ?>
  <main class="dashboard-main dashboard-main-wide inbound-page">
    <header class="table-card inbound-heading">
      <div>
        <h1 class="dash-section-title"><i class="fa-solid fa-file-import" aria-hidden="true"></i> <?= $e($pageTitle) ?></h1>
        <p><?= $editing ? 'Chọn kho nhập, thành phẩm, lô hàng và số lượng đề nghị nhập.' : ($detail ? 'Thông tin thành phẩm và lô hàng đã gửi.' : 'Tra cứu và theo dõi các phiếu yêu cầu của Xưởng sản xuất.') ?></p>
      </div>
      <?php if ($editing || $detail): ?>
        <a class="btn-secondary" href="<?= $e($href($back)) ?>"<?= $editing ? ' data-inbound-back' : '' ?>><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
      <?php endif; ?>
    </header>
    <?php if ($error): ?><p class="inbound-alert inbound-error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <?php if ($detail && ($notice['id'] ?? null) === (int)$detail['id']): ?>
      <p class="inbound-alert inbound-success" role="status"><?= $e($notice['message']) ?></p>
    <?php endif; ?>

    <?php if ($editing): ?>
    <noscript><p class="inbound-alert inbound-error">Cần bật JavaScript để chọn thành phẩm và lô hàng.</p></noscript>
    <form method="post" action="<?= $e($href(['view' => 'new'])) ?>" id="inbound-form">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <input type="hidden" name="submission_key" value="<?= $e($formKey) ?>">
      <input type="hidden" name="lines" value="[]" id="inbound-lines">
      <section class="table-card">
        <div class="table-card-header"><h2 class="table-card-title">Thông tin chung phiếu yêu cầu</h2></div>
        <div class="inbound-grid">
          <label>Loại yêu cầu<input class="form-control" readonly value="<?= $e($requestType) ?>"></label>
          <label>Ngày yêu cầu<input class="form-control" type="date" readonly value="<?= $e($today) ?>"></label>
          <label>Bộ phận gửi<input class="form-control" readonly value="<?= $e($sender) ?>"></label>
          <label>Trạng thái yêu cầu<input class="form-control" readonly value="Chưa lập"></label>
          <label>Kho nhập
            <select class="form-control" name="warehouse" required>
              <option value="">Chọn kho thành phẩm</option>
              <?php foreach ($warehouses as $option): ?>
                <option value="<?= $e($option['id']) ?>"<?= $warehouse === $option['id'] ? ' selected' : '' ?>><?= $e($option['id'] . ' – ' . $option['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Nguồn gốc<input class="form-control" readonly value="<?= $e($origin) ?>"></label>
        </div>
      </section>

      <div class="inbound-workspace">
        <section class="table-card">
          <div class="table-card-header"><h2 class="table-card-title"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm thành phẩm</h2></div>
          <div class="inbound-body">
            <label class="inbound-field">Mã hoặc tên thành phẩm<input class="form-control" type="search" id="inbound-search" autocomplete="off"></label>
            <div class="inbound-search-meta"><span id="inbound-product-count" role="status"></span><button class="inbound-link" type="button" id="inbound-clear-search">Xóa tìm kiếm</button></div>
            <div class="inbound-results" id="inbound-products" aria-label="Kết quả tìm kiếm thành phẩm"></div>
          </div>
        </section>
        <section class="table-card">
          <div class="table-card-header"><h2 class="table-card-title"><i class="fa-solid fa-box" aria-hidden="true"></i> Thông tin thành phẩm và lô hàng</h2></div>
          <div class="inbound-body">
            <div class="inbound-grid inbound-grid-inner">
              <div class="inbound-field"><span>Mã hàng hóa</span><div id="inbound-product-code">—</div></div>
              <label>Tên hàng hóa<input id="inbound-product-name" class="form-control" readonly></label>
              <label>Loại hàng hóa<input id="inbound-product-type" class="form-control" readonly></label>
              <label>Đơn vị tính<input id="inbound-product-unit" class="form-control" readonly></label>
            </div>
            <div class="inbound-lot-bar">
              <label class="inbound-field">Lô hàng sẵn có<select class="form-control" id="inbound-lot-choice" disabled><option value="">Chọn thành phẩm trước</option></select></label>
              <button class="btn-secondary" type="button" id="inbound-new-lot" disabled>Thêm lô hàng</button>
            </div>
            <div class="inbound-grid inbound-grid-inner">
              <div class="inbound-field"><span>Mã lô</span><div id="inbound-lot-code">—</div></div>
              <label>Ngày sản xuất<input id="inbound-manufactured" type="date" class="form-control" readonly></label>
              <label>Hạn sử dụng<input id="inbound-expiry" type="date" class="form-control" readonly></label>
              <label>Số lượng yêu cầu<input id="inbound-quantity" type="number" class="form-control" min="1" max="<?= FINISHED_INBOUND_MAX_QUANTITY ?>" step="1" disabled></label>
            </div>
            <p class="inbound-muted" id="inbound-available" aria-live="polite"></p>
            <p class="inbound-alert inbound-error" id="inbound-row-error" role="alert" hidden></p>
            <div class="inbound-actions inbound-align-end"><button type="button" class="btn-primary" id="inbound-add-row" disabled><i class="fa-solid fa-plus" aria-hidden="true"></i> Thêm thành phẩm</button></div>
          </div>
        </section>
      </div>
    <?php elseif ($detail): ?>
      <section class="table-card">
        <div class="table-card-header">
          <h2 class="table-card-title">Thông tin chung phiếu yêu cầu</h2>
          <span class="status-badge <?= $e($statusBadge($detail['status'])) ?>"><?= $e(FINISHED_INBOUND_STATUSES[$detail['status']]) ?></span>
        </div>
        <dl class="inbound-grid">
          <?php foreach (['Mã phiếu yêu cầu' => finishedInboundCode((int)$detail['id']), 'Loại yêu cầu' => $requestType,
              'Ngày yêu cầu' => $dateLabel($detail['date']), 'Bộ phận gửi' => $sender, 'Kho nhập' => $detail['warehouse'],
              'Nguồn gốc' => $origin] as $label => $value): ?>
            <div><dt><?= $e($label) ?></dt><dd><?= $e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </section>
    <?php else: ?>
      <section class="table-card">
        <div class="table-card-header">
          <h2 class="table-card-title">Danh sách phiếu yêu cầu nhập kho thành phẩm</h2>
          <?php if ($canCreate): ?><a class="btn-primary" href="<?= $e($href(['view' => 'new'])) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Lập yêu cầu mới</a><?php endif; ?>
        </div>
        <form class="inbound-filters" method="get" action="<?= $e($path) ?>" data-auto-filter>
          <label>Tìm kiếm<input class="form-control" type="search" name="q" value="<?= $e($filters['q']) ?>" maxlength="100"></label>
          <label>Kho nhập<select class="form-control" name="warehouse"><option value="">Tất cả kho</option>
            <?php foreach ($warehouses as $option): ?><option value="<?= $e($option['id']) ?>"<?= $option['id'] === $filters['warehouse'] ? ' selected' : '' ?>><?= $e($option['name']) ?></option><?php endforeach; ?>
          </select></label>
          <label>Trạng thái<select class="form-control" name="status"><option value="">Tất cả</option>
            <?php foreach (FINISHED_INBOUND_STATUSES as $key => $label): ?><option value="<?= $e($key) ?>"<?= $key === $filters['status'] ? ' selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?>
          </select></label>
          <label>Từ ngày<input class="form-control" type="date" name="from" value="<?= $e($filters['from']) ?>"></label>
          <label>Đến ngày<input class="form-control" type="date" name="to" value="<?= $e($filters['to']) ?>"></label>
          <div class="inbound-actions"><a class="btn-secondary" href="<?= $e($path) ?>">Xóa lọc</a></div>
        </form>
        <div class="inbound-scroll">
          <table class="custom-table">
            <thead><tr><th>Mã phiếu yêu cầu</th><th>Ngày yêu cầu</th><th>Bộ phận gửi</th><th>Kho nhập</th><th>Số dòng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($list as $row): ?>
              <tr>
                <td><strong><?= $e(finishedInboundCode((int)$row['id'])) ?></strong></td><td><?= $e($dateLabel($row['date'])) ?></td>
                <td><?= $e($sender) ?></td><td><?= $e($row['warehouse']) ?></td><td><?= $e($row['line_count']) ?></td>
                <td><span class="status-badge <?= $e($statusBadge($row['status'])) ?>"><?= $e(FINISHED_INBOUND_STATUSES[$row['status']]) ?></span></td>
                <td><a class="inbound-link" href="<?= $e($href(['id' => $row['id']] + $back)) ?>">Xem chi tiết</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td class="inbound-empty" colspan="7">Không tìm thấy phiếu yêu cầu phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="amis-table-footer"><?= count($list) ?> phiếu yêu cầu</div>
      </section>
    <?php endif; ?>

    <?php if ($editing || $detail): ?>
      <section class="table-card">
        <div class="table-card-header"><h2 class="table-card-title">Danh sách thành phẩm yêu cầu nhập kho</h2></div>
        <div class="inbound-scroll">
          <table class="custom-table">
            <thead><tr><th>STT</th><th>Mã hàng hóa</th><th>Tên hàng hóa</th><th>Loại hàng hóa</th><th>Mã lô</th><th>Ngày sản xuất</th><th>Hạn sử dụng</th><th>ĐVT</th><th>Số lượng yêu cầu</th><?php if ($editing): ?><th>Thao tác</th><?php endif; ?></tr></thead>
            <tbody id="inbound-rows">
              <?php foreach ($detail['lines'] ?? [] as $index => $line): ?>
                <tr><td><?= $index + 1 ?></td><td><?= $e($line['product']) ?></td><td><?= $e($line['name']) ?></td><td>Thành phẩm</td>
                  <td><?= $e(finishedInboundLotCode((int)$line['lot'])) ?></td><td><?= $e($dateLabel($line['manufactured'])) ?></td>
                  <td><?= $e($dateLabel($line['expiry'])) ?></td><td><?= $e($line['unit']) ?></td><td><?= $e($number($line['quantity'])) ?></td></tr>
              <?php endforeach; ?>
              <?php if ($editing): ?><tr><td class="inbound-empty" colspan="10">Chưa có thành phẩm trong yêu cầu.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="inbound-totals">
          <span>Số dòng <strong id="inbound-row-count"><?= count($detail['lines'] ?? []) ?></strong></span>
          <span>Tổng số lượng yêu cầu <strong id="inbound-quantity-total"><?= $e($number(array_sum(array_column($detail['lines'] ?? [], 'quantity')))) ?></strong></span>
        </div>
      </section>
    <?php endif; ?>
    <?php if ($editing): ?>
      <div class="inbound-footer inbound-actions">
        <a class="btn-secondary" href="<?= $e($path) ?>" data-inbound-back>Hủy</a>
        <button class="btn-primary" id="inbound-submit" disabled>Xác nhận lập yêu cầu</button>
      </div>
    </form>
    <?php elseif ($detail && $canCreate): ?>
      <div class="inbound-footer inbound-actions"><a class="btn-primary" href="<?= $e($href(['view' => 'new'])) ?>">Lập yêu cầu mới</a></div>
    <?php endif; ?>
  </main>
</div>
<?php if ($editing): ?>
  <dialog class="inbound-dialog" id="inbound-lot-dialog" aria-labelledby="inbound-lot-title">
    <div class="table-card-header"><h2 class="table-card-title" id="inbound-lot-title">Thêm lô hàng</h2></div>
    <form id="inbound-lot-form">
      <div class="inbound-body">
        <label class="inbound-field">Thành phẩm<input class="form-control" id="inbound-lot-product" readonly></label>
        <p class="inbound-muted">Mã lô được cấp khi lưu phiếu.</p>
        <div class="inbound-grid inbound-grid-inner inbound-lot-dates">
          <label>Ngày sản xuất<input class="form-control" id="inbound-new-manufactured" type="date" max="<?= $e($today) ?>" required></label>
          <label>Hạn sử dụng<input class="form-control" id="inbound-new-expiry" type="date" min="<?= $e($today) ?>" required></label>
        </div>
        <p id="inbound-lot-error" class="inbound-alert inbound-error" role="alert" hidden></p>
      </div>
      <div class="inbound-footer inbound-actions"><button type="button" class="btn-secondary" id="inbound-lot-cancel">Hủy</button><button class="btn-primary">Chọn lô này</button></div>
    </form>
  </dialog>
  <dialog class="inbound-dialog" id="inbound-cancel-dialog" aria-labelledby="inbound-cancel-title">
    <div class="table-card-header"><h2 class="table-card-title" id="inbound-cancel-title">Hủy lập yêu cầu</h2></div>
    <p class="inbound-body">Thông tin đang nhập sẽ bị bỏ. Bạn có muốn quay lại danh sách?</p>
    <div class="inbound-footer inbound-actions"><form method="dialog"><button class="btn-secondary" autofocus>Tiếp tục nhập</button></form><a class="btn-primary" id="inbound-discard" href="<?= $e($path) ?>">Bỏ thay đổi</a></div>
  </dialog>
  <script type="application/json" id="inbound-data"><?= json_encode([
      'products' => $products, 'lots' => $lots, 'rows' => $rows, 'today' => $today,
      'rowLimit' => FINISHED_INBOUND_LIMIT, 'quantityLimit' => FINISHED_INBOUND_MAX_QUANTITY,
  ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
<?php endif; ?>
</body>
</html>
