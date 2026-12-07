<?php
require_once __DIR__ . '/../../includes/auth.php';
requireStocktaking();

$user = getCurrentUser();
$activePage = 'inventory-plans';
$title = 'Xem danh sách kiểm kê';
$path = appUrl('/pages/inventory/plans.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$param = static fn ($key, $limit) => is_string($_GET[$key] ?? null) ? mb_substr(trim($_GET[$key]), 0, $limit) : '';
$query = $param('q', 120);
$scope = $param('scope', 255);
$code = $param('id', 30);
$filters = array_filter(['q' => $query, 'scope' => $scope], static fn ($value) => $value !== '');
$url = static fn ($params) => $path . ($params ? '?' . http_build_query($params) : '');
$listUrl = $url($filters);
$db = getDB();
$plan = null;
$items = $plans = $scopes = [];

if ($code !== '') {
    $lookup = $db->prepare("
        SELECT MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai
        FROM ke_hoach_kiem_ke WHERE MaKeHoachKiemKe = ?
    ");
    $lookup->execute([$code]);
    $plan = $lookup->fetch();
    if ($plan) {
        $details = $db->prepare("
            SELECT d.MaHangHoa, h.TenHangHoa, d.MaLo, u.ten_nhan_vien
            FROM chi_tiet_ke_hoach_kiem_ke d
            JOIN hang_hoa h ON h.MaHangHoa = d.MaHangHoa
            JOIN lo_hang l ON l.MaLo = d.MaLo AND l.MaHangHoa = d.MaHangHoa AND l.MaKho = ?
            LEFT JOIN tai_khoan u ON u.ma_tai_khoan = d.ma_nguoi_duoc_phan_cong
                AND u.vai_tro = 'stocktaking' AND u.dang_hoat_dong = 1
            WHERE d.MaKeHoachKiemKe = ?
            ORDER BY d.ma_chi_tiet
        ");
        $details->execute([$plan['MaKho'], $plan['MaKeHoachKiemKe']]);
        $items = $details->fetchAll();
    } else {
        http_response_code(404);
    }
} else {
    $plans = $db->query("
        SELECT MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe
        FROM ke_hoach_kiem_ke
        ORDER BY TrangThai, NgayTao DESC, MaKeHoachKiemKe
    ")->fetchAll();
    $scopes = array_unique(array_column($plans, 'PhamViKiemKe'));
    sort($scopes, SORT_NATURAL | SORT_FLAG_CASE);
}

$matchesFilters = static fn ($entry) =>
    ($scope === '' || $entry['PhamViKiemKe'] === $scope)
    && ($query === '' || mb_stripos($entry['MaKeHoachKiemKe'] . ' ' . $entry['TenKeHoachKiemKe'], $query) !== false);
$visibleCount = count(array_filter($plans, $matchesFilters));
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
  <?php if ($plans): ?><script src="<?= $escape(appUrl('/assets/js/inventory_plans.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($code === '' ? [['label' => $title]] : [['label' => $title, 'url' => $listUrl], ['label' => $code]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <h1 class="dash-section-title !mb-0"><?= $plan ? 'Chi tiết kế hoạch kiểm kê ' . $escape($plan['MaKeHoachKiemKe']) : $escape($title) ?></h1>
      <?php if ($code !== ''): ?>
        <a class="btn-secondary" href="<?= $escape($listUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại danh sách</a>
      <?php endif; ?>
    </header>

    <?php if ($plan): ?>
      <section class="table-card" aria-labelledby="inventory-plan-heading">
        <header class="table-card-header bg-[#1565C0]">
          <h2 class="table-card-title !text-white" id="inventory-plan-heading">
            <i class="fa-solid fa-list-check" aria-hidden="true"></i> Kế hoạch kiểm kê <?= $escape($plan['MaKeHoachKiemKe']) ?>
          </h2>
          <span class="rounded-full bg-white px-2.5 py-1 text-xs text-blue-800"><?= $plan['TrangThai'] === 'Chờ thực hiện' ? 'Đã giao việc' : $escape($plan['TrangThai']) ?></span>
        </header>
        <dl class="grid gap-3 p-4 text-[13px] sm:grid-cols-3">
          <?php foreach (['Mã kế hoạch kiểm kê' => 'MaKeHoachKiemKe', 'Tên kế hoạch kiểm kê' => 'TenKeHoachKiemKe', 'Phạm vi kiểm kê' => 'PhamViKiemKe'] as $label => $field): ?>
            <div>
              <dt class="mb-1 text-slate-600"><?= $escape($label) ?></dt>
              <dd class="break-words rounded border border-slate-200 bg-slate-100 px-2.5 py-2 text-slate-600"><?= $escape($plan[$field]) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
        <div class="table-card-header border-t border-slate-200 bg-slate-50">
          <h3 class="table-card-title">Chi tiết kế hoạch kiểm kê</h3>
          <span class="text-xs text-slate-500"><?= count($items) ?> dòng hàng hóa</span>
        </div>
        <?php if ($items): ?>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[600px]">
              <thead><tr>
                <th scope="col">STT</th><th scope="col">Mặt hàng</th><th scope="col">Tên hàng</th>
                <th scope="col">Mã lô</th><th scope="col">Người được phân công</th>
              </tr></thead>
              <tbody>
                <?php foreach ($items as $index => $item): ?>
                  <tr>
                    <td><?= $index + 1 ?></td><td><?= $escape($item['MaHangHoa']) ?></td><td><?= $escape($item['TenHangHoa']) ?></td>
                    <td><?= $escape($item['MaLo']) ?></td><td><?= $escape($item['ten_nhan_vien'] ?? getRoleLabel('stocktaking')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="p-6 text-center text-sm text-slate-500">Kế hoạch chưa có lô hàng hợp lệ để kiểm kê.</p>
        <?php endif; ?>
        <?php if ($plan['TrangThai'] === 'Chờ thực hiện' && $items): ?>
          <footer class="flex justify-end border-t border-slate-200 px-4 py-3">
            <a class="btn-primary" href="<?= $escape(appUrl('/pages/inventory/create.php') . '?' . http_build_query(['plan_id' => $plan['MaKeHoachKiemKe']])) ?>">
              <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Bắt đầu kiểm kê
            </a>
          </footer>
        <?php endif; ?>
      </section>
    <?php elseif ($code !== ''): ?>
      <p class="table-card p-4 text-sm text-slate-600" role="alert">Không tìm thấy kế hoạch kiểm kê.</p>
    <?php else: ?>
      <section class="table-card" aria-labelledby="inventory-plans-heading">
        <header class="table-card-header">
          <h2 class="table-card-title" id="inventory-plans-heading">Kế hoạch kiểm kê được phân công
            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs text-blue-800"><?= count($plans) ?></span>
          </h2>
        </header>
        <?php if ($plans): ?>
          <form id="inventory-plan-filters" method="get" action="<?= $escape($path) ?>" class="flex flex-wrap items-end gap-3 px-4 py-3">
            <label class="grid w-full gap-1 text-xs text-slate-600 sm:w-72">
              Tìm theo mã hoặc tên kế hoạch
              <input type="search" name="q" value="<?= $escape($query) ?>" maxlength="120" autocomplete="off" class="rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800">
            </label>
            <label class="grid w-full gap-1 text-xs text-slate-600 sm:w-auto">
              Phạm vi kiểm kê
              <select name="scope" class="rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800">
                <option value="">Tất cả phạm vi</option>
                <?php foreach ($scopes as $option): ?>
                  <option value="<?= $escape($option) ?>" <?= $option === $scope ? 'selected' : '' ?>><?= $escape($option) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </form>
          <div id="inventory-plan-results" class="overflow-x-auto" <?= $visibleCount ? '' : 'hidden' ?>>
            <table class="custom-table min-w-[640px]">
              <thead><tr>
                <th scope="col">Mã kế hoạch kiểm kê</th><th scope="col">Tên kế hoạch kiểm kê</th>
                <th scope="col">Phạm vi kiểm kê</th><th scope="col" class="text-right">Thao tác</th>
              </tr></thead>
              <tbody>
                <?php foreach ($plans as $entry):
                    $id = $entry['MaKeHoachKiemKe'];
                    $detailUrl = $url(['id' => $id] + $filters);
                ?>
                  <tr data-plan-scope="<?= $escape($entry['PhamViKiemKe']) ?>" <?= $matchesFilters($entry) ? '' : 'hidden' ?>>
                    <td><a class="whitespace-nowrap text-[#1565C0] hover:underline" href="<?= $escape($detailUrl) ?>"><?= $escape($id) ?></a></td>
                    <td><?= $escape($entry['TenKeHoachKiemKe']) ?></td>
                    <td><?= $escape($entry['PhamViKiemKe']) ?></td>
                    <td class="text-right"><a class="btn-primary whitespace-nowrap" href="<?= $escape($detailUrl) ?>" aria-label="<?= $escape('Xem chi tiết kế hoạch ' . $id) ?>">Xem chi tiết</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p id="inventory-plan-no-matches" class="p-6 text-center text-sm text-slate-500" <?= $visibleCount ? 'hidden' : '' ?>>Không tìm thấy kế hoạch kiểm kê phù hợp.</p>
          <footer class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500" aria-live="polite">
            Hiển thị <span id="inventory-plan-count"><?= $visibleCount ?></span> / <?= count($plans) ?> kế hoạch
          </footer>
        <?php else: ?>
          <div class="p-6 text-center text-sm text-slate-500">
            <p class="mb-3">Hiện tại chưa có đợt kiểm kê nào được phân công.</p>
            <a class="btn-secondary" href="<?= $escape(appUrl('/pages/dashboard.php')) ?>">Quay lại trang chủ</a>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
