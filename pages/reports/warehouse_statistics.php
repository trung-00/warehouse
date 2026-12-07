<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_statistics.php';
requireDirector();

$user = getCurrentUser();
$db = getDB();
$activePage = 'warehouse-statistics';
$title = 'Báo cáo thống kê';
$path = appUrl('/pages/reports/warehouse_statistics.php');
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$number = static fn ($value) => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$bounded = static fn ($value, $min, $max, $default) => filter_var($value, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => $min, 'max_range' => $max],
]) ?: $default;
$today = new DateTimeImmutable('today');
$currentYear = (int)$today->format('Y');
$currentMonth = (int)$today->format('n');
$currentQuarter = intdiv($currentMonth - 1, 3) + 1;
$kind = in_array($_GET['kind'] ?? null, ['m', 'q', 'y'], true) ? $_GET['kind'] : 'm';
$year = $bounded($_GET['year'] ?? null, 1000, 9998, $currentYear);
$month = $bounded($_GET['month'] ?? null, 1, 12, $currentMonth);
$quarter = $bounded($_GET['quarter'] ?? null, 1, 4, $currentQuarter);
$active = is_string($_GET['report'] ?? null) && isset(WAREHOUSE_STATISTICS_REPORTS[$_GET['report']]) ? $_GET['report'] : '';
$page = $bounded($_GET['page'] ?? null, 1, PHP_INT_MAX, 1);
$period = warehouseStatisticsPeriod($kind, $year, $month, $quarter);
$params = ['kind' => $kind, 'year' => $year, 'month' => $month, 'quarter' => $quarter];
$url = static fn (array $query = []) => $path . ($query ? '?' . http_build_query($query) : '');
$resetUrl = $url($active === '' ? [] : ['report' => $active]);
$error = '';
$summaries = $details = [];
try {
    $years = warehouseStatisticsYears($db, $currentYear);
    foreach (WAREHOUSE_STATISTICS_REPORTS as $report => $info) {
        $rows = warehouseStatisticsRows($db, $report, $period);
        $summaries[$report] = warehouseStatisticsTotals($rows);
        if ($active === $report) $details = $rows;
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $years = range($currentYear, $currentYear - 5);
    $error = 'Không thể tải số liệu báo cáo. Vui lòng thử lại.';
}
if (!in_array($year, $years, true)) {
    $years[] = $year;
    rsort($years);
}
$perPage = 10;
$total = count($details);
$lastPage = max(1, (int)ceil($total / $perPage));
$page = min($page, $lastPage);
$offset = ($page - 1) * $perPage;
$pageUrl = static fn (int $target) => $url($params + ['report' => $active, 'page' => $target]) . '#statistics-detail';
$inputClass = 'w-full rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800 sm:w-auto';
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
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $e($title) ?></h1>
    <section class="table-card" aria-labelledby="statistics-period-title">
      <header class="table-card-header"><h2 class="table-card-title" id="statistics-period-title">Kỳ thống kê</h2></header>
      <form method="get" action="<?= $e($path) ?>" class="flex flex-wrap items-end gap-3 p-4" data-auto-filter>
        <?php if ($active !== ''): ?><input type="hidden" name="report" value="<?= $e($active) ?>"><?php endif; ?>
        <label class="grid gap-1 text-xs text-slate-600">Loại kỳ
          <select name="kind" class="<?= $inputClass ?>">
            <?php foreach (['m' => 'Tháng', 'q' => 'Quý', 'y' => 'Năm'] as $value => $label): ?>
              <option value="<?= $value ?>" <?= $value === $kind ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <?php foreach (['month' => ['m', 'Tháng', 12, $month], 'quarter' => ['q', 'Quý', 4, $quarter]] as $key => [$kindKey, $label, $max, $value]): ?>
          <?php if ($kind === $kindKey): ?>
            <label class="grid gap-1 text-xs text-slate-600"><?= $label ?>
              <select name="<?= $key ?>" class="<?= $inputClass ?>">
                <?php for ($i = 1; $i <= $max; $i++): ?>
                  <option value="<?= $i ?>" <?= $i === $value ? 'selected' : '' ?>><?= $label . ' ' . $i ?></option>
                <?php endfor; ?>
              </select>
            </label>
          <?php else: ?>
            <input type="hidden" name="<?= $key ?>" value="<?= $value ?>">
          <?php endif; ?>
        <?php endforeach; ?>
        <label class="grid gap-1 text-xs text-slate-600">Năm
          <select name="year" class="<?= $inputClass ?>">
            <?php foreach ($years as $option): ?>
              <option value="<?= $option ?>" <?= $option === $year ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <a class="btn-secondary" href="<?= $e($resetUrl) ?>"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Làm mới</a>
        <noscript><button type="submit" class="btn-secondary">Áp dụng</button></noscript>
      </form>
    </section>

    <?php if ($error): ?>
      <p class="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $e($error) ?></p>
    <?php else: ?>
      <div class="mb-4 grid gap-4 md:grid-cols-3">
        <?php foreach (WAREHOUSE_STATISTICS_REPORTS as $report => $info): ?>
          <?php $summary = $summaries[$report]; ?>
          <section class="flex flex-col rounded-lg border p-4 <?= $active === $report ? 'border-blue-600 bg-blue-50' : 'border-slate-200 bg-white' ?>">
            <h2 class="table-card-title"><?= $info['label'] ?></h2>
            <p class="mt-1 text-xs text-slate-600"><?= $e($report === 'stock' ? 'Tồn kho hiện tại' : $period['label']) ?></p>
            <p class="my-3 text-sm text-slate-600"><span class="text-2xl font-semibold text-slate-800"><?= $number($summary['products']) ?></span> mặt hàng</p>
            <p class="mb-4 break-words text-sm leading-relaxed text-slate-700">
              <?= $summary['units'] ? $e(implode(' · ', array_map(static fn ($unit, $quantity) => $number($quantity) . ' ' . $unit, array_keys($summary['units']), $summary['units']))) : '0' ?>
            </p>
            <a class="<?= $active === $report ? 'btn-primary' : 'btn-secondary' ?> mt-auto self-start"
               href="<?= $e($url($params + ['report' => $report])) ?>#statistics-detail"
               aria-label="<?= $e('Xem chi tiết ' . mb_strtolower($info['label'])) ?>" <?= $active === $report ? 'aria-current="true"' : '' ?>>Xem chi tiết</a>
          </section>
        <?php endforeach; ?>
      </div>

      <?php if ($active !== ''): ?>
        <?php $info = WAREHOUSE_STATISTICS_REPORTS[$active]; ?>
        <section id="statistics-detail" class="table-card scroll-mt-24" aria-labelledby="statistics-detail-title" tabindex="-1">
          <header class="table-card-header"><h2 class="table-card-title" id="statistics-detail-title">Báo cáo thống kê <?= $e(mb_strtolower($info['label'])) ?><?= $active === 'stock' ? ' hiện tại' : '' ?></h2></header>
          <p class="px-4 py-3 text-xs text-slate-600">
            <?= $e($active === 'stock' ? 'Dữ liệu tại ' . $today->format('d/m/Y') . ' · Không phụ thuộc kỳ thống kê' : $period['label']) ?>
            · <?= $number($summaries[$active]['products']) ?> mặt hàng
          </p>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[1050px]">
              <thead><tr>
                <th scope="col">STT</th><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th><th scope="col">Loại hàng hóa</th>
                <th scope="col">Tình trạng hàng hóa</th><th scope="col">Mã kho</th><th scope="col">Tên kho</th><th scope="col">Đơn vị tính</th>
                <th scope="col" class="text-right"><?= $info['quantity'] ?></th>
              </tr></thead>
              <tbody>
                <?php foreach (array_slice($details, $offset, $perPage) as $index => $row): ?>
                  <tr>
                    <td><?= $offset + $index + 1 ?></td><td><?= $e($row['product']) ?></td><td><?= $e($row['product_name']) ?></td>
                    <td><?= $e($row['product_type']) ?></td><td><?= $e($row['quality']) ?></td>
                    <td><?= $e($row['warehouse']) ?></td><td><?= $e($row['warehouse_name']) ?></td><td><?= $e($row['unit']) ?></td>
                    <td class="text-right tabular-nums"><?= $number($row['quantity']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$details): ?><tr><td colspan="9" class="!p-6 !text-center">Không có dữ liệu thống kê phù hợp.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
            <span>Tổng số <?= $number($total) ?> dòng</span>
            <nav aria-label="Phân trang chi tiết" class="flex items-center gap-2">
              <?php if ($page > 1): ?><a class="btn-secondary" href="<?= $e($pageUrl($page - 1)) ?>" aria-label="Trang trước">‹</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">‹</span><?php endif; ?>
              <span><?= $page ?> / <?= $lastPage ?></span>
              <?php if ($page < $lastPage): ?><a class="btn-secondary" href="<?= $e($pageUrl($page + 1)) ?>" aria-label="Trang sau">›</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">›</span><?php endif; ?>
            </nav>
          </footer>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
