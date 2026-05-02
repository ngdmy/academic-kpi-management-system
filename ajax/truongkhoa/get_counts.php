<?php
require_once '../../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'truongkhoa') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

$department_id = $_SESSION['department_id'];

try {
    // Tổng giảng viên khoa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type='giangvien' AND department_id=?");
    $stmt->execute([$department_id]);
    $totalLecturers = $stmt->fetchColumn();

    // Tổng học phần khoa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE department_id=?");
    $stmt->execute([$department_id]);
    $totalSubjects = $stmt->fetchColumn();

    // Tổng chương trình đào tạo khoa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_programs WHERE department_id=?");
    $stmt->execute([$department_id]);
    $totalPrograms = $stmt->fetchColumn();

    // Tổng KPI pending
    // $stmt = $pdo->prepare("
    //     SELECT COUNT(*) 
    //     FROM kpi_requests k
    //     JOIN users u ON k.lecturer_id = u.id
    //     WHERE u.department_id = ? AND k.status = 'pending'
    // ");
    // $stmt->execute([$department_id]);
    // $pendingKPI = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'teachers' => $totalLecturers,
        'subjects' => $totalSubjects,
        'programs' => $totalPrograms,
        // 'pending_kpi' => $pendingKPI
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
