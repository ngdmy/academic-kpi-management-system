<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkPermission(['admin','giangvien']);

header('Content-Type: application/json');

// Lấy ID class_code
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode(['success'=>false,'message'=>'ID không hợp lệ']);
    exit;
}

try {
    // Kiểm tra tồn tại
    $stmt = $pdo->prepare("SELECT id FROM class_code WHERE id = ?");
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        echo json_encode(['success'=>false,'message'=>'Không tìm thấy mã lớp']);
        exit;
    }

    // Xóa class_code
    $delete = $pdo->prepare("DELETE FROM class_code WHERE id = ?");
    if ($delete->execute([$id])) {
        echo json_encode(['success'=>true,'message'=>'Xóa mã lớp thành công']);
    } else {
        echo json_encode(['success'=>false,'message'=>'Lỗi khi xóa mã lớp']);
    }

} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Lỗi: '.$e->getMessage()]);
}
