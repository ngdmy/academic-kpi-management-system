<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin']);

$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$user_type = trim($_POST['user_type'] ?? '');
$department_id = $_POST['department_id'] ?? null;
$is_active = $_POST['is_active'] ?? 1;

if ($full_name === '' || $email === '' || $password === '' || $user_type === '') {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin']);
    exit;
}
$department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;

try {
    // Kiểm tra email trùng
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email đã tồn tại']);
        exit;
    }


    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, username, password, user_type, department_id, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$full_name, $email, $email, $password, $user_type, $department_id, $is_active]);

    echo json_encode(['success' => true, 'message' => 'Thêm người dùng thành công']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
}
