<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Điền máy chủ, cổng, tên database, tài khoản và mật khẩu MySQL do hosting cấp.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3307);
define('DB_NAME', 'warehouse_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Lần đầu gọi getDB(), hàm tạo kết nối PDO. Các lần gọi sau trong cùng yêu cầu dùng lại kết nối.
function getDB()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Không thể kết nối database: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
