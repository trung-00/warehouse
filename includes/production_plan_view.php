<?php
if (!isset($pageUrl, $mode)) {
    http_response_code(404);
    return;
}

$e = static fn ($value): string => htmlspecialchars(is_scalar($value) ? (string)$value : '', ENT_QUOTES, 'UTF-8');
$number = static fn ($value): string => rtrim(rtrim(number_format((float)$value, 6, ',', '.'), '0'), ',');
$date = static fn ($value): string => date('d/m/Y', strtotime($value));
$field = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm';
$isWorkspace = $mode === 'import' || ($mode === 'work' && $plan);
$isDetail = $mode === 'detail' && $plan;
$items = $plan['items'] ?? [];
$title = $mode === 'detail' ? 'Chi tiết kế hoạch sản xuất' : 'Lập kế hoạch sản xuất';
$breadcrumbs = [['label' => 'Lập kế hoạch sản xuất', 'url' => $pageUrl]];
if ($mode !== 'list') {
    $breadcrumbs[] = ['label' => $mode === 'detail' ? 'Chi tiết kế hoạch' : 'Nhập từ Excel'];
}
$workUrl = $link(['id' => $id, 'mode' => 'work']);
$requestMaterial = $mode === 'work' && $plan && !$plan['confirmed_at'] ? ($pending[$materialCode] ?? null) : null;
$statusText = $plan && $plan['confirmed_at'] ? 'Đã xác nhận' : 'Chờ xử lý';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($title) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/dashboard.css') ?>">
  <?php if ($isWorkspace): ?>
    <script src="<?= appUrl('/assets/vendor/sheetjs/xlsx.full.min.js') ?>" defer></script>
    <script src="<?= appUrl('/assets/js/production_plan.js') ?>" defer></script>
  <?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($breadcrumbs, 'Bộ phận lập kế hoạch'); ?>
  <main class="dashboard-main dashboard-main-wide">
    <header class="mb-4 flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="dash-section-title"><i class="fa-solid fa-calendar-days mr-2" aria-hidden="true"></i><?= $e($title) ?></h1>
        <?php if ($isWorkspace): ?>
          <p class="mt-1 text-sm text-slate-600">Nhập file Excel để tính nhu cầu nguyên vật liệu và đối chiếu tồn kho.</p>
        <?php elseif ($isDetail): ?>
          <p class="mt-1 text-sm text-slate-600">Thông tin kế hoạch, thành phẩm và nguyên vật liệu dự kiến sử dụng.</p>
        <?php endif; ?>
      </div>
      <?php if ($mode !== 'list'): ?>
        <div class="flex flex-wrap gap-2">
          <a class="btn-secondary" href="<?= $e($pageUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Danh sách kế hoạch</a>
          <?php if ($isWorkspace): ?>
            <button type="button" data-production-template class="btn-secondary"><i class="fa-solid fa-download" aria-hidden="true"></i> Tải file Excel mẫu</button>
            <button type="button" data-production-picker class="btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nhập file Excel</button>
          <?php elseif ($isDetail && !$plan['confirmed_at']): ?>
            <a class="btn-primary" href="<?= $e($workUrl) ?>">Tiếp tục xử lý</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </header>
    <?php if ($notice): ?><p class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error && !$requestMaterial): ?><p class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <?php if ($mode === 'list'): ?>
      <section class="table-card">
        <div class="table-card-header">
          <h2 class="table-card-title"><i class="fa-solid fa-filter" aria-hidden="true"></i> Tìm kiếm và bộ lọc kế hoạch</h2>
          <a class="btn-primary" href="<?= $e($link(['mode' => 'import'])) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nhập từ Excel</a>
        </div>
        <form method="get" action="<?= $e($pageUrl) ?>" class="flex flex-wrap items-end gap-3 p-4" data-auto-filter>
          <label class="min-w-[160px] flex-1 text-sm font-semibold">Mã kế hoạch
            <input type="search" name="q" maxlength="30" value="<?= $e($filters['q']) ?>" class="<?= $field ?>">
          </label>
          <label class="text-sm font-semibold">Tháng
            <select name="month" class="<?= $field ?>">
              <option value="">Tất cả tháng</option>
              <?php for ($month = 1; $month <= 12; $month++): ?>
                <option value="<?= $month ?>" <?= !$filters['range'] && $filters['month'] === $month ? 'selected' : '' ?>>Tháng <?= $month ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <label class="text-sm font-semibold">Năm
            <select name="year" class="<?= $field ?>">
              <option value="">Tất cả năm</option>
              <?php $years = array_unique([(int)date('Y'), (int)date('Y') - 1, (int)date('Y') - 2, $filters['year']]); rsort($years); ?>
              <?php foreach (array_filter($years) as $year): ?>
                <option value="<?= $year ?>" <?= !$filters['range'] && $filters['year'] === $year ? 'selected' : '' ?>><?= $year ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <a class="btn-secondary" href="<?= $e($pageUrl) ?>">Đặt lại</a>
        </form>
        <nav class="flex flex-wrap items-center gap-2 px-4 pb-4" aria-label="Lọc nhanh theo ngày">
          <span class="text-sm text-slate-600">Lọc nhanh</span>
          <?php foreach (['' => 'Tất cả', 'today' => 'Hôm nay', 'week' => '7 ngày qua', 'month' => 'Tháng này'] as $range => $label):
              $selected = $filters['range'] === $range && ($range !== '' || (!$filters['month'] && !$filters['year']));
          ?>
            <a class="<?= $selected ? 'btn-primary' : 'btn-secondary' ?> btn-sm" <?= $selected ? 'aria-current="true"' : '' ?>
               href="<?= $e($link(array_filter(['q' => $filters['q'], 'range' => $range], static fn (string $value): bool => $value !== ''))) ?>"><?= $e($label) ?></a>
          <?php endforeach; ?>
        </nav>
      </section>
      <section class="table-card">
        <div class="table-card-header">
          <h2 class="table-card-title"><i class="fa-solid fa-list-ul" aria-hidden="true"></i> Danh sách kế hoạch sản xuất</h2>
          <span class="text-sm text-slate-600"><?= count($plans) ?> kế hoạch</span>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>Mã kế hoạch</th><th>Ngày lập</th><th>Số lượng</th><th>Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($plans as $row): ?>
                <tr>
                  <td><?= $e(productionCode((int)$row['id'])) ?></td>
                  <td><?= $date($row['created_at']) ?></td>
                  <td><?= $number($row['quantity_total']) ?></td>
                  <td><a class="btn-secondary btn-sm" href="<?= $e($link(['id' => (int)$row['id']])) ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i> Xem chi tiết</a></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$plans): ?><tr><td colspan="4" class="text-center text-slate-500">Không có kế hoạch phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php else: ?>
      <?php if ($isWorkspace): ?>
        <form action="<?= $e($link(['mode' => 'import'])) ?>" method="post" data-production-import>
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="action" value="import">
          <input type="hidden" name="file_name">
          <input type="hidden" name="plan_items">
          <input type="file" accept=".xlsx,.xls" data-production-file aria-label="Chọn file Excel" hidden>
          <p data-production-import-error class="mb-4 hidden rounded bg-red-50 p-3 text-sm text-red-700" role="alert"></p>
          <details data-production-legacy class="table-card hidden p-4">
            <summary class="cursor-pointer text-sm font-semibold">Khôi phục dữ liệu kế hoạch cũ từ trình duyệt</summary>
            <label class="mt-3 block text-sm">Chọn kế hoạch để mở thành bản nháp
              <select data-production-legacy-choice class="<?= $field ?>"></select>
            </label>
            <button type="button" data-production-restore class="btn-secondary mt-2">Khôi phục dữ liệu thành phẩm</button>
          </details>
          <noscript><p class="mb-4 text-sm text-red-700">Cần bật JavaScript để đọc file Excel trong trình duyệt.</p></noscript>
        </form>
      <?php elseif ($isDetail): ?>
        <section class="table-card">
          <div class="table-card-header"><h2 class="table-card-title"><i class="fa-regular fa-rectangle-list" aria-hidden="true"></i> 1. Thông tin chung kế hoạch</h2></div>
          <dl class="grid gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="text-slate-500">Mã kế hoạch</dt><dd><?= $e(productionCode($id)) ?></dd></div>
            <div><dt class="text-slate-500">Ngày lập</dt><dd><?= $date($plan['created_at']) ?></dd></div>
            <div><dt class="text-slate-500">Người lập</dt><dd><?= $e($user['name']) ?></dd></div>
            <div><dt class="text-slate-500">Trạng thái</dt><dd><?= $e($statusText) ?></dd></div>
          </dl>
        </section>
      <?php endif; ?>

      <?php if ($isWorkspace || $isDetail): ?>
        <section class="table-card">
          <div class="table-card-header">
            <h2 class="table-card-title"><i class="fa-solid fa-table" aria-hidden="true"></i> <?= $isWorkspace ? '1. Dữ liệu từ file Excel' : '2. Chi tiết thành phẩm' ?></h2>
            <?php if ($isWorkspace): ?>
              <span class="break-all text-sm text-slate-600"><?= $plan ? $e(productionCode($id) . ' · ' . $plan['file_name'] . ' · ' . count($items) . ' dòng') : 'Chưa nhập file' ?></span>
            <?php endif; ?>
          </div>
          <div class="overflow-x-auto">
            <table class="custom-table">
              <thead>
                <?php if ($isWorkspace): ?>
                  <tr><th>STT</th><th>Tên hàng hóa</th><th>Số lượng</th><th>Dung tích</th><th>Đơn vị tính</th></tr>
                <?php else: ?>
                  <tr><th>Tên thành phẩm</th><th>Dung tích</th><th>Số lượng cần sản xuất</th><th>Đơn vị tính</th></tr>
                <?php endif; ?>
              </thead>
              <tbody>
                <?php foreach ($items as $index => $item): ?>
                  <tr>
                    <?php if ($isWorkspace): ?><td><?= $index + 1 ?></td><?php endif; ?>
                    <td><?= $e($item['name']) ?></td>
                    <?php if ($isWorkspace): ?><td><?= $number($item['qty']) ?></td><td><?= $e($item['cap']) ?></td>
                    <?php else: ?><td><?= $e($item['cap']) ?></td><td><?= $number($item['qty']) ?></td><?php endif; ?>
                    <td><?= $e($item['unit']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$items): ?><tr><td colspan="<?= $isWorkspace ? 5 : 4 ?>" class="text-center text-slate-500">Chọn file Excel có bốn cột Tên hàng hóa, Số lượng, Dung tích và Đơn vị tính.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
        <section class="table-card">
          <div class="table-card-header">
            <h2 class="table-card-title"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> <?= $isWorkspace ? '2. Nguyên vật liệu cần dùng' : '3. Chi tiết nguyên vật liệu cần sử dụng' ?></h2>
            <?php if ($isWorkspace && $materials): ?><span class="text-sm text-slate-600"><?= count($materials) ?> nguyên vật liệu</span><?php endif; ?>
          </div>
          <div class="overflow-x-auto">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Mã NVL</th><th>Tên nguyên vật liệu</th><th>ĐVT</th>
                  <?php if ($isWorkspace): ?><th>Tồn kho</th><th>Cần dùng</th><th>Thiếu</th><th>Thao tác / Trạng thái</th>
                  <?php else: ?><th>Cần dùng</th><th>Tồn kho</th><?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($materials as $code => $material): ?>
                  <tr class="<?= $isWorkspace && $material['short'] > 0 ? 'bg-red-50 text-red-700' : '' ?>">
                    <td><?= $e($code) ?></td><td><?= $e($material['name']) ?></td><td><?= $e($material['unit']) ?></td>
                    <?php if ($isWorkspace): ?>
                      <td><?= $number($material['stock']) ?></td><td><?= $number($material['need']) ?></td><td><?= $number($material['short']) ?></td>
                      <td>
                        <?php if (isset($requests[$code])): ?>
                          <span class="text-green-700">Đã gửi yêu cầu</span>
                        <?php elseif (!$plan['confirmed_at'] && $material['short'] > 0): ?>
                          <a class="btn-secondary btn-sm" data-production-request
                             data-code="<?= $e($code) ?>" data-name="<?= $e($material['name']) ?>"
                             data-unit="<?= $e($material['unit']) ?>" data-short="<?= $e($material['short']) ?>"
                             href="<?= $e($link(['id' => $id, 'mode' => 'work', 'material' => $code])) ?>#production-request">Yêu cầu nhập kho NL</a>
                        <?php else: ?>—<?php endif; ?>
                      </td>
                    <?php else: ?>
                      <td><?= $number($material['need']) ?></td><td><?= $number($material['stock']) ?></td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$materials): ?>
                  <tr><td colspan="<?= $isWorkspace ? 7 : 5 ?>" class="text-center text-slate-500"><?= $isWorkspace && !$items ? 'Nguyên vật liệu sẽ hiển thị sau khi nhập Excel.' : 'Chưa có dữ liệu nguyên vật liệu.' ?></td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?php if ($isWorkspace): ?>
            <p class="border-t border-slate-200 p-3 text-sm text-slate-600">Nước đã xử lý tính theo dung tích. Mỗi chai dùng 1 chai PET, 1 nắp và 1 nhãn. Nước ngọt cần thêm 0,08 kg đường và 0,005 lít hương liệu cho mỗi lít thành phẩm.</p>
          <?php elseif ($requests): ?>
            <h3 class="border-t border-slate-200 p-4 text-sm font-semibold">Yêu cầu nhập kho đã gửi</h3>
            <div class="overflow-x-auto">
              <table class="custom-table">
                <thead><tr><th>Nguyên vật liệu</th><th>Số lượng</th><th>Ngày cần nhập</th><th>Ghi chú</th></tr></thead>
                <tbody>
                  <?php foreach ($requests as $request): ?>
                    <tr><td><?= $e($request['material_name']) ?></td><td><?= $number($request['quantity']) ?> <?= $e($request['unit']) ?></td>
                        <td><?= $date($request['needed_on']) ?></td><td><?= $e($request['note']) ?></td></tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($isWorkspace): ?>
        <form class="mb-4 flex flex-wrap items-center justify-end gap-3" action="<?= $e($workUrl) ?>" method="post">
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="action" value="confirm">
          <?php if ($pending && $plan && !$plan['confirmed_at']): ?><p class="text-sm text-red-700">Còn <?= count($pending) ?> nguyên liệu thiếu chưa gửi yêu cầu nhập kho.</p><?php endif; ?>
          <button class="btn-primary disabled:opacity-50" <?= !$plan || $plan['confirmed_at'] || !$materials || $pending ? 'disabled' : '' ?>>
            <?= $plan && $plan['confirmed_at'] ? 'Đã xác nhận kế hoạch' : 'Xác nhận lập kế hoạch sản xuất' ?>
          </button>
        </form>
        <?php if ($history): ?>
          <section class="table-card">
            <div class="table-card-header">
              <h2 class="table-card-title"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> 3. Lịch sử lập kế hoạch</h2>
              <span class="text-sm text-slate-600"><?= count($history) ?> kế hoạch</span>
            </div>
            <div class="overflow-x-auto">
              <table class="custom-table">
                <thead><tr><th>Mã kế hoạch</th><th>File Excel</th><th>Thời gian nhập</th><th>Số dòng hàng</th><th>Yêu cầu nhập kho NL</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                  <?php foreach ($history as $entry): ?>
                    <tr>
                      <td><?= $e(productionCode((int)$entry['id'])) ?></td><td><?= $e($entry['file_name']) ?></td>
                      <td><?= date('H:i d/m/Y', strtotime($entry['created_at'])) ?></td>
                      <td><?= (int)$entry['item_count'] ?></td><td><?= (int)$entry['request_count'] ?></td>
                      <td><?= $entry['confirmed_at'] ? 'Đã xác nhận' : 'Chờ xử lý' ?></td>
                      <td><a class="text-blue-700 hover:underline" href="<?= $e($link(['id' => (int)$entry['id']])) ?>">Xem chi tiết</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</div>

<?php if ($mode === 'work' && $plan && !$plan['confirmed_at'] && $pending): ?>
  <dialog id="production-request" class="modal-box w-11/12 p-0 backdrop:bg-slate-800/50"
          aria-labelledby="production-request-title" <?= $requestMaterial ? 'open' : '' ?>>
    <div class="modal-box-header"><h2 id="production-request-title" class="modal-box-title">Yêu cầu nhập kho nguyên vật liệu</h2></div>
    <form action="<?= $e($workUrl) ?>" method="post">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <input type="hidden" name="action" value="send_request">
      <div class="modal-box-body space-y-3">
        <?php if ($error && $requestMaterial): ?><p data-production-request-error class="rounded bg-red-50 p-3 text-sm text-red-700" role="alert"><?= $e($error) ?></p><?php endif; ?>
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="text-sm">
            <span class="block text-slate-600">Mã NVL</span>
            <span id="production-request-material-code"><?= $e($requestMaterial['code'] ?? '') ?></span>
            <input type="hidden" name="material" value="<?= $e($requestMaterial['code'] ?? '') ?>">
          </div>
          <label class="text-sm font-semibold">Tên nguyên vật liệu
            <input name="material_name" class="<?= $field ?>" value="<?= $e($requestMaterial['name'] ?? '') ?>" readonly>
          </label>
          <label class="text-sm font-semibold">Số lượng thiếu
            <input name="material_short" class="<?= $field ?>" value="<?= $e($requestMaterial['short'] ?? '') ?>" readonly>
          </label>
          <label class="text-sm font-semibold">Số lượng cần nhập kho
            <input type="number" name="quantity" min="0.000001" step="any" class="<?= $field ?>" value="<?= $e($input['quantity'] ?? '') ?>" required>
          </label>
          <label class="text-sm font-semibold">Đơn vị tính
            <input name="material_unit" class="<?= $field ?>" value="<?= $e($requestMaterial['unit'] ?? '') ?>" readonly>
          </label>
          <label class="text-sm font-semibold">Ngày cần nhập kho
            <input type="date" name="needed_on" class="<?= $field ?>" value="<?= $e($input['needed_on'] ?? '') ?>" required>
          </label>
        </div>
        <label class="block text-sm font-semibold">Ghi chú cho kho
          <textarea name="note" rows="2" maxlength="2000" class="<?= $field ?>"><?= $e($input['note'] ?? '') ?></textarea>
        </label>
      </div>
      <div class="modal-box-footer">
        <a class="btn-secondary" href="<?= $e($workUrl) ?>" data-production-request-cancel>Hủy</a>
        <button class="btn-primary">Gửi yêu cầu nhập kho NL</button>
      </div>
    </form>
  </dialog>
<?php endif; ?>
</body>
</html>
