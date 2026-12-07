<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/inventory_review.php';
requireDirector();

$user = getCurrentUser();
$activePage = 'inventory-review';
$title = 'Phê duyệt chênh lệch kiểm kê';
$listUrl = appUrl('/pages/inventory/audit_reports.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$code = $text($_GET['id'] ?? null);
$detailUrl = appUrl('/pages/inventory/detail.php') . '?id=' . rawurlencode($code);

$db = getDB();
$lookup = $db->prepare('SELECT * FROM bien_ban_kiem_ke WHERE MaBienBanKiemKe = ?');
$lookup->execute([$code]);
$report = $lookup->fetch();
if (!$report) {
    if ($code !== '') {
        $_SESSION['inventory_review_notice'] = ['success' => false, 'message' => 'Không tìm thấy biên bản kiểm kê.'];
    }
    header('Location: ' . $listUrl);
    exit;
}

$csrf = $_SESSION['inventory_review_csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$opinion = $reason = $other = '';
$reopenReject = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision = $text($_POST['decision'] ?? null);
    $opinion = $text($_POST['opinion'] ?? null);
    $reason = $text($_POST['reason'] ?? null);
    $other = $text($_POST['other'] ?? null);
    $reopenReject = $decision === 'reject';
    try {
        if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new DomainException('Vui lòng chọn thao tác xử lý biên bản.');
        }
        if (mb_strlen($opinion) > 2000 || mb_strlen($other) > 2000) {
            throw new DomainException('Ý kiến chỉ đạo và lý do bổ sung phải có tối đa 2.000 ký tự.');
        }
        if ($reopenReject && !in_array($reason, INVENTORY_REJECTION_REASONS, true)) {
            throw new DomainException('Vui lòng chọn lý do từ chối.');
        }
        if ($reopenReject && $reason === 'Lý do khác' && $other === '') {
            throw new DomainException('Vui lòng nhập nội dung lý do từ chối.');
        }

        reviewInventoryReport($db, $code, $user, !$reopenReject, $opinion,
            $reopenReject ? $reason : null, $reopenReject && $reason === 'Lý do khác' ? $other : null);
        $_SESSION['inventory_review_notice'] = [
            'success' => true,
            'message' => $reopenReject
                ? "Đã từ chối biên bản {$code}. Tồn kho được giữ nguyên."
                : "Đã phê duyệt biên bản {$code} và ghi nhận số liệu kiểm kê.",
        ];
        header('Location: ' . $listUrl, true, 303);
        exit;
    } catch (DomainException $exception) {
        if (http_response_code() < 400) http_response_code(422);
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = 'Không thể lưu kết quả xét duyệt. Vui lòng thử lại.';
    }
    $lookup->execute([$code]);
    $report = $lookup->fetch() ?: $report;
}

$pending = $report['TrangThai'] === 'Chờ phê duyệt';
$itemsQuery = $db->prepare("
    SELECT MatHang, TenHang, TenLo, DonViTinh, TonHeThong, ThucTe
    FROM chi_tiet_bien_ban_kiem_ke
    WHERE MaBienBanKiemKe = ? AND ThucTe <> TonHeThong
    ORDER BY ma_chi_tiet
");
$itemsQuery->execute([$code]);
$items = $itemsQuery->fetchAll();

$reasonsQuery = $db->prepare("
    SELECT MaNguyenNhan, TenNguyenNhan, MoTaNguyenNhan
    FROM nguyen_nhan_chenh_lech WHERE MaBienBanKiemKe = ? ORDER BY MaNguyenNhan
");
$reasonsQuery->execute([$code]);
$reasons = $reasonsQuery->fetchAll();
$facts = [
    'Mã biên bản kiểm kê' => $report['MaBienBanKiemKe'],
    'Mã kế hoạch kiểm kê' => $report['MaKeHoachKiemKe'],
    'Tên kế hoạch kiểm kê' => $report['TenKeHoachKiemKe'],
    'Phạm vi kiểm kê' => $report['PhamViKiemKe'],
];
$number = static fn ($value) => number_format((int)$value, 0, ',', '.');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($code) ?> — <?= $escape($title) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/inventory_review.css')) ?>">
  <?php if ($pending): ?><script src="<?= $escape(appUrl('/assets/js/inventory_review.js')) ?>" defer></script><?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title, 'url' => $listUrl], ['label' => $code]]); ?>
  <main class="dashboard-main dashboard-main-wide inventory-review">
    <header class="inventory-review-page-header">
      <h1 class="dash-section-title"><?= $pending ? 'Xem xét biên bản' : 'Chi tiết biên bản' ?> <?= $escape($code) ?></h1>
      <a class="btn-secondary" href="<?= $escape($listUrl) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại danh sách</a>
    </header>
    <?php if ($error !== '' && !($pending && $reopenReject)): ?>
      <p class="inventory-review-feedback is-error" role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <section class="table-card" aria-labelledby="inventory-report-title">
      <header class="table-card-header inventory-review-panel-header">
        <h2 class="table-card-title" id="inventory-report-title"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Biên bản kiểm kê <?= $escape($code) ?></h2>
        <span class="inventory-review-count"><?= $escape($report['TrangThai']) ?></span>
      </header>
      <dl class="inventory-review-facts">
        <?php foreach ($facts as $label => $value): ?>
          <div><dt><?= $escape($label) ?></dt><dd><?= $escape($value) ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <div class="table-card-header inventory-review-subheader">
        <h3 class="table-card-title"><i class="fa-solid fa-list-check" aria-hidden="true"></i> Chi tiết biên bản kiểm kê</h3>
        <span><?= count($items) ?> dòng chênh lệch</span>
      </div>
      <?php if ($items): ?>
        <div class="inventory-review-scroll">
          <table class="custom-table inventory-review-detail-table">
            <thead><tr>
              <th scope="col">STT</th><th scope="col">Mặt hàng</th><th scope="col">Tên hàng</th><th scope="col">Tên lô</th><th scope="col">Đơn vị tính</th>
              <th scope="col" class="inventory-review-number">Tồn hệ thống</th>
              <th scope="col" class="inventory-review-number">Thực tế</th>
              <th scope="col" class="inventory-review-number">Chênh lệch</th>
            </tr></thead>
            <tbody>
              <?php foreach ($items as $index => $item):
                  $difference = (int)$item['ThucTe'] - (int)$item['TonHeThong'];
              ?>
                <tr>
                  <td><?= $index + 1 ?></td><td><?= $escape($item['MatHang']) ?></td><td><?= $escape($item['TenHang']) ?></td>
                  <td><?= $escape($item['TenLo']) ?></td><td><?= $escape($item['DonViTinh']) ?></td>
                  <td class="inventory-review-number"><?= $number($item['TonHeThong']) ?></td>
                  <td class="inventory-review-number"><?= $number($item['ThucTe']) ?></td>
                  <td class="inventory-review-number"><span class="<?= $difference > 0 ? 'inventory-review-gain' : 'inventory-review-loss' ?>"><?= $difference > 0 ? '+' : '' ?><?= $number($difference) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="inventory-review-empty">Biên bản không có dòng chênh lệch.</p>
      <?php endif; ?>
      <div class="table-card-header inventory-review-subheader">
        <h3 class="table-card-title"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Nguyên nhân chênh lệch</h3>
        <span><?= count($reasons) ?> nguyên nhân</span>
      </div>
      <?php if ($reasons): ?>
        <div class="inventory-review-scroll">
          <table class="custom-table inventory-review-detail-table">
            <thead><tr><th scope="col">Mã nguyên nhân</th><th scope="col">Tên nguyên nhân</th><th scope="col">Mô tả nguyên nhân</th></tr></thead>
            <tbody>
              <?php foreach ($reasons as $entry): ?>
                <tr><td><?= $escape($entry['MaNguyenNhan']) ?></td><td><?= $escape($entry['TenNguyenNhan']) ?></td><td class="inventory-review-explanation"><?= $escape($entry['MoTaNguyenNhan']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="inventory-review-empty">Chưa có nguyên nhân chênh lệch được ghi nhận.</p>
      <?php endif; ?>
      <?php if ($report['GhiChu']): ?>
        <div class="inventory-review-field"><span>Ghi chú kiểm kê</span><p class="inventory-review-explanation"><?= $escape($report['GhiChu']) ?></p></div>
      <?php endif; ?>
      <?php if ($pending): ?>
        <form method="post" action="<?= $escape($detailUrl) ?>" id="inventory-approve">
          <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
          <input type="hidden" name="decision" value="approve">
          <div class="inventory-review-field">
            <label for="inventory-opinion">Ý kiến chỉ đạo</label>
            <textarea id="inventory-opinion" name="opinion" rows="3" maxlength="2000"><?= $escape($opinion) ?></textarea>
          </div>
          <p class="inventory-review-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Phê duyệt sẽ cập nhật tồn kho theo số liệu kiểm kê. Khi từ chối, tồn kho được giữ nguyên.</p>
          <footer class="inventory-review-footer">
            <span>Người duyệt · <?= $escape($user['name']) ?></span>
            <div class="inventory-review-actions">
              <button type="button" id="inventory-open-reject" class="btn-secondary inventory-review-reject">Từ chối</button>
              <button type="submit" class="btn-primary"><i class="fa-solid fa-check" aria-hidden="true"></i> Phê duyệt</button>
            </div>
          </footer>
        </form>
      <?php elseif ($report['NguoiDuyet']): ?>
        <dl class="inventory-review-facts">
          <div><dt>Người duyệt</dt><dd><?= $escape($report['NguoiDuyet']) ?></dd></div>
          <div><dt>Thời gian duyệt</dt><dd><?= $report['ThoiGianDuyet'] ? date('d/m/Y H:i', strtotime($report['ThoiGianDuyet'])) : '—' ?></dd></div>
          <div><dt>Ý kiến chỉ đạo</dt><dd><?= $escape($report['YKienChiDao'] ?? '—') ?></dd></div>
          <?php if ($report['LyDoTuChoi']): ?>
            <div><dt>Lý do từ chối</dt><dd><?= $escape($report['NoiDungLyDoKhac'] ?: $report['LyDoTuChoi']) ?></dd></div>
          <?php endif; ?>
        </dl>
      <?php endif; ?>
    </section>
    <?php if ($pending): ?>
      <dialog class="inventory-review-dialog" id="inventory-reject-dialog" aria-labelledby="inventory-reject-title" <?= $reopenReject ? 'data-reopen' : '' ?>>
        <form method="post" action="<?= $escape($detailUrl) ?>">
          <header class="table-card-header inventory-review-panel-header">
            <h2 class="table-card-title" id="inventory-reject-title">Từ chối biên bản kiểm kê</h2>
            <button type="button" class="inventory-review-close" data-close-reject aria-label="Đóng">×</button>
          </header>
          <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
          <input type="hidden" name="decision" value="reject">
          <input type="hidden" name="opinion" value="<?= $escape($opinion) ?>">
          <?php if ($reopenReject && $error !== ''): ?><p class="inventory-review-feedback is-error" role="alert"><?= $escape($error) ?></p><?php endif; ?>
          <div class="inventory-review-field">
            <label for="inventory-reason">Lý do từ chối</label>
            <select id="inventory-reason" name="reason" required>
              <option value="">Chọn lý do từ chối</option>
              <?php foreach (INVENTORY_REJECTION_REASONS as $option): ?>
                <option value="<?= $escape($option) ?>" <?= $reason === $option ? 'selected' : '' ?>><?= $escape($option) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="inventory-review-field" id="inventory-other-reason" hidden>
            <label for="inventory-other">Nội dung lý do khác</label>
            <textarea id="inventory-other" name="other" rows="3" maxlength="2000" disabled><?= $escape($other) ?></textarea>
          </div>
          <footer class="inventory-review-footer">
            <div class="inventory-review-actions">
              <button type="button" class="btn-secondary" data-close-reject>Đóng</button>
              <button type="submit" class="btn-primary">Xác nhận</button>
            </div>
          </footer>
        </form>
      </dialog>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
