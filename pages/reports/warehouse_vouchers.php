<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_vouchers.php';
requireManager();

$user = getCurrentUser();
$db = getDB();
$activePage = 'lookup';
$title = 'Tra cứu phiếu xuất/nhập kho';
$path = appUrl('/pages/reports/warehouse_vouchers.php');
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$day = static fn ($value) => date('d/m/Y', strtotime($value));
$whole = static fn ($value) => number_format($value, 0, ',', '.');
$quantity = static function ($value): string {
    [$integer, $fraction] = array_pad(explode('.', (string)$value, 2), 2, '');
    $integer = preg_replace('/\B(?=(?:[0-9]{3})+(?![0-9]))/', '.', $integer);
    $fraction = rtrim($fraction, '0');
    return $fraction === '' ? $integer : $integer . ',' . $fraction;
};
$status = static fn ($value) => match ($value) {
    'completed', 'Đã xuất', 'Hoàn tất' => ['Hoàn tất', 'bg-green-50 text-green-800'],
    'partial' => ['Nhập kho một phần', 'bg-amber-50 text-amber-800'],
    'Chờ xử lý' => [$value, 'bg-amber-50 text-amber-800'],
    'Đã hủy' => [$value, 'bg-red-50 text-red-800'],
    default => [$value, 'bg-slate-100 text-slate-700'],
};
$badge = static function ($value) use ($status, $e): string {
    [$label, $class] = $status($value);
    return '<span class="inline-block whitespace-nowrap rounded px-2 py-1 text-xs ' . $class . '">' . $e($label) . '</span>';
};

$text = static fn (string $key, int $length) => is_string($_GET[$key] ?? null)
    ? mb_substr(trim($_GET[$key]), 0, $length) : '';
$filters = [
    'q' => $text('q', 30), 'warehouse' => $text('warehouse', 20), 'goods' => $text('goods', 20),
    'type' => $text('type', 3), 'from' => $text('from', 20), 'to' => $text('to', 20),
];
if (!isset(WAREHOUSE_VOUCHER_TYPES[$filters['type']])) $filters['type'] = '';
$error = '';
foreach (['from', 'to'] as $key) {
    $parsed = warehouseVoucherDate($filters[$key]);
    if ($parsed === null) $error = 'Vui lòng nhập ngày hợp lệ.';
    $filters[$key] = $parsed ?? '';
}
if ($error === '' && $filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
    $error = 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.';
}
$page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$code = $text('voucher', 30);
$direction = $text('direction', 3);
$warehouses = $goods = [];
$detail = null;
$list = ['rows' => [], 'total' => 0, 'last' => 1, 'page' => 1, 'offset' => 0];
try {
    $warehouses = $db->query('SELECT ma_kho, ten_kho FROM danh_muc_kho ORDER BY ma_kho')->fetchAll(PDO::FETCH_KEY_PAIR);
    $goods = $db->query("
        SELECT catalog.code, COALESCE(h.TenHangHoa, catalog.snapshot) AS item_name
        FROM (
            SELECT MaHangHoa AS code, TenHangHoa AS snapshot FROM hang_hoa
            UNION ALL
            SELECT ma_hang_hoa, MAX(ten_hang_hoa) FROM chi_tiet_phieu_nhap_kho GROUP BY ma_hang_hoa
        ) catalog
        LEFT JOIN hang_hoa h ON h.MaHangHoa = catalog.code
        GROUP BY catalog.code, h.TenHangHoa, COALESCE(h.TenHangHoa, catalog.snapshot)
        ORDER BY catalog.code
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($error === '') {
        $list = warehouseVoucherList($db, $filters, $page);
        if ($code !== '') {
            $detail = isset(WAREHOUSE_VOUCHER_TYPES[$direction]) ? warehouseVoucherDetail($db, $direction, $code) : null;
            if (!$detail) {
                http_response_code(404);
                $error = 'Không tìm thấy phiếu xuất/nhập kho.';
            }
        }
    } else {
        http_response_code(422);
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'Không thể tải danh sách phiếu. Vui lòng thử lại.';
}
$query = array_filter($filters, static fn ($value) => $value !== '');
$listUrl = static fn (int $target, array $extra = []) => $path . (
    ($params = $query + ($target > 1 ? ['page' => $target] : []) + $extra) ? '?' . http_build_query($params) : ''
);
$inputClass = 'w-full min-w-0 rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800';
$typeLabel = static fn ($type) => 'Phiếu ' . mb_strtolower(WAREHOUSE_VOUCHER_TYPES[$type]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($title) ?> — Quản lý kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $e(appUrl('/assets/css/dashboard.css')) ?>">
  <script src="<?= $e(appUrl('/assets/js/warehouse_vouchers.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $e($title) ?></h1>
    <section class="table-card" aria-label="Bộ lọc phiếu kho">
      <form method="get" action="<?= $e($path) ?>" data-auto-filter class="grid gap-4 p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <label class="grid gap-1 text-xs text-slate-600">Tìm kiếm mã phiếu
            <input type="search" name="q" maxlength="30" value="<?= $e($filters['q']) ?>" class="<?= $inputClass ?>">
          </label>
          <?php foreach (['warehouse' => ['Kho', 'Tất cả kho', $warehouses],
                         'goods' => ['Hàng hóa', 'Tất cả hàng hóa', $goods],
                         'type' => ['Loại phiếu', 'Tất cả loại phiếu', WAREHOUSE_VOUCHER_TYPES]] as $key => [$label, $all, $options]): ?>
            <label class="grid gap-1 text-xs text-slate-600"><?= $e($label) ?>
              <select name="<?= $key ?>" class="<?= $inputClass ?>">
                <option value=""><?= $e($all) ?></option>
                <?php foreach ($options as $value => $name): ?>
                  <option value="<?= $e($value) ?>" <?= $value === $filters[$key] ? 'selected' : '' ?>><?= $e($key === 'type' ? $name : $value . ' · ' . $name) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="flex flex-wrap items-end gap-3">
          <?php foreach (['from' => 'Từ ngày', 'to' => 'Đến ngày'] as $key => $label): ?>
            <div class="grid gap-1 text-xs text-slate-600">
              <label for="voucher-date-<?= $key ?>"><?= $label ?></label>
              <div class="flex gap-1.5">
                <input type="date" id="voucher-date-<?= $key ?>" name="<?= $key ?>" value="<?= $e($filters[$key]) ?>" class="<?= $inputClass ?>">
                <button type="button" class="btn-secondary" data-voucher-calendar="voucher-date-<?= $key ?>" aria-label="<?= $e('Mở lịch ' . mb_strtolower($label)) ?>" hidden>
                  <i class="fa-regular fa-calendar" aria-hidden="true"></i> Lịch
                </button>
              </div>
            </div>
          <?php endforeach; ?>
          <button type="submit" class="btn-primary">Tra cứu</button>
          <a class="btn-secondary" href="<?= $e($path) ?>"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Làm mới</a>
        </div>
        <?php if ($error !== ''): ?><p class="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $e($error) ?></p><?php endif; ?>
      </form>
    </section>

    <section class="table-card" aria-labelledby="warehouse-voucher-title">
      <header class="table-card-header">
        <h2 class="table-card-title" id="warehouse-voucher-title">Danh sách phiếu xuất/nhập kho (<?= $whole($list['total']) ?> phiếu)</h2>
      </header>
      <div class="overflow-x-auto">
        <table class="custom-table min-w-[810px]">
          <thead><tr>
            <th scope="col">STT</th><th scope="col">Mã phiếu</th><th scope="col">Loại phiếu</th><th scope="col">Ngày lập</th>
            <th scope="col">Trạng thái phiếu</th><th scope="col">Mã kho</th><th scope="col">Tên kho</th><th scope="col">Thao tác</th>
          </tr></thead>
          <tbody>
            <?php foreach ($list['rows'] as $index => $row): ?>
              <?php $detailUrl = $listUrl($list['page'], ['voucher' => $row['code'], 'direction' => $row['direction']]); ?>
              <tr>
                <td><?= $list['offset'] + $index + 1 ?></td>
                <td><a class="text-blue-700 underline underline-offset-2" href="<?= $e($detailUrl) ?>"><?= $e($row['code']) ?></a></td>
                <td><?= $e($typeLabel($row['direction'])) ?></td><td class="whitespace-nowrap"><?= $day($row['created_on']) ?></td>
                <td><?= $badge($row['status']) ?></td><td><?= $e($row['warehouse_code'] ?? '—') ?></td><td><?= $e($row['warehouse_name'] ?? '—') ?></td>
                <td><a class="btn-secondary whitespace-nowrap" href="<?= $e($detailUrl) ?>">Xem chi tiết</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$list['rows']): ?><tr><td colspan="8" class="!p-6 !text-center">
              <?= $error !== '' ? 'Chưa có kết quả tra cứu để hiển thị.' : 'Không tìm thấy phiếu xuất/nhập kho phù hợp.' ?>
            </td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
        <span>Tổng số <?= $whole($list['total']) ?> phiếu</span>
        <nav aria-label="Phân trang phiếu" class="flex items-center gap-2">
          <?php if ($list['page'] > 1): ?><a class="btn-secondary" href="<?= $e($listUrl($list['page'] - 1)) ?>" aria-label="Trang trước">‹</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">‹</span><?php endif; ?>
          <span><?= $list['page'] ?> / <?= $list['last'] ?></span>
          <?php if ($list['page'] < $list['last']): ?><a class="btn-secondary" href="<?= $e($listUrl($list['page'] + 1)) ?>" aria-label="Trang sau">›</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">›</span><?php endif; ?>
        </nav>
      </footer>
    </section>

    <?php if ($detail): ?>
      <dialog open id="warehouse-voucher-detail" aria-labelledby="warehouse-voucher-detail-title"
              class="fixed inset-0 m-auto max-h-[90vh] w-[94vw] max-w-4xl overflow-y-auto rounded-md border border-slate-300 bg-white p-0 text-slate-800 shadow-lg backdrop:bg-slate-900/50">
        <header class="table-card-header">
          <h2 class="table-card-title" id="warehouse-voucher-detail-title">Chi tiết <?= $e(mb_strtolower($typeLabel($detail['direction']))) ?></h2>
        </header>
        <dl class="m-4 grid gap-3 rounded border border-slate-200 bg-slate-50 p-4 text-[13px] sm:grid-cols-2 lg:grid-cols-3">
          <?php foreach (['Mã phiếu' => $detail['code'], 'Loại phiếu' => $typeLabel($detail['direction']), 'Ngày lập' => $day($detail['created_on']),
                         'Trạng thái phiếu' => $detail['status'], 'Người lập' => $detail['created_by'],
                         'Mã kho' => $detail['warehouse_code'], 'Tên kho' => $detail['warehouse_name']] as $label => $value): ?>
            <div><dt class="text-xs text-slate-600"><?= $e($label) ?></dt><dd class="mt-1"><?= $label === 'Trạng thái phiếu' ? $badge($value) : $e($value ?? '—') ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <h3 class="table-card-title px-4 pb-3">Danh sách hàng hóa trong phiếu</h3>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[620px]">
            <thead><tr><th scope="col">STT</th><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th>
              <th scope="col">Mã lô</th><th scope="col" class="text-right">Số lượng</th><th scope="col">Đơn vị tính</th></tr></thead>
            <tbody>
              <?php foreach ($detail['lines'] as $index => $line): ?>
                <tr><td><?= $index + 1 ?></td><td><?= $e($line['item_code']) ?></td><td><?= $e($line['item_name']) ?></td>
                  <td><?= $e($line['lot_code'] ?: '—') ?></td><td class="text-right tabular-nums"><?= $quantity($line['quantity']) ?></td>
                  <td><?= $e($line['unit']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (!$detail['lines']): ?><tr><td colspan="6" class="!p-6 !text-center">Phiếu chưa có dòng hàng hóa.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <footer class="flex justify-end border-t border-slate-200 p-4">
          <a class="btn-secondary" id="warehouse-voucher-close" href="<?= $e($listUrl($list['page'])) ?>">Quay lại danh sách phiếu</a>
        </footer>
      </dialog>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
