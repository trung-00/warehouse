<?php
// Giống include trong bài tập: nạp file chứa hàm dùng chung. __DIR__ là thư mục của file hiện tại.
require_once __DIR__ . '/includes/auth.php';
// Kiểm tra phiên đăng nhập để chuyển người dùng đến trang phù hợp.
if (isLoggedIn()) {
    header('Location: ' . appUrl('/pages/dashboard.php'));
} else {
    header('Location: ' . appUrl('/auth/login.php'));
}
// Dừng PHP sau khi gửi hướng dẫn chuyển trang cho trình duyệt.
exit;
