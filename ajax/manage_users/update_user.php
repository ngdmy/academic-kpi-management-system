<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin']);

$id = (int)($_POST['id'] ?? 0);
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');
$user_type = trim($_POST['user_type'] ?? '');
$department_id = $_POST['department_id'] ?? null;
$is_active = $_POST['is_active'] ?? 1;
$department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID người dùng']);
    exit;
}

try {
    // Nếu người dùng đổi mật khẩu (Mật khẩu sẽ được lưu TRỰC TIẾP, không hash)
    if ($password !== '') {
        $sql = "UPDATE users 
                SET full_name=?, email=?, password=?, user_type=?, department_id=?, is_active=? 
                WHERE id=?";
        
        // Mật khẩu được truyền trực tiếp vào params
        $params = [$full_name, $email, $password, $user_type, $department_id, $is_active, $id]; 
    } else {
        // Giữ nguyên đoạn code không đổi mật khẩu
        $sql = "UPDATE users 
                SET full_name=?, email=?, user_type=?, department_id=?, is_active=? 
                WHERE id=?";
        $params = [$full_name, $email, $user_type, $department_id, $is_active, $id];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Cập nhật thành công']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
}
