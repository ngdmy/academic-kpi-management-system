<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkPermission(['admin', 'truongkhoa']);

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Xóa các đề mục thuộc học phần này
    $stmtTopics = $pdo->prepare("DELETE FROM subject_topics WHERE subject_id = ?");
    $stmtTopics->execute([$id]);

    // 2. Xóa các mã lớp học phần (class_code) liên quan đến môn học này
    // class_code có cột subject_id
    $stmtClassCode = $pdo->prepare("DELETE FROM class_code WHERE subject_id = ?");
    $stmtClassCode->execute([$id]);

    // 3. Xóa phân công giảng dạy (schedules) liên quan đến môn học này
    $stmtSchedules = $pdo->prepare("DELETE FROM schedules WHERE subject_id = ?");
    $stmtSchedules->execute([$id]);

    // 4. Xóa học phần (Hard delete)
    $stmtSubject = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
    $stmtSubject->execute([$id]);

    if ($stmtSubject->rowCount() > 0) {
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Đã xóa học phần và dữ liệu liên quan (Phân công, Lớp học, Đề mục) thành công.']);
    } else {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy học phần hoặc đã bị xóa']);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
}
