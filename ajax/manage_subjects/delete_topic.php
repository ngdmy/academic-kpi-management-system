<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['admin','truongkhoa']);

$id = $_POST['id'] ?? '';

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID đề mục']);
    exit;
}

try {
    // Xóa mềm đề mục (set is_active = 0)
    $stmt = $pdo->prepare("DELETE FROM subject_topics WHERE id = ?");
    $stmt->execute([$id]);

    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => "Đã xóa đề mục"]);
    } else {
        echo json_encode(['success' => false, 'message' => "Không tìm thấy đề mục để xóa"]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Lỗi: " . $e->getMessage()]);
}
?>