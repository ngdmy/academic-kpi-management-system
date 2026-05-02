<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'kpi');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Nếu kết nối lỗi, trả về JSON thay vì die()
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi kết nối CSDL: ' . $e->getMessage()
    ]);
    exit;
}

// Base URL
define('BASE_URL', 'http://localhost/kpi-management');
// Email Configuration (Gmail SMTP)
define('SMTP_HOST', 'smtp.gmail.com'); // Máy chủ SMTP của Gmail
define('SMTP_PORT', 587); // Cổng TLS (587) hoặc SSL (465)
define('SMTP_USER', 'nguyenthidiemmy2004vl@gmail.com'); // Email Gmail của bạn
define('SMTP_PASS', 'uomt vtmz imbu ammo'); // Mật khẩu ứng dụng (App Password)
?>
