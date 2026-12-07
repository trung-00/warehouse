<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/inventory_create.php';
require_once __DIR__ . '/../../includes/request_date_range.php';
requireStocktaking();

$user = getCurrentUser();
$db = getDB();
$activePage = 'inventory-create';
$title = 'Lập biên bản kiểm kê';
$path = appUrl('/pages/inventory/create.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$number = static fn ($value) => number_format((int)$value, 0, ',', '.');
$plannedDate = static fn ($value) => $value
    ? date(str_ends_with($value, ' 00:00:00') ? 'd/m/Y' : 'd/m/Y H:i', strtotime($value))
    : 'Chưa lên lịch';
$search = mb_substr($text($_GET['q'] ?? null), 0, 120);
[$from, $to, $dateError] = requestDateRange($_GET);
$kind = $text($_GET['loai_kho'] ?? null);
$types = ['thanh_pham' => 'Kho thành phẩm', 'nguyen_lieu' => 'Kho nguyên liệu', 'loi' => 'Kho thành phẩm lỗi'];
$kind = isset($types[$kind]) ? $kind : '';
$requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$filters = array_filter(['q' => $search, 'loai_kho' => $kind, 'from' => $from, 'to' => $to], static fn ($value) => $value !== '');
$url = static fn (array $params) => $path . ($params ? '?' . http_build_query($params) : '');
$pageUrl = static fn ($page) => $url($filters + ($page > 1 ? ['page' => $page] : []));
$listUrl = $pageUrl($requestedPage);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$code = mb_substr($text(($isPost ? $_POST : $_GET)['plan_id'] ?? null), 0, 30);
$formUrl = $url(['plan_id' => $code] + $filters + ($requestedPage > 1 ? ['page' => $requestedPage] : []));
$csrf = $_SESSION['inventory_create_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['inventory_create_notice'] ?? '';
unset($_SESSION['inventory_create_notice']);

$error = '';
$plan = $snapshot = null;
$items = $quantities = $invalidLots = [];
$note = '';
$showForm = false;

if ($isPost) {
    $quantities = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];
    $note = $text($_POST['ghi_chu'] ?? null);
    try {
        if (!hash_equals($csrf, $text($_POST['csrf_token'] ?? null))) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng mở lại kế hoạch.');
        }
        if ($text($_POST['action'] ?? null) !== 'submit_audit') {
            throw new DomainException('Thao tác lập biên bản không hợp lệ.');
        }
        $snapshot = $_SESSION['inventory_count_snapshots'][$code] ?? null;
        if (!$snapshot || $snapshot['user'] !== $user['id']
            || !hash_equals($snapshot['token'], $text($_POST['snapshot_token'] ?? null))) {
            throw new DomainException('Vui lòng mở lại kế hoạch để chốt số tồn trước khi lập biên bản.');
        }
        if (mb_strlen($note) > 2000) throw new DomainException('Ghi chú phải có tối đa 2.000 ký tự.');
        foreach ($snapshot['lots'] as $lot => $stock) {
            if (inventoryActualQuantity($quantities[$lot] ?? null) === null) $invalidLots[] = $lot;
        }
        if ($invalidLots) throw new DomainException('Vui lòng nhập số nguyên không âm hợp lệ cho các lô được đánh dấu.');

        $report = createInventoryReport($db, $user, $code, $snapshot, $quantities, $note);
        unset($_SESSION['inventory_count_snapshots'][$code]);
        $next = $report['has_discrepancy']
            ? 'Đã gửi quản lý kho giải trình chênh lệch.'
            : 'Số lượng khớp tồn. Biên bản đang chờ Ban giám đốc phê duyệt.';
        $_SESSION['inventory_create_notice'] = "Đã lập biên bản kiểm kê {$report['code']}. {$next}";
        header('Location: ' . $listUrl, true, 303);
        exit;
    } catch (DomainException $exception) {
        if (http_response_code() < 400) http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = 'Không thể lưu biên bản kiểm kê. Vui lòng thử lại.';
    }
}

if ($code !== '') {
    $plan = inventoryPlan($db, $code);
    if (!$plan) {
        if (http_response_code() < 400) http_response_code(404);
        $error = $error ?: 'Không tìm thấy kế hoạch kiểm kê.';
    } elseif ($plan['TrangThai'] !== 'Chờ thực hiện') {
        $error = $error ?: 'Kế hoạch đã được lập biên bản.';
    } else {
        $items = inventoryPlanItems($db, $plan);
        try {
            $currentLots = inventorySnapshotLots($items);
            if (!$isPost) {
                $snapshot = [
                    'token' => bin2hex(random_bytes(32)),
                    'user' => $user['id'],
                    'warehouse' => $plan['MaKho'],
                    'taken_at' => date('Y-m-d H:i:s'),
                    'lots' => $currentLots,
                ];
                $_SESSION['inventory_count_snapshots'][$code] = $snapshot;
            }
            $showForm = $snapshot && $snapshot['user'] === $user['id']
                && $snapshot['warehouse'] === $plan['MaKho'] && $snapshot['lots'] === $currentLots;
        } catch (DomainException $exception) {
            $error = $error ?: $exception->getMessage();
        }
    }
}

$stats = array_fill_keys(array_keys($types), 0);
$plans = [];
$visibleCount = 0;
$page = $lastPage = 1;
$pageSize = 10;
$offset = 0;
if ($code === '') {
    $summary = $db->query("
        SELECT w.loai_kho, COUNT(*)
        FROM ke_hoach_kiem_ke k JOIN danh_muc_kho w ON w.ma_kho = k.MaKho
        WHERE k.TrangThai = 'Chờ thực hiện' GROUP BY w.loai_kho
    ");
    $stats = $summary->fetchAll(PDO::FETCH_KEY_PAIR) + $stats;
}
if ($code === '' && $dateError === '') {
    $where = " WHERE k.TrangThai = 'Chờ thực hiện'";
    $args = [];
    if ($kind !== '') {
        $where .= ' AND w.loai_kho = ?';
        $args[] = $kind;
    }
    if ($search !== '') {
        $where .= " AND (k.MaKeHoachKiemKe LIKE ? ESCAPE '!' OR k.TenKeHoachKiemKe LIKE ? ESCAPE '!')";
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        array_push($args, $pattern, $pattern);
    }
    if ($from !== '') {
        $where .= ' AND k.NgayTao >= ?';
        $args[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $where .= ' AND k.NgayTao <= ?';
        $args[] = $to . ' 23:59:59';
    }
    $source = ' FROM ke_hoach_kiem_ke k JOIN danh_muc_kho w ON w.ma_kho = k.MaKho';
    $count = $db->prepare('SELECT COUNT(*)' . $source . $where);
    $count->execute($args);
    $visibleCount = (int)$count->fetchColumn();
    $lastPage = max(1, (int)ceil($visibleCount / $pageSize));
    $page = min($requestedPage, $lastPage);
    $offset = ($page - 1) * $pageSize;
    $list = $db->prepare("
        SELECT k.MaKeHoachKiemKe, k.TenKeHoachKiemKe, k.NgayTao, k.NgayDuKien, w.ten_kho AS TenKho,
               (SELECT COUNT(DISTINCT d.MaHangHoa) FROM chi_tiet_ke_hoach_kiem_ke d
                WHERE d.MaKeHoachKiemKe = k.MaKeHoachKiemKe) AS SoMatHang
        {$source} {$where}
        ORDER BY k.NgayDuKien IS NULL, k.NgayDuKien, k.MaKeHoachKiemKe
        LIMIT {$pageSize} OFFSET {$offset}
    ");
    $list->execute($args);
    $plans = $list->fetchAll();
}
$summaryCards = ['Kế hoạch chờ kiểm kê' => array_sum($stats)];
foreach ($types as $group => $label) {
    $summaryCards[$label] = $stats[$group];
}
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
  <?php if ($showForm): ?><script src="<?= $escape(appUrl('/assets/js/inventory_create.js')) ?>" defer></script><?php endif; ?>
  <?php if ($code === ''): ?><script src="<?= $escape(appUrl('/assets/js/live_plan_filter.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($code === '' ? [['label' => $title]] : [['label' => $title, 'url' => $listUrl], ['label' => $code]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($notice !== ''): ?><p class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-sm text-green-800" role="status"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $escape($error) ?></p><?php endif; ?>

    <?php if ($code === ''): ?>
      <section class="table-card" aria-labelledby="inventory-pending">
        <header class="table-card-header"><h2 class="table-card-title" id="inventory-pending">Danh sách kế hoạch chờ kiểm kê</h2></header>
        <dl class="grid gap-2.5 p-4 sm:grid-cols-2 xl:grid-cols-4">
          <?php foreach ($summaryCards as $label => $value): ?>
            <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2.5">
              <dt class="text-xs text-slate-600"><?= $escape($label) ?></dt>
              <dd class="mt-0.5 text-xl font-medium text-[#1565C0]"><?= $number($value) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
        <form method="get" action="<?= $escape($path) ?>" data-live-plan-filter data-result-id="inventory-plan-results" data-message-id="inventory-filter-message" class="flex flex-wrap items-end gap-3 px-4 pb-4">
          <label class="grid w-full gap-1 text-xs text-slate-600 sm:w-72">
            Tìm theo mã hoặc tên kế hoạch
            <input type="search" name="q" maxlength="120" value="<?= $escape($search) ?>" class="rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800">
          </label>
          <label class="grid w-full gap-1 text-xs text-slate-600 sm:w-48">
            Loại kho
            <select name="loai_kho" class="rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800">
              <option value="">Tất cả kho</option>
              <?php foreach ($types as $key => $typeName): ?><option value="<?= $key ?>" <?= $key === $kind ? 'selected' : '' ?>><?= $escape($typeName) ?></option><?php endforeach; ?>
            </select>
          </label>
          <noscript><button type="submit" class="btn-secondary">Tìm kiếm</button></noscript>
          <?php foreach (['from' => ['Từ ngày yêu cầu', $from], 'to' => ['Đến ngày yêu cầu', $to]] as $key => [$label, $value]): ?>
            <label class="grid gap-1 text-xs text-slate-600"><?= $escape($label) ?>
              <input type="date" name="<?= $key ?>" value="<?= $escape($value) ?>" class="rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800">
            </label>
          <?php endforeach; ?>
        </form>
        <p id="inventory-filter-message" class="px-4 pb-3 text-xs text-red-700" role="status" hidden></p>
        <div id="inventory-plan-results">
        <?php if ($dateError !== ''): ?>
          <p class="px-4 pb-3 text-sm text-red-700" role="alert"><?= $escape($dateError) ?></p>
        <?php else: ?>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[810px]">
            <thead><tr>
              <th scope="col">Mã kế hoạch</th><th scope="col">Tên kế hoạch</th><th scope="col">Kho</th>
              <th scope="col">Ngày yêu cầu</th><th scope="col">Thời gian dự kiến</th><th scope="col" class="text-right">Số mặt hàng</th><th scope="col" class="text-right">Thao tác</th>
            </tr></thead>
            <tbody>
              <?php foreach ($plans as $entry): ?>
                <tr>
                  <td class="whitespace-nowrap"><?= $escape($entry['MaKeHoachKiemKe']) ?></td><td><?= $escape($entry['TenKeHoachKiemKe']) ?></td><td><?= $escape($entry['TenKho']) ?></td>
                  <td><?= $entry['NgayTao'] ? date('d/m/Y', strtotime($entry['NgayTao'])) : '—' ?></td>
                  <td><?= $escape($plannedDate($entry['NgayDuKien'])) ?></td><td class="text-right"><?= $number($entry['SoMatHang']) ?></td>
                  <td class="text-right"><a class="btn-primary" href="<?= $escape($url(['plan_id' => $entry['MaKeHoachKiemKe']] + $filters + ($page > 1 ? ['page' => $page] : []))) ?>" aria-label="<?= $escape('Chọn kế hoạch ' . $entry['MaKeHoachKiemKe']) ?>">Chọn</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$plans): ?><tr><td colspan="7" class="!p-6 !text-center text-slate-500">Không có kế hoạch phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($plans): ?>
          <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
            <span role="status">Hiển thị <?= $number($offset + 1) ?>–<?= $number($offset + count($plans)) ?> trên <?= $number($visibleCount) ?> kế hoạch</span>
            <?php if ($lastPage > 1): ?>
              <nav aria-label="Phân trang kế hoạch" class="flex items-center gap-2">
                <?php if ($page > 1): ?><a class="btn-secondary" href="<?= $escape($pageUrl($page - 1)) ?>">‹ Trước</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">‹ Trước</span><?php endif; ?>
                <span><?= $page ?> / <?= $lastPage ?></span>
                <?php if ($page < $lastPage): ?><a class="btn-secondary" href="<?= $escape($pageUrl($page + 1)) ?>">Sau ›</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">Sau ›</span><?php endif; ?>
              </nav>
            <?php endif; ?>
          </footer>
        <?php endif; ?>
        <?php endif; ?>
        </div>
      </section>
    <?php else: ?>
      <div class="mb-4 flex flex-wrap gap-2">
        <a class="btn-secondary" href="<?= $escape($listUrl) ?>" data-inventory-leave><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
        <?php if ($plan && $plan['TrangThai'] === 'Chờ thực hiện' && !$showForm): ?>
          <a class="btn-primary" href="<?= $escape($formUrl) ?>">Chốt lại số tồn</a>
        <?php endif; ?>
      </div>
      <?php if ($plan): ?>
        <section class="table-card" aria-labelledby="inventory-plan-info">
          <header class="table-card-header"><h2 class="table-card-title" id="inventory-plan-info">Thông tin kế hoạch kiểm kê</h2></header>
          <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ([
                'Mã kế hoạch' => $plan['MaKeHoachKiemKe'], 'Tên kế hoạch' => $plan['TenKeHoachKiemKe'], 'Kho kiểm kê' => $plan['TenKho'],
                'Phạm vi kiểm kê' => $plan['PhamViKiemKe'], 'Thời gian dự kiến' => $plannedDate($plan['NgayDuKien']),
                'Ngày kiểm kê' => $snapshot ? date('d/m/Y', strtotime($snapshot['taken_at'])) : '—',
            ] as $label => $value): ?>
              <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2.5">
                <dt class="mb-1 text-xs text-slate-600"><?= $escape($label) ?></dt><dd class="break-words"><?= $escape($value) ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        </section>
      <?php endif; ?>
      <?php if ($showForm): ?>
        <section class="table-card" aria-labelledby="inventory-check-items">
          <header class="table-card-header"><h2 class="table-card-title" id="inventory-check-items">Danh sách hàng hóa cần kiểm kê</h2></header>
          <p class="px-4 py-3 text-xs text-slate-600">Tồn hệ thống được chốt lúc <time datetime="<?= $escape(str_replace(' ', 'T', $snapshot['taken_at'])) ?>"><?= $escape(date('d/m/Y H:i', strtotime($snapshot['taken_at']))) ?></time>.</p>
          <form method="post" action="<?= $escape($formUrl) ?>" id="inventory-create-form">
            <input type="hidden" name="action" value="submit_audit">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrf) ?>">
            <input type="hidden" name="plan_id" value="<?= $escape($code) ?>">
            <input type="hidden" name="snapshot_token" value="<?= $escape($snapshot['token']) ?>">
            <div class="overflow-x-auto">
              <table class="custom-table min-w-[790px]">
                <thead><tr>
                  <th scope="col">STT</th><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th>
                  <th scope="col">Mã lô</th><th scope="col">ĐVT</th><th scope="col" class="text-right">Tồn hệ thống</th>
                  <th scope="col" class="text-right">Số lượng thực tế</th><th scope="col" class="text-right">Chênh lệch</th>
                </tr></thead>
                <tbody>
                  <?php $entered = $matched = $changed = 0; foreach ($items as $index => $item):
                      $lot = $item['MaLo'];
                      $system = (int)$item['TonHeThong'];
                      $value = $text($quantities[$lot] ?? null);
                      $valid = inventoryActualQuantity($value);
                      $difference = $valid === null ? null : $valid - $system;
                      $entered += (int)($difference !== null);
                      $matched += (int)($difference === 0);
                      $changed += (int)($difference !== null && $difference !== 0);
                  ?>
                    <tr data-inventory-item data-system-stock="<?= $system ?>">
                      <td><?= $index + 1 ?></td><td><?= $escape($item['MaHangHoa']) ?></td><td><?= $escape($item['TenHangHoa']) ?></td>
                      <td class="whitespace-nowrap"><?= $escape($lot) ?></td><td><?= $escape($item['DonViTinh']) ?></td><td class="text-right tabular-nums"><?= $number($system) ?></td>
                      <td class="text-right">
                        <input type="number" name="qty[<?= $escape($lot) ?>]" value="<?= $escape($value) ?>" min="0" max="<?= INVENTORY_MAX_QUANTITY ?>" step="1" required inputmode="numeric" data-inventory-quantity
                               class="w-28 rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums aria-[invalid=true]:border-red-600"
                               aria-label="<?= $escape('Số lượng thực tế của lô ' . $lot) ?>" aria-describedby="inventory-quantity-hint" <?= in_array($lot, $invalidLots, true) ? 'aria-invalid="true"' : '' ?>>
                      </td>
                      <td class="text-right tabular-nums <?= $difference > 0 ? 'text-green-700' : ($difference < 0 ? 'text-red-700' : 'text-slate-500') ?>" data-inventory-difference><?= $difference === null ? '—' : (($difference > 0 ? '+' : '') . $number($difference)) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <p class="px-4 py-3 text-xs text-slate-600" id="inventory-quantity-hint">Nhập số nguyên không âm cho tất cả các lô.</p>
            <dl class="grid gap-2.5 px-4 pb-4 sm:grid-cols-3" aria-live="polite">
              <?php foreach (['filled' => ['Đã nhập', $entered . '/' . count($items)], 'matched' => ['Khớp tồn', $matched], 'changed' => ['Có chênh lệch', $changed]] as $key => [$label, $value]): ?>
                <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2">
                  <dt class="text-xs text-slate-600"><?= $escape($label) ?></dt><dd class="mt-0.5 text-lg font-medium text-[#1565C0]" data-inventory-summary="<?= $key ?>"><?= $escape($value) ?></dd>
                </div>
              <?php endforeach; ?>
            </dl>
            <label class="grid gap-1 px-4 pb-4 text-xs text-slate-600">
              Ghi chú
              <textarea name="ghi_chu" maxlength="2000" rows="2" class="rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800"><?= $escape($note) ?></textarea>
            </label>
            <p class="px-4 pb-3 text-sm text-red-700" role="alert" id="inventory-validation" hidden></p>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-4 py-3">
              <a class="btn-secondary" href="<?= $escape($listUrl) ?>" data-inventory-leave>Hủy</a>
              <button type="submit" class="btn-primary"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Lập biên bản kiểm kê</button>
            </footer>
          </form>
        </section>
        <dialog id="inventory-confirm" aria-labelledby="inventory-confirm-title" class="fixed inset-0 m-auto max-h-[90vh] w-[92vw] max-w-lg overflow-y-auto rounded-md border border-slate-300 bg-white p-0 shadow-lg backdrop:bg-slate-900/50">
          <header class="table-card-header bg-[#1565C0]"><h2 class="table-card-title !text-white" id="inventory-confirm-title">Xác nhận lập biên bản kiểm kê</h2></header>
          <div class="grid gap-3 p-4 text-sm">
            <p>Kế hoạch <?= $escape($code) ?></p>
            <dl class="grid grid-cols-2 gap-2.5">
              <div class="rounded border border-slate-200 bg-slate-50 p-2"><dt class="text-xs text-slate-600">Kho kiểm kê</dt><dd><?= $escape($plan['TenKho']) ?></dd></div>
              <div class="rounded border border-slate-200 bg-slate-50 p-2"><dt class="text-xs text-slate-600">Số lô</dt><dd><?= count($items) ?></dd></div>
              <div class="rounded border border-slate-200 bg-slate-50 p-2"><dt class="text-xs text-slate-600">Khớp tồn</dt><dd id="inventory-confirm-matched"></dd></div>
              <div class="rounded border border-slate-200 bg-slate-50 p-2"><dt class="text-xs text-slate-600">Có chênh lệch</dt><dd id="inventory-confirm-changed"></dd></div>
            </dl>
          </div>
          <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">
            <button type="button" class="btn-secondary" id="inventory-confirm-back" autofocus>Quay lại</button>
            <button type="button" class="btn-primary" id="inventory-confirm-save">Xác nhận lập biên bản</button>
          </footer>
        </dialog>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
