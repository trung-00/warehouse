<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');
// Khởi tạo phiên để PHP đọc và ghi dữ liệu trong $_SESSION.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Phiên có user_id khi người dùng đã đăng nhập thành công.
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Bảo vệ các trang cần đăng nhập bằng cách chuyển khách về trang đăng nhập.
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /warehouse/auth/login.php');
        exit;
    }
}

// Đọc tài khoản trong phiên và bổ sung thông tin kho từ cơ sở dữ liệu khi cần.
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    // Nếu chưa có tên kho trong session, truy vấn tự động
    if (!isset($_SESSION['warehouse_name']) || empty($_SESSION['warehouse_name'])) {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT u.*, w.name AS warehouse_name 
                FROM users u 
                LEFT JOIN warehouses w ON u.warehouse_id = w.id 
                WHERE u.id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $u = $stmt->fetch();
            if ($u) {
                $_SESSION['warehouse_name'] = $u['warehouse_name'] ?? 'Toàn hệ thống';
            }
        } catch (Exception $e) {
            $_SESSION['warehouse_name'] = 'Toàn hệ thống';
        }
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
        'purchaser'   => 'Bộ phận mua hàng',
        'inspector'   => 'Bộ phận kiểm định',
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
        'purchaser'   => 'badge-role-manager',
        'inspector'   => 'badge-role-manager',
    ];
    return $classes[$role] ?? 'badge-role-staff';
}

// Các hàm is...() đọc vai trò trong phiên và trả về true hoặc false.
function isPlanner() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'planner';
}

function isPurchaser() {
    return ($_SESSION['user_role'] ?? '') === 'purchaser';
}

function isInspector() {
    return ($_SESSION['user_role'] ?? '') === 'inspector';
}

// Chọn trang sau đăng nhập dựa trên vai trò của tài khoản.
function loginDestination() {
    if (isInspector()) return '/warehouse/pages/inspection/inspection_reports.php';
    if (isPurchaser()) return '/warehouse/pages/purchasing/review_orders.php';
    return '/warehouse/pages/dashboard.php';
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
        header('Location: /warehouse/pages/dashboard.php');
        exit;
    }
}

function requireDirector() {
    requireLogin();
    if (!isDirector()) {
        header('Location: /warehouse/pages/dashboard.php');
        exit;
    }
}

function requireStaff() {
    requireLogin();
    if (!isStaff()) {
        header('Location: /warehouse/pages/dashboard.php');
        exit;
    }
}

function requireManager() {
    requireLogin();
    if (!isManager()) {
        header('Location: /warehouse/pages/dashboard.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /warehouse/pages/dashboard.php');
        exit;
    }
}

/**
 * Trả về danh sách hướng xử lý theo Tên sự cố
 * - Rò rỉ nước: Chuyển vào kho thành phẩm lỗi, Tiêu hủy
 * - Móp méo: Chuyển vào kho thành phẩm lỗi, Tiêu hủy
 * - Gần hết hạn: Ưu tiên xuất kho, Bán giảm giá, Bán thanh lý cho đơn vị khác
 * - Hết hạn: Lập phiếu tiêu hủy, Bán cho đơn vị khác (nếu là nước lọc)
 */
function getIncidentSolutions($incidentName) {
    $solutionsMap = [
        'Rò rỉ nước' => [
            'Chuyển vào kho thành phẩm lỗi',
            'Tiêu hủy'
        ],
        'Móp méo' => [
            'Chuyển vào kho thành phẩm lỗi',
            'Tiêu hủy'
        ],
        'Gần hết hạn' => [
            'Ưu tiên xuất kho',
            'Bán giảm giá',
            'Bán thanh lý cho đơn vị khác'
        ],
        'Hết hạn' => [
            'Lập phiếu tiêu hủy',
            'Bán cho đơn vị khác (nếu là nước lọc)'
        ]
    ];
    return $solutionsMap[$incidentName] ?? [];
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
function addNotification($recipientRole, $recipientId, $incidentId, $title, $message) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (recipient_role, recipient_id, incident_id, title, message)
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
                WHERE (recipient_role = ? OR recipient_id = ?) AND is_read = 0
            ");
            $stmt->execute([$role, $userId]);
        } else {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM notifications 
                WHERE recipient_role = ? AND is_read = 0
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
