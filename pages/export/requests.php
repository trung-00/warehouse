<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/export_helper.php';
// Nạp hàm dùng chung cho chức năng xuất kho trước khi kiểm tra đăng nhập.
requireLogin();

// Phân quyền: Nhân viên kho thực hiện chức năng Lập phiếu xuất kho
if (!isStaff()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$user = getCurrentUser();
$initials = getUserInitials($user['name']);
$maKhoNhanVien = $user['warehouse_id'];

$db = getDB();
$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Lấy danh sách yêu cầu xuất kho được phân công cho kho mà nhân viên đang quản lý
try {
    $stmt = $db->prepare("
        SELECT 
            p.MaPhieuYeuCau,
            p.LoaiYeuCau,
            p.NgayYeuCau,
            p.BoPhanGui,
            p.TrangThaiYeuCau,
            p.MaKho,
            k.TenKho,
            px.MaPhieu AS DaCoPhieuXuat,
            (SELECT COUNT(*) FROM chi_tiet_yeu_cau_xuat_kho ct WHERE ct.MaPhieuYeuCau = p.MaPhieuYeuCau) AS SoMatHang
        FROM yeu_cau_xuat_kho p
        JOIN kho k ON p.MaKho = k.MaKho
        LEFT JOIN phieu_xuat_kho px ON p.MaPhieuYeuCau = px.MaPhieuYeuCau
        WHERE p.MaKho = ?
        ORDER BY p.NgayYeuCau DESC
    ");
    $stmt->execute([$maKhoNhanVien]);
    $yeuCauList = $stmt->fetchAll();
} catch (Exception $e) {
    $yeuCauList = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lập phiếu xuất kho — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/dashboard.css') ?>">
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<?php $activePage = 'export'; require __DIR__ . '/../../includes/sidebar.php'; ?>

<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">

  <!-- Topbar -->
  <?php renderTopbar([['label' => 'Lập phiếu xuất kho']]); ?>

  <!-- Main Content -->
  <main class="dashboard-main dashboard-main-wide">

    <div class="mb-3">
      <button type="button" class="btn-secondary btn-sm" onclick="window.history.length > 1 ? window.history.back() : (window.location.href='<?= appUrl('/pages/dashboard.php') ?>')">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        Quay lại
      </button>
    </div>

    <!-- Flash message -->
    <?php if ($flash_success): ?>
      <div class="alert-box alert-success">
        <i class="fa-solid fa-circle-check mt-0.5 flex-shrink-0"></i>
        <span><?= $flash_success ?></span>
      </div>
    <?php endif; ?>

    <?php if ($flash_error): ?>
      <div class="alert-box alert-danger">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 flex-shrink-0"></i>
        <span><?= htmlspecialchars($flash_error) ?></span>
      </div>
    <?php endif; ?>

    <!-- Bảng danh sách yêu cầu xuất kho -->
    <section class="table-card">
      <div class="table-card-header">
        <div class="table-card-title">
          <i class="fa-solid fa-list-check" style="color: #B91C1C;"></i>
          Danh sách yêu cầu xuất kho cần xử lý (<?= count($yeuCauList) ?> yêu cầu)
        </div>
        <span class="inline-flex items-center gap-2 px-3 py-1.5 bg-gray-100 rounded text-xs font-bold text-gray-700 border border-gray-200">
          <i class="fa-solid fa-warehouse text-red-700"></i>
          Mã kho: <?= htmlspecialchars($maKhoNhanVien) ?>
        </span>
      </div>

      <div class="overflow-x-auto">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Mã phiếu yêu cầu</th>
              <th>Ngày yêu cầu</th>
              <th>Bộ phận gửi</th>
              <th>Kho xuất</th>
              <th>Trạng thái yêu cầu</th>
              <th class="text-center" style="min-width: 180px;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($yeuCauList)): ?>
              <tr>
                <td colspan="6" class="text-center py-6 text-gray-500">
                  Không có yêu cầu xuất kho nào được phân công cho kho này.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($yeuCauList as $yc): ?>
                <tr>
                  <td class="font-bold text-gray-900"><?= htmlspecialchars($yc['MaPhieuYeuCau']) ?></td>
                  <td class="text-gray-700 whitespace-nowrap">
                    <?= date('d/m/Y H:i', strtotime($yc['NgayYeuCau'])) ?>
                  </td>
                  <td class="font-medium text-gray-800"><?= htmlspecialchars($yc['BoPhanGui']) ?></td>
                  <td class="font-medium text-gray-800"><?= htmlspecialchars($yc['TenKho']) ?> (<?= htmlspecialchars($yc['MaKho']) ?>)</td>
                  <td>
                    <?php if ($yc['TrangThaiYeuCau'] === 'Chờ duyệt'): ?>
                      <span class="status-badge status-processing">
                        <i class="fa-solid fa-hourglass-half text-[10px] mr-1"></i>Chờ duyệt
                      </span>
                    <?php elseif ($yc['TrangThaiYeuCau'] === 'Đã duyệt'): ?>
                      <span class="status-badge status-completed">
                        <i class="fa-solid fa-circle-check text-[10px] mr-1"></i>Đã duyệt
                      </span>
                    <?php else: ?>
                      <span class="status-badge status-waiting" style="color: #991B1B; background: #FEE2E2; border-color: #B91C1C;">
                        <i class="fa-solid fa-circle-xmark text-[10px] mr-1"></i>Từ chối
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center whitespace-nowrap">
                    <!-- Thao tác xem chi tiết và lập phiếu -->
                    <?php if ($yc['TrangThaiYeuCau'] === 'Từ chối'): ?>
                      <button type="button" class="btn-secondary btn-sm opacity-60 cursor-not-allowed inline-flex items-center gap-1" title="Yêu cầu đã bị từ chối, không được phép lập phiếu">
                        <i class="fa-solid fa-ban text-xs text-red-600"></i>
                        Đã từ chối
                      </button>
                    <?php elseif (!empty($yc['DaCoPhieuXuat'])): ?>
                      <span class="inline-flex items-center gap-1 text-xs font-bold text-green-700 bg-green-50 px-2.5 py-1 rounded border border-green-200">
                        <i class="fa-solid fa-check-double text-xs"></i>
                        Đã lập: <?= htmlspecialchars($yc['DaCoPhieuXuat']) ?>
                      </span>
                    <?php elseif ($yc['TrangThaiYeuCau'] === 'Đã duyệt'): ?>
                      <a href="<?= appUrl('/pages/export/create.php') ?>?id=<?= urlencode($yc['MaPhieuYeuCau']) ?>"
                         class="btn-primary btn-sm inline-flex items-center gap-1">
                        <i class="fa-solid fa-file-pen text-xs"></i>
                        Lập phiếu xuất kho
                      </a>
                    <?php else: ?>
                      <button type="button" class="btn-secondary btn-sm opacity-60 cursor-not-allowed inline-flex items-center gap-1" title="Chờ quản lý duyệt yêu cầu trước khi lập phiếu">
                        <i class="fa-solid fa-hourglass-half text-xs text-amber-600"></i>
                        Chờ duyệt
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

  </main>
</div>

<script>
  const drop = document.getElementById('userDrop');
  function toggleDrop() {
    drop.style.display = drop.style.display === 'none' || drop.style.display === '' ? 'block' : 'none';
  }
  document.addEventListener('click', (e) => {
    if (!document.getElementById('userDropWrap').contains(e.target)) {
      drop.style.display = 'none';
    }
  });
  function toggleSidebar() {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('overlay');
    sb.classList.toggle('open');
    ov.style.display = sb.classList.contains('open') ? 'block' : 'none';
  }
  function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlay').style.display = 'none';
  }
</script>
</body>
</html>

