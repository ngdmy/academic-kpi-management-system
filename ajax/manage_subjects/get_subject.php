<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkPermission(['admin', 'truongkhoa']);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            s.id, s.subject_code, s.subject_name, s.credits, s.theory_hours, s.practice_hours,
            sp.program_code,
            tp.department_id
        FROM subjects s
        LEFT JOIN subject_program sp ON s.id = sp.subject_id
        LEFT JOIN training_programs tp ON sp.program_code = tp.program_code
        WHERE s.id = ? AND s.is_active = 1
    ");
    $stmt->execute([$id]);
    $subject = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$subject) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy học phần']);
    } else {
        echo json_encode(['success' => true, 'data' => $subject]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
}
