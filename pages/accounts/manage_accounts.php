<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

// Phân quyền: Quản trị viên
if (!isAdmin()) {
    header('Location: /warehouse/pages/dashboard.php');
    exit;
}

$user = getCurrentUser();
$initials = getUserInitials($user['name']);
$db = getDB();

// Truy vấn dữ liệu tài khoản cần đưa lên trang quản lý.
try {
    $stmtUsers = $db->query("
        SELECT u.*, w.name AS warehouse_name 
        FROM users u 
        LEFT JOIN warehouses w ON u.warehouse_id = w.id 
        ORDER BY u.created_at ASC
    ");
    $userList = $stmtUsers->fetchAll();
} catch (Exception $e) {
    $userList = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản lý tài khoản — Quản Trị Hệ Thống</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
</head>
<body>

<!-- SIDEBAR -->
<?php $activePage = 'accounts'; require __DIR__ . '/../../includes/sidebar.php'; ?>

<div id="overlay" onclick="closeSidebar()"></div>

<!-- MAIN WRAPPER -->
<div id="main-wrap">
  <?php renderTopbar([['label' => 'Quản lý tài khoản']], 'Quản trị viên'); ?>

  <main class="dashboard-main dashboard-main-wide">
    <section class="action-box">
      <div>
        <h3 class="action-title">
          <i class="fa-solid fa-users-gear" style="color: #B91C1C;"></i>
          Danh sách tài khoản hệ thống
        </h3>
      </div>
      <div>
        <button type="button" class="btn-secondary btn-sm" onclick="window.history.length > 1 ? window.history.back() : (window.location.href='/warehouse/pages/dashboard.php')">
          <i class="fa-solid fa-arrow-left text-xs"></i>
          Quay lại
        </button>
      </div>
    </section>

    <section class="table-card">
      <div class="table-card-header">
        <div class="table-card-title">
          <i class="fa-solid fa-id-card" style="color: #B91C1C;"></i>
          Tài khoản hiện có (<?= count($userList) ?>)
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Mã người dùng</th>
              <th>Họ và tên</th>
              <th>Tên đăng nhập</th>
              <th>Vai trò</th>
              <th>Kho phụ trách</th>
              <th>Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userList as $u): ?>
              <tr>
                <td class="font-bold text-gray-900"><?= htmlspecialchars($u['id']) ?></td>
                <td class="font-bold text-gray-800"><?= htmlspecialchars($u['full_name']) ?></td>
                <td class="text-gray-700"><?= htmlspecialchars($u['username']) ?></td>
                <td>
                  <span class="<?= getRoleBadgeClass($u['role']) ?>">
                    <?= getRoleLabel($u['role']) ?>
                  </span>
                </td>
                <td class="font-medium text-gray-800">
                  <?= $u['warehouse_name'] ? htmlspecialchars($u['warehouse_name']) : '<span class="text-gray-400 italic">Toàn hệ thống</span>' ?>
                </td>
                <td>
                  <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-green-50 text-green-700 border border-green-200">
                    <i class="fa-solid fa-circle-check text-[10px] mr-1"></i>
                    Đang hoạt động
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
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

