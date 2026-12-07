<?php
if (!isset($pageUrl, $mode)) {
    http_response_code(404);
    return;
}
$inputClass = 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm';
$codeLinkClass = 'whitespace-nowrap text-blue-700 underline underline-offset-2 hover:text-blue-900';
$breadcrumbs = [['label' => $title]];
if ($mode !== 'list') {
    $breadcrumbs = [['label' => $title, 'url' => $listUrl], ['label' => $mode === 'create' ? 'Báo cáo mới' : 'Chi tiết sự cố']];
}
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
  <?php if ($mode === 'detail'): ?>
    <link rel="stylesheet" href="<?= appUrl('/assets/css/incident_details.css') ?>">
  <?php endif; ?>
  <script src="<?= appUrl('/assets/js/incidents.js') ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($breadcrumbs, $isReporter ? null : 'Bộ phận quản lý kho'); ?>
  <main class="dashboard-main dashboard-main-wide<?= $mode === 'detail' ? ' incident-detail-page' : '' ?>">
    <h1 class="dash-section-title"><?=
        $e(match ($mode) {
            'create' => 'Báo cáo sự cố mới',
            'detail' => $incident ? 'Sự cố ' . $incident['id'] : 'Chi tiết sự cố',
            default => $title,
        })
    ?></h1>
    <?php if ($error !== ''): ?>
      <p role="alert" class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700"><?= $e($error) ?></p>
    <?php endif; ?>
    <?php if ($notice !== ''): ?>
      <p role="status" class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700"><?= $e($notice) ?></p>
    <?php endif; ?>

    <?php if ($mode === 'list'): ?>
      <section class="table-card">
        <?php if ($openCount !== null): ?>
          <div class="table-card-header">
            <p class="text-sm text-slate-700">
              Sự cố chưa xử lý <span class="ml-1 rounded bg-blue-50 px-2 py-1 font-semibold text-blue-800"><?= $formatQuantity($openCount) ?></span>
            </p>
          </div>
        <?php endif; ?>
        <form method="get" action="<?= $e($pageUrl) ?>" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4" data-auto-filter>
          <input type="hidden" name="sort" value="<?= $e($filters['sort']) ?>">
          <input type="hidden" name="direction" value="<?= $e($filters['direction']) ?>">
          <label class="min-w-[180px] flex-1 text-sm font-semibold">Mã sự cố hoặc tên hàng
            <input type="search" name="q" maxlength="150" class="<?= $inputClass ?>" value="<?= $e($filters['q']) ?>">
          </label>
          <?php if (!$isReporter): ?>
            <label class="text-sm font-semibold">Kho
              <select name="warehouse" class="<?= $inputClass ?>">
                <option value="">Tất cả kho</option>
                <?php foreach ($incidentWarehouses as $warehouse): ?>
                  <option value="<?= $e($warehouse['ma_kho']) ?>" <?= $warehouse['ma_kho'] === $filters['warehouse'] ? 'selected' : '' ?>><?= $e($warehouse['ten_kho']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php endif; ?>
          <label class="text-sm font-semibold">Trạng thái
            <select name="status" class="<?= $inputClass ?>">
              <option value="">Tất cả</option>
              <?php foreach (INCIDENT_STATUSES as $status): ?>
                <option value="<?= $e($status) ?>" <?= $status === $filters['status'] ? 'selected' : '' ?>><?= $e($status) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="text-sm font-semibold">Loại sự cố
            <select name="type" class="<?= $inputClass ?>">
              <option value="">Tất cả</option>
              <?php foreach (INCIDENT_TYPES as $type): ?>
                <option value="<?= $e($type) ?>" <?= $type === $filters['type'] ? 'selected' : '' ?>><?= $e($type) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php if ($isReporter): ?>
            <a class="btn-primary" href="<?= $e($url(['mode' => 'create'])) ?>">Báo cáo sự cố</a>
          <?php endif; ?>
        </form>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <?php foreach (['code' => 'Mã sự cố', 'date' => 'Ngày báo cáo'] as $column => $label):
                    $isSorted = $filters['sort'] === $column;
                    $ascending = $filters['direction'] === 'asc';
                    $next = $isSorted && !$ascending ? 'asc' : 'desc';
                    $icon = $isSorted ? ($ascending ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort';
                    $sortLabel = 'Sắp xếp theo ' . mb_strtolower($label) . ($next === 'asc' ? ' tăng dần' : ' giảm dần');
                ?>
                  <th scope="col"<?= $isSorted ? ' aria-sort="' . ($ascending ? 'ascending' : 'descending') . '"' : '' ?>>
                    <span class="inline-flex items-center gap-1 whitespace-nowrap">
                      <?= $e($label) ?>
                      <a class="inline-flex h-7 w-7 items-center justify-center rounded border border-slate-200 bg-white text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-blue-700"
                         href="<?= $e($url(['sort' => $column, 'direction' => $next])) ?>"
                         aria-label="<?= $e($sortLabel) ?>" title="<?= $e($sortLabel) ?>">
                        <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                      </a>
                    </span>
                  </th>
                <?php endforeach; ?>
                <th>Kho</th><th>Mã lô hàng</th><th>Tên hàng hóa</th><th>Loại sự cố</th><th>Số lượng ảnh hưởng</th><th>Đơn vị tính</th><th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <?php $detailUrl = $url(['id' => $row['id']]); ?>
                <tr>
                  <td><a class="<?= $codeLinkClass ?>" href="<?= $e($detailUrl) ?>"><?= $e($row['id']) ?></a></td>
                  <td class="whitespace-nowrap"><?= $formatReportDate($row['report_date'], $row['created_at']) ?></td>
                  <td><?= $e($row['warehouse_name']) ?></td>
                  <td><a class="<?= $codeLinkClass ?>" href="<?= $e($detailUrl) ?>#incident-lot"><?= $e($row['batch_code']) ?></a></td>
                  <td><?= $e($row['batch_name']) ?></td>
                  <td class="text-red-700"><?= $e($row['incident_name']) ?></td>
                  <td><?= $formatQuantity($row['affected_quantity']) ?></td>
                  <td><?= $e($row['unit']) ?></td>
                  <td><?= renderStatusBadge($row['status']) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$rows && $error === ''): ?>
                <tr><td colspan="9" class="py-8 text-center text-slate-500">Không có sự cố phù hợp.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($mode === 'create'): ?>
      <section class="table-card p-4 sm:p-6">
        <dl class="mb-4 grid gap-3 rounded-md bg-slate-50 p-3 text-sm sm:grid-cols-2">
          <div><dt class="text-slate-500">Kho xảy ra sự cố</dt><dd class="font-semibold"><?= $e($user['warehouse_name']) ?></dd></div>
          <div><dt class="text-slate-500">Ngày báo cáo</dt><dd class="font-semibold"><?= date('d/m/Y') ?></dd></div>
        </dl>
        <form action="<?= $e($formUrl) ?>" method="post" data-incident-report class="space-y-4">
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="action" value="create_incident">
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold">Lô hàng
              <select name="batch_code" class="<?= $inputClass ?>" required>
                <option value=""><?= $lots ? 'Chọn lô hàng' : 'Kho chưa có lô hàng còn tồn' ?></option>
                <?php foreach ($lots as $lot): ?>
                  <option value="<?= $e($lot['MaLo']) ?>"
                          data-expiry="<?= $e($formatDate($lot['HanSuDung'])) ?>"
                          data-stock="<?= (int)$lot['SoLuongTon'] ?>" data-unit="<?= $e($lot['DonViTinh']) ?>"
                          <?= incidentValue($input, 'batch_code') === $lot['MaLo'] ? 'selected' : '' ?>>
                    <?= $e($lot['MaLo'] . ' — ' . $lot['TenHangHoa']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="text-sm font-semibold">Loại sự cố
              <select name="incident_name" class="<?= $inputClass ?>" required>
                <option value="">Chọn loại sự cố</option>
                <?php foreach (INCIDENT_TYPES as $type): ?>
                  <option value="<?= $e($type) ?>" <?= incidentValue($input, 'incident_name') === $type ? 'selected' : '' ?>><?= $e($type) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="text-sm font-semibold">Số lượng ảnh hưởng
              <input name="affected_quantity" type="number" min="1" step="1" class="<?= $inputClass ?>" value="<?= $e(incidentValue($input, 'affected_quantity')) ?>" required>
            </label>
            <label class="text-sm font-semibold">Đơn vị tính
              <select name="unit" class="<?= $inputClass ?>" required>
                <option value="">Chọn đơn vị tính</option>
                <?php foreach (INCIDENT_UNITS[$lots[0]['warehouse_type'] ?? ''] ?? [] as $unit): ?>
                  <option value="<?= $e($unit) ?>"<?= incidentValue($input, 'unit') === $unit ? ' selected' : '' ?>><?= $e($unit) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <p data-incident-lot-summary class="sm:col-span-2 text-sm text-slate-600" aria-live="polite"></p>
          </div>
          <label class="block text-sm font-semibold">Mô tả sự cố
            <textarea name="description" rows="4" maxlength="4000" class="<?= $inputClass ?>" required><?= $e(incidentValue($input, 'description')) ?></textarea>
          </label>
          <div class="flex flex-wrap justify-end gap-2">
            <a href="<?= $e($listUrl) ?>" class="btn-secondary" data-incident-cancel>Hủy</a>
            <button class="btn-primary" <?= $lots ? '' : 'disabled' ?>>Gửi báo cáo</button>
          </div>
        </form>
      </section>
    <?php elseif ($incident): ?>
      <?php
      $status = $incident['status'];
      $expiry = $formatDate($incident['lot_expiry']);
      $days = $incident['days_at_report'];
      if ($days !== null && $incident['incident_name'] === 'Gần hết hạn' && $days > 0) {
          $expiry .= ' (còn ' . $days . ' ngày lúc báo cáo)';
      } elseif ($days !== null && $incident['incident_name'] === 'Hết hạn' && $days < 0) {
          $expiry .= ' (quá hạn ' . abs($days) . ' ngày lúc báo cáo)';
      }
      $information = [
          'Mã sự cố' => $incident['id'],
          'Ngày báo cáo' => $formatReportDate($incident['report_date'], $incident['created_at']),
          'Kho xảy ra sự cố' => $incident['warehouse_name'],
          'Mã lô hàng' => $incident['batch_code'],
          'Tên hàng hóa' => $incident['batch_name'],
          'Nhóm hàng' => $incident['product_type'],
          'Loại sự cố' => $incident['incident_name'],
          'Số lượng ảnh hưởng' => $formatQuantity($incident['affected_quantity']),
          'Đơn vị tính' => $incident['unit'],
          'Hạn sử dụng' => $expiry,
      ];
      $stockInformation = [
          'Mã lô hàng' => $incident['batch_code'],
          'Tên hàng hóa' => $incident['batch_name'],
          'Kho' => $incident['warehouse_name'],
          'Hạn sử dụng' => $formatDate($incident['stock_expiry'] ?? $incident['lot_expiry']),
          'Tồn của lô' => $incident['lot_stock'] !== null ? $formatQuantity($incident['lot_stock']) . ' ' . $incident['lot_unit'] : 'Chưa có dữ liệu',
      ];
      if ($incident['lot_stock'] !== null) {
          $stockInformation['Ngày nhập'] = $formatDate($incident['lot_received_on']);
          $stockInformation['Ngày sản xuất'] = $formatDate($incident['lot_produced_on']);
      }
      if ($isReporter) {
          $stockInformation['Cập nhật tồn kho'] = incidentStockMessage(
              $incident, $incident['stock_deducted'] !== null ? (int)$incident['stock_deducted'] : null,
              $status === 'Hoàn thành'
          );
      }
      $processingNotes = array_filter([
          'Hướng xử lý' => $incident['solution'],
          'Ghi chú xử lý' => $incident['solution_note'],
          'Kết quả xử lý' => $incident['completion_note'],
          'Lý do yêu cầu xử lý lại' => $incident['rejection_note'],
      ], static fn ($note): bool => $note !== null && $note !== '');
      ?>
      <section class="table-card space-y-4 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <?= renderStatusBadge($status) ?>
          <a href="<?= $e($listUrl) ?>" class="btn-secondary btn-sm">Quay lại danh sách</a>
        </div>
        <section aria-labelledby="incident-information-title">
          <h2 id="incident-information-title" class="incident-detail-heading">Thông tin sự cố</h2>
          <dl class="incident-detail-grid">
            <?php foreach ($information as $label => $value): ?>
              <div class="incident-detail-cell">
                <dt><?= $e($label) ?></dt>
                <dd<?= $label === 'Loại sự cố' ? ' class="incident-detail-danger"' : '' ?>>
                  <?php if ($label === 'Mã lô hàng'): ?>
                    <a class="<?= $codeLinkClass ?>" href="#incident-lot"><?= $e($value) ?></a>
                  <?php else: ?>
                    <?= $e($value) ?>
                  <?php endif; ?>
                </dd>
              </div>
            <?php endforeach; ?>
            <div class="incident-detail-cell incident-detail-cell--text">
              <dt>Mô tả sự cố</dt>
              <dd><?= $e($incident['description'] ?? '—') ?></dd>
            </div>
          </dl>
        </section>
        <section id="incident-lot" tabindex="-1" class="scroll-mt-24" aria-labelledby="incident-stock-title">
          <h2 id="incident-stock-title" class="incident-detail-heading">Thông tin lô hàng</h2>
          <dl class="incident-detail-grid incident-detail-grid--stock">
            <?php foreach ($stockInformation as $label => $value): ?>
              <div class="incident-detail-cell">
                <dt><?= $e($label) ?></dt>
                <dd><?= $e($value) ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
          <?php if ($incident['lot_expired']): ?>
            <p class="mt-2 rounded bg-amber-50 p-3 text-sm text-amber-800">Lô đã hết hạn và bị khóa xuất kho thông thường.</p>
          <?php endif; ?>
        </section>
        <?php if ($isReporter && $processingNotes): ?>
          <section aria-labelledby="incident-processing-title">
            <h2 id="incident-processing-title" class="incident-detail-heading">Thông tin xử lý</h2>
            <dl class="incident-detail-grid">
              <?php foreach ($processingNotes as $label => $note): ?>
                <div class="incident-detail-cell incident-detail-cell--text">
                  <dt><?= $e($label) ?></dt>
                  <dd><?= $e($note) ?></dd>
                </div>
              <?php endforeach; ?>
            </dl>
          </section>
        <?php endif; ?>
        <?php if (!$isReporter && $status === 'Chờ duyệt'): ?>
          <form action="<?= $e($formUrl) ?>" method="post" class="space-y-3 border-t border-slate-200 pt-4">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <label class="block text-sm">Hướng xử lý
              <select name="solution" class="<?= $inputClass ?>" required>
                <option value="">Chọn hướng xử lý</option>
                <?php foreach (array_keys(incidentSolutionOptions($incident)) as $solution): ?>
                  <option value="<?= $e($solution) ?>" <?= incidentValue($input, 'solution') === $solution ? 'selected' : '' ?>><?= $e($solution) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="block text-sm">Ghi chú xử lý (nếu có)
              <textarea name="solution_note" rows="3" class="<?= $inputClass ?>"><?= $e(incidentValue($input, 'solution_note')) ?></textarea>
            </label>
            <button name="action" value="assign_solution" class="btn-primary">Xác nhận hướng xử lý</button>
          </form>
        <?php elseif ($isReporter && $status === 'Đang thực hiện' && $incident['reported_by'] === $user['id']): ?>
          <form action="<?= $e($formUrl) ?>" method="post" class="space-y-3 border-t border-slate-200 pt-4">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <label class="block text-sm">Kết quả xử lý
              <textarea name="completion_note" rows="4" maxlength="4000" class="<?= $inputClass ?>" required><?= $e(incidentValue($input, 'completion_note')) ?></textarea>
            </label>
            <button name="action" value="report_complete" class="btn-primary">Báo hoàn thành</button>
          </form>
        <?php elseif (!$isReporter && $status === 'Chờ xác nhận'): ?>
          <form action="<?= $e($formUrl) ?>" method="post" data-incident-review class="space-y-3 border-t border-slate-200 pt-4">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <dl class="incident-detail-grid">
              <?php foreach (['Hướng xử lý đã duyệt' => $incident['solution'], 'Kết quả nhân viên báo cáo' => $incident['completion_note']] as $label => $value): ?>
                <div class="incident-detail-cell incident-detail-cell--text">
                  <dt><?= $e($label) ?></dt>
                  <dd><?= $e($value ?? '—') ?></dd>
                </div>
              <?php endforeach; ?>
            </dl>
            <label class="block text-sm">Lý do nếu yêu cầu xử lý lại
              <textarea name="rejection_note" rows="3" maxlength="4000" class="<?= $inputClass ?>"><?= $e(incidentValue($input, 'rejection_note')) ?></textarea>
            </label>
            <div class="flex flex-wrap gap-2">
              <button name="action" value="request_rework" class="btn-secondary">Yêu cầu xử lý lại</button>
              <button name="action" value="confirm_completed" class="btn-primary">Xác nhận hoàn thành</button>
            </div>
          </form>
        <?php elseif ($status !== 'Hoàn thành'): ?>
          <p class="rounded bg-slate-50 p-3 text-sm text-slate-600"><?= $e(match ($status) {
              'Chờ duyệt' => 'Đang chờ Bộ phận quản lý kho duyệt hướng xử lý.',
              'Đang thực hiện' => 'Đang chờ nhân viên đã báo cáo sự cố gửi kết quả xử lý.',
              default => 'Đang chờ Bộ phận quản lý kho xác nhận kết quả.',
          }) ?></p>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <a href="<?= $e($listUrl) ?>" class="btn-secondary">Quay lại danh sách</a>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
