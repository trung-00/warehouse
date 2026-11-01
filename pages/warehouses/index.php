<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/init_warehouse_db.php';
requireLogin();

// Phân quyền: Bộ phận quản lý kho (manager) hoặc Quản trị viên (admin)
if (!isManager() && !isAdmin()) {
    header('Location: /warehouse/pages/dashboard.php');
    exit;
}

// Khởi tạo bảng và dữ liệu mẫu nếu cần
initWarehouseDb();
$db = getDB();
$user = getCurrentUser();
$initials = mb_strtoupper(mb_substr($user['name'] ?: 'QL', 0, 1));
$unreadCount = getUnreadNotificationCount($user['role'], $user['id']);

// Helper json response có hỗ trợ tiếng Việt có dấu
function jsonResponse($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// -------------------------------------------------------------------------
// XỬ LÝ AJAX API REQUESTS (JSON)
// -------------------------------------------------------------------------
if (isset($_REQUEST['ajax'])) {
    $action = $_REQUEST['action'] ?? '';

    // 1. LẤY TOÀN BỘ DANH SÁCH KHO & NHÂN VIÊN TỪ MYSQL
    if ($action === 'get_data') {
        try {
            $empStmt = $db->query("SELECT MaNhanVien AS id, COALESCE(TenNhanVien, HoTen) AS name FROM NHANVIENQUANLYKHO ORDER BY MaNhanVien ASC");
            $employees = $empStmt->fetchAll();

            $whStmt = $db->query("
                SELECT 
                    k.MaKho AS id,
                    k.TenKho AS name,
                    k.LoaiKho AS type,
                    COALESCE(k.KhuVuc, '') AS area,
                    CAST(k.SucChua AS UNSIGNED) AS capacity,
                    COALESCE(k.NhanVienPhuTrach, '') AS employee,
                    COALESCE(k.TrangThaiKho, 'Hoạt động') AS status,
                    COALESCE(nv.TenNhanVien, nv.HoTen, '') AS employee_name,
                    COALESCE(SUM(t.SoLuongTon), 0) AS total_stock
                FROM KHO k
                LEFT JOIN NHANVIENQUANLYKHO nv ON k.NhanVienPhuTrach = nv.MaNhanVien
                LEFT JOIN TONKHO t ON k.MaKho = t.MaKho
                GROUP BY k.MaKho, k.TenKho, k.LoaiKho, k.KhuVuc, k.SucChua, k.NhanVienPhuTrach, k.TrangThaiKho, nv.TenNhanVien, nv.HoTen
                ORDER BY k.MaKho ASC
            ");
            $warehouses = $whStmt->fetchAll();

            jsonResponse([
                'success'    => true,
                'warehouses' => $warehouses,
                'employees'  => $employees
            ]);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // 2. XEM CHI TIẾT KHO & DANH SÁCH HÀNG TỒN TỪ BẢNG TONKHO & HANGHOA
    if ($action === 'detail') {
        $id = trim($_GET['id'] ?? '');
        try {
            $stmt = $db->prepare("
                SELECT 
                    k.MaKho AS id,
                    k.TenKho AS name,
                    k.LoaiKho AS type,
                    COALESCE(k.KhuVuc, '—') AS area,
                    CAST(k.SucChua AS UNSIGNED) AS capacity,
                    COALESCE(k.NhanVienPhuTrach, '') AS employee,
                    COALESCE(k.TrangThaiKho, 'Hoạt động') AS status,
                    COALESCE(nv.TenNhanVien, nv.HoTen, 'Chưa phân công') AS employee_name
                FROM KHO k
                LEFT JOIN NHANVIENQUANLYKHO nv ON k.NhanVienPhuTrach = nv.MaNhanVien
                WHERE k.MaKho = ?
            ");
            $stmt->execute([$id]);
            $warehouse = $stmt->fetch();

            if (!$warehouse) {
                jsonResponse(['success' => false, 'error' => 'Không tìm thấy kho.']);
            }

            $stockStmt = $db->prepare("
                SELECT 
                    t.MaHangHoa AS id,
                    h.TenHangHoa AS name,
                    h.DonViTinh AS unit,
                    t.SoLuongTon AS qty
                FROM TONKHO t
                JOIN HANGHOA h ON t.MaHangHoa = h.MaHangHoa
                WHERE t.MaKho = ? AND t.SoLuongTon > 0
                ORDER BY t.MaHangHoa ASC
            ");
            $stockStmt->execute([$id]);
            $stocks = $stockStmt->fetchAll();

            jsonResponse([
                'success'   => true,
                'warehouse' => $warehouse,
                'stock'     => $stocks
            ]);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // 3. THÊM KHO MỚI (LƯU VÀO BẢNG KHO)
    if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = trim($_POST['id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $capacityRaw = trim($_POST['capacity'] ?? '');
        $employee = trim($_POST['employee'] ?? '');

        if ($id === '' || $name === '' || $type === '') {
            jsonResponse(['success' => false, 'error' => 'Vui lòng nhập đầy đủ thông tin kho.']);
        }

        $validTypes = ['Kho nguyên liệu', 'Kho thành phẩm', 'Kho thành phẩm lỗi'];
        if (!in_array($type, $validTypes)) {
            jsonResponse(['success' => false, 'error' => 'Loại kho không hợp lệ.']);
        }

        $checkStmt = $db->prepare("SELECT MaKho FROM KHO WHERE LOWER(MaKho) = LOWER(?)");
        $checkStmt->execute([$id]);
        if ($checkStmt->fetch()) {
            jsonResponse(['success' => false, 'error' => 'Mã kho đã tồn tại. Vui lòng nhập mã kho khác.']);
        }

        if ($capacityRaw === '' || !is_numeric($capacityRaw) || (int)$capacityRaw < 0 || (float)$capacityRaw != (int)$capacityRaw) {
            jsonResponse(['success' => false, 'error' => 'Sức chứa kho không hợp lệ.']);
        }
        $capacity = (int)$capacityRaw;

        if ($employee !== '') {
            $empStmt = $db->prepare("SELECT MaNhanVien FROM NHANVIENQUANLYKHO WHERE MaNhanVien = ?");
            $empStmt->execute([$employee]);
            if (!$empStmt->fetch()) {
                jsonResponse(['success' => false, 'error' => 'Nhân viên phụ trách không tồn tại.']);
            }
        } else {
            $employee = null;
        }

        try {
            $insertStmt = $db->prepare("
                INSERT INTO KHO (MaKho, TenKho, LoaiKho, KhuVuc, SucChua, NhanVienPhuTrach, TrangThaiKho, TrangThai, DiaChi)
                VALUES (?, ?, ?, ?, ?, ?, 'Hoạt động', 'Hoạt động', ?)
            ");
            $address = $area ? ($area . ' - Cụm Kho Công Nghiệp') : 'TP.HCM';
            $insertStmt->execute([$id, $name, $type, $area, $capacity, $employee, $address]);

            $typeMap = [
                'Kho thành phẩm' => 'thanh_pham',
                'Kho nguyên liệu' => 'nguyen_lieu',
                'Kho thành phẩm lỗi' => 'loi'
            ];
            $whStmt = $db->prepare("
                INSERT INTO warehouses (id, name, type, address)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE name = VALUES(name), type = VALUES(type), address = VALUES(address)
            ");
            $whStmt->execute([$id, $name, $typeMap[$type] ?? 'thanh_pham', $address]);

            jsonResponse(['success' => true, 'message' => 'Thêm kho mới thành công!']);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => 'Lỗi CSDL khi lưu kho: ' . $e->getMessage()]);
        }
    }

    // 4. CẬP NHẬT THÔNG TIN KHO (KHÔNG THAY ĐỔI MÃ KHO, KHÔNG ĐỔI TRẠNG THÁI TẠI ĐÂY)
    if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = trim($_POST['id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $capacityRaw = trim($_POST['capacity'] ?? '');
        $employee = trim($_POST['employee'] ?? '');

        $checkStmt = $db->prepare("SELECT * FROM KHO WHERE MaKho = ?");
        $checkStmt->execute([$id]);
        $warehouse = $checkStmt->fetch();
        if (!$warehouse) {
            jsonResponse(['success' => false, 'error' => 'Không tìm thấy kho.']);
        }

        if ($name === '' || $type === '') {
            jsonResponse(['success' => false, 'error' => 'Vui lòng nhập đầy đủ thông tin kho.']);
        }

        $validTypes = ['Kho nguyên liệu', 'Kho thành phẩm', 'Kho thành phẩm lỗi'];
        if (!in_array($type, $validTypes)) {
            jsonResponse(['success' => false, 'error' => 'Loại kho không hợp lệ.']);
        }

        if ($capacityRaw === '' || !is_numeric($capacityRaw) || (int)$capacityRaw < 0 || (float)$capacityRaw != (int)$capacityRaw) {
            jsonResponse(['success' => false, 'error' => 'Sức chứa kho không hợp lệ.']);
        }
        $capacity = (int)$capacityRaw;

        if ($employee !== '') {
            $empStmt = $db->prepare("SELECT MaNhanVien FROM NHANVIENQUANLYKHO WHERE MaNhanVien = ?");
            $empStmt->execute([$employee]);
            if (!$empStmt->fetch()) {
                jsonResponse(['success' => false, 'error' => 'Nhân viên phụ trách không tồn tại.']);
            }
        } else {
            $employee = null;
        }

        try {
            $updateStmt = $db->prepare("
                UPDATE KHO 
                SET TenKho = ?, LoaiKho = ?, KhuVuc = ?, SucChua = ?, NhanVienPhuTrach = ?
                WHERE MaKho = ?
            ");
            $updateStmt->execute([$name, $type, $area, $capacity, $employee, $id]);

            $typeMap = [
                'Kho thành phẩm' => 'thanh_pham',
                'Kho nguyên liệu' => 'nguyen_lieu',
                'Kho thành phẩm lỗi' => 'loi'
            ];
            $whStmt = $db->prepare("UPDATE warehouses SET name = ?, type = ? WHERE id = ?");
            $whStmt->execute([$name, $typeMap[$type] ?? 'thanh_pham', $id]);

            jsonResponse(['success' => true, 'message' => 'Cập nhật thông tin kho thành công!']);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => 'Lỗi CSDL khi cập nhật: ' . $e->getMessage()]);
        }
    }

    // 5. KIỂM TRA ĐIỀU KIỆN NGỪNG HOẠT ĐỘNG (KIỂM TRA SỐ LƯỢNG TỒN BẢNG TONKHO)
    if ($action === 'check_stop') {
        $id = trim($_GET['id'] ?? '');
        try {
            $stmt = $db->prepare("SELECT MaKho, TenKho, TrangThaiKho FROM KHO WHERE MaKho = ?");
            $stmt->execute([$id]);
            $wh = $stmt->fetch();

            if (!$wh) {
                jsonResponse(['success' => false, 'error' => 'Không tìm thấy kho.']);
            }

            if ($wh['TrangThaiKho'] !== 'Hoạt động') {
                jsonResponse(['success' => false, 'error' => 'Kho này đã ngừng hoạt động.']);
            }

            $stockStmt = $db->prepare("SELECT COALESCE(SUM(SoLuongTon), 0) AS total_stock FROM TONKHO WHERE MaKho = ?");
            $stockStmt->execute([$id]);
            $totalStock = (int)$stockStmt->fetchColumn();

            jsonResponse([
                'success'     => true,
                'warehouse'   => $wh,
                'total_stock' => $totalStock
            ]);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // 6. XÁC NHẬN NGỪNG HOẠT ĐỘNG KHO (UPDATE TRẠNG THÁI THÀNH 'Ngừng hoạt động')
    if ($action === 'confirm_stop' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = trim($_POST['id'] ?? '');

        try {
            $stmt = $db->prepare("SELECT MaKho, TenKho, TrangThaiKho FROM KHO WHERE MaKho = ?");
            $stmt->execute([$id]);
            $wh = $stmt->fetch();

            if (!$wh) {
                jsonResponse(['success' => false, 'error' => 'Không tìm thấy kho.']);
            }

            $stockStmt = $db->prepare("SELECT COALESCE(SUM(SoLuongTon), 0) AS total_stock FROM TONKHO WHERE MaKho = ?");
            $stockStmt->execute([$id]);
            $totalStock = (int)$stockStmt->fetchColumn();

            if ($totalStock > 0) {
                jsonResponse([
                    'success' => false,
                    'error'   => 'Không thể ngừng hoạt động kho do vẫn còn hàng hóa tồn. Vui lòng điều chuyển hết hàng hóa trước khi thực hiện.'
                ]);
            }

            $updateStmt = $db->prepare("
                UPDATE KHO 
                SET TrangThaiKho = 'Ngừng hoạt động', TrangThai = 'Ngừng hoạt động'
                WHERE MaKho = ?
            ");
            $updateStmt->execute([$id]);

            jsonResponse(['success' => true, 'message' => 'Cập nhật trạng thái kho thành công!']);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
    }

    // 7. KHÔI PHỤC DỮ LIỆU MẪU
    if ($action === 'reset_sample' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            initWarehouseDb();
            $db->exec("
                UPDATE KHO SET TrangThaiKho = 'Hoạt động', TrangThai = 'Hoạt động' WHERE MaKho IN ('KTP01', 'KTP02', 'KTP03', 'KNL01', 'KNL02');
                UPDATE KHO SET TrangThaiKho = 'Ngừng hoạt động', TrangThai = 'Ngừng hoạt động' WHERE MaKho = 'KTPL01';
            ");
            jsonResponse(['success' => true, 'message' => 'Đã khôi phục dữ liệu mẫu thành công.']);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    jsonResponse(['success' => false, 'error' => 'Action không hợp lệ']);
}

// Lấy dữ liệu khởi tạo
$empStmt = $db->query("SELECT MaNhanVien AS id, COALESCE(TenNhanVien, HoTen) AS name FROM NHANVIENQUANLYKHO ORDER BY MaNhanVien ASC");
$initialEmployees = $empStmt->fetchAll();

$whStmt = $db->query("
    SELECT 
        k.MaKho AS id,
        k.TenKho AS name,
        k.LoaiKho AS type,
        COALESCE(k.KhuVuc, '') AS area,
        CAST(k.SucChua AS UNSIGNED) AS capacity,
        COALESCE(k.NhanVienPhuTrach, '') AS employee,
        COALESCE(k.TrangThaiKho, 'Hoạt động') AS status,
        COALESCE(nv.TenNhanVien, nv.HoTen, '') AS employee_name,
        COALESCE(SUM(t.SoLuongTon), 0) AS total_stock
    FROM KHO k
    LEFT JOIN NHANVIENQUANLYKHO nv ON k.NhanVienPhuTrach = nv.MaNhanVien
    LEFT JOIN TONKHO t ON k.MaKho = t.MaKho
    GROUP BY k.MaKho, k.TenKho, k.LoaiKho, k.KhuVuc, k.SucChua, k.NhanVienPhuTrach, k.TrangThaiKho, nv.TenNhanVien, nv.HoTen
    ORDER BY k.MaKho ASC
");
$initialWarehouses = $whStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản lý danh sách kho — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
  <style>
    /* Điều chỉnh nhẹ đồng bộ typography & không đổ bóng */
    .table-card {
      background: #FFFFFF;
      border-radius: 8px;
      border: 1px solid #E5E7EB;
      overflow: hidden;
      margin-bottom: 24px;
    }
    .custom-table th {
      background: #F9FAFB;
      color: #374151;
      font-weight: bold;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      padding: 12px 14px;
      border-bottom: 1px solid #E5E7EB;
      white-space: nowrap;
    }
    .custom-table td {
      padding: 12px 14px;
      border-bottom: 1px solid #E5E7EB;
      color: #1F2937;
      vertical-align: middle;
      font-size: 13px;
    }
    .custom-table tbody tr:hover {
      background: #F9FAFB;
    }
    .toast-container {
      position: fixed;
      right: 24px;
      bottom: 24px;
      z-index: 60;
    }
  </style>
</head>
<body>

<!-- ═══════════════ SIDEBAR (Đồng bộ toàn hệ thống) ═══════════════ -->
<aside id="sidebar">
  <div class="sidebar-brand">
    <img src="/warehouse/assets/images/logo-icon.svg" alt="Logo" class="w-8 h-8 flex-shrink-0" />
    <div class="min-w-0">
      <div class="sidebar-title">Quản Lý Kho</div>
      <div class="sidebar-subtitle">Hệ thống chuỗi kho</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">Tổng quan</div>
    <a href="/warehouse/pages/dashboard.php" class="nav-item">
      <i class="fa-solid fa-house"></i>
      <span>Trang chủ</span>
    </a>

    <div class="nav-section">Quản lý kho bãi</div>
    <a href="/warehouse/pages/warehouses/index.php" class="nav-item active">
      <i class="fa-solid fa-warehouse"></i>
      <span>Quản lý danh sách kho</span>
    </a>
    <a href="/warehouse/pages/shelves/index.php" class="nav-item">
      <i class="fa-solid fa-cubes-stacked"></i>
      <span>Quản lý kệ kho</span>
    </a>

    <div class="nav-section">Kiểm kê kho</div>
    <a href="/warehouse/pages/inventory/explain.php" class="nav-item">
      <i class="fa-solid fa-scale-unbalanced-flip"></i>
      <span>Giải trình chênh lệch</span>
    </a>

    <div class="nav-section">Sự cố kho</div>
    <a href="/warehouse/pages/incidents/handle.php" class="nav-item">
      <i class="fa-solid fa-screwdriver-wrench"></i>
      <span>Xử lý sự cố</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="/warehouse/auth/logout.php" class="nav-item sidebar-logout-btn">
      <i class="fa-solid fa-arrow-right-from-bracket"></i>
      <span>Đăng xuất</span>
    </a>
  </div>
</aside>

<!-- Màn mờ mobile -->
<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">

  <!-- Topbar chuẩn của hệ thống -->
  <header id="topbar">
    <button onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded hover:bg-gray-100 text-gray-700 mr-1">
      <i class="fa-solid fa-bars text-base"></i>
    </button>

    <div class="flex items-center gap-1.5 text-sm flex-1 min-w-0">
      <a href="/warehouse/pages/dashboard.php" class="text-gray-400 hover:text-red-700">
        <i class="fa-solid fa-house text-xs"></i>
      </a>
      <span class="text-gray-400">/</span>
      <span class="text-gray-400">Quản lý kho bãi</span>
      <span class="text-gray-400">/</span>
      <span class="breadcrumb-label">Quản lý danh sách kho</span>
    </div>

    <div class="flex items-center gap-3">
      <div class="hidden sm:flex badge-branch">
        <i class="fa-solid fa-location-dot text-xs" style="color: #B91C1C;"></i>
        <span>Toàn hệ thống (Quản lý)</span>
      </div>

      <!-- User Dropdown -->
      <div class="relative" id="userDropWrap">
        <button id="userDropBtn" onclick="toggleDrop()" class="flex items-center gap-2 pl-1 pr-3 py-1 rounded border border-transparent hover:border-gray-300">
          <div class="kv-avatar w-7 h-7 text-xs flex-shrink-0"><?= $initials ?></div>
          <div class="hidden sm:block text-left leading-tight">
            <p class="text-xs font-bold text-gray-800 whitespace-nowrap"><?= htmlspecialchars($user['name']) ?></p>
          </div>
          <i class="fa-solid fa-chevron-down text-gray-500 hidden sm:block text-[10px]"></i>
        </button>

        <div id="userDrop">
          <div class="user-drop-header">
            <div class="flex items-center gap-2.5">
              <div class="kv-avatar w-9 h-9 text-sm flex-shrink-0"><?= $initials ?></div>
              <div class="min-w-0">
                <p class="text-sm font-bold text-gray-900 truncate"><?= htmlspecialchars($user['name']) ?></p>
                <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($user['username']) ?></p>
                <span class="<?= getRoleBadgeClass($user['role']) ?> inline-block mt-1">
                  <?= getRoleLabel($user['role']) ?>
                </span>
              </div>
            </div>
          </div>
          <div class="user-drop-body">
            <a href="/warehouse/auth/logout.php" class="user-drop-logout">
              <i class="fa-solid fa-arrow-right-from-bracket text-xs w-4 text-center"></i>
              <span>Đăng xuất</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="dashboard-main dashboard-main-wide">

    <!-- Header Tiêu đề & Nút + Thêm kho -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
      <div>
        <h1 class="text-xl font-bold text-gray-900">Quản lý danh sách kho</h1>
        <p class="text-xs text-gray-500 mt-0.5">Theo dõi, thêm mới, cập nhật và ngừng hoạt động kho trong chuỗi hệ thống</p>
      </div>
      <button id="add" class="btn-primary">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Thêm kho mới</span>
      </button>
    </div>

    <!-- 3 Thẻ thống kê chuẩn (.info-grid) -->
    <section class="info-grid">
      <!-- Thẻ 1: Tổng số kho -->
      <div class="info-card">
        <div class="info-card-header">
          <div class="info-card-icon" style="background: #FEE2E2; color: #B91C1C; border-color: #FCA5A5;">
            <i class="fa-solid fa-warehouse"></i>
          </div>
          <span class="info-card-label">Tổng số kho</span>
        </div>
        <p class="info-card-val text-2xl" id="total">0</p>
        <p class="info-card-desc">Tất cả kho trong hệ thống</p>
      </div>

      <!-- Thẻ 2: Đang hoạt động -->
      <div class="info-card">
        <div class="info-card-header">
          <div class="info-card-icon" style="background: #DCFCE7; color: #16A34A; border-color: #86EFAC;">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <span class="info-card-label">Đang hoạt động</span>
        </div>
        <p class="info-card-val text-2xl text-green-700" id="active">0</p>
        <p class="info-card-desc">Sẵn sàng nhập, xuất & lưu trữ</p>
      </div>

      <!-- Thẻ 3: Ngừng hoạt động -->
      <div class="info-card">
        <div class="info-card-header">
          <div class="info-card-icon" style="background: #F3F4F6; color: #4B5563; border-color: #D1D5DB;">
            <i class="fa-solid fa-ban"></i>
          </div>
          <span class="info-card-label">Ngừng hoạt động</span>
        </div>
        <p class="info-card-val text-2xl text-gray-600" id="inactive">0</p>
        <p class="info-card-desc">Lưu trữ phục vụ tra cứu lịch sử</p>
      </div>
    </section>

    <!-- Khung Bộ Lọc & Tìm kiếm chuẩn -->
    <div class="bg-white rounded-lg border border-gray-200 p-4 mb-5">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <!-- Ô tìm kiếm -->
        <div class="md:col-span-5">
          <label class="block text-xs font-bold text-gray-700 mb-1">Tìm kiếm kho:</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
              <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </span>
            <input type="text" id="q" class="form-control pl-9 text-xs" placeholder="Nhập mã kho hoặc tên kho...">
          </div>
        </div>

        <!-- Lọc loại kho -->
        <div class="md:col-span-3">
          <label class="block text-xs font-bold text-gray-700 mb-1">Loại kho:</label>
          <select id="type" class="form-control text-xs">
            <option value="">-- Tất cả loại kho --</option>
            <option value="Kho nguyên liệu">Kho nguyên liệu</option>
            <option value="Kho thành phẩm">Kho thành phẩm</option>
            <option value="Kho thành phẩm lỗi">Kho thành phẩm lỗi</option>
          </select>
        </div>

        <!-- Lọc trạng thái -->
        <div class="md:col-span-2">
          <label class="block text-xs font-bold text-gray-700 mb-1">Trạng thái:</label>
          <select id="status" class="form-control text-xs">
            <option value="">-- Tất cả trạng thái --</option>
            <option value="Hoạt động">Hoạt động</option>
            <option value="Ngừng hoạt động">Ngừng hoạt động</option>
          </select>
        </div>

        <!-- Nút thao tác -->
        <div class="md:col-span-2 flex gap-2">
          <button id="search" class="btn-primary w-full justify-center text-xs py-2">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Tìm</span>
          </button>
          <button id="clear" class="btn-secondary w-full justify-center text-xs py-2" title="Xóa bộ lọc">
            <i class="fa-solid fa-rotate"></i>
            <span>Làm mới</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Bảng danh sách kho chuẩn (.table-card) -->
    <div class="table-card">
      <div class="table-card-header">
        <div class="table-card-title text-sm">
          <i class="fa-solid fa-table-list text-red-700"></i>
          <span>Danh sách kho hàng</span>
        </div>
        <span class="text-xs text-gray-500 font-medium" id="count">Đang tải...</span>
      </div>

      <div class="overflow-x-auto">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Mã kho</th>
              <th>Tên kho</th>
              <th>Loại kho</th>
              <th>Khu vực</th>
              <th class="text-right">Sức chứa</th>
              <th>Nhân viên phụ trách</th>
              <th>Trạng thái</th>
              <th class="text-center" style="min-width: 190px;">Thao tác</th>
            </tr>
          </thead>
          <tbody id="rows">
            <tr>
              <td colspan="8" class="text-center py-8 text-gray-400">
                <i class="fa-solid fa-spinner fa-spin text-lg mr-2"></i> Đang tải dữ liệu từ CSDL...
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Phân trang chuẩn -->
      <div class="p-3 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-600 bg-gray-50">
        <div>
          <span>Tổng số kho phù hợp: </span>
          <strong class="text-gray-900" id="total_filtered">0</strong>
        </div>
        <div class="flex items-center gap-1" id="pages">
          <!-- Render nút phân trang -->
        </div>
      </div>
    </div>

    <!-- Dòng thông tin phụ -->
    <div class="text-xs text-gray-500 pt-1 pb-4">
      <span>Dữ liệu kết nối trực tiếp MySQL (Bảng <code>KHO</code>, <code>TONKHO</code>, <code>HANGHOA</code>, <code>NHANVIENQUANLYKHO</code>)</span>
    </div>

  </main>

  <footer class="dashboard-footer">
    © 2026 Hệ Thống Quản Lý Chuỗi Kho &nbsp;·&nbsp;
    <a href="#">Hỗ trợ kỹ thuật</a>
  </footer>
</div>

<!-- ═══════════════ MODAL THÊM KHO MỚI ═══════════════ -->
<div id="modalAdd" class="modal-overlay">
  <div class="modal-box" style="max-width: 620px;">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-plus-circle text-red-700"></i>
        <span>Thêm kho mới</span>
      </div>
      <button type="button" class="text-gray-400 hover:text-gray-700" onclick="closeModal('modalAdd')">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <form id="formAdd" onsubmit="event.preventDefault(); submitCreate();">
      <div class="modal-box-body space-y-3.5 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="form-group">
            <label class="form-label">Mã kho <span class="required">*</span></label>
            <input type="text" id="add_id" class="form-control" placeholder="VD: KTP06" maxlength="20" required>
            <span class="text-[11px] text-gray-500">Bắt buộc, không trùng với kho đã có</span>
          </div>

          <div class="form-group">
            <label class="form-label">Tên kho <span class="required">*</span></label>
            <input type="text" id="add_name" class="form-control" placeholder="VD: Kho Thành Phẩm 6" maxlength="100" required>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="form-group">
            <label class="form-label">Loại kho <span class="required">*</span></label>
            <select id="add_type" class="form-control" required>
              <option value="Kho thành phẩm">Kho thành phẩm</option>
              <option value="Kho nguyên liệu">Kho nguyên liệu</option>
              <option value="Kho thành phẩm lỗi">Kho thành phẩm lỗi</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Khu vực</label>
            <input type="text" id="add_area" class="form-control" placeholder="VD: Khu F - Lô 3">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="form-group">
            <label class="form-label">Sức chứa</label>
            <input type="number" id="add_capacity" class="form-control" value="0" min="0" step="1">
            <span class="text-[11px] text-gray-500">Số nguyên không âm</span>
          </div>

          <div class="form-group">
            <label class="form-label">Nhân viên phụ trách</label>
            <select id="add_employee" class="form-control">
              <option value="">— Chưa phân công —</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Trạng thái kho</label>
          <input type="text" class="form-control" value="Hoạt động" readonly disabled>
          <span class="text-[11px] text-gray-500">Trạng thái kho mới tự động gán là Hoạt động</span>
        </div>

        <div class="p-2.5 rounded bg-blue-50 border border-blue-200 text-blue-800 text-[11px] flex items-start gap-2">
          <i class="fa-solid fa-circle-info text-blue-600 mt-0.5"></i>
          <span>Mã kho là định danh duy nhất trong CSDL và không thể thay đổi sau khi tạo.</span>
        </div>
      </div>

      <div class="p-3.5 border-t border-gray-200 flex justify-end gap-2 bg-gray-50">
        <button type="button" class="btn-secondary text-xs py-2" onclick="closeModal('modalAdd')">Hủy</button>
        <button type="submit" id="btn_save_add" class="btn-primary text-xs py-2">
          <i class="fa-solid fa-check text-xs"></i>
          <span>Lưu kho</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ═══════════════ MODAL CẬP NHẬT THÔNG TIN KHO ═══════════════ -->
<div id="modalEdit" class="modal-overlay">
  <div class="modal-box" style="max-width: 620px;">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-pen-to-square text-amber-600"></i>
        <span>Cập nhật thông tin kho</span>
      </div>
      <button type="button" class="text-gray-400 hover:text-gray-700" onclick="closeModal('modalEdit')">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <form id="formEdit" onsubmit="event.preventDefault(); submitUpdate();">
      <div class="modal-box-body space-y-3.5 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="form-group">
            <label class="form-label">Mã kho</label>
            <input type="text" id="edit_id" class="form-control" readonly disabled>
            <span class="text-[11px] text-gray-500">Mã kho cố định, không thể chỉnh sửa</span>
          </div>

          <div class="form-group">
            <label class="form-label">Tên kho <span class="required">*</span></label>
            <input type="text" id="edit_name" class="form-control" maxlength="100" required>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="form-group">
            <label class="form-label">Loại kho <span class="required">*</span></label>
            <select id="edit_type" class="form-control" required>
              <option value="Kho thành phẩm">Kho thành phẩm</option>
              <option value="Kho nguyên liệu">Kho nguyên liệu</option>
              <option value="Kho thành phẩm lỗi">Kho thành phẩm lỗi</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Khu vực</label>
            <input type="text" id="edit_area" class="form-control">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="form-group">
            <label class="form-label">Sức chứa</label>
            <input type="number" id="edit_capacity" class="form-control" min="0" step="1">
          </div>

          <div class="form-group">
            <label class="form-label">Nhân viên phụ trách</label>
            <select id="edit_employee" class="form-control">
              <option value="">— Chưa phân công —</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Trạng thái kho hiện tại</label>
          <input type="text" id="edit_status" class="form-control" readonly disabled>
          <span class="text-[11px] text-gray-500">Trạng thái kho không chỉnh sửa tại Form này</span>
        </div>
      </div>

      <div class="p-3.5 border-t border-gray-200 flex justify-end gap-2 bg-gray-50">
        <button type="button" class="btn-secondary text-xs py-2" onclick="closeModal('modalEdit')">Hủy</button>
        <button type="submit" id="btn_save_edit" class="btn-primary text-xs py-2" style="background:#D97706;border-color:#D97706;">
          <i class="fa-solid fa-check text-xs"></i>
          <span>Cập nhật</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ═══════════════ MODAL XEM CHI TIẾT KHO ═══════════════ -->
<div id="modalDetail" class="modal-overlay">
  <div class="modal-box" style="max-width: 780px;">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-circle-info text-blue-600"></i>
        <span>Chi tiết kho: <strong id="detail_title_id"></strong></span>
      </div>
      <button type="button" class="text-gray-400 hover:text-gray-700" onclick="closeModal('modalDetail')">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <div class="modal-box-body space-y-4 text-xs">
      <!-- Khối thông tin kho -->
      <div>
        <h4 class="font-bold text-gray-800 text-sm mb-2.5 flex items-center gap-1.5">
          <i class="fa-solid fa-circle-nodes text-red-700"></i>
          <span>Thông tin kho</span>
        </h4>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5" id="detail_info_grid">
          <!-- Render thông tin chi tiết -->
        </div>
      </div>

      <!-- Khối hàng hóa tồn kho -->
      <div class="pt-2">
        <h4 class="font-bold text-gray-800 text-sm mb-2.5 flex items-center gap-1.5">
          <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
          <span>Hàng hóa đang tồn trong kho</span>
        </h4>
        <div class="border border-gray-200 rounded overflow-hidden">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Mã hàng hóa</th>
                <th>Tên hàng hóa</th>
                <th>Đơn vị tính</th>
                <th class="text-right">Số lượng tồn</th>
              </tr>
            </thead>
            <tbody id="detail_stock_rows">
              <!-- Render danh sách tồn kho -->
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="p-3.5 border-t border-gray-200 flex justify-end bg-gray-50">
      <button type="button" class="btn-secondary text-xs py-2" onclick="closeModal('modalDetail')">
        <i class="fa-solid fa-arrow-left mr-1"></i> Quay lại danh sách kho
      </button>
    </div>
  </div>
</div>

<!-- ═══════════════ MODAL CẢNH BÁO KHO CÒN HÀNG TỒN (TRƯỜNG HỢP 1) ═══════════════ -->
<div id="modalStopAlert" class="modal-overlay">
  <div class="modal-box" style="max-width: 520px;">
    <div class="modal-box-header bg-red-50 border-b border-red-200">
      <div class="modal-box-title text-red-800">
        <i class="fa-solid fa-triangle-exclamation text-red-600 text-lg"></i>
        <span>Không thể ngừng hoạt động</span>
      </div>
      <button type="button" class="text-gray-400 hover:text-gray-700" onclick="closeModal('modalStopAlert')">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <div class="modal-box-body space-y-3 text-xs">
      <div class="p-3.5 rounded bg-red-50 border border-red-200 text-red-900 leading-relaxed font-medium">
        Không thể ngừng hoạt động kho do vẫn còn hàng hóa tồn. Vui lòng điều chuyển hết hàng hóa trước khi thực hiện.
      </div>

      <div class="bg-gray-50 border border-gray-200 rounded p-3 space-y-1.5 text-xs text-gray-700">
        <div>Kho: <strong id="stop_alert_wh" class="text-gray-900 font-bold"></strong></div>
        <div>Tổng số lượng tồn: <strong id="stop_alert_qty" class="text-red-700 font-bold text-sm"></strong></div>
      </div>
    </div>

    <div class="p-3.5 border-t border-gray-200 flex justify-end bg-gray-50">
      <button type="button" class="btn-primary text-xs py-2" onclick="closeModal('modalStopAlert')">Đóng</button>
    </div>
  </div>
</div>

<!-- ═══════════════ MODAL XÁC NHẬN NGỪNG HOẠT ĐỘNG (TRƯỜNG HỢP 2) ═══════════════ -->
<div id="modalStopConfirm" class="modal-overlay">
  <div class="modal-box" style="max-width: 520px;">
    <div class="modal-box-header">
      <div class="modal-box-title text-red-700">
        <i class="fa-solid fa-triangle-exclamation text-red-700"></i>
        <span>Xác nhận ngừng hoạt động kho</span>
      </div>
      <button type="button" class="text-gray-400 hover:text-gray-700" onclick="closeModal('modalStopConfirm')">
        <i class="fa-solid fa-xmark text-lg"></i>
      </button>
    </div>

    <div class="modal-box-body space-y-3 text-xs">
      <p class="font-bold text-gray-900 text-sm">Bạn có chắc muốn ngừng hoạt động kho này không?</p>

      <div class="grid grid-cols-2 gap-2 bg-gray-50 border border-gray-200 rounded p-3">
        <div><small class="block text-gray-500 mb-0.5">Mã kho</small><b id="stop_confirm_id" class="text-gray-900"></b></div>
        <div><small class="block text-gray-500 mb-0.5">Tên kho</small><b id="stop_confirm_name" class="text-gray-900"></b></div>
        <div><small class="block text-gray-500 mb-0.5">Trạng thái hiện tại</small><span id="stop_confirm_status"></span></div>
        <div><small class="block text-gray-500 mb-0.5">Tổng hàng tồn</small><b class="text-green-700">0</b></div>
      </div>

      <div class="p-2.5 rounded bg-blue-50 border border-blue-200 text-blue-800 text-[11px] flex items-start gap-1.5">
        <i class="fa-solid fa-circle-info text-blue-600 mt-0.5"></i>
        <span>Kho sẽ được giữ lại trong danh sách CSDL để phục vụ tra cứu lịch sử.</span>
      </div>
    </div>

    <div class="p-3.5 border-t border-gray-200 flex justify-end gap-2 bg-gray-50">
      <button type="button" class="btn-secondary text-xs py-2" onclick="closeModal('modalStopConfirm')">Hủy</button>
      <button type="button" id="btn_confirm_stop" class="btn-primary text-xs py-2 bg-red-700 hover:bg-red-800" onclick="submitConfirmStop()">
        <i class="fa-solid fa-ban text-xs"></i>
        <span>Xác nhận ngừng hoạt động</span>
      </button>
    </div>
  </div>
</div>

<!-- Toast thông báo chuẩn -->
<div id="toastroot" class="toast-container"></div>

<script>
(()=>{
  'use strict';

  // Dữ liệu ban đầu từ MySQL
  let employees = <?= json_encode($initialEmployees, JSON_UNESCAPED_UNICODE) ?>;
  let data = <?= json_encode($initialWarehouses, JSON_UNESCAPED_UNICODE) ?>;

  let page = 1;
  const pageSize = 5;
  let query = '', type = '', status = '';
  let isSubmitting = false;
  let pendingStopWhId = null;

  const $ = id => document.getElementById(id);
  const escape = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const fmt = n => Number(n || 0).toLocaleString('vi-VN');

  // Lấy tên nhân viên
  const emp = (id, fallbackName = '') => {
    if (fallbackName && fallbackName.trim() !== '') return fallbackName;
    const found = employees.find(e => e.id === id);
    return found ? found.name : (id ? id : 'Chưa phân công');
  };

  // Badge trạng thái đồng bộ bảng màu hệ thống
  const renderStatusBadge = s => {
    if (s === 'Hoạt động') {
      return `<span class="status-badge status-completed"><i class="fa-solid fa-circle-check text-[10px] mr-1"></i>Hoạt động</span>`;
    }
    return `<span class="status-badge status-waiting"><i class="fa-solid fa-ban text-[10px] mr-1"></i>Ngừng hoạt động</span>`;
  };

  // Toast thông báo
  window.toast = function(msg, error = false) {
    const el = document.createElement('div');
    el.className = `flex items-center gap-2 px-4 py-3 rounded text-xs font-bold text-white mb-2 shadow-sm transition-all ${error ? 'bg-red-700' : 'bg-green-700'}`;
    el.innerHTML = `
      <i class="fa-solid ${error ? 'fa-circle-exclamation' : 'fa-circle-check'} text-sm"></i>
      <span>${escape(msg)}</span>
    `;
    $('toastroot').appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 250);
    }, 3200);
  };

  // Quản lý Modal
  window.openModal = function(id) {
    const el = $(id);
    if (el) el.classList.add('active');
  };
  window.closeModal = function(id) {
    const el = $(id);
    if (el) el.classList.remove('active');
  };

  // Tải dữ liệu mới nhất từ CSDL qua AJAX
  async function refreshData(keepPage = false) {
    try {
      const res = await fetch('index.php?ajax=1&action=get_data');
      const json = await res.json();
      if (json.success) {
        data = json.warehouses;
        employees = json.employees;
        updateEmployeeDropdowns();
        if (!keepPage) page = 1;
        render();
      } else {
        toast(json.error || 'Lỗi tải dữ liệu', true);
      }
    } catch (e) {
      toast('Lỗi kết nối máy chủ.', true);
    }
  }

  // Cập nhật dropdown nhân viên ở các Modal
  function updateEmployeeDropdowns() {
    const opts = ['<option value="">— Chưa phân công —</option>', ...employees.map(e => `<option value="${escape(e.id)}">${escape(e.name)} (${escape(e.id)})</option>`)].join('');
    $('add_employee').innerHTML = opts;
    $('edit_employee').innerHTML = opts;
  }

  // Bộ lọc tìm kiếm
  function filtered() {
    return data.filter(x => 
      (!query || (x.id + ' ' + x.name).toLocaleLowerCase('vi').includes(query.toLocaleLowerCase('vi'))) &&
      (!type || x.type === type) &&
      (!status || x.status === status)
    );
  }

  // Render bảng
  function render() {
    const a = filtered();
    const max = Math.max(1, Math.ceil(a.length / pageSize));
    page = Math.min(page, max);

    // Cập nhật thẻ thống kê
    $('total').textContent = data.length;
    $('active').textContent = data.filter(x => x.status === 'Hoạt động').length;
    $('inactive').textContent = data.filter(x => x.status !== 'Hoạt động').length;
    $('total_filtered').textContent = a.length;

    // Render danh sách dòng
    $('rows').innerHTML = a.length ? a.slice((page - 1) * pageSize, page * pageSize).map(x => `
      <tr>
        <td class="font-bold text-gray-900">${escape(x.id)}</td>
        <td class="font-bold text-gray-800">${escape(x.name)}</td>
        <td class="text-gray-700">${escape(x.type)}</td>
        <td class="text-gray-700">${escape(x.area || '—')}</td>
        <td class="text-right font-bold text-gray-900">${fmt(x.capacity)}</td>
        <td class="text-gray-800">${escape(emp(x.employee, x.employee_name))}</td>
        <td>${renderStatusBadge(x.status)}</td>
        <td class="text-center whitespace-nowrap">
          <button type="button" class="btn-secondary btn-sm inline-flex items-center gap-1 mr-1" onclick="openDetailModal('${escape(x.id)}')" title="Xem chi tiết kho">
            <i class="fa-solid fa-eye text-xs text-blue-700"></i>
            <span>Xem</span>
          </button>
          <button type="button" class="btn-secondary btn-sm inline-flex items-center gap-1 mr-1 text-amber-700" onclick="openEditModal('${escape(x.id)}')" title="Cập nhật thông tin kho">
            <i class="fa-solid fa-pen-to-square text-xs"></i>
            <span>Sửa</span>
          </button>
          ${x.status === 'Hoạt động' ? `
            <button type="button" class="btn-secondary btn-sm inline-flex items-center gap-1 text-red-700 hover:bg-red-50" onclick="handleStop('${escape(x.id)}')" title="Ngừng hoạt động kho">
              <i class="fa-solid fa-ban text-xs"></i>
              <span>Ngừng</span>
            </button>
          ` : ''}
        </td>
      </tr>
    `).join('') : `<tr><td colspan="8" class="text-center py-8 text-gray-500 font-medium">Không tìm thấy kho phù hợp.</td></tr>`;

    // Hiển thị số đếm & phân trang
    $('count').textContent = `Hiển thị ${a.length ? ((page - 1) * pageSize + 1) : 0}–${Math.min(page * pageSize, a.length)} / ${a.length} kho`;
    $('pages').innerHTML = `
      <button class="btn-secondary btn-sm px-2.5 py-1 ${page === 1 ? 'opacity-40 cursor-not-allowed' : ''}" onclick="changePage(${page - 1})" ${page === 1 ? 'disabled' : ''}>‹</button>
      ${Array.from({length: max}, (_, i) => `
        <button class="btn-sm px-2.5 py-1 font-bold ${i + 1 === page ? 'btn-primary' : 'btn-secondary'}" onclick="changePage(${i + 1})">${i + 1}</button>
      `).join('')}
      <button class="btn-secondary btn-sm px-2.5 py-1 ${page === max ? 'opacity-40 cursor-not-allowed' : ''}" onclick="changePage(${page + 1})" ${page === max ? 'disabled' : ''}>›</button>
    `;
  }

  window.changePage = p => {
    page = p;
    render();
  };

  // Màn hình 2: THÊM KHO MỚI
  $('add').onclick = () => {
    $('add_id').value = '';
    $('add_name').value = '';
    $('add_type').value = 'Kho thành phẩm';
    $('add_area').value = '';
    $('add_capacity').value = '0';
    $('add_employee').value = '';
    openModal('modalAdd');
  };

  window.submitCreate = async () => {
    if (isSubmitting) return;

    const id = $('add_id').value.trim();
    const name = $('add_name').value.trim();
    const type = $('add_type').value;
    const area = $('add_area').value.trim();
    const capText = $('add_capacity').value.trim();
    const employee = $('add_employee').value;
    const capacity = Number(capText);

    if (!id || !name || !type) {
      return toast('Vui lòng nhập đầy đủ thông tin kho.', true);
    }
    if (data.some(v => v.id.toLocaleLowerCase() === id.toLocaleLowerCase())) {
      return toast('Mã kho đã tồn tại. Vui lòng nhập mã kho khác.', true);
    }
    if (capText === '' || !Number.isInteger(capacity) || capacity < 0) {
      return toast('Sức chứa kho không hợp lệ.', true);
    }

    isSubmitting = true;
    const btn = $('btn_save_add');
    btn.disabled = true;
    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Đang lưu...</span>`;

    const fd = new FormData();
    fd.append('id', id);
    fd.append('name', name);
    fd.append('type', type);
    fd.append('area', area);
    fd.append('capacity', capText);
    fd.append('employee', employee);

    try {
      const res = await fetch('index.php?ajax=1&action=create', { method: 'POST', body: fd });
      const json = await res.json();
      if (json.success) {
        closeModal('modalAdd');
        await refreshData(false);
        toast(json.message);
      } else {
        toast(json.error || 'Có lỗi xảy ra.', true);
      }
    } catch (e) {
      toast('Lỗi kết nối máy chủ.', true);
    } finally {
      isSubmitting = false;
      btn.disabled = false;
      btn.innerHTML = `<i class="fa-solid fa-check text-xs"></i> <span>Lưu kho</span>`;
    }
  };

  // Màn hình 3: CẬP NHẬT THÔNG TIN KHO
  window.openEditModal = id => {
    const x = data.find(v => v.id === id);
    if (!x) return toast('Không tìm thấy kho.', true);

    $('edit_id').value = x.id;
    $('edit_name').value = x.name;
    $('edit_type').value = x.type;
    $('edit_area').value = x.area || '';
    $('edit_capacity').value = x.capacity;
    $('edit_employee').value = x.employee || '';
    $('edit_status').value = x.status;

    openModal('modalEdit');
  };

  window.submitUpdate = async () => {
    if (isSubmitting) return;

    const id = $('edit_id').value.trim();
    const name = $('edit_name').value.trim();
    const type = $('edit_type').value;
    const area = $('edit_area').value.trim();
    const capText = $('edit_capacity').value.trim();
    const employee = $('edit_employee').value;
    const capacity = Number(capText);

    if (!name || !type) {
      return toast('Vui lòng nhập đầy đủ thông tin kho.', true);
    }
    if (capText === '' || !Number.isInteger(capacity) || capacity < 0) {
      return toast('Sức chứa kho không hợp lệ.', true);
    }

    isSubmitting = true;
    const btn = $('btn_save_edit');
    btn.disabled = true;
    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Đang lưu...</span>`;

    const fd = new FormData();
    fd.append('id', id);
    fd.append('name', name);
    fd.append('type', type);
    fd.append('area', area);
    fd.append('capacity', capText);
    fd.append('employee', employee);

    try {
      const res = await fetch('index.php?ajax=1&action=update', { method: 'POST', body: fd });
      const json = await res.json();
      if (json.success) {
        closeModal('modalEdit');
        await refreshData(true);
        toast(json.message);
      } else {
        toast(json.error || 'Có lỗi xảy ra.', true);
      }
    } catch (e) {
      toast('Lỗi kết nối máy chủ.', true);
    } finally {
      isSubmitting = false;
      btn.disabled = false;
      btn.innerHTML = `<i class="fa-solid fa-check text-xs"></i> <span>Cập nhật</span>`;
    }
  };

  // Màn hình 4: XEM CHI TIẾT KHO
  window.openDetailModal = async id => {
    try {
      const res = await fetch(`index.php?ajax=1&action=detail&id=${encodeURIComponent(id)}`);
      const json = await res.json();
      if (!json.success) return toast(json.error || 'Không tìm thấy kho.', true);

      const x = json.warehouse;
      const stocks = json.stock || [];

      $('detail_title_id').textContent = `${x.name} (${x.id})`;

      const attrs = [
        ['Mã kho', x.id],
        ['Tên kho', x.name],
        ['Loại kho', x.type],
        ['Khu vực', x.area || '—'],
        ['Sức chứa', fmt(x.capacity)],
        ['Nhân viên phụ trách', x.employee_name || emp(x.employee)],
        ['Trạng thái', x.status]
      ];

      $('detail_info_grid').innerHTML = attrs.map(([k, v]) => `
        <div class="bg-gray-50 border border-gray-200 rounded p-2.5">
          <small class="block text-gray-500 mb-0.5 text-[11px]">${escape(k)}</small>
          <strong class="text-gray-900 text-xs">${k === 'Trạng thái' ? renderStatusBadge(v) : escape(v)}</strong>
        </div>
      `).join('');

      $('detail_stock_rows').innerHTML = stocks.length ? stocks.map(s => `
        <tr>
          <td class="font-bold text-gray-900">${escape(s.id)}</td>
          <td class="font-bold text-gray-800">${escape(s.name)}</td>
          <td class="text-gray-700">${escape(s.unit)}</td>
          <td class="text-right font-bold text-red-700">${fmt(s.qty)}</td>
        </tr>
      `).join('') : `<tr><td colspan="4" class="text-center py-5 text-gray-500 font-medium">Kho hiện không có hàng hóa tồn.</td></tr>`;

      openModal('modalDetail');
    } catch (e) {
      toast('Lỗi khi lấy chi tiết kho.', true);
    }
  };

  // Màn hình 5: NGỪNG HOẠT ĐỘNG KHO
  window.handleStop = async id => {
    const localWh = data.find(v => v.id === id);
    if (!localWh) return toast('Không tìm thấy kho.', true);
    if (localWh.status !== 'Hoạt động') return toast('Kho này đã ngừng hoạt động.', true);

    try {
      const res = await fetch(`index.php?ajax=1&action=check_stop&id=${encodeURIComponent(id)}`);
      const json = await res.json();
      if (!json.success) return toast(json.error || 'Có lỗi xảy ra.', true);

      const wh = json.warehouse;
      const stock = Number(json.total_stock || 0);

      // Trường hợp 1: Kho còn hàng tồn
      if (stock > 0) {
        $('stop_alert_wh').textContent = `${wh.TenKho} (${wh.MaKho})`;
        $('stop_alert_qty').textContent = `${fmt(stock)} sản phẩm`;
        openModal('modalStopAlert');
        return;
      }

      // Trường hợp 2: Kho không còn hàng tồn
      pendingStopWhId = wh.MaKho;
      $('stop_confirm_id').textContent = wh.MaKho;
      $('stop_confirm_name').textContent = wh.TenKho;
      $('stop_confirm_status').innerHTML = renderStatusBadge(wh.TrangThaiKho);
      openModal('modalStopConfirm');
    } catch (e) {
      toast('Lỗi kiểm tra tồn kho.', true);
    }
  };

  window.submitConfirmStop = async () => {
    if (!pendingStopWhId || isSubmitting) return;

    isSubmitting = true;
    const btn = $('btn_confirm_stop');
    btn.disabled = true;
    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Đang xử lý...</span>`;

    const fd = new FormData();
    fd.append('id', pendingStopWhId);

    try {
      const res = await fetch('index.php?ajax=1&action=confirm_stop', { method: 'POST', body: fd });
      const json = await res.json();
      closeModal('modalStopConfirm');
      if (json.success) {
        await refreshData(true);
        toast(json.message);
      } else {
        toast(json.error || 'Không thể ngừng hoạt động.', true);
      }
    } catch (e) {
      toast('Lỗi kết nối máy chủ.', true);
    } finally {
      isSubmitting = false;
      btn.disabled = false;
      btn.innerHTML = `<i class="fa-solid fa-ban text-xs"></i> <span>Xác nhận ngừng hoạt động</span>`;
      pendingStopWhId = null;
    }
  };

  // Tìm kiếm & Bộ lọc
  $('search').onclick = () => {
    query = $('q').value.trim();
    type = $('type').value;
    status = $('status').value;
    page = 1;
    render();
  };

  $('q').onkeydown = e => {
    if (e.key === 'Enter') $('search').click();
  };

  $('clear').onclick = () => {
    $('q').value = '';
    $('type').value = '';
    $('status').value = '';
    query = type = status = '';
    page = 1;
    render();
  };


  // Đóng modal khi nhấn ESC
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      ['modalAdd', 'modalEdit', 'modalDetail', 'modalStopAlert', 'modalStopConfirm'].forEach(id => closeModal(id));
    }
  });

  // Khởi tạo
  updateEmployeeDropdowns();
  render();

})();

// Toggle dropdown người dùng ở topbar
const drop = document.getElementById('userDrop');
function toggleDrop() {
  drop.style.display = drop.style.display === 'none' || drop.style.display === '' ? 'block' : 'none';
}
document.addEventListener('click', (e) => {
  if (!document.getElementById('userDropWrap').contains(e.target)) {
    drop.style.display = 'none';
  }
});

// Toggle Sidebar trên thiết bị di động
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
