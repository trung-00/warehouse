<?php
require_once __DIR__ . '/../../includes/auth.php';
requireDirector();

$user = getCurrentUser();
$activePage = 'inventory-review';
$title = 'Phê duyệt chênh lệch kiểm kê';
$detailPath = appUrl('/pages/inventory/detail.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$notice = $_SESSION['inventory_review_notice'] ?? null;
unset($_SESSION['inventory_review_notice']);

$reports = getDB()->query("
    SELECT MaBienBanKiemKe, MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe
    FROM bien_ban_kiem_ke
    WHERE TrangThai = 'Chờ phê duyệt'
    ORDER BY NgayLap DESC, MaBienBanKiemKe DESC
")->fetchAll();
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
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/inventory_review.css')) ?>">
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide inventory-review">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($notice): ?>
      <p class="inventory-review-feedback <?= $notice['success'] ? 'is-success' : 'is-error' ?>" role="<?= $notice['success'] ? 'status' : 'alert' ?>">
        <?= $escape($notice['message']) ?>
      </p>
    <?php endif; ?>
    <section class="table-card" aria-labelledby="inventory-queue">
      <header class="table-card-header">
        <h2 class="table-card-title" id="inventory-queue">
          Biên bản kiểm kê chờ phê duyệt <span class="inventory-review-count"><?= count($reports) ?></span>
        </h2>
      </header>
      <?php if (!$reports): ?>
        <div class="inventory-review-empty">
          <p>Không có biên bản chênh lệch nào cần phê duyệt.</p>
          <a class="btn-secondary" href="<?= $escape(appUrl('/pages/dashboard.php')) ?>">Quay lại trang chủ</a>
        </div>
      <?php else: ?>
        <div class="inventory-review-scroll">
          <table class="custom-table">
            <thead><tr>
              <th scope="col">Mã biên bản kiểm kê</th>
              <th scope="col">Mã kế hoạch kiểm kê</th>
              <th scope="col">Tên kế hoạch kiểm kê</th>
              <th scope="col">Phạm vi kiểm kê</th>
              <th scope="col" class="inventory-review-actions-col">Thao tác</th>
            </tr></thead>
            <tbody>
              <?php foreach ($reports as $report):
                  $code = $report['MaBienBanKiemKe'];
                  $detailUrl = $detailPath . '?id=' . rawurlencode($code);
              ?>
                <tr>
                  <td><a class="inventory-review-link" href="<?= $escape($detailUrl) ?>"><?= $escape($code) ?></a></td>
                  <td><?= $escape($report['MaKeHoachKiemKe']) ?></td>
                  <td><?= $escape($report['TenKeHoachKiemKe']) ?></td>
                  <td><?= $escape($report['PhamViKiemKe']) ?></td>
                  <td class="inventory-review-actions-col"><a class="btn-primary" href="<?= $escape($detailUrl) ?>" aria-label="<?= $escape('Xem xét biên bản ' . $code) ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Xem xét</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <footer class="inventory-review-footer">Hiển thị <?= count($reports) ?> biên bản</footer>
      <?php endif; ?>
    </section>
  </main>
</div>
</body>
</html>
