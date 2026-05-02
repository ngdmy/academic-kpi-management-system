<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

try {
    $class_code_id = $_POST['class_code_id'] ?? null;
    $enrollment = $_POST['enrollment'] ?? null;

    if (!$class_code_id || !isset($enrollment)) {
        throw new Exception('Thiếu thông tin cần thiết');
    }

    $enrollment = (int)$enrollment;
    if ($enrollment < 0) {
        throw new Exception('Sỉ số không hợp lệ');
    }

    // Verify ownership
    $stmt = $pdo->prepare("SELECT id FROM class_code WHERE id = ? AND giangvien_id = ?");
    $stmt->execute([$class_code_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception('Bạn không có quyền chỉnh sửa lớp này');
    }

    // Update enrollment
    $stmt = $pdo->prepare("UPDATE class_code SET enrollment = ? WHERE id = ?");
    $stmt->execute([$enrollment, $class_code_id]);

    echo json_encode([
        'success' => true,
        'message' => 'Cập nhật sỉ số thành công',
        'enrollment' => $enrollment
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
