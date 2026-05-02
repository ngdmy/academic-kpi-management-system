<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$subjectId = isset($data['subject_id']) ? (int)$data['subject_id'] : 0;
$teacherId = isset($data['teacher_id']) ? (int)$data['teacher_id'] : 0;
$semesterId = isset($data['semester_id']) ? (int)$data['semester_id'] : 0;
$programCode = isset($data['program_code']) ? trim($data['program_code']) : '';

if (!$subjectId || !$teacherId || !$semesterId) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin bắt buộc']);
    exit;
}

$departmentId = $_SESSION['department_id'];

try {
    // Verify subject belongs to department
    // Verify subject belongs to department
    $stmtSubject = $pdo->prepare("
        SELECT s.id 
        FROM subjects s
        JOIN subject_program sp ON s.id = sp.subject_id
        JOIN training_programs tp ON sp.program_code = tp.program_code
        WHERE s.id = ? AND tp.department_id = ?
    ");
    $stmtSubject->execute([$subjectId, $departmentId]);
    if (!$stmtSubject->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Học phần không thuộc khoa của bạn']);
        exit;
    }

    // Verify teacher belongs to department
    $stmtTeacher = $pdo->prepare("SELECT id FROM users WHERE id = ? AND department_id = ? AND user_type = 'giangvien'");
    $stmtTeacher->execute([$teacherId, $departmentId]);
    if (!$stmtTeacher->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Giảng viên không thuộc khoa của bạn']);
        exit;
    }

    // Check if assignment already exists
    $stmtCheck = $pdo->prepare("
        SELECT id FROM schedules 
        WHERE subject_id = ? AND giangvien_id = ? AND semester_id = ?
    ");
    $stmtCheck->execute([$subjectId, $teacherId, $semesterId]);
    if ($stmtCheck->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Phân công này đã tồn tại']);
        exit;
    }

    // Insert assignment
    $stmtInsert = $pdo->prepare("
        INSERT INTO schedules (subject_id, giangvien_id, semester_id, program_code, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmtInsert->execute([$subjectId, $teacherId, $semesterId, $programCode]);

    echo json_encode([
        'success' => true,
        'message' => 'Phân công giảng viên thành công',
        'schedule_id' => $pdo->lastInsertId()
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
