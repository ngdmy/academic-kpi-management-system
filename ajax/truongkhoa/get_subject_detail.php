<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID học phần']);
    exit;
}

$subjectId = (int)$_GET['id'];
$departmentId = $_SESSION['department_id'];

try {
    // Get subject info - verify it belongs to department through programs
    $stmt = $pdo->prepare("
        SELECT 
            s.id,
            s.subject_code,
            s.subject_name,
            s.credits,
            s.theory_hours,
            s.practice_hours,
            s.description
        FROM subjects s
        WHERE s.id = ?
        AND EXISTS (
            SELECT 1 FROM subject_program sp
            JOIN training_programs p ON sp.program_code = p.program_code
            WHERE sp.subject_id = s.id
            AND p.department_id = ?
        )
    ");
    $stmt->execute([$subjectId, $departmentId]);
    $subject = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$subject) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy học phần hoặc học phần không thuộc khoa của bạn']);
        exit;
    }

    // Get assigned teachers (current assignments) - using thoigian_hocky table
    $stmtTeachers = $pdo->prepare("
        SELECT 
            u.id,
            u.full_name,
            u.email,
            th.nam_hocky as semester_name,
            sch.id as schedule_id
        FROM schedules sch
        JOIN users u ON sch.giangvien_id = u.id
        LEFT JOIN thoigian_hocky th ON sch.semester_id = th.id_nhhk
        WHERE sch.subject_id = ?
        ORDER BY sch.semester_id DESC
    ");
    $stmtTeachers->execute([$subjectId]);
    $assignments = $stmtTeachers->fetchAll(PDO::FETCH_ASSOC);

    // Get all teachers in department for assignment dropdown
    $stmtAllTeachers = $pdo->prepare("
        SELECT id, full_name, email
        FROM users
        WHERE department_id = ? AND user_type = 'giangvien' AND is_active = 1
        ORDER BY full_name ASC
    ");
    $stmtAllTeachers->execute([$departmentId]);
    $availableTeachers = $stmtAllTeachers->fetchAll(PDO::FETCH_ASSOC);

    // Get available semesters from thoigian_hocky
    $stmtSemesters = $pdo->query("SELECT id_nhhk as id, nam_hocky as semester_name FROM thoigian_hocky ORDER BY id_nhhk DESC");
    $semesters = $stmtSemesters->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => [
            'subject' => $subject,
            'assignments' => $assignments,
            'available_teachers' => $availableTeachers,
            'semesters' => $semesters
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
