<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";

checkPermission(['admin']);
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Phương thức không hợp lệ']);
    exit;
}

// Validate inputs
$schedule_id = $_POST['id'] ?? '';
$giangvien_id = $_POST['giangvien_id'] ?? '';
$subject_id = $_POST['subject_id'] ?? '';

if (empty($schedule_id) || empty($giangvien_id) || empty($subject_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Thiếu thông tin cần thiết']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Delete all class_code entries related to this lecturer and subject
    $stmt = $pdo->prepare("
        DELETE FROM class_code 
        WHERE giangvien_id = ? AND subject_id = ?
    ");
    $stmt->execute([$giangvien_id, $subject_id]);
    $deleted_class_codes = $stmt->rowCount();

    // 2. Delete the schedule entry
    $stmt = $pdo->prepare("
        DELETE FROM schedules 
        WHERE id = ? AND giangvien_id = ? AND subject_id = ?
    ");
    $stmt->execute([$schedule_id, $giangvien_id, $subject_id]);
    $deleted_schedules = $stmt->rowCount();

    if ($deleted_schedules === 0) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Không tìm thấy phân công để xóa']);
        exit;
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => "Đã xóa phân công và $deleted_class_codes mã lớp liên quan",
        'deleted_class_codes' => $deleted_class_codes,
        'deleted_schedules' => $deleted_schedules
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi database: ' . $e->getMessage()
    ]);
}
