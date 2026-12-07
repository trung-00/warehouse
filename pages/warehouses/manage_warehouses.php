<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_management.php';
requireManager();

$user = getCurrentUser();
$db = getDB();
$activePage = 'warehouses';
$title = 'Quản lý danh sách kho';
$path = appUrl('/pages/warehouses/manage_warehouses.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$number = static fn ($value) => number_format((int)$value, 0, ',', '.');
$query = mb_substr($text($_GET['q'] ?? null), 0, 120);
$statusOptions = ['on' => 'Hoạt động', 'off' => 'Ngừng hoạt động'];
$typeOptions = array_map(static fn ($type) => $type['label'], WAREHOUSE_MANAGEMENT_TYPES);
$areaOptions = array_combine(WAREHOUSE_MANAGEMENT_AREAS, WAREHOUSE_MANAGEMENT_AREAS);
foreach ($db->query("SELECT DISTINCT KhuVuc FROM kho WHERE KhuVuc IS NOT NULL AND KhuVuc <> '' ORDER BY KhuVuc")->fetchAll(PDO::FETCH_COLUMN) as $storedArea) {
    $areaOptions[$storedArea] = $storedArea;
}
$filters = ['q' => $query];
foreach (['type' => WAREHOUSE_MANAGEMENT_TYPES, 'area' => $areaOptions, 'status' => $statusOptions] as $filter => $options) {
    $value = $text($_GET[$filter] ?? null);
    $filters[$filter] = isset($options[$value]) ? $value : '';
}
$requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$mode = $text(($isPost ? $_POST : $_GET)['action'] ?? null);
$mode = in_array($mode, ['add', 'edit', 'view', 'stop'], true) ? $mode : '';
$code = $mode === 'add' ? '' : mb_strtoupper(mb_substr($text(($isPost ? $_POST : $_GET)['id'] ?? null), 0, 20));
$csrf = $_SESSION['warehouse_management_csrf'] ??= bin2hex(random_bytes(32));
$notice = $_SESSION['warehouse_management_notice'] ?? '';
unset($_SESSION['warehouse_management_notice']);
$error = '';

$name = $isPost ? $text($_POST['name'] ?? null) : '';
$area = $isPost ? $text($_POST['area'] ?? null) : '';
$capacity = $isPost ? $text($_POST['capacity'] ?? null) : '';
$employeeId = $isPost ? $text($_POST['employee'] ?? null) : '';
$queryParams = array_filter($filters, static fn (string $value) => $value !== '');
$url = static fn (array $params) => $path . ($params ? '?' . http_build_query($params) : '');
$listParams = static fn (int $page) => $queryParams + ($page > 1 ? ['page' => $page] : []);

if ($isPost) {
    try {
        if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng mở lại biểu mẫu.');
        }
        $savedCode = saveWarehouseManagement($db, $mode, $code, $name, $area, $capacity, $employeeId);
        $_SESSION['warehouse_management_notice'] = match ($mode) {
            'add' => "Đã thêm kho {$savedCode}.",
            'edit' => "Đã cập nhật kho {$savedCode}.",
            'stop' => "Đã ngừng hoạt động kho {$savedCode}.",
        };
        header('Location: ' . $url($listParams($requestedPage)), true, 303);
        exit;
    } catch (DomainException $exception) {
        if (http_response_code() < 400) http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = 'Không thể lưu thông tin kho. Vui lòng thử lại.';
    }
}

$source = warehouseManagementSource();
$conditions = [];
$params = [];
if ($query !== '') {
    $conditions[] = "(w.ma_kho LIKE ? ESCAPE '!' OR REPLACE(LOWER(w.ten_kho), 'đ', 'd') COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')";
    $pattern = '%' . strtr(str_replace('đ', 'd', mb_strtolower($query)), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $params = [$pattern, $pattern];
}
if ($filters['type'] !== '') {
    $conditions[] = 'w.loai_kho = ?';
    $params[] = $filters['type'];
}
if ($filters['area'] !== '') {
    $conditions[] = 'k.KhuVuc = ?';
    $params[] = $filters['area'];
}
if ($filters['status'] !== '') {
    $conditions[] = "(k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động') = ?";
    $params[] = $filters['status'] === 'on' ? 1 : 0;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countQuery = $db->prepare('SELECT COUNT(*) ' . $source . $where);
$countQuery->execute($params);
$total = (int)$countQuery->fetchColumn();
$limit = 5;
$lastPage = max(1, (int)ceil($total / $limit));
$page = min($requestedPage, $lastPage);
$offset = ($page - 1) * $limit;
$list = $db->prepare('SELECT ' . warehouseManagementColumns() . $source . $where . " ORDER BY w.ma_kho LIMIT {$limit} OFFSET {$offset}");
$list->execute($params);
$warehouses = $list->fetchAll();
$listUrl = $url($listParams($page));
$actionUrl = static fn ($action, $id = '') => $url($listParams($page) + ['action' => $action] + ($id === '' ? [] : ['id' => $id]));

$selected = null;
if (in_array($mode, ['view', 'edit', 'stop'], true)) {
    $selected = warehouseManagementDetail($db, $code);
    if (!$selected) {
        if (http_response_code() < 400) http_response_code(404);
        $error = $error ?: 'Không tìm thấy kho.';
        $mode = '';
    }
}

$stock = $selected ? warehouseManagementStock($db, $code) : 0;
$items = $employees = $totalsByUnit = [];
$isEditor = in_array($mode, ['add', 'edit'], true);
if ($mode === 'view') {
    $detail = $db->prepare("
        SELECT h.MaHangHoa, h.TenHangHoa, h.DonViTinh, t.SoLuongTon
        FROM ton_kho t JOIN hang_hoa h ON h.MaHangHoa = t.MaHangHoa
        WHERE t.MaKho = ? AND t.SoLuongTon > 0 ORDER BY h.MaHangHoa
    ");
    $detail->execute([$code]);
    $items = $detail->fetchAll();
    foreach ($items as $item) {
        $unit = $item['DonViTinh'];
        $totalsByUnit[$unit] = ($totalsByUnit[$unit] ?? 0) + (int)$item['SoLuongTon'];
    }
    ksort($totalsByUnit);
}
if ($isEditor) {
    $employees = $db->query("
        SELECT ma_tai_khoan, ten_dang_nhap, ten_nhan_vien
        FROM tai_khoan WHERE vai_tro = 'staff' AND dang_hoat_dong = 1
        ORDER BY ten_dang_nhap, ma_tai_khoan
    ")->fetchAll();
    if (!$isPost && $selected) {
        $area = $selected['area'] ?? '';
        $capacity = $selected['capacity'];
        $employeeId = $selected['employee_id'] ?? '';
    }
}
$preview = $mode === 'add' ? warehouseIdentity($name) : null;
$warehousePreviews = [];
if ($mode === 'add') {
    foreach (array_reverse(WAREHOUSE_MANAGEMENT_TYPES) as $kind => $type) {
        $keyword = substr($type['label'], 4);
        $warehousePreviews[$kind] = [
            'label' => mb_strtoupper(mb_substr($keyword, 0, 1)) . mb_substr($keyword, 1),
            'keyword' => $keyword,
            'prefix' => $type['prefix'],
            'code' => nextWarehouseCode($db, $type['prefix'], $type['legacy_prefix'] ?? null),
        ];
    }
}
$modalTitle = match ($mode) {
    'add' => 'Thêm kho mới',
    'edit' => 'Cập nhật kho',
    'view' => 'Xem hàng · ' . $selected['name'],
    'stop' => 'Ngừng hoạt động kho',
    default => '',
};
$statusLabel = static fn ($row) => $row['active'] ? 'Hoạt động' : 'Ngừng hoạt động';
$noStop = $mode === 'stop' && ($stock > 0 || !$selected['active']);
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
  <?php if ($mode !== ''): ?>
    <script src="<?= $escape(appUrl('/assets/js/warehouse_management.js') . '?v=' . filemtime(__DIR__ . '/../../assets/js/warehouse_management.js')) ?>" defer></script>
  <?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($notice !== ''): ?><p class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-sm text-green-800" role="status"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== '' && $mode === ''): ?><p class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <section class="table-card" aria-label="Bộ lọc kho">
      <form class="space-y-3 p-4" method="get" action="<?= $escape($path) ?>" data-auto-filter>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr]">
          <label class="grid gap-1 text-xs text-slate-600">Mã hoặc tên kho
            <input type="search" name="q" maxlength="120" value="<?= $escape($query) ?>" class="w-full rounded border border-slate-300 px-2.5 py-2 text-[13px] text-slate-800">
          </label>
          <?php foreach (['type' => ['Loại kho', $typeOptions], 'area' => ['Khu vực', $areaOptions], 'status' => ['Trạng thái', $statusOptions]] as $key => [$label, $options]): ?>
            <label class="grid gap-1 text-xs text-slate-600"><?= $escape($label) ?>
              <select name="<?= $key ?>" class="w-full rounded border border-slate-300 bg-white px-2.5 py-2 text-[13px] text-slate-800">
                <option value="">Tất cả</option>
                <?php foreach ($options as $value => $option): ?>
                  <option value="<?= $escape($value) ?>" <?= $filters[$key] === $value ? 'selected' : '' ?>><?= $escape($option) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="submit" class="btn-secondary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm</button>
          <a class="btn-secondary" href="<?= $escape($path) ?>"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Làm mới</a>
        </div>
      </form>
    </section>
    <section class="table-card" aria-labelledby="warehouse-list-title">
      <header class="table-card-header">
        <h2 class="table-card-title" id="warehouse-list-title">Danh sách kho <span class="text-slate-500">(<?= $number($total) ?>)</span></h2>
        <a class="btn-primary" href="<?= $escape($actionUrl('add')) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Thêm kho</a>
      </header>
      <div class="overflow-x-auto">
        <table class="custom-table min-w-[1020px]">
          <thead><tr>
            <th scope="col">Mã kho</th><th scope="col">Tên kho</th><th scope="col">Loại kho</th><th scope="col">Khu vực</th><th scope="col" class="text-right">Sức chứa</th>
            <th scope="col">Nhân viên phụ trách</th><th scope="col">Trạng thái</th><th scope="col" class="text-right">Thao tác</th>
          </tr></thead>
          <tbody>
            <?php foreach ($warehouses as $warehouse): ?>
              <tr>
                <td><a class="text-blue-700 underline underline-offset-2" href="<?= $escape($actionUrl('view', $warehouse['code'])) ?>"><?= $escape($warehouse['code']) ?></a></td>
                <td><?= $escape($warehouse['name']) ?></td>
                <td><?= $escape(WAREHOUSE_MANAGEMENT_TYPES[$warehouse['kind']]['label']) ?></td>
                <td><?= $escape($warehouse['area'] ?: '—') ?></td>
                <td class="text-right tabular-nums"><?= $number($warehouse['capacity']) ?></td>
                <td><?= $escape($warehouse['employee'] ?? 'Chưa phân công') ?></td>
                <td><span class="inline-block whitespace-nowrap rounded-full px-2 py-1 text-xs <?= $warehouse['active'] ? 'bg-green-50 text-green-800' : 'bg-slate-100 text-slate-600' ?>"><?= $statusLabel($warehouse) ?></span></td>
                <td class="text-right">
                  <div class="flex justify-end gap-1.5 whitespace-nowrap">
                    <a class="btn-secondary" href="<?= $escape($actionUrl('view', $warehouse['code'])) ?>">Xem hàng</a>
                    <a class="btn-secondary" href="<?= $escape($actionUrl('edit', $warehouse['code'])) ?>">Cập nhật</a>
                    <?php if ($warehouse['active']): ?><a class="btn-secondary !border-red-200 !text-red-700" href="<?= $escape($actionUrl('stop', $warehouse['code'])) ?>">Ngừng hoạt động</a><?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$warehouses): ?><tr><td colspan="8" class="!p-6 !text-center">Không tìm thấy kho.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
        <span>Tổng số <?= $number($total) ?> kho</span>
        <?php if ($lastPage > 1): ?>
          <nav aria-label="Phân trang kho" class="flex items-center gap-2">
            <?php if ($page > 1): ?><a class="btn-secondary" href="<?= $escape($url($listParams($page - 1))) ?>">‹ Trước</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">‹ Trước</span><?php endif; ?>
            <span><?= $page ?> / <?= $lastPage ?></span>
            <?php if ($page < $lastPage): ?><a class="btn-secondary" href="<?= $escape($url($listParams($page + 1))) ?>">Sau ›</a><?php else: ?><span class="btn-secondary opacity-50" aria-disabled="true">Sau ›</span><?php endif; ?>
          </nav>
        <?php endif; ?>
      </footer>
    </section>
    <?php if ($mode !== ''): ?>
      <dialog id="warehouse-modal" aria-labelledby="warehouse-modal-title" open
              class="fixed inset-0 m-auto max-h-[90vh] w-[94vw] overflow-y-auto rounded-md border border-slate-300 bg-white p-0 text-slate-800 shadow-lg backdrop:bg-slate-900/50 <?= $mode === 'view' ? 'max-w-4xl' : 'max-w-xl' ?>">
        <header class="table-card-header"><h2 class="table-card-title" id="warehouse-modal-title"><?= $escape($modalTitle) ?></h2></header>
        <?php if ($error !== ''): ?><p class="mx-4 mt-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $escape($error) ?></p><?php endif; ?>
        <?php if ($mode === 'view'): ?>
          <dl class="m-4 grid gap-x-4 gap-y-3 rounded border border-slate-200 bg-slate-50 p-4 text-[13px] sm:grid-cols-2">
            <?php foreach ([
                'Mã kho' => $code, 'Tên kho' => $selected['name'], 'Loại kho' => WAREHOUSE_MANAGEMENT_TYPES[$selected['kind']]['label'],
                'Khu vực' => $selected['area'] ?: '—',
                'Sức chứa' => $number($selected['capacity']), 'Nhân viên phụ trách' => $selected['employee'] ?? 'Chưa phân công',
                'Trạng thái' => $statusLabel($selected),
            ] as $label => $value): ?>
              <div><dt class="text-xs text-slate-600"><?= $escape($label) ?></dt><dd class="mt-1"><?= $escape($value) ?></dd></div>
            <?php endforeach; ?>
          </dl>
          <div class="px-4 pb-3"><h3 class="table-card-title">Danh sách hàng hóa tồn trong kho</h3></div>
          <div class="overflow-x-auto">
            <table class="custom-table min-w-[420px]">
              <thead><tr><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th><th scope="col">Đơn vị tính</th><th scope="col" class="text-right">Số lượng tồn</th></tr></thead>
              <tbody>
                <?php foreach ($items as $item): ?>
                  <tr><td><?= $escape($item['MaHangHoa']) ?></td><td><?= $escape($item['TenHangHoa']) ?></td><td><?= $escape($item['DonViTinh']) ?></td><td class="text-right"><?= $number($item['SoLuongTon']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$items): ?><tr><td colspan="4" class="!p-5 !text-center">Kho hiện không có hàng hóa tồn.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <dl class="m-4 grid gap-3 rounded border border-slate-200 bg-slate-50 p-4 text-[13px] sm:grid-cols-2">
            <div><dt class="text-xs text-slate-600">Tổng số mặt hàng</dt><dd class="mt-1"><?= $number(count($items)) ?></dd></div>
            <div><dt class="text-xs text-slate-600">Tổng số lượng hàng tồn theo đơn vị tính</dt>
              <dd class="mt-1"><?= $totalsByUnit ? $escape(implode(', ', array_map(static fn ($unit, $quantity) => $number($quantity) . ' ' . $unit, array_keys($totalsByUnit), $totalsByUnit))) : '0' ?></dd>
            </div>
          </dl>
          <footer class="flex justify-end border-t border-slate-200 p-4"><a class="btn-secondary" href="<?= $escape($listUrl) ?>" data-warehouse-close>Quay lại danh sách kho</a></footer>
        <?php else: ?>
          <form method="post" action="<?= $escape($actionUrl($mode, $selected['code'] ?? '')) ?>" <?= $isEditor ? 'data-warehouse-editor' : '' ?> <?= $isPost && $isEditor ? 'data-warehouse-unsaved' : '' ?>>
            <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
            <input type="hidden" name="action" value="<?= $escape($mode) ?>">
            <?php if ($selected): ?><input type="hidden" name="id" value="<?= $escape($selected['code']) ?>"><?php endif; ?>
            <?php if ($isEditor): ?>
              <div class="grid gap-3 p-4 text-[13px]">
                <?php if ($selected): ?>
                  <dl class="grid gap-2.5 sm:grid-cols-3">
                    <div><dt class="text-slate-600">Tên kho</dt><dd><?= $escape($selected['name']) ?></dd></div>
                    <div><dt class="text-slate-600">Mã kho</dt><dd><?= $escape($selected['code']) ?></dd></div>
                    <div><dt class="text-slate-600">Loại kho</dt><dd><?= $escape(WAREHOUSE_MANAGEMENT_TYPES[$selected['kind']]['label']) ?></dd></div>
                  </dl>
                <?php else: ?>
                  <label class="grid gap-1">Tên kho
                    <input id="warehouse-name" name="name" maxlength="100" required value="<?= $escape($name) ?>"
                           data-types="<?= $escape(json_encode(array_values($warehousePreviews), JSON_UNESCAPED_UNICODE)) ?>"
                           class="rounded border border-slate-300 px-2.5 py-2">
                  </label>
                  <div class="grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1">Mã kho
                      <input id="warehouse-derived-code" readonly value="<?= $escape($preview['code'] ?? $warehousePreviews[$preview['kind'] ?? '']['code'] ?? '') ?>"
                             class="rounded border border-slate-200 bg-slate-100 px-2.5 py-2 text-slate-600">
                    </label>
                    <label class="grid gap-1">Loại kho
                      <input id="warehouse-derived-type" readonly value="<?= $escape($warehousePreviews[$preview['kind'] ?? '']['label'] ?? '') ?>"
                             class="rounded border border-slate-200 bg-slate-100 px-2.5 py-2 text-slate-600">
                    </label>
                  </div>
                <?php endif; ?>
                <label class="grid gap-1">Khu vực
                  <select name="area" required class="rounded border border-slate-300 px-2.5 py-2">
                    <option value="">Chọn khu vực</option>
                    <?php foreach (WAREHOUSE_MANAGEMENT_AREAS as $option): ?>
                      <option value="<?= $escape($option) ?>" <?= $area === $option ? 'selected' : '' ?>><?= $escape($option) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="grid gap-1">Sức chứa
                  <input name="capacity" type="number" min="<?= max(1, $stock) ?>" max="2147483647" step="1" required value="<?= $escape($capacity) ?>" class="rounded border border-slate-300 px-2.5 py-2">
                </label>
                <?php if ($selected): ?><p class="text-xs text-slate-600">Lượng hàng đang lưu <?= $number($stock) ?></p><?php endif; ?>
                <label class="grid gap-1">Nhân viên phụ trách
                  <select name="employee" required class="rounded border border-slate-300 px-2.5 py-2">
                    <option value="">Chọn nhân viên</option>
                    <?php foreach ($employees as $worker): ?>
                      <option value="<?= $escape($worker['ma_tai_khoan']) ?>" <?= $employeeId === $worker['ma_tai_khoan'] ? 'selected' : '' ?>>
                        <?= $escape($worker['ten_dang_nhap'] . ' · ' . $worker['ten_nhan_vien']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <dl class="rounded border border-slate-200 bg-slate-100 px-2.5 py-2"><dt class="text-xs text-slate-600">Trạng thái</dt><dd class="mt-1"><?= $selected ? $statusLabel($selected) : 'Hoạt động' ?></dd></dl>
              </div>
            <?php else: ?>
              <div class="grid gap-2 p-4 text-sm">
                <p><?= $escape($code . ' · ' . $selected['name']) ?></p>
                <p>Trạng thái hiện tại · <?= $statusLabel($selected) ?></p>
                <p>Số lượng hàng tồn · <?= $number($stock) ?></p>
                <?php if ($stock > 0): ?>
                  <p class="rounded border border-red-200 bg-red-50 p-3 text-red-800" role="alert">Vui lòng điều chuyển hết tồn kho trước khi ngừng hoạt động.</p>
                <?php elseif ($selected['active']): ?>
                  <p>Bạn có muốn ngừng hoạt động kho này?</p>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">
              <a class="btn-secondary" href="<?= $escape($listUrl) ?>" data-warehouse-close><?= $noStop ? 'Quay lại danh sách kho' : 'Hủy' ?></a>
              <?php if (!$noStop): ?><button type="submit" class="btn-primary"><?= match ($mode) { 'add' => 'Lưu', 'edit' => 'Xác nhận cập nhật', 'stop' => 'Xác nhận' } ?></button><?php endif; ?>
            </footer>
          </form>
        <?php endif; ?>
      </dialog>
      <?php if ($isEditor): ?>
        <dialog id="warehouse-discard" aria-labelledby="warehouse-discard-title"
                class="fixed inset-0 m-auto w-[92vw] max-w-md rounded-md border border-slate-300 bg-white p-0 text-slate-800 shadow-lg backdrop:bg-slate-900/50">
          <header class="table-card-header"><h2 class="table-card-title" id="warehouse-discard-title">Hủy thay đổi</h2></header>
          <p class="p-4 text-sm">Bạn có muốn hủy thay đổi chưa lưu?</p>
          <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-200 p-4">
            <button type="button" class="btn-secondary" data-warehouse-continue>Tiếp tục chỉnh sửa</button>
            <a href="<?= $escape($listUrl) ?>" class="btn-primary">Xác nhận hủy</a>
          </footer>
        </dialog>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
