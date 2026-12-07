<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/raw_outbound.php';
requireLogin();
if (!isProduction()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$db = getDB();
$activePage = 'raw-outbound';
$title = 'Lập yêu cầu xuất kho nguyên liệu';
$path = appUrl('/pages/production/outbound_requests.php');
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$number = static fn ($value) => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$search = mb_substr($text($_GET['q'] ?? null), 0, 120);
$history = ($_GET['view'] ?? null) === 'history';
$requestCode = $history ? mb_substr($text($_GET['request'] ?? null), 0, 30) : '';
$status = $history ? $text($_GET['status'] ?? null) : '';
if (!in_array($status, RAW_OUTBOUND_STATUSES, true)) $status = '';
$from = $text($_GET['from'] ?? null);
$to = $text($_GET['to'] ?? null);
$validDate = static function (string $value): bool {
    return $value === '' || (preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
        && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]));
};
$filterError = '';
if (!$validDate($from) || !$validDate($to)) {
    $filterError = 'Vui lòng chọn ngày hợp lệ.';
} elseif ($from !== '' && $to !== '' && $from > $to) {
    $filterError = 'Đến ngày lập phải bằng hoặc sau Từ ngày lập.';
}
$page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$planId = filter_var(($isPost ? $_POST : $_GET)['plan_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$viewParams = $history ? ['view' => 'history'] : [];
$filters = $viewParams + array_filter(['q' => $search, 'from' => $from, 'to' => $to, 'status' => $status], static fn ($v) => $v !== '');
$url = static fn (array $params = []) => $path . ($params ? '?' . http_build_query($params) : '');
$pageUrl = static fn (int $target, array $more = []) => $url($filters + ($target > 1 ? ['page' => $target] : []) + $more);
$listUrl = $pageUrl($page);
$resetUrl = $url($viewParams);
$csrf = $_SESSION['raw_outbound_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['raw_outbound_notice'] ?? '';
unset($_SESSION['raw_outbound_notice']);
$plan = $request = null;
$items = $lines = $plans = $requests = [];
$summary = ['total' => 0, 'matches' => 0, 'page' => 1, 'last' => 1, 'offset' => 0];
$error = '';

try {
    if ($isPost) {
        try {
            if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
                http_response_code(403);
                throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
            }
            $code = saveRawOutbound($db, $user['id'], $planId);
            $_SESSION['raw_outbound_notice'] = "Đã lập yêu cầu xuất kho {$code} và gửi Bộ phận quản lý kho.";
            header('Location: ' . $listUrl, true, 303);
            exit;
        } catch (DomainException $exception) {
            if (http_response_code() < 400) http_response_code(422);
            $error = $exception->getMessage();
        }
    }
    if ($history && $requestCode !== '') {
        $request = rawOutboundRequestDetail($db, $user['id'], $requestCode);
        if (!$request) {
            http_response_code(404);
            $error = 'Không tìm thấy yêu cầu xuất kho nguyên liệu.';
        }
    } elseif ($history && $filterError === '') {
        $summary = rawOutboundHistory($db, $user['id'], $search, $status, $from, $to, $page, 10);
        $requests = $summary['requests'];
    } elseif ($planId) {
        $plan = rawOutboundPlan($db, $planId);
        if (!$plan) {
            if (!$isPost) http_response_code(404);
            throw new DomainException('Kế hoạch không còn trong danh sách cần lập yêu cầu.');
        }
        $items = json_decode($plan['plan_items'], true, 512, JSON_THROW_ON_ERROR);
        $lines = rawOutboundLines($db, $items);
    } elseif ($filterError === '') {
        $summary = rawOutboundPlanRows($db, $search, $page, 10, $from, $to);
        $plans = $summary['plans'];
    }
} catch (DomainException $errorInfo) {
    if (http_response_code() < 400) http_response_code(422);
    $error = $error ?: $errorInfo->getMessage();
} catch (Throwable $errorInfo) {
    error_log($errorInfo->getMessage());
    http_response_code(500);
    $error = 'Không thể tải hoặc lưu yêu cầu xuất kho. Vui lòng thử lại.';
}
$showList = !$planId && !$isPost && $requestCode === '';
$dateFields = static function () use ($e, $from, $to): void {
    foreach (['Từ ngày lập' => ['from', $from], 'Đến ngày lập' => ['to', $to]] as $label => [$name, $value]) {
        echo '<label class="grid gap-1 text-xs text-slate-600">' . $label
            . '<input type="date" name="' . $name . '" value="' . $e($value)
            . '" class="rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800"></label>';
    }
};
$badgeClass = static fn ($status) => match ($status) {
    'Chờ duyệt' => 'bg-amber-50 text-amber-800',
    'Từ chối' => 'bg-red-50 text-red-800',
    default => 'bg-green-50 text-green-800',
};
$visiblePages = array_unique(array_merge([1], range(max(1, $summary['page'] - 2), min($summary['last'], $summary['page'] + 2)), [$summary['last']]));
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
  <?php if ($showList): ?><script src="<?= $e(appUrl('/assets/js/live_plan_filter.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($planId ? [['label' => $title, 'url' => $listUrl], ['label' => productionCode($planId)]] : [['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <header class="mb-4 flex flex-wrap items-center justify-between gap-2">
      <h1 class="dash-section-title !mb-0"><?= $e($title) ?></h1>
      <?php if (!$showList || $history): ?>
        <a class="btn-secondary" href="<?= $e($history && $showList ? $path : $listUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
      <?php else: ?>
        <a class="btn-secondary" href="<?= $e($url(['view' => 'history'])) ?>">Yêu cầu đã lập</a>
      <?php endif; ?>
    </header>
    <?php if ($notice !== ''): ?><p class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-sm text-green-800" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($history && $showList): ?>
      <section class="table-card" aria-labelledby="raw-outbound-history">
        <header class="table-card-header"><h2 class="table-card-title" id="raw-outbound-history">Danh sách yêu cầu xuất kho nguyên liệu đã lập</h2></header>
        <form method="get" action="<?= $e($path) ?>" data-live-plan-filter data-result-id="raw-outbound-results" data-message-id="raw-outbound-filter-message" class="flex flex-wrap items-end gap-3 px-4 py-3">
          <input type="hidden" name="view" value="history">
          <label class="grid w-full gap-1 text-xs text-slate-600 sm:max-w-xs">Tìm theo mã yêu cầu hoặc mã kế hoạch
            <input type="search" name="q" maxlength="120" value="<?= $e($search) ?>" class="rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800">
          </label>
          <label class="grid gap-1 text-xs text-slate-600">Trạng thái
            <select name="status" class="rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800">
              <option value="">Tất cả</option>
              <?php foreach (RAW_OUTBOUND_STATUSES as $label): ?>
                <option value="<?= $e($label) ?>" <?= $status === $label ? 'selected' : '' ?>><?= $e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php $dateFields(); ?>
          <a class="btn-secondary" href="<?= $e($resetUrl) ?>">Đặt lại</a>
          <noscript><button type="submit" class="btn-secondary">Áp dụng</button></noscript>
        </form>
        <p id="raw-outbound-filter-message" class="px-4 pb-3 text-xs text-red-700" role="status" hidden></p>
        <div id="raw-outbound-results">
          <?php if ($filterError !== ''): ?><p class="px-4 pb-3 text-sm text-red-700" role="alert"><?= $e($filterError) ?></p><?php endif; ?>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[580px]">
              <thead><tr><th scope="col">Mã yêu cầu</th><th scope="col">Mã kế hoạch</th><th scope="col">Ngày yêu cầu</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
              <tbody>
                <?php foreach ($requests as $entry): ?>
                  <?php $detailUrl = $pageUrl($summary['page'], ['request' => $entry['code']]); ?>
                  <tr>
                    <td><a class="text-blue-700 underline underline-offset-2" href="<?= $e($detailUrl) ?>"><?= $e($entry['code']) ?></a></td>
                    <td><?= $e(productionCode($entry['plan_id'])) ?></td><td><?= date('d/m/Y', strtotime($entry['created_at'])) ?></td>
                    <td><span class="inline-block whitespace-nowrap rounded px-2 py-1 text-xs <?= $badgeClass($entry['status']) ?>"><?= $e($entry['status']) ?></span></td>
                    <td><a class="btn-secondary" href="<?= $e($detailUrl) ?>">Xem</a></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$requests && $filterError === ''): ?><tr><td colspan="5" class="!p-6 !text-center text-slate-500">Không tìm thấy yêu cầu xuất kho nguyên liệu phù hợp.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <?php if ($requests): ?>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
              <span>Tổng số <?= $summary['matches'] ?> yêu cầu</span>
              <?php if ($summary['last'] > 1): ?><nav aria-label="Phân trang yêu cầu" class="flex items-center gap-2">
                <?php if ($summary['page'] > 1): ?><a class="btn-secondary" href="<?= $e($pageUrl($summary['page'] - 1)) ?>" aria-label="Trang trước">‹</a><?php endif; ?>
                <span><?= $summary['page'] ?> / <?= $summary['last'] ?></span>
                <?php if ($summary['page'] < $summary['last']): ?><a class="btn-secondary" href="<?= $e($pageUrl($summary['page'] + 1)) ?>" aria-label="Trang sau">›</a><?php endif; ?>
              </nav><?php endif; ?>
            </footer>
          <?php endif; ?>
        </div>
      </section>
    <?php elseif ($request): ?>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Chi tiết yêu cầu <?= $e($request['code']) ?></h2>
          <span class="rounded px-2 py-1 text-xs <?= $badgeClass($request['status']) ?>"><?= $e($request['status']) ?></span>
        </header>
        <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-2 lg:grid-cols-4">
          <?php foreach (['Mã kế hoạch' => productionCode($request['plan_id']), 'Ngày yêu cầu' => date('d/m/Y', strtotime($request['requested_on'])),
                          'Bộ phận gửi' => $request['sender'], 'Kho xuất' => $request['warehouse'] ?? '—',
                          'Người duyệt' => $request['reviewer'] ?? '—', 'Lý do từ chối' => $request['rejection'] ?? '—'] as $label => $value): ?>
            <div><dt class="text-xs text-slate-600"><?= $e($label) ?></dt><dd class="mt-1"><?= $e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[530px]">
            <thead><tr><th scope="col">Mã nguyên liệu</th><th scope="col">Tên nguyên liệu</th><th scope="col">ĐVT</th><th scope="col" class="text-right">Số lượng yêu cầu</th></tr></thead>
            <tbody>
              <?php foreach ($request['items'] as $line): ?><tr>
                <td><?= $e($line['code']) ?></td><td><?= $e($line['name']) ?></td><td><?= $e($line['unit']) ?></td><td class="text-right"><?= $number($line['quantity']) ?></td>
              </tr><?php endforeach; ?>
              <?php if (!$request['items']): ?><tr><td colspan="4" class="!p-6 !text-center text-slate-500">Yêu cầu chưa có dòng nguyên liệu.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($showList): ?>
      <section class="table-card" aria-labelledby="raw-outbound-pending">
        <header class="table-card-header"><h2 class="table-card-title" id="raw-outbound-pending">Danh sách kế hoạch sản xuất cần nguyên liệu</h2></header>
        <form method="get" action="<?= $e($path) ?>" data-live-plan-filter data-result-id="raw-outbound-results" data-message-id="raw-outbound-filter-message" class="flex flex-wrap items-end gap-3 px-4 py-3">
          <label class="grid w-full gap-1 text-xs text-slate-600 sm:max-w-sm">
            Tìm theo mã hoặc tên kế hoạch
            <span class="relative">
              <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true"></i>
              <input type="search" name="q" maxlength="120" value="<?= $e($search) ?>" class="w-full rounded border border-slate-300 py-2 pl-8 pr-3 text-[13px] text-slate-800">
            </span>
          </label>
          <?php $dateFields(); ?>
          <a class="btn-secondary" href="<?= $e($resetUrl) ?>">Đặt lại</a>
          <noscript><button type="submit" class="btn-secondary">Tìm kiếm</button></noscript>
        </form>
        <p id="raw-outbound-filter-message" class="px-4 pb-3 text-xs text-red-700" role="status" hidden></p>
        <div id="raw-outbound-results">
          <?php if ($filterError !== ''): ?><p class="px-4 pb-3 text-sm text-red-700" role="alert"><?= $e($filterError) ?></p><?php endif; ?>
          <p class="px-4 pb-3 text-xs text-slate-600" role="status">Tổng số <?= $summary['total'] ?> kế hoạch<?= $filters ? ' · Tìm thấy ' . $summary['matches'] : '' ?></p>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[660px]">
              <thead><tr>
                <th scope="col">Mã kế hoạch</th><th scope="col">Tên kế hoạch</th><th scope="col">Ngày lập</th>
                <th scope="col" class="text-right">Số loại nguyên liệu</th><th scope="col" class="text-right">Thao tác</th>
              </tr></thead>
              <tbody>
                <?php foreach ($plans as $entry):
                    $products = json_decode($entry['plan_items'], true, 512, JSON_THROW_ON_ERROR);
                ?>
                  <tr>
                    <td><?= $e(productionCode($entry['id'])) ?></td><td><?= $e(rawOutboundPlanName($products)) ?></td>
                    <td><?= date('d/m/Y', strtotime($entry['created_at'])) ?></td><td class="text-right"><?= count(productionMaterialRequirements($products)) ?></td>
                    <td class="text-right"><a class="btn-primary" href="<?= $e($pageUrl($summary['page'], ['plan_id' => $entry['id']])) ?>" aria-label="<?= $e('Chọn kế hoạch ' . productionCode($entry['id'])) ?>">Chọn</a></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$plans && $filterError === ''): ?><tr><td colspan="5" class="!p-6 !text-center text-slate-500"><?= $filters ? 'Không tìm thấy kế hoạch phù hợp.' : 'Không có kế hoạch sản xuất cần lập yêu cầu.' ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <?php if ($plans): ?>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
              <span>Hiển thị <?= $summary['offset'] + 1 ?>–<?= $summary['offset'] + count($plans) ?> trên <?= $summary['matches'] ?> kế hoạch</span>
              <?php if ($summary['last'] > 1): ?>
                <nav class="flex items-center gap-1.5" aria-label="Phân trang kế hoạch">
                  <?php if ($summary['page'] > 1): ?><a class="btn-secondary" href="<?= $e($pageUrl($summary['page'] - 1)) ?>" aria-label="Trang trước">‹</a><?php endif; ?>
                  <?php $previous = 0; foreach ($visiblePages as $target): ?>
                    <?php if ($target > $previous + 1): ?><span>…</span><?php endif; ?>
                    <?php if ($target === $summary['page']): ?><span class="btn-primary" aria-current="page"><?= $target ?></span>
                    <?php else: ?><a class="btn-secondary" href="<?= $e($pageUrl($target)) ?>"><?= $target ?></a><?php endif; ?>
                  <?php $previous = $target; endforeach; ?>
                  <?php if ($summary['page'] < $summary['last']): ?><a class="btn-secondary" href="<?= $e($pageUrl($summary['page'] + 1)) ?>" aria-label="Trang sau">›</a><?php endif; ?>
                </nav>
              <?php endif; ?>
            </footer>
          <?php endif; ?>
        </div>
      </section>
    <?php elseif ($plan): ?>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Thông tin kế hoạch sản xuất</h2></header>
        <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-2 lg:grid-cols-4">
          <?php foreach ([
              'Mã kế hoạch' => productionCode($planId), 'Tên kế hoạch' => rawOutboundPlanName($items),
              'Xưởng sản xuất' => getRoleLabel('production'), 'Ngày lập' => date('d/m/Y', strtotime($plan['created_at'])),
          ] as $label => $value): ?>
            <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2"><dt class="mb-1 text-xs text-slate-600"><?= $e($label) ?></dt><dd><?= $e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <?php if ($plan['rejection']): ?><p class="px-4 pb-3 text-sm text-slate-600">Phiếu trước bị từ chối · <?= $e($plan['rejection']) ?></p><?php endif; ?>
      </section>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Thành phẩm theo kế hoạch</h2></header>
        <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-2">
          <?php foreach ($items as $item): ?>
            <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2">
              <dt class="mb-1 text-slate-600"><?= $e($item['name']) ?></dt>
              <dd><?= $e($number($item['qty']) . ' ' . $item['unit']) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </section>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Danh sách nguyên liệu cần xuất</h2></header>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[620px]">
            <thead><tr><th scope="col">STT</th><th scope="col">Mã nguyên liệu</th><th scope="col">Tên nguyên liệu</th><th scope="col">ĐVT</th><th scope="col" class="text-right">Số lượng yêu cầu</th></tr></thead>
            <tbody>
              <?php $index = 0; foreach ($lines as $line): ?>
                <tr><td><?= ++$index ?></td><td><?= $e($line['code']) ?></td><td><?= $e($line['name']) ?></td><td><?= $e($line['unit']) ?></td><td class="text-right"><?= $number($line['quantity']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (!$lines): ?><tr><td colspan="5" class="!p-5 !text-center text-slate-500">Kế hoạch chưa có nguyên liệu cần xuất.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($lines): ?>
          <p class="px-4 py-3 text-xs text-slate-600">Số lượng được tính theo định mức kế hoạch và làm tròn lên theo đơn vị tồn kho.</p>
          <form method="post" action="<?= $e($pageUrl($page, ['plan_id' => $planId])) ?>" class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="plan_id" value="<?= $planId ?>">
            <a href="<?= $e($listUrl) ?>" class="btn-secondary">Hủy</a>
            <button class="btn-primary" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i> Lập yêu cầu xuất kho</button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
