<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/inspection_reports.php';
require_once __DIR__ . '/../../includes/request_date_range.php';
requireLogin();
if (!isInspector()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$db = getDB();
$activePage = 'inspection';
$title = 'Lập biên bản kiểm định';
$path = appUrl('/pages/inspection/inspection_reports.php');
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$number = static fn ($value) => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$date = static fn ($value) => $value ? date('d/m/Y', strtotime($value)) : '—';
$statusClass = static fn ($value) => match ($value) {
    'dat' => 'bg-green-50 text-green-800', 'khong_dat' => 'bg-red-50 text-red-800', default => 'bg-slate-100 text-slate-600',
};
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $isPost ? $_POST : $_GET;
$code = normalizeWarehouseReference(mb_substr($text($input['request'] ?? null), 0, 20));
$reportId = filter_var($input['report'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$search = mb_substr($text($_GET['q'] ?? null), 0, 120);
[$from, $to, $dateError] = requestDateRange($_GET);
$page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$history = ($_GET['view'] ?? '') === 'reports';
$parameters = array_filter(['q' => $search, 'from' => $from, 'to' => $to], static fn ($value) => $value !== '');
$url = static fn (array $args = []) => $path . ($args ? '?' . http_build_query($args) : '');
$pageUrl = static fn (int $pageNumber, array $extra = []) => $url($parameters + ($pageNumber > 1 ? ['page' => $pageNumber] : []) + $extra);
$listUrl = $pageUrl($page);
$historyUrl = $url(['view' => 'reports']);
$notice = $_SESSION['inspection_notice'] ?? null;
unset($_SESSION['inspection_notice']);
if (!is_array($notice)) $notice = null;
$csrf = $_SESSION['inspection_csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$request = $report = null;
$lots = $reports = [];
$summary = ['total' => 0, 'matches' => 0, 'rows' => [], 'offset' => 0, 'page' => 1, 'last' => 1];
$selected = is_array($_POST['lots'] ?? null)
    ? array_values(array_unique(array_filter($_POST['lots'], static fn ($value) => is_string($value) && $value !== '' && mb_strlen($value) <= 30))) : [];
$results = is_array($_POST['results'] ?? null) ? $_POST['results'] : [];
$notes = is_array($_POST['notes'] ?? null) ? $_POST['notes'] : [];
$quality = $text($_POST['quality'] ?? null);

try {
    if ($isPost) {
        try {
            if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
                http_response_code(403);
                throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
            }
            $action = $text($_POST['action'] ?? null);
            if ($action === 'create' && $code !== '') {
                $id = createLotInspection($db, $user['id'], $code, $selected, $results, $notes, $quality);
                $_SESSION['inspection_notice'] = ['id' => $id, 'message' => 'Đã lập biên bản kiểm định ' . inspectionCode($id) . '.'];
                header('Location: ' . $listUrl, true, 303);
                exit;
            }
            if ($reportId && in_array($action, ['save', 'finish'], true)) {
                saveInspectionResults($db, $reportId, $results, $action === 'finish');
                $_SESSION['inspection_notice'] = ['id' => $reportId, 'message' => 'Đã lưu biên bản ' . inspectionCode($reportId) . '.'];
                header('Location: ' . $url(['report' => $reportId]), true, 303);
                exit;
            }
            throw new DomainException('Thao tác kiểm định không hợp lệ.');
        } catch (DomainException $exception) {
            if (http_response_code() < 400) http_response_code(422);
            $error = $exception->getMessage();
        }
    }
    if ($reportId) {
        $report = inspectionReportDetail($db, $reportId);
        if (!$report) {
            http_response_code(404);
            $error = 'Không tìm thấy biên bản kiểm định.';
        }
    } elseif ($history) {
        $reports = $db->query("
            SELECT ma_bien_ban, ngay_tao, ngay_hoan_tat, ma_phieu_yeu_cau, ket_qua_chung
            FROM bien_ban_kiem_dinh ORDER BY ngay_tao DESC, ma_bien_ban DESC
        ")->fetchAll();
    } elseif ($code !== '') {
        $request = inspectionInboundRequest($db, $code);
        if (!$request) {
            if (!$isPost) http_response_code(404);
            $error = $error ?: 'Không tìm thấy phiếu nhập đã tiếp nhận.';
        } else {
            $lots = pendingInspectionLots($db, $code);
        }
    } elseif ($dateError === '') {
        $summary = inspectionRequestPage($db, $search, $page, 10, $from, $to);
    }
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'Không thể tải hoặc lưu dữ liệu kiểm định. Vui lòng thử lại.';
}
$showList = !$reportId && !$history && $code === '';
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
  <?php if ($lots): ?><script src="<?= $e(appUrl('/assets/js/lot_inspection.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]], getRoleLabel('inspector')); ?>
  <main class="dashboard-main dashboard-main-wide">
    <header class="mb-4 flex flex-wrap items-center justify-between gap-2">
      <h1 class="dash-section-title !mb-0"><?= $e($history ? 'Biên bản kiểm định đã lập' : ($reportId ? 'Biên bản kiểm định ' . inspectionCode($reportId) : $title)) ?></h1>
      <?php if ($showList): ?>
        <a class="btn-secondary" href="<?= $e($historyUrl) ?>">Biên bản đã lập</a>
      <?php else: ?>
        <a class="btn-secondary" href="<?= $e($reportId ? $historyUrl : $listUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
      <?php endif; ?>
    </header>
    <?php if ($notice): ?><p class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-sm text-green-800" role="status"><?= $e($notice['message']) ?> <a class="ml-1 underline" href="<?= $e($url(['report' => $notice['id']])) ?>">Xem biên bản</a></p><?php endif; ?>
    <?php if ($error): ?><p class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($showList): ?>
      <section class="table-card" aria-labelledby="inspection-pending">
        <header class="table-card-header"><h2 class="table-card-title" id="inspection-pending">Danh sách phiếu yêu cầu nhập kho chờ kiểm định</h2></header>
        <form method="get" action="<?= $e($path) ?>" data-live-plan-filter data-result-id="inspection-queue-results" data-message-id="inspection-search-message" class="flex flex-wrap items-end gap-2 px-4 py-3">
          <label class="grid w-full gap-1 text-xs text-slate-600 sm:max-w-sm">
            Mã phiếu hoặc bộ phận gửi
            <span class="relative">
              <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true"></i>
              <input type="search" name="q" maxlength="120" value="<?= $e($search) ?>" class="w-full rounded border border-slate-300 py-2 pl-8 pr-3 text-[13px] text-slate-800">
            </span>
          </label>
          <?php foreach (['from' => ['Từ ngày yêu cầu', $from], 'to' => ['Đến ngày yêu cầu', $to]] as $key => [$label, $value]): ?>
            <label class="grid gap-1 text-xs text-slate-600"><?= $e($label) ?>
              <input type="date" name="<?= $key ?>" value="<?= $e($value) ?>" class="rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800">
            </label>
          <?php endforeach; ?>
          <noscript><button type="submit" class="btn-secondary">Tìm kiếm</button></noscript>
        </form>
        <p id="inspection-search-message" class="px-4 pb-3 text-xs text-red-700" role="status" hidden></p>
        <div id="inspection-queue-results">
          <?php if ($dateError !== ''): ?>
            <p class="px-4 pb-3 text-sm text-red-700" role="alert"><?= $e($dateError) ?></p>
          <?php else: ?>
          <p class="px-4 pb-3 text-xs text-slate-600" role="status">Tổng số <?= $summary['total'] ?> yêu cầu<?= $parameters ? ' · Tìm thấy ' . $summary['matches'] : '' ?></p>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[590px]">
              <thead><tr><th scope="col">Mã phiếu yêu cầu</th><th scope="col">Ngày yêu cầu</th><th scope="col">Bộ phận gửi</th><th scope="col" class="text-right">Số lô chờ kiểm định</th><th scope="col" class="text-right">Thao tác</th></tr></thead>
              <tbody>
                <?php foreach ($summary['rows'] as $entry): ?>
                  <tr>
                    <td><?= $e($entry['code']) ?></td><td><?= $date($entry['requested_on']) ?></td><td><?= $e($entry['sender']) ?></td>
                    <td class="text-right"><?= $entry['pending'] ?></td>
                    <td class="text-right"><a class="btn-primary" href="<?= $e($pageUrl($summary['page'], ['request' => $entry['code']])) ?>" aria-label="<?= $e('Chọn phiếu ' . $entry['code']) ?>">Chọn</a></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$summary['rows']): ?><tr><td colspan="5" class="!p-6 !text-center text-slate-500"><?= $parameters ? 'Không tìm thấy phiếu yêu cầu phù hợp.' : 'Không có phiếu yêu cầu chờ kiểm định.' ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <?php if ($summary['matches']): ?>
            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
              <span>Hiển thị <?= $summary['offset'] + 1 ?>–<?= $summary['offset'] + count($summary['rows']) ?> trên <?= $summary['matches'] ?> yêu cầu</span>
              <?php if ($summary['last'] > 1): ?>
                <nav class="flex items-center gap-1.5" aria-label="Phân trang yêu cầu">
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
          <?php endif; ?>
        </div>
      </section>
    <?php elseif ($request): ?>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Thông tin phiếu yêu cầu nhập kho</h2></header>
        <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-2 lg:grid-cols-3">
          <?php foreach (['Mã phiếu yêu cầu' => $request['code'], 'Ngày yêu cầu' => $date($request['requested_on']),
              'Bộ phận gửi' => $request['sender'], 'Trạng thái yêu cầu' => 'Đã tiếp nhận',
              'Kho nhập' => $request['warehouse'], 'Nguồn gốc' => $request['origin']] as $label => $value): ?>
            <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2"><dt class="mb-1 text-xs text-slate-600"><?= $e($label) ?></dt><dd><?= $e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </section>
      <form method="post" action="<?= $e($listUrl) ?>" id="lot-inspection-form">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="request" value="<?= $e($code) ?>">
        <section class="table-card">
          <header class="table-card-header"><h2 class="table-card-title">Danh sách lô hàng chờ kiểm định</h2></header>
          <p class="px-4 py-3 text-xs text-slate-600">Chọn một hoặc nhiều lô hàng cần kiểm định.</p>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[870px]">
              <thead><tr>
                <th scope="col">Chọn</th><th scope="col">Mã lô</th><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th>
                <th scope="col" class="text-right">Số lượng thực nhận</th><th scope="col">Đơn vị tính</th><th scope="col">Kết quả thực tế</th><th scope="col">Ghi chú</th>
              </tr></thead>
              <tbody>
                <?php foreach ($lots as $lotCode => $lot): ?>
                  <tr data-inspection-lot>
                    <td><input type="checkbox" name="lots[]" value="<?= $e($lotCode) ?>" class="accent-blue-700" aria-label="<?= $e('Chọn lô ' . $lotCode) ?>" <?= in_array($lotCode, $selected, true) ? 'checked' : '' ?>></td>
                    <td><?= $e($lotCode) ?></td><td><?= $e($lot['ma_hang_hoa']) ?></td><td><?= $e($lot['ten_hang_hoa']) ?></td>
                    <td class="text-right"><?= $number($lot['so_luong_thuc_nhan']) ?></td><td><?= $e($lot['don_vi_tinh']) ?></td>
                    <td><select name="results[<?= $e($lotCode) ?>]" aria-label="<?= $e('Kết quả lô ' . $lotCode) ?>" class="min-w-[130px] rounded border border-slate-300 px-2 py-1.5 disabled:bg-slate-100 disabled:text-slate-400">
                      <option value="">Chọn kết quả</option>
                      <?php foreach (INSPECTION_RESULT_LABELS as $value => $label): ?>
                        <option value="<?= $value ?>" <?= ($results[$lotCode] ?? null) === $value ? 'selected' : '' ?>><?= $label ?></option>
                      <?php endforeach; ?>
                    </select></td>
                    <td><input type="text" name="notes[<?= $e($lotCode) ?>]" maxlength="1000" value="<?= $e($text($notes[$lotCode] ?? null)) ?>" aria-label="<?= $e('Ghi chú lô ' . $lotCode) ?>" class="min-w-[135px] w-full rounded border border-slate-300 px-2 py-1.5 disabled:bg-slate-100 disabled:text-slate-400"></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$lots): ?><tr><td colspan="8" class="!p-6 !text-center text-slate-500">Phiếu đã được kiểm định hết các lô thực nhận.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
        <?php if ($lots): ?>
          <section class="table-card">
            <header class="table-card-header"><h2 class="table-card-title">Kết quả kiểm định chung</h2></header>
            <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-2" aria-live="polite">
              <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2"><dt class="mb-1 text-xs text-slate-600">Số lô được chọn</dt><dd id="inspection-lots-selected">0</dd></div>
              <div class="rounded border border-slate-200 bg-slate-50 px-3 py-2"><dt class="mb-1 text-xs text-slate-600">Kết quả kiểm định tổng thể</dt><dd><span id="inspection-overall" data-tone="unknown" class="rounded bg-slate-100 px-2 py-1 text-slate-600 data-[tone=pass]:bg-green-50 data-[tone=pass]:text-green-800 data-[tone=fail]:bg-red-50 data-[tone=fail]:text-red-800">Chưa xác định</span></dd></div>
            </dl>
            <label class="grid gap-1 px-4 pb-4 text-[13px]">Tình trạng chất lượng chung
              <textarea name="quality" rows="3" maxlength="2000" required class="rounded border border-slate-300 px-2.5 py-2"><?= $e($quality) ?></textarea>
            </label>
            <p id="inspection-validation" class="px-4 pb-3 text-sm text-red-700" role="alert" hidden></p>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-4 py-3">
              <a class="btn-secondary" href="<?= $e($listUrl) ?>">Hủy</a>
              <button class="btn-primary" type="submit">Lập biên bản kiểm định</button>
            </footer>
          </section>
        <?php endif; ?>
      </form>
    <?php elseif ($history): ?>
      <section class="table-card">
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[620px]">
            <thead><tr><th scope="col">Mã biên bản</th><th scope="col">Phiếu yêu cầu nhập</th><th scope="col">Ngày lập</th><th scope="col">Kết quả</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($reports as $entry): ?>
                <tr>
                  <td><?= $e(inspectionCode($entry['ma_bien_ban'])) ?></td><td><?= $e($entry['ma_phieu_yeu_cau'] ?? 'Đơn mua hàng') ?></td><td><?= $date($entry['ngay_tao']) ?></td>
                  <td><?= $e(INSPECTION_RESULT_LABELS[$entry['ket_qua_chung']] ?? ($entry['ngay_hoan_tat'] ? 'Hoàn tất' : 'Đang kiểm định')) ?></td>
                  <td><a class="btn-secondary" href="<?= $e($url(['report' => $entry['ma_bien_ban']])) ?>">Xem chi tiết</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$reports): ?><tr><td colspan="5" class="!p-6 !text-center">Chưa có biên bản kiểm định.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($report && $report['ma_phieu_yeu_cau']): ?>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Kết quả kiểm định chung</h2><span class="rounded px-2 py-1 text-xs <?= $statusClass($report['ket_qua_chung']) ?>"><?= $e(INSPECTION_RESULT_LABELS[$report['ket_qua_chung']]) ?></span></header>
        <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-3">
          <div><dt class="text-xs text-slate-600">Phiếu yêu cầu nhập</dt><dd><?= $e($report['ma_phieu_yeu_cau']) ?></dd></div>
          <div><dt class="text-xs text-slate-600">Người lập</dt><dd><?= $e($report['inspector'] ?? '—') ?></dd></div>
          <div><dt class="text-xs text-slate-600">Ngày lập</dt><dd><?= date('d/m/Y H:i', strtotime($report['ngay_tao'])) ?></dd></div>
          <div class="sm:col-span-3"><dt class="text-xs text-slate-600">Tình trạng chất lượng chung</dt><dd class="whitespace-pre-wrap break-words"><?= $e($report['tinh_trang_chat_luong']) ?></dd></div>
        </dl>
      </section>
      <section class="table-card">
        <header class="table-card-header"><h2 class="table-card-title">Lô hàng đã kiểm định</h2></header>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[690px]">
            <thead><tr><th scope="col">Phiếu nhập</th><th scope="col">Mã lô</th><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th><th scope="col">Số lượng</th><th scope="col">Kết quả</th><th scope="col">Ghi chú</th></tr></thead>
            <tbody>
              <?php foreach ($report['lots'] as $lot): ?>
                <tr><td><?= $e($lot['ma_phieu_nhap']) ?></td><td><?= $e($lot['ma_lo']) ?></td><td><?= $e($lot['ma_hang_hoa']) ?></td><td><?= $e($lot['ten_hang_hoa']) ?></td>
                  <td><?= $e($number($lot['so_luong_thuc_nhan']) . ' ' . $lot['don_vi_tinh']) ?></td>
                  <td><?= $e(INSPECTION_RESULT_LABELS[$lot['ket_qua']]) ?></td><td class="whitespace-pre-wrap break-words"><?= $e($lot['ghi_chu'] ?? '—') ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($report): ?>
      <?php $open = !$report['ngay_hoan_tat']; ?>
      <form action="<?= $e($url(['report' => $reportId])) ?>" method="post" class="table-card">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="report" value="<?= $reportId ?>">
        <header class="table-card-header"><h2 class="table-card-title">Kết quả kiểm định theo đơn mua hàng</h2><span class="text-xs text-slate-600"><?= $open ? 'Đang kiểm định' : 'Hoàn tất' ?></span></header>
        <div class="overflow-x-auto">
          <table class="custom-table min-w-[590px]">
            <thead><tr><th scope="col">Nguyên vật liệu</th><th scope="col">Số lượng</th><th scope="col">ĐVT</th><th scope="col">Ngày cần hàng</th><th scope="col">Kết quả</th></tr></thead>
            <?php foreach ($report['orders'] as $groupIndex => $group): ?>
              <tbody>
                <tr><th colspan="5" scope="rowgroup"><?= $e($group['orderId'] . ' · ' . $group['planCode'] . ' · ' . $group['fileName']) ?></th></tr>
                <?php foreach ($group['lines'] as $index => $line): ?>
                  <tr>
                    <td><?= $e($line['name']) ?></td><td><?= $number($line['qty']) ?></td><td><?= $e($line['unit']) ?></td><td><?= $e($line['need']) ?></td>
                    <td><?php if ($open): ?>
                        <select name="results[<?= $groupIndex ?>][<?= $index ?>]" aria-label="<?= $e('Kết quả ' . $line['name']) ?>" class="rounded border border-slate-300 px-2 py-1.5">
                          <?php foreach (['' => 'Chọn kết quả'] + INSPECTION_RESULT_LABELS as $value => $label): ?>
                            <option value="<?= $value ?>" <?= ($line['result'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                          <?php endforeach; ?>
                        </select>
                      <?php else: ?><?= $e(INSPECTION_RESULT_LABELS[$line['result'] ?? ''] ?? '—') ?><?php endif; ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            <?php endforeach; ?>
          </table>
        </div>
        <?php if ($open): ?><footer class="flex justify-end gap-2 border-t border-slate-200 p-4"><button class="btn-secondary" name="action" value="save">Lưu kết quả</button><button class="btn-primary" name="action" value="finish">Hoàn tất biên bản</button></footer><?php endif; ?>
      </form>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
