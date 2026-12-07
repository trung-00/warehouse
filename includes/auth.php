<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
// Khởi tạo phiên để PHP đọc và ghi dữ liệu trong $_SESSION.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

const STOCKTAKING_WAREHOUSE_LABEL = 'Toàn bộ kho';

// Kiểm tra lại quyền và trạng thái mỗi request để các phiên cũ không giữ quyền đã bị thay đổi.
function isLoggedIn() {
    static $checkedId = null;
    $id = $_SESSION['user_id'] ?? null;
    if ($id === null) {
        return false;
    }
    if ($checkedId === $id) {
        return true;
    }
    $stmt = getDB()->prepare("
        SELECT u.ten_nhan_vien AS full_name, u.ten_dang_nhap AS username, u.vai_tro AS role,
               u.ma_kho AS warehouse_id, w.ten_kho AS warehouse_name
        FROM users AS u
        LEFT JOIN warehouses AS w ON w.ma_kho = u.ma_kho
        WHERE u.ma_tai_khoan = ? AND u.dang_hoat_dong = 1 AND u.vai_tro <> 'purchaser'
    ");
    $stmt->execute([$id]);
    $account = $stmt->fetch();
    if (!$account) {
        $_SESSION = [];
        return false;
    }
    $_SESSION['user_name'] = $account['full_name'];
    $_SESSION['username'] = $account['username'];
    $_SESSION['user_role'] = $account['role'];
    $_SESSION['warehouse_id'] = $account['role'] === 'stocktaking' ? null : $account['warehouse_id'];
    $_SESSION['warehouse_name'] = $account['role'] === 'stocktaking'
        ? STOCKTAKING_WAREHOUSE_LABEL
        : ($account['warehouse_name'] ?? 'Toàn hệ thống');
    $checkedId = $id;
    return true;
}

// Bảo vệ các trang cần đăng nhập bằng cách chuyển khách về trang đăng nhập.
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . appUrl('/auth/login.php'));
        exit;
    }
}

// Đọc tài khoản trong phiên và bổ sung thông tin kho từ cơ sở dữ liệu khi cần.
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id'             => $_SESSION['user_id']          ?? null,
        'name'           => $_SESSION['user_name']        ?? '',
        'username'       => $_SESSION['username']         ?? '',
        'role'           => $_SESSION['user_role']        ?? '',
        'warehouse_id'   => $_SESSION['warehouse_id']     ?? null,
        'warehouse_name' => $_SESSION['warehouse_name']   ?? 'Toàn hệ thống',
    ];
}

// Đổi mã vai trò lưu trong hệ thống thành tên tiếng Việt hiển thị trên trang.
function getRoleLabel($role) {
    $labels = [
        'admin'       => 'Quản trị viên',
        'manager'     => 'Bộ phận quản lý kho',
        'staff'       => 'Nhân viên quản lý kho',
        'director'    => 'Ban Giám Đốc',
        'stocktaking' => 'Bộ phận kiểm kê',
        'planner'     => 'Bộ phận lập kế hoạch',
        'inspector'   => 'Bộ phận kiểm định',
        'production'  => 'Xưởng sản xuất',
    ];
    return $labels[$role] ?? $role;
}

// Chọn lớp CSS của nhãn vai trò để giao diện hiện đúng định dạng.
function getRoleBadgeClass($role) {
    $classes = [
        'admin'       => 'badge-role-admin',
        'manager'     => 'badge-role-manager',
        'staff'       => 'badge-role-staff',
        'director'    => 'badge-role-director',
        'stocktaking' => 'badge-role-stocktaking',
        'planner'     => 'badge-role-manager',
        'inspector'   => 'badge-role-manager',
        'production'  => 'badge-role-staff',
    ];
    return $classes[$role] ?? 'badge-role-staff';
}

// Các hàm is...() đọc vai trò trong phiên và trả về true hoặc false.
function isPlanner() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'planner';
}

function isInspector() {
    return ($_SESSION['user_role'] ?? '') === 'inspector';
}

function isProduction() {
    return ($_SESSION['user_role'] ?? '') === 'production';
}

// Chọn trang sau đăng nhập dựa trên vai trò của tài khoản.
function loginDestination() {
    if (isInspector()) return appUrl('/pages/inspection/inspection_reports.php');
    if (isProduction()) return appUrl('/pages/production/inbound_requests.php');
    return appUrl('/pages/dashboard.php');
}

function isStaff() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'staff';
}

function isManager() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'manager';
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isDirector() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'director';
}

function isStocktaking() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'stocktaking';
}

// Các hàm require...() kiểm tra đăng nhập và kiểm tra quyền vào từng chức năng.
function requireStocktaking() {
    requireLogin();
    if (!isStocktaking()) {
        header('Location: ' . appUrl('/pages/dashboard.php'));
        exit;
    }
}

function requireDirector() {
    requireLogin();
    if (!isDirector()) {
        header('Location: ' . appUrl('/pages/dashboard.php'));
        exit;
    }
}

function requireStaff() {
    requireLogin();
    if (!isStaff()) {
        header('Location: ' . appUrl('/pages/dashboard.php'));
        exit;
    }
}

function requireManager() {
    requireLogin();
    if (!isManager()) {
        header('Location: ' . appUrl('/pages/dashboard.php'));
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . appUrl('/pages/dashboard.php'));
        exit;
    }
}

/**
 * Hiển thị Badge trạng thái chuẩn màu yêu cầu:
 * - Hoàn thành: Xanh lá (#16A34A)
 * - Đang thực hiện: Cam (#D97706)
 * - Chờ xác nhận: Cam (#D97706)
 * - Chờ duyệt / Chưa có hướng xử lý: Xám/Đỏ nhạt
 */
function renderStatusBadge($status) {
    switch ($status) {
        case 'Hoàn thành':
            return '<span class="status-badge status-completed"><i class="fa-solid fa-circle-check text-[10px] mr-1"></i>Hoàn thành</span>';
        case 'Đang thực hiện':
            return '<span class="status-badge status-processing"><i class="fa-solid fa-spinner fa-spin text-[10px] mr-1"></i>Đang thực hiện</span>';
        case 'Chờ xác nhận':
            return '<span class="status-badge status-pending-confirm"><i class="fa-solid fa-clock-rotate-left text-[10px] mr-1"></i>Chờ xác nhận</span>';
        case 'Chờ duyệt':
        default:
            return '<span class="status-badge status-waiting"><i class="fa-solid fa-hourglass-half text-[10px] mr-1"></i>Chờ duyệt</span>';
    }
}

/**
 * Gửi thông báo hệ thống
 */
function addNotification($recipientRole, $recipientId, $incidentId, $title, $message, ?PDO $db = null) {
    try {
        $db ??= getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (vai_tro_nhan, ma_nguoi_nhan, ma_su_co, tieu_de, noi_dung)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$recipientRole, $recipientId, $incidentId, $title, $message]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Lấy số thông báo chưa đọc
 */
// Đếm thông báo chưa đọc theo vai trò và, nếu có, mã người dùng.
function getUnreadNotificationCount($role, $userId = null) {
    try {
        $db = getDB();
        if ($userId) {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM notifications 
                WHERE ((vai_tro_nhan = ? AND ma_nguoi_nhan IS NULL) OR ma_nguoi_nhan = ?) AND da_doc = 0
            ");
            $stmt->execute([$role, $userId]);
        } else {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM notifications 
                WHERE vai_tro_nhan = ? AND ma_nguoi_nhan IS NULL AND da_doc = 0
            ");
            $stmt->execute([$role]);
        }
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Tạo logo viết tắt tên nhân viên (vd: "Nguyễn Văn B" -> "NV")
 */
function getUserInitials($name) {
    $parts = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY);
    if (empty($parts)) return 'NV';
    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
    }
    return mb_strtoupper(
        mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8'),
        'UTF-8'
    );
}

require_once __DIR__ . '/topbar.php';
