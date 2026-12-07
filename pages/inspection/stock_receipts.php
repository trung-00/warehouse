<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_codes.php';
requireLogin();
if (!isInspector()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$activePage = 'stock-receipts';
$path = appUrl('/pages/inspection/stock_receipts.php');
$statuses = ['completed' => 'Đã hoàn thành', 'partial' => 'Nhập kho một phần'];
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$dateLabel = static fn ($value) => date('d/m/Y', strtotime($value));
$quantityLabel = static function (string $value): string {
    [$whole, $fraction] = explode('.', $value, 2) + [1 => ''];
    $whole = preg_replace('/\B(?=(?:[0-9]{3})+(?![0-9]))/', '.', $whole);
    $fraction = rtrim($fraction, '0');
    return $fraction === '' ? $whole : $whole . ',' . $fraction;
};

$filters = [];
foreach (['q' => 100, 'warehouse' => 20, 'status' => 20, 'month' => 8, 'year' => 8, 'from' => 16, 'to' => 16] as $key => $maxLength) {
    $value = $_GET[$key] ?? '';
    $filters[$key] = is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
}
$selectedReceipt = $_GET['receipt'] ?? '';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$perPage = 25;
$errors = [];
$predicates = [];
$params = [];

if ($filters['q'] !== '') {
    $sourceId = 'CAST(SUBSTRING(r.ma_phieu_yeu_cau, 6) AS UNSIGNED)';
    $normalizedCode = "CASE
        WHEN r.ma_phieu_yeu_cau REGEXP '^YCNTP[0-9]+$' THEN " . warehouseNumberedCodeSql('YCNTP', $sourceId) . "
        WHEN r.ma_phieu_yeu_cau REGEXP '^YCNNL[0-9]+$' THEN " . warehouseNumberedCodeSql('YCNNL', $sourceId) . "
        ELSE r.ma_phieu_yeu_cau END";
    $predicates[] = "(LOCATE(?, r.ma_phieu_nhap) > 0 OR LOCATE(?, {$normalizedCode}) > 0)";
    $params[] = $filters['q'];
    $params[] = normalizeWarehouseReference($filters['q']);
}
if ($filters['warehouse'] !== '') {
    $predicates[] = 'EXISTS (SELECT 1 FROM chi_tiet_phieu_nhap_kho AS w WHERE w.ma_phieu_nhap = r.ma_phieu_nhap AND w.ma_kho = ?)';
    $params[] = $filters['warehouse'];
}
if (isset($statuses[$filters['status']])) {
    $predicates[] = 'r.trang_thai = ?';
    $params[] = $filters['status'];
}
$year = $filters['year'];
$month = $filters['month'];
$validYear = preg_match('/\A[1-9][0-9]{3}\z/', $year) === 1;
if ($year !== '' && !$validYear) {
    $errors[] = 'Năm nhập phải gồm 4 chữ số.';
} elseif ($month !== '' && (!ctype_digit($month) || (int)$month < 1 || (int)$month > 12)) {
    $errors[] = 'Tháng nhập phải từ 1 đến 12.';
} elseif ($month !== '' && $year === '') {
    $errors[] = 'Vui lòng nhập thêm năm để lọc theo tháng.';
} elseif ($year !== '') {
    $predicates[] = 'YEAR(r.ngay_nhap) = ?';
    $params[] = $year;
    if ($month !== '') {
        $predicates[] = 'MONTH(r.ngay_nhap) = ?';
        $params[] = $month;
    }
}
foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
    $value = $filters[$key];
    if ($value === '') {
        continue;
    }
    if (!preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
        || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
        $errors[] = 'Vui lòng nhập ngày hợp lệ.';
        break;
    }
    $predicates[] = "r.ngay_nhap $operator ?";
    $params[] = $value;
}
if (!$errors && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
    $errors[] = 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.';
}

$receipts = $warehouses = $lines = [];
$receipt = null;
$total = 0;
$lastPage = 1;
$loadError = '';
try {
    $db = getDB();
    $warehouses = $db->query('
        SELECT ma_kho AS warehouse_id, MAX(ten_kho) AS warehouse_name
        FROM chi_tiet_phieu_nhap_kho GROUP BY ma_kho ORDER BY warehouse_name
    ')->fetchAll();

    if (!$errors) {
        $where = $predicates ? ' WHERE ' . implode(' AND ', $predicates) : '';
        $count = $db->prepare("SELECT COUNT(*) FROM phieu_nhap_kho AS r $where");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $lastPage = max(1, (int)ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;
        $list = $db->prepare("
            SELECT r.ma_phieu_nhap AS receipt_code, r.ma_phieu_yeu_cau AS request_code,
                   r.ngay_nhap AS received_on, r.ten_nguoi_lap AS created_by_name, r.trang_thai AS status,
                   (SELECT GROUP_CONCAT(DISTINCT l.ten_kho ORDER BY l.ten_kho SEPARATOR ', ')
                    FROM chi_tiet_phieu_nhap_kho AS l WHERE l.ma_phieu_nhap = r.ma_phieu_nhap) AS warehouse_names
            FROM phieu_nhap_kho AS r $where
            ORDER BY r.ngay_nhap DESC, r.ma_phieu_nhap DESC LIMIT $perPage OFFSET $offset
        ");
        $list->execute($params);
        $receipts = $list->fetchAll();
    }

    if ($selectedReceipt !== '') {
        if (is_string($selectedReceipt) && mb_strlen($selectedReceipt) <= 20) {
            $detail = $db->prepare('SELECT ma_phieu_nhap AS receipt_code, ma_phieu_yeu_cau AS request_code, ngay_lap AS created_on,
                ngay_nhap AS received_on, ten_nguoi_lap AS created_by_name, bo_phan_gui AS sender_department,
                nguon_nhap AS source_name, trang_thai AS status, ly_do_nhap_thieu AS shortage_reason
                FROM phieu_nhap_kho WHERE ma_phieu_nhap = ?');
            $detail->execute([$selectedReceipt]);
            $receipt = $detail->fetch();
        }
        if ($receipt) {
            $items = $db->prepare('
                SELECT ma_phieu_nhap AS receipt_code, so_thu_tu AS line_number, ma_kho AS warehouse_id,
                       ten_kho AS warehouse_name, ma_hang_hoa AS item_code, ten_hang_hoa AS item_name,
                       don_vi_tinh AS unit, ma_lo AS lot_code, so_luong_yeu_cau AS requested_qty,
                       so_luong_thuc_nhan AS received_qty, ma_ke AS shelf_code,
                       so_luong_thuc_nhan < so_luong_yeu_cau AS is_short
                FROM chi_tiet_phieu_nhap_kho WHERE ma_phieu_nhap = ? ORDER BY so_thu_tu
            ');
            $items->execute([$receipt['receipt_code']]);
            $lines = $items->fetchAll();
        } else {
            http_response_code(404);
            $loadError = 'Không tìm thấy phiếu nhập kho này.';
        }
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $loadError = 'Không thể tải dữ liệu phiếu nhập kho. Vui lòng thử lại.';
}

$listQuery = array_filter($filters, static fn ($value) => $value !== '');
$listUrl = static function (int $page, ?string $code = null) use ($path, $listQuery): string {
    $query = $listQuery;
    if ($page > 1) {
        $query['page'] = $page;
    }
    if ($code !== null) {
        $query['receipt'] = $code;
    }
    return $query ? $path . '?' . http_build_query($query) : $path;
};
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Xem phiếu nhập kho — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/dashboard.css') ?>">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/stock_receipts.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => 'Xem phiếu nhập kho']], getRoleLabel($user['role'])); ?>
  <main class="dashboard-main dashboard-main-wide receipt-page">
    <header class="receipt-intro">
      <span class="receipt-intro-icon"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i></span>
      <div>
        <h1 class="dash-section-title">Xem phiếu nhập kho</h1>
        <p>Tra cứu phiếu nhập kho đã lập và đối chiếu số lượng yêu cầu với số lượng thực nhận.</p>
      </div>
    </header>

    <form method="get" action="<?= $e($path) ?>" class="table-card" aria-labelledby="receipt-filter-title" data-auto-filter>
      <div class="table-card-header">
        <h2 class="table-card-title" id="receipt-filter-title"><i class="fa-solid fa-filter" aria-hidden="true"></i> Tìm kiếm &amp; bộ lọc</h2>
      </div>
      <div class="receipt-filters">
        <label>Từ khóa
          <input name="q" type="search" value="<?= $e($filters['q']) ?>" maxlength="100">
        </label>
        <label>Kho nhập
          <select name="warehouse">
            <option value="">Tất cả kho</option>
            <?php foreach ($warehouses as $warehouse): ?>
              <option value="<?= $e($warehouse['warehouse_id']) ?>"<?= $filters['warehouse'] === $warehouse['warehouse_id'] ? ' selected' : '' ?>><?= $e($warehouse['warehouse_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Trạng thái phiếu
          <select name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statuses as $key => $label): ?>
              <option value="<?= $e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Năm nhập
          <input name="year" id="receipt-year" type="number" min="1000" max="9999" value="<?= $e($year) ?>">
        </label>
      </div>
      <fieldset class="receipt-months" id="receipt-months" aria-describedby="receipt-month-help"<?= $validYear ? '' : ' disabled' ?>>
        <legend>Tháng nhập</legend>
        <div class="receipt-month-options">
          <label><input type="radio" name="month" value=""<?= $month === '' || !$validYear ? ' checked' : '' ?>> Tất cả</label>
          <?php for ($number = 1; $number <= 12; $number++): ?>
            <label><input type="radio" name="month" value="<?= $number ?>" aria-label="Tháng <?= $number ?>"<?= $validYear && $month !== '' && (int)$month === $number ? ' checked' : '' ?>> <?= $number ?></label>
          <?php endfor; ?>
        </div>
        <p id="receipt-month-help"<?= $validYear ? ' hidden' : '' ?>>Nhập năm để chọn tháng.</p>
      </fieldset>
      <div class="receipt-filter-dates">
        <label>Từ ngày nhập
          <input name="from" type="date" value="<?= $e($filters['from']) ?>">
        </label>
        <label>Đến ngày nhập
          <input name="to" type="date" value="<?= $e($filters['to']) ?>">
        </label>
        <div class="receipt-actions">
          <a href="<?= $e($path) ?>" class="btn-secondary">Đặt lại</a>
        </div>
      </div>
      <?php foreach ($errors as $error): ?>
        <p class="receipt-alert" role="alert"><?= $e($error) ?></p>
      <?php endforeach; ?>
    </form>

    <?php if ($loadError): ?><p class="receipt-alert" role="alert"><?= $e($loadError) ?></p><?php endif; ?>
    <section class="table-card" aria-labelledby="receipt-list-title">
      <div class="table-card-header">
        <h2 class="table-card-title" id="receipt-list-title"><i class="fa-solid fa-list" aria-hidden="true"></i> Danh sách phiếu nhập kho</h2>
        <?php if (!$errors && !$loadError): ?><span class="receipt-count"><?= $total ?> phiếu</span><?php endif; ?>
      </div>
      <div class="receipt-table-scroll">
        <table class="custom-table">
          <thead>
            <tr><th>Mã phiếu</th><th>Mã phiếu yêu cầu</th><th>Ngày nhập</th><th>Kho nhập</th><th>Người lập</th><th>Trạng thái phiếu</th><th>Thao tác</th></tr>
          </thead>
          <tbody>
            <?php foreach ($receipts as $row): ?>
              <tr id="receipt-<?= $e($row['receipt_code']) ?>">
                <td><strong><?= $e($row['receipt_code']) ?></strong></td>
                <td><?= $e(normalizeWarehouseReference($row['request_code'])) ?></td>
                <td><?= $e($dateLabel($row['received_on'])) ?></td>
                <td><?= $e($row['warehouse_names'] ?: '—') ?></td>
                <td><?= $e($row['created_by_name']) ?></td>
                <td><span class="receipt-status receipt-status-<?= $e($row['status']) ?>"><?= $e($statuses[$row['status']]) ?></span></td>
                <td><a class="receipt-view" href="<?= $e($listUrl($page, $row['receipt_code'])) ?>" aria-label="Xem phiếu <?= $e($row['receipt_code']) ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$receipts): ?>
              <tr><td class="receipt-empty" colspan="7"><?= $errors ? 'Điều chỉnh bộ lọc để xem kết quả.' : ($loadError ? 'Dữ liệu phiếu nhập kho chưa hiển thị.' : 'Không tìm thấy phiếu nhập kho phù hợp.') ?></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($lastPage > 1): ?>
        <nav aria-label="Trang kết quả" class="amis-table-footer">
          <span>Trang <?= $page ?> / <?= $lastPage ?></span>
          <div class="receipt-actions">
            <?php if ($page > 1): ?><a class="btn-secondary" href="<?= $e($listUrl($page - 1)) ?>">Trang trước</a><?php endif; ?>
            <?php if ($page < $lastPage): ?><a class="btn-secondary" href="<?= $e($listUrl($page + 1)) ?>">Trang sau</a><?php endif; ?>
          </div>
        </nav>
      <?php endif; ?>
    </section>
  </main>
</div>

<script>
  const receiptYear = document.getElementById('receipt-year');
  const receiptMonths = document.getElementById('receipt-months');
  const receiptMonthHelp = document.getElementById('receipt-month-help');
  function updateReceiptMonths() {
    const enabled = /^[1-9][0-9]{3}$/.test(receiptYear.value);
    receiptMonths.disabled = !enabled;
    receiptMonthHelp.hidden = enabled;
    if (!enabled) receiptMonths.querySelector('input[value=""]').checked = true;
  }
  receiptYear.addEventListener('input', updateReceiptMonths);
  window.addEventListener('pageshow', updateReceiptMonths);
</script>

<?php if ($receipt): ?>
  <?php
  $closeUrl = $listUrl($page) . '#receipt-' . rawurlencode($receipt['receipt_code']);
  $receiptInfo = [
      'Mã phiếu' => $receipt['receipt_code'],
      'Mã phiếu yêu cầu' => normalizeWarehouseReference($receipt['request_code']),
      'Ngày lập' => $dateLabel($receipt['created_on']),
      'Ngày nhập' => $dateLabel($receipt['received_on']),
      'Người lập' => $receipt['created_by_name'],
      'Bộ phận gửi' => $receipt['sender_department'],
      'Nguồn nhập' => $receipt['source_name'],
      'Kho nhập' => $lines ? implode(', ', array_unique(array_column($lines, 'warehouse_name'))) : '—',
  ];
  ?>
  <dialog id="receipt-detail" class="receipt-dialog" aria-labelledby="receipt-detail-title" open>
    <header class="table-card-header">
      <h2 class="table-card-title" id="receipt-detail-title">Chi tiết phiếu nhập kho · <?= $e($receipt['receipt_code']) ?></h2>
      <a class="receipt-view" href="<?= $e($closeUrl) ?>" aria-label="Đóng chi tiết"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
    </header>
    <dl class="receipt-detail-info">
      <?php foreach ($receiptInfo as $label => $value): ?>
        <div><dt><?= $e($label) ?></dt><dd><?= $e($value) ?></dd></div>
      <?php endforeach; ?>
      <div><dt>Trạng thái phiếu</dt><dd><span class="receipt-status receipt-status-<?= $e($receipt['status']) ?>"><?= $e($statuses[$receipt['status']]) ?></span></dd></div>
    </dl>
    <?php if ($receipt['shortage_reason']): ?>
      <p class="receipt-shortage"><strong>Lý do nhập thiếu</strong> <?= $e($receipt['shortage_reason']) ?></p>
    <?php endif; ?>
    <div class="receipt-table-scroll">
      <table class="custom-table">
        <thead>
          <tr><th>STT</th><th>Mã hàng hóa</th><th>Tên hàng hóa</th><th>ĐVT</th><th>Mã lô</th><th class="receipt-number">Số lượng yêu cầu</th><th class="receipt-number">Số lượng thực nhận</th><th>Kệ lưu trữ</th></tr>
        </thead>
        <tbody>
          <?php foreach ($lines as $line): ?>
            <tr>
              <td><?= $e($line['line_number']) ?></td>
              <td><?= $e($line['item_code']) ?></td>
              <td><strong><?= $e($line['item_name']) ?></strong></td>
              <td><?= $e($line['unit']) ?></td>
              <td><?= $e($line['lot_code'] ?? '—') ?></td>
              <td class="receipt-number"><?= $e($quantityLabel($line['requested_qty'])) ?></td>
              <td class="receipt-number<?= $line['is_short'] ? ' receipt-number-short' : '' ?>"><strong><?= $e($quantityLabel($line['received_qty'])) ?></strong></td>
              <td><?= $e($line['shelf_code'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$lines): ?><tr><td class="receipt-empty" colspan="8">Phiếu chưa có dòng hàng hóa.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <footer class="receipt-dialog-footer"><a class="btn-primary" id="receipt-close" href="<?= $e($closeUrl) ?>">Đóng</a></footer>
  </dialog>
  <script>
    const receiptDialog = document.getElementById('receipt-detail');
    if (typeof receiptDialog.showModal === 'function') {
      receiptDialog.removeAttribute('open');
      receiptDialog.showModal();
      receiptDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        window.location.assign(document.getElementById('receipt-close').href);
      });
    }
  </script>
<?php endif; ?>
</body>
</html>
