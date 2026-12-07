<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../includes/inventory_explanation.php';
require_once __DIR__ . '/../../includes/request_date_range.php';
requireManager();

$user = getCurrentUser();
$db = getDB();
$activePage = 'inventory-explain';
$title = 'Giải trình chênh lệch kiểm kê';
$path = appUrl('/pages/inventory/explain.php');
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$input = static fn(string $key) => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$day = static fn(string $date) => date('d/m/Y', strtotime($date));
$quantity = static fn($value) => number_format((int)$value, 0, ',', '.');
$search = $input('q');
$warehouse = $input('warehouse');
$code = $input('id');
[$from, $to, $dateError] = requestDateRange($_GET, 'ngày');
$page = max(1, (int)$input('page'));
$filters = array_filter(['q' => $search, 'warehouse' => $warehouse, 'from' => $from, 'to' => $to], static fn($value) => $value !== '');
$link = static function (int $page, string $code = '') use ($path, $filters): string {
    $params = $filters;
    if ($page > 1) $params['page'] = $page;
    if ($code !== '') $params['id'] = $code;
    return $path . ($params ? '?' . http_build_query($params) : '');
};
$back = $link($page);
$csrf = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$error = '';
$drafts = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        $error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $payload = $_POST['drafts'] ?? '';
        $decoded = is_string($payload) ? json_decode($payload, true) : null;
        $drafts = is_array($decoded) ? $decoded : [];
        try {
            submitInventoryExplanation($db, $code, $drafts);
            $_SESSION['inventory_explanation_success'] = $code;
            header('Location: ' . $back, true, 303);
            exit;
        } catch (DomainException $exception) {
            http_response_code(422);
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            http_response_code(500);
            error_log($exception->getMessage());
            $error = 'Không thể gửi giải trình. Vui lòng thử lại.';
        }
    }
}

$report = null;
$lines = $reasons = $validDrafts = [];
$success = '';
if ($code === '') {
    $warehouses = $db->query('SELECT ma_kho, ten_kho FROM danh_muc_kho ORDER BY ten_kho')->fetchAll();
    $list = $dateError ? ['rows' => [], 'total' => 0, 'page' => 1, 'last' => 1]
        : inventoryExplanationPage($db, $search, $warehouse, $from, $to, $page);
    $success = $_SESSION['inventory_explanation_success'] ?? '';
    unset($_SESSION['inventory_explanation_success']);
} else {
    $report = inventoryExplanationReport($db, $code);
    if (!$report || $report['TrangThai'] !== 'Có chênh lệch') {
        if (!$error) {
            http_response_code($report ? 409 : 404);
            $error = $report ? 'Biên bản không còn chờ giải trình.' : 'Không tìm thấy biên bản kiểm kê.';
        }
    } else {
        $lines = inventoryExplanationLines($db, $report['MaBienBanKiemKe']);
        $reasons = inventoryExplanationReasons($db);
        foreach ($lines as $row) {
            $entry = $drafts[$row['id']] ?? ['reason' => $row['MaNguyenNhan'], 'note' => $row['NoiDungGiaiTrinh']];
            $options = $reasons[$row['ChenhLech'] < 0 ? 'negative' : 'positive'];
            if (is_array($entry) && is_string($entry['reason'] ?? null) && isset($options[$entry['reason']])
                && is_string($entry['note'] ?? null) && trim($entry['note']) !== '' && mb_strlen($entry['note']) <= 2000) {
                $validDrafts[$row['id']] = ['reason' => $entry['reason'], 'note' => trim($entry['note'])];
            }
        }
    }
}
$control = 'min-w-0 w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm';
$alertClass = 'mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800';
$statusClass = 'inline-flex rounded bg-amber-50 px-2 py-1 text-xs text-amber-800';
$dialogClass = 'm-auto w-[calc(100%-2rem)] max-w-lg rounded-lg border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50';
$lineFields = ['MatHang' => 'Mã hàng', 'TenHang' => 'Tên hàng', 'TenLo' => 'Mã lô',
    'TonHeThong' => 'SL hệ thống', 'ThucTe' => 'SL thực tế', 'ChenhLech' => 'Chênh lệch'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($title) ?> — Quản lý kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/dashboard.css')) ?>">
  <script src="<?= $escape(appUrl('/assets/js/inventory_explanation.js') . '?v=' . filemtime(__DIR__ . '/../../assets/js/inventory_explanation.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
      <h1 class="dash-section-title !mb-0"><?= $escape($title) ?></h1>
      <?php if ($code !== ''): ?>
        <a href="<?= $escape($back) ?>" class="btn-secondary" data-explanation-leave="back"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
      <?php endif; ?>
    </div>
    <?php if ($error): ?><p class="<?= $alertClass ?>" role="alert"><?= $escape($error) ?></p><?php endif; ?>

    <?php if ($code === ''): ?>
      <form method="get" action="<?= $escape($path) ?>" class="table-card grid items-end gap-3 p-4 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_1fr_auto]" aria-label="Bộ lọc biên bản">
        <label class="grid gap-1 text-sm">Mã hoặc tên biên bản
          <input name="q" type="search" value="<?= $escape($search) ?>" class="<?= $control ?>" autocomplete="off">
        </label>
        <label class="grid gap-1 text-sm">Kho
          <select name="warehouse" class="<?= $control ?>" data-explanation-warehouse>
            <option value="">Tất cả kho</option>
            <?php foreach ($warehouses as $item): ?>
              <option value="<?= $escape($item['ma_kho']) ?>" <?= $warehouse === $item['ma_kho'] ? 'selected' : '' ?>><?= $escape($item['ten_kho']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="grid gap-1 text-sm">Từ ngày
          <input name="from" type="date" value="<?= $escape($from) ?>" class="<?= $control ?>">
        </label>
        <label class="grid gap-1 text-sm">Đến ngày
          <input name="to" type="date" value="<?= $escape($to) ?>" class="<?= $control ?>">
        </label>
        <div class="flex flex-wrap gap-2">
          <button class="btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm</button>
          <a href="<?= $escape($path) ?>" class="btn-secondary"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Làm mới</a>
        </div>
      </form>
      <?php if ($dateError): ?><p class="<?= $alertClass ?>" role="alert"><?= $escape($dateError) ?></p><?php endif; ?>
      <section class="table-card" aria-labelledby="explanation-list">
        <header class="table-card-header flex-wrap gap-2">
          <h2 class="table-card-title" id="explanation-list">Danh sách biên bản kiểm kê <span class="text-sm font-normal text-slate-500">(<?= $list['total'] ?>)</span></h2>
          <span class="text-sm text-slate-500">Biên bản có chênh lệch chưa được giải trình</span>
        </header>
        <div class="overflow-x-auto">
          <table class="custom-table w-full min-w-[750px]">
            <thead><tr><th>Mã biên bản</th><th>Tên biên bản</th><th>Tên kho</th><th>Ngày kiểm kê</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($list['rows'] as $row): $detail = $link($list['page'], $row['MaBienBanKiemKe']); ?>
                <tr>
                  <td><a class="text-blue-700 hover:underline" href="<?= $escape($detail) ?>"><?= $escape($row['MaBienBanKiemKe']) ?></a></td>
                  <td><?= $escape($row['TenKeHoachKiemKe']) ?></td>
                  <td><?= $escape($row['TenKho']) ?></td>
                  <td class="whitespace-nowrap"><?= $day($row['NgayLap']) ?></td>
                  <td><span class="<?= $statusClass ?>">Có chênh lệch</span></td>
                  <td><a class="btn-secondary" href="<?= $escape($detail) ?>">Giải trình</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$list['rows']): ?><tr><td colspan="6" class="!py-9 text-center text-slate-500">Không có biên bản phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4 text-sm text-slate-600">
          <span><?= $list['rows'] ? ($list['page'] - 1) * 5 + 1 : 0 ?>–<?= ($list['page'] - 1) * 5 + count($list['rows']) ?> / <?= $list['total'] ?> biên bản</span>
          <nav class="flex items-center gap-2" aria-label="Phân trang biên bản">
            <?php if ($list['page'] > 1): ?><a class="btn-secondary" href="<?= $escape($link($list['page'] - 1)) ?>">‹ Trước</a>
            <?php else: ?><button class="btn-secondary opacity-50" disabled>‹ Trước</button><?php endif; ?>
            <span><?= $list['page'] ?> / <?= $list['last'] ?></span>
            <?php if ($list['page'] < $list['last']): ?><a class="btn-secondary" href="<?= $escape($link($list['page'] + 1)) ?>">Sau ›</a>
            <?php else: ?><button class="btn-secondary opacity-50" disabled>Sau ›</button><?php endif; ?>
          </nav>
        </footer>
      </section>
      <?php if ($success !== ''): ?>
        <dialog id="explanation-success" class="<?= $dialogClass ?>" aria-labelledby="explanation-success-title">
          <header class="table-card-header"><h2 class="table-card-title" id="explanation-success-title">Thông báo</h2></header>
          <div class="space-y-2 p-4 text-sm">
            <p role="status" class="text-green-800">Gửi kết quả giải trình đi phê duyệt thành công!</p>
            <p>Biên bản <?= $escape($success) ?> đã chuyển sang trạng thái Chờ phê duyệt. Số lượng tồn kho được giữ nguyên.</p>
          </div>
          <form method="dialog" class="flex justify-end border-t border-slate-200 p-4"><button class="btn-primary">Đóng</button></form>
        </dialog>
        <noscript><p class="mt-4 text-sm text-green-800">Đã gửi giải trình biên bản <?= $escape($success) ?> đi phê duyệt.</p></noscript>
      <?php endif; ?>
    <?php elseif ($report && $report['TrangThai'] === 'Có chênh lệch'): ?>
      <section class="table-card" aria-labelledby="explanation-report">
        <header class="table-card-header"><h2 class="table-card-title" id="explanation-report">Thông tin biên bản kiểm kê</h2></header>
        <dl class="grid gap-4 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
          <?php foreach (['Mã biên bản' => $report['MaBienBanKiemKe'], 'Tên biên bản' => $report['TenKeHoachKiemKe'],
            'Tên kho' => $report['TenKho'], 'Ngày kiểm kê' => $day($report['NgayLap'])] as $label => $value): ?>
            <div><dt class="mb-1 text-slate-500"><?= $label ?></dt><dd><?= $escape($value) ?></dd></div>
          <?php endforeach; ?>
          <div class="flex items-center gap-2 border-t border-slate-200 pt-3 sm:col-span-full">
            <dt class="text-slate-500">Trạng thái</dt><dd><span class="<?= $statusClass ?>">Có chênh lệch</span></dd>
          </div>
        </dl>
      </section>
      <p class="<?= $alertClass ?>" id="explanation-alert" role="alert" hidden></p>
      <section class="table-card" aria-labelledby="explanation-lines">
        <header class="table-card-header flex-wrap gap-2">
          <h2 id="explanation-lines" class="table-card-title">Danh sách hàng hóa chênh lệch <span class="text-sm font-normal text-slate-500">(<?= count($lines) ?>)</span></h2>
          <div class="flex items-center gap-2 text-sm text-slate-600">
            <span id="explanation-progress-text" role="status">Đã giải trình <?= count($validDrafts) ?>/<?= count($lines) ?> dòng</span>
            <progress class="w-24 accent-blue-700" id="explanation-progress" max="<?= max(1, count($lines)) ?>" value="<?= count($validDrafts) ?>" aria-label="Tiến độ giải trình"></progress>
          </div>
        </header>
        <div class="overflow-x-auto">
          <table class="custom-table w-full min-w-[980px]">
            <thead><tr><?php foreach ($lineFields as $label): ?><th><?= $label ?></th><?php endforeach; ?><th>Nguyên nhân</th><th>Nội dung giải trình</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($lines as $row):
                $draft = $validDrafts[$row['id']] ?? null;
                $positive = $row['ChenhLech'] > 0;
                $options = $reasons[$positive ? 'positive' : 'negative'];
              ?>
                <tr data-explanation-row="<?= $escape($row['id']) ?>">
                  <td><?= $escape($row['MatHang']) ?></td><td><?= $escape($row['TenHang']) ?></td><td><?= $escape($row['TenLo']) ?></td>
                  <td class="!text-right tabular-nums"><?= $quantity($row['TonHeThong']) ?></td>
                  <td class="!text-right tabular-nums"><?= $quantity($row['ThucTe']) ?></td>
                  <td class="!text-right tabular-nums <?= $positive ? 'text-green-800' : 'text-red-700' ?>"><?= $positive ? '+' : '' ?><?= $quantity($row['ChenhLech']) ?></td>
                  <td class="max-w-[14rem] [overflow-wrap:anywhere]" data-explanation-reason><?= $draft ? $escape($options[$draft['reason']]) : 'Chưa giải trình' ?></td>
                  <td class="max-w-[16rem] whitespace-pre-wrap [overflow-wrap:anywhere]" data-explanation-note><?= $draft ? $escape($draft['note']) : '—' ?></td>
                  <td><button type="button" class="btn-secondary" data-edit-line><?= $draft ? 'Cập nhật' : 'Giải trình' ?></button></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$lines): ?><tr><td colspan="9" class="!py-8 text-center text-slate-500">Không có hàng hóa chênh lệch.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <footer class="flex flex-wrap justify-between gap-2 border-t border-slate-200 p-4 text-sm text-slate-600">
          <span><?= count($lines) ?> dòng chênh lệch</span><span>Chênh lệch = SL thực tế − SL hệ thống</span>
        </footer>
      </section>
      <form id="explanation-submit" method="post" action="<?= $escape($link($page, $code)) ?>" class="flex flex-wrap items-center justify-end gap-2 text-sm">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <input type="hidden" name="drafts">
        <p class="mr-auto text-slate-500">Giải trình tất cả các dòng chênh lệch trước khi gửi phê duyệt.</p>
        <a class="btn-secondary" href="<?= $escape($back) ?>" data-explanation-leave>Hủy bỏ</a>
        <button type="submit" class="btn-primary" <?= $lines ? '' : 'disabled' ?>>Gửi phê duyệt</button>
      </form>

      <dialog id="explanation-editor" class="<?= $dialogClass ?> sm:max-w-2xl" aria-labelledby="explanation-editor-title">
        <header class="table-card-header">
          <h2 class="table-card-title" id="explanation-editor-title">Giải trình chênh lệch hàng hóa</h2>
          <button type="button" class="btn-secondary" aria-label="Đóng" data-editor-close><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </header>
        <form id="explanation-line-form">
          <div class="space-y-4 p-4">
            <dl class="grid gap-3 rounded border border-slate-200 bg-slate-50 p-3 text-sm sm:grid-cols-3">
              <?php foreach ($lineFields as $key => $label): ?>
                <div><dt class="mb-1 text-slate-500"><?= $label ?></dt><dd data-line-info="<?= $key ?>"></dd></div>
              <?php endforeach; ?>
            </dl>
            <label class="grid gap-1 text-sm">Nguyên nhân
              <select id="explanation-reason" class="<?= $control ?>" required></select>
            </label>
            <label class="grid gap-1 text-sm">Nội dung giải trình
              <textarea id="explanation-note" class="<?= $control ?>" rows="4" maxlength="2000" required></textarea>
            </label>
          </div>
          <footer class="flex justify-end gap-2 border-t border-slate-200 p-4">
            <button type="button" class="btn-secondary" data-editor-close>Hủy bỏ</button>
            <button type="submit" class="btn-primary">Xác nhận</button>
          </footer>
        </form>
      </dialog>

      <dialog id="explanation-cancel" class="<?= $dialogClass ?>" aria-labelledby="explanation-cancel-title">
        <header class="table-card-header"><h2 class="table-card-title" id="explanation-cancel-title">Xác nhận hủy bỏ</h2></header>
        <p class="p-4 text-sm">Bạn có chắc chắn muốn hủy thao tác giải trình? Nội dung chưa gửi phê duyệt sẽ bị bỏ.</p>
        <form method="dialog" class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">
          <button class="btn-secondary">Tiếp tục giải trình</button>
          <a class="btn-primary !bg-red-700" href="<?= $escape($back) ?>">Xác nhận hủy</a>
        </form>
      </dialog>
      <script type="application/json" id="explanation-data"><?= json_encode([
          'lines' => array_map(static fn($row) => array_intersect_key($row, $lineFields + ['id' => true]), $lines),
          'reasons' => $reasons, 'drafts' => (object)$validDrafts,
      ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
