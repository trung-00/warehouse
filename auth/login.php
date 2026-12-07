<?php
// Nạp hàm kiểm tra phiên đăng nhập và cấu hình kết nối MySQL.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Nếu phiên đã có người dùng, chuyển đến trang phù hợp với vai trò.
if (isLoggedIn()) {
    header('Location: ' . loginDestination());
    exit;
}

$error = '';
$username_val = '';

// Tương tự form trong insert.php: khi phương thức là POST, lấy dữ liệu nhập từ $_POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $username_val = htmlspecialchars($username);

    // Nếu thiếu thông tin, tạo thông báo lỗi trước khi truy vấn MySQL.
    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin đăng nhập.';
    } else {
        try {
            $db   = getDB();
            // Chuẩn bị câu SQL tìm tài khoản theo tên đăng nhập; giá trị được truyền khi execute().
            $stmt = $db->prepare("
                SELECT u.ma_tai_khoan AS id, u.ten_nhan_vien AS full_name, u.ten_dang_nhap AS username,
                       u.mat_khau AS password, u.vai_tro AS role, u.ma_kho AS warehouse_id,
                       w.ten_kho AS warehouse_name
                FROM tai_khoan u
                LEFT JOIN danh_muc_kho w ON u.ma_kho = w.ma_kho
                WHERE u.ten_dang_nhap = ? AND u.dang_hoat_dong = 1 AND u.vai_tro <> 'purchaser'
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // So sánh mật khẩu nhập vào với mật khẩu đã lưu; nếu khớp, thiết lập phiên đăng nhập.
            if ($user && (md5($password) === $user['password'] || password_verify($password, $user['password']))) {
                session_regenerate_id(true);
                $_SESSION['user_id']        = $user['id'];
                $_SESSION['user_name']      = $user['full_name'];
                $_SESSION['username']       = $user['username'];
                $_SESSION['user_role']      = $user['role'];
                $_SESSION['warehouse_id']   = $user['warehouse_id'];
                $_SESSION['warehouse_name'] = $user['warehouse_name'] ?? 'Toàn hệ thống';
                header('Location: ' . loginDestination());
                exit;
            } else {
                $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
            }
        } catch (Exception $e) {
            $error = 'Lỗi kết nối hệ thống. Vui lòng thử lại sau.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập — Hệ Thống Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/login.css') ?>">
</head>
<body class="min-h-screen flex items-center justify-center bg-[#F1F5F9] text-[#1E293B]">

  <div class="w-full max-w-sm mx-4 py-8">

    <h1 class="text-2xl font-semibold tracking-tight text-center mb-4 text-[#1E293B]">Login</h1>

    <!-- Khung Form Đăng nhập -->
    <div class="bd-card p-7">

      <!-- Thông báo lỗi nếu có -->
      <?php if ($error): ?>
      <div class="flex items-start gap-2.5 rounded-lg p-3 text-[13px] mb-5 border border-[#DC2626]/30 bg-red-50 text-[#DC2626]">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 flex-shrink-0"></i>
        <span><?= $error ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" autocomplete="off" class="space-y-4">

        <!-- Tên đăng nhập -->
        <div>
          <label class="block text-[13px] font-semibold mb-1.5 text-[#1E293B]">Tên đăng nhập</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
              <i class="fa-regular fa-user text-sm text-[#64748B]"></i>
            </span>
            <input type="text" name="username" value="<?= $username_val ?>"
                   class="kv-input" required autofocus>
          </div>
        </div>

        <!-- Mật khẩu -->
        <div>
          <label class="block text-[13px] font-semibold mb-1.5 text-[#1E293B]">Mật khẩu</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
              <i class="fa-solid fa-lock text-sm text-[#64748B]"></i>
            </span>
            <input type="password" id="pwd" name="password"
                   class="kv-input pr-10" required>
            <button type="button" id="togglePwd"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#64748B] hover:text-[#1565C0] transition-colors">
              <i class="fa-regular fa-eye text-sm" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <!-- Ghi nhớ & Quên mật khẩu -->
        <div class="flex items-center justify-between text-[13px]">
          <label class="flex items-center gap-2 cursor-pointer text-[#475569]">
            <input type="checkbox" name="remember" class="w-4 h-4 rounded accent-[#1565C0]">
            Ghi nhớ đăng nhập
          </label>
          <a href="#" class="link-accent">Quên mật khẩu?</a>
        </div>

        <!-- Nút Submit -->
        <button type="submit" class="kv-btn mt-1">
          <i class="fa-solid fa-right-to-bracket text-sm"></i>
          Đăng nhập
        </button>

      </form>
    </div>
  </div>

  <script>
    const pwd     = document.getElementById('pwd');
    const eyeIcon = document.getElementById('eyeIcon');
    document.getElementById('togglePwd').addEventListener('click', () => {
      const show = pwd.type === 'password';
      pwd.type   = show ? 'text' : 'password';
      eyeIcon.className = show ? 'fa-regular fa-eye-slash text-sm' : 'fa-regular fa-eye text-sm';
    });
  </script>
</body>
</html>
