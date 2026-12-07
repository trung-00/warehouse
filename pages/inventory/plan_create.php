<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/inventory_planning.php';
requireDirector();

$user = getCurrentUser();
$db = getDB();
$activePage = 'inventory-plan-create';
$title = 'Lập kế hoạch kiểm kê';
$path = appUrl('/pages/inventory/plan_create.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$day = static fn ($value) => date('d/m/Y', strtotime($value));
$today = date('Y-m-d');
$planned = $text($_POST['planned'] ?? null);
$codes = $_POST['warehouses'] ?? [];
$codes = is_array($codes) ? array_values(array_unique(array_filter($codes, 'is_string'))) : [];
sort($codes);
$mode = $text($_POST['mode'] ?? 'dinhky');
$items = [];
if ($mode === 'dotxuat' && is_array($_POST['items'] ?? null)) {
    foreach ($_POST['items'] as $warehouseCode => $selectedItems) {
        if (!is_array($selectedItems)) continue;
        $items[$warehouseCode] = array_values(array_unique(array_filter($selectedItems, 'is_string')));
        sort($items[$warehouseCode]);
    }
    ksort($items);
}
$warehouses = inventoryPlanningWarehouses($db);
$workers = inventoryPlanningWorkers($db);
$worker = array_key_first($workers);
$catalog = $stockRows = [];
foreach (inventoryPlanningLots($db, array_keys($warehouses)) as $lot) {
    $stockRows[$lot['MaKho']][] = $lot;
    $catalog[$lot['MaKho']][$lot['MaHangHoa']] = $lot['TenHangHoa'];
}
$types = ['nguyen_lieu' => 'Kho nguyên liệu', 'thanh_pham' => 'Kho thành phẩm', 'loi' => 'Kho thành phẩm lỗi'];
$groups = [];
foreach ($warehouses as $warehouse) $groups[$warehouse['kind']][] = $warehouse;
$csrf = $_SESSION['inventory_planning_csrf'] ??= bin2hex(random_bytes(32));
$success = $_SESSION['inventory_planning_success'] ?? null;
unset($_SESSION['inventory_planning_success']);
$rows = [];
$preview = $error = '';
$loaded = false;
$submitted = $text($_POST['action'] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
        }
        if (!isset(INVENTORY_PLAN_MODES[$mode])) throw new DomainException('Chọn phạm vi kiểm kê hợp lệ.');
        inventoryPlanningValidate($planned, $codes, $warehouses);
        if ($worker === null) throw new DomainException('Chưa có nhân viên kiểm kê đang hoạt động để phân công.');
        if ($submitted === 'save') {
            $sessionPreview = $_SESSION['inventory_planning_preview'] ?? null;
            if (!$sessionPreview || $sessionPreview['user'] !== $user['id'] || $sessionPreview['date'] !== $planned
                || $sessionPreview['warehouses'] !== $codes || ($sessionPreview['mode'] ?? null) !== $mode
                || ($sessionPreview['items'] ?? null) !== $items
                || !hash_equals($sessionPreview['token'], $text($_POST['preview'] ?? null))) {
                throw new DomainException('Vui lòng lấy lại danh sách kiểm kê trước khi xác nhận.');
            }
            $_SESSION['inventory_planning_success'] = saveInventoryPlans($db, $user['id'], $planned, $codes, $mode, $items, $sessionPreview);
            unset($_SESSION['inventory_planning_preview']);
            header('Location: ' . $path, true, 303);
            exit;
        }
        if ($submitted !== 'preview') throw new DomainException('Thao tác lập kế hoạch không hợp lệ.');
        unset($_SESSION['inventory_planning_preview']);
        foreach ($codes as $code) {
            foreach ($stockRows[$code] ?? [] as $lot) $rows[] = $lot;
        }
        $rows = inventoryPlanningScope($rows, $mode, $codes, $items);
        $loaded = true;
        if ($rows) {
            $preview = bin2hex(random_bytes(32));
            $_SESSION['inventory_planning_preview'] = [
                'token' => $preview, 'date' => $planned, 'warehouses' => $codes, 'user' => $user['id'],
                'mode' => $mode, 'items' => $items, 'worker' => $worker, 'lots' => array_column($rows, 'MaLo'),
            ];
        }
    } catch (DomainException $exception) {
        if (http_response_code() < 400) http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = 'Không thể lưu kế hoạch kiểm kê. Vui lòng thử lại.';
    }
}
$withLots = array_unique(array_column($rows, 'MaKho'));
$notStocked = array_diff($codes, $withLots);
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
  <script src="<?= $escape(appUrl('/assets/js/inventory_planning.js') . '?v=' . filemtime(__DIR__ . '/../../assets/js/inventory_planning.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($error): ?><p class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= $escape($error) ?></p><?php endif; ?>

    <form method="post" action="<?= $escape($path) ?>" id="inventory-planning-form">
      <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
      <input type="hidden" name="preview" value="<?= $escape($preview) ?>">
      <section class="table-card" aria-labelledby="inventory-planning-info">
        <header class="table-card-header"><h2 id="inventory-planning-info" class="table-card-title">Thông tin kế hoạch kiểm kê</h2></header>
        <div class="px-4 pt-4">
          <label class="grid gap-1 text-[13px]">Phạm vi kiểm kê
            <select name="mode" id="inventory-planning-mode" class="w-full rounded border border-slate-300 bg-white px-2.5 py-2">
              <option value="dinhky" <?= $mode === 'dinhky' ? 'selected' : '' ?>>Kiểm kê định kỳ – Toàn bộ hàng hóa theo kho</option>
              <option value="dotxuat" <?= $mode === 'dotxuat' ? 'selected' : '' ?>>Kiểm kê đột xuất – Mặt hàng được chọn theo kho</option>
            </select>
          </label>
        </div>
        <div class="grid gap-3 p-4 sm:grid-cols-2">
          <div class="grid gap-1 text-[13px]">
            <label for="inventory-planning-date">Thời gian dự kiến kiểm kê</label>
            <div class="flex max-w-sm gap-2">
              <input id="inventory-planning-date" type="date" name="planned" min="<?= $escape($today) ?>" value="<?= $escape($planned) ?>" required class="min-w-0 flex-1 rounded border border-slate-300 bg-white px-2.5 py-2">
              <button type="button" class="btn-secondary" id="inventory-planning-calendar" hidden>
                <i class="fa-regular fa-calendar" aria-hidden="true"></i> Lịch
              </button>
            </div>
          </div>
          <label class="grid gap-1 text-[13px]">Ngày lập
            <input type="text" readonly value="<?= $escape($day($today)) ?>" class="max-w-sm rounded border border-slate-200 bg-slate-100 px-2.5 py-2 text-slate-600">
          </label>
        </div>
        <fieldset class="px-4 pb-4">
          <legend class="px-0 text-[13px] font-medium">Kho cần kiểm kê</legend>
          <label class="mb-3 mt-2 flex items-center gap-2 text-[13px]"><input type="checkbox" id="inventory-planning-all" class="accent-blue-700"> Tất cả các kho đang hoạt động</label>
          <div class="grid gap-3 md:grid-cols-3">
            <?php foreach ($types as $kind => $label): ?>
              <fieldset data-warehouse-group class="rounded border border-slate-200 px-3 pb-2">
                <legend class="px-1 text-[13px]">
                  <label class="flex items-center gap-2"><input type="checkbox" data-warehouse-group-toggle class="accent-blue-700" <?= empty($groups[$kind]) ? 'disabled' : '' ?>> <?= $escape($label) ?></label>
                </legend>
                <?php foreach ($groups[$kind] ?? [] as $warehouse): ?>
                  <label class="my-2 flex items-start gap-2 text-[13px]">
                    <input type="checkbox" name="warehouses[]" value="<?= $escape($warehouse['code']) ?>" data-warehouse-choice class="mt-0.5 accent-blue-700" <?= in_array($warehouse['code'], $codes, true) ? 'checked' : '' ?>>
                    <?= $escape($warehouse['code'] . ' · ' . $warehouse['name']) ?>
                  </label>
                <?php endforeach; ?>
                <?php if (empty($groups[$kind])): ?><p class="my-2 text-xs text-slate-500">Không có kho đang hoạt động.</p><?php endif; ?>
              </fieldset>
            <?php endforeach; ?>
          </div>
          <p id="inventory-planning-scope" class="mt-3 text-xs text-slate-600" role="status">Đã chọn <?= count($codes) ?> / <?= count($warehouses) ?> kho</p>
        </fieldset>
        <section id="inventory-planning-goods" <?= $mode === 'dotxuat' ? '' : 'hidden' ?> class="border-t border-slate-200 p-4">
          <h3 class="mb-3 text-sm font-medium">Chọn mặt hàng cần kiểm kê theo từng kho</h3>
          <p id="inventory-planning-goods-empty" <?= $codes ? 'hidden' : '' ?> class="text-xs text-slate-600">Chọn kho để xem mặt hàng có lô còn tồn.</p>
          <div class="grid gap-3 md:grid-cols-3">
            <?php foreach ($warehouses as $code => $warehouse): ?>
              <?php $visible = $mode === 'dotxuat' && in_array($code, $codes, true); ?>
              <fieldset data-goods-warehouse="<?= $escape($code) ?>" <?= $visible ? '' : 'hidden disabled' ?> class="min-w-0 rounded border border-slate-200 px-3 pb-2">
                <legend class="px-1 text-[13px]"><?= $escape($code . ' · ' . $warehouse['name']) ?></legend>
                <div class="max-h-64 overflow-y-auto">
                  <?php foreach ($catalog[$code] ?? [] as $item => $itemName): ?>
                    <label class="my-2 flex items-start gap-2 text-[13px]">
                      <input type="checkbox" name="items[<?= $escape($code) ?>][]" value="<?= $escape($item) ?>" class="mt-0.5 accent-blue-700"
                             <?= in_array($item, $items[$code] ?? [], true) ? 'checked' : '' ?>>
                      <?= $escape($item . ' · ' . $itemName) ?>
                    </label>
                  <?php endforeach; ?>
                  <?php if (empty($catalog[$code])): ?><p class="my-2 text-xs text-slate-500">Kho chưa có mặt hàng còn tồn.</p><?php endif; ?>
                </div>
              </fieldset>
            <?php endforeach; ?>
          </div>
        </section>
        <footer class="flex justify-end border-t border-slate-200 px-4 py-3"><button name="action" value="preview" type="submit" class="btn-primary">Lấy danh sách kiểm kê</button></footer>
      </section>

      <?php if ($loaded): ?>
        <section class="table-card" id="inventory-planning-results" aria-labelledby="inventory-planning-results-title">
          <header class="table-card-header"><h2 class="table-card-title" id="inventory-planning-results-title">Danh sách hàng hóa, lô hàng cần kiểm kê</h2></header>
          <dl class="flex flex-wrap gap-4 px-4 py-3 text-[13px]" aria-live="polite">
            <div class="flex gap-1"><dt>Số mặt hàng</dt><dd><?= count(array_unique(array_column($rows, 'MaHangHoa'))) ?></dd></div>
            <div class="flex gap-1"><dt>Số dòng</dt><dd><?= count($rows) ?></dd></div>
          </dl>
          <?php if ($notStocked): ?>
            <p class="px-4 pb-3 text-xs text-slate-600">Kho chưa có lô tồn và chưa được lập kế hoạch · <?= $escape(implode(', ', $notStocked)) ?></p>
          <?php endif; ?>
          <?php if ($rows): ?>
            <div class="overflow-x-auto">
              <table class="custom-table min-w-[930px]">
                <thead><tr>
                  <th scope="col">STT</th><th scope="col">Mã kho</th><th scope="col">Tên kho</th><th scope="col">Mã hàng hóa</th>
                  <th scope="col">Tên hàng hóa</th><th scope="col">Loại hàng hóa</th><th scope="col">Mã lô</th><th scope="col">Người được phân công</th>
                </tr></thead>
                <tbody>
                  <?php foreach ($rows as $index => $row): ?>
                    <tr>
                      <td><?= $index + 1 ?></td><td><?= $escape($row['MaKho']) ?></td><td><?= $escape($warehouses[$row['MaKho']]['name']) ?></td>
                      <td><?= $escape($row['MaHangHoa']) ?></td><td><?= $escape($row['TenHangHoa']) ?></td><td><?= $escape($warehouses[$row['MaKho']]['kind'] === 'loi' ? 'Thành phẩm lỗi' : $row['LoaiHang']) ?></td><td><?= $escape($row['MaLo']) ?></td>
                      <td><?= $escape($workers[$worker]) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <footer class="flex justify-end border-t border-slate-200 px-4 py-3"><button name="action" value="save" type="submit" class="btn-primary">Xác nhận tạo kế hoạch</button></footer>
          <?php else: ?>
            <p class="px-4 pb-4 text-sm text-slate-600">Không có lô hàng còn tồn trong các kho đã chọn.</p>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </form>

    <?php if ($success): ?>
      <dialog id="inventory-planning-success" aria-labelledby="inventory-planning-success-title" open class="fixed inset-0 m-auto max-h-[90vh] w-[93vw] max-w-3xl overflow-y-auto rounded-md border border-slate-300 bg-white p-0 shadow-lg backdrop:bg-slate-900/50">
        <header class="table-card-header"><h2 class="table-card-title" id="inventory-planning-success-title">Lập kế hoạch kiểm kê thành công</h2></header>
        <div class="grid gap-3 p-4 text-sm">
          <dl class="grid gap-2 sm:grid-cols-3">
            <div><dt class="text-xs text-slate-600">Ngày lập</dt><dd><?= $escape($day($success['created'])) ?></dd></div>
            <div><dt class="text-xs text-slate-600">Ngày dự kiến</dt><dd><?= $escape($day($success['date'])) ?></dd></div>
            <div><dt class="text-xs text-slate-600">Số mặt hàng</dt><dd><?= count($success['goods']) ?></dd></div>
            <div><dt class="text-xs text-slate-600">Phạm vi kiểm kê</dt><dd><?= $escape(($success['mode'] ?? '') . (!empty($success['all']) ? ' · Toàn bộ kho' : '')) ?></dd></div>
            <div><dt class="text-xs text-slate-600">Người được phân công</dt><dd><?= $escape($success['worker'] ?? '—') ?></dd></div>
          </dl>
          <ul class="grid gap-1 rounded border border-slate-200 bg-slate-50 p-3">
            <?php foreach ($success['plans'] as $entry): ?><li><?= $escape($entry['code'] . ' · ' . $entry['name']) ?></li><?php endforeach; ?>
          </ul>
        </div>
        <div class="table-card-header"><h3 class="table-card-title">Danh sách mặt hàng cần kiểm kê</h3></div>
        <div class="max-h-64 overflow-auto">
          <table class="custom-table"><thead><tr><th scope="col">STT</th><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th></tr></thead>
            <tbody><?php $index = 0; foreach ($success['goods'] as $code => $name): ?><tr><td><?= ++$index ?></td><td><?= $escape($code) ?></td><td><?= $escape($name) ?></td></tr><?php endforeach; ?></tbody>
          </table>
        </div>
        <footer class="flex justify-end border-t border-slate-200 p-4"><a class="btn-primary" href="<?= $escape($path) ?>" id="inventory-planning-close">Đóng</a></footer>
      </dialog>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
