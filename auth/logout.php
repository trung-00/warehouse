<?php
// Nạp phần quản lý phiên để có thể hủy phiên đang dùng.
require_once __DIR__ . '/../includes/auth.php';
// Hủy phiên đăng nhập rồi chuyển trình duyệt về trang đăng nhập.
session_destroy();
header('Location: ' . appUrl('/auth/login.php?logout=1'));
exit;
