<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID giảng viên']);
    exit;
}

$teacher_id = intval($_GET['id']);

try {
    // 1. Basic Info
    $stmt = $pdo->prepare("SELECT id, full_name, email, is_active FROM users WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$teacher) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy giảng viên']);
        exit;
    }

    // 2. Subjects (from schedules)
    $stmt2 = $pdo->prepare("
        SELECT 
            s.subject_code, 
            s.subject_name, 
            s.credits
        FROM subjects s
        JOIN schedules sch ON s.id = sch.subject_id
        WHERE sch.giangvien_id = ?
    ");
    $stmt2->execute([$teacher_id]);
    $subjects = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // Calculate teaching load (sum of credits for now, or hours if available)
    $teaching_load = 0;
    foreach ($subjects as $sub) {
        $teaching_load += $sub['credits']; // Or calculate based on hours
    }
    $teacher['teaching_load'] = $teaching_load;
    $teacher['subjects'] = $subjects;

    // 3. KPI Progress
    // Get current cycle
    $stmtCycle = $pdo->query("SELECT id FROM evaluation_cycles WHERE status = 'active' LIMIT 1");
    $cycle = $stmtCycle->fetch(PDO::FETCH_ASSOC);
    $cycleId = $cycle ? $cycle['id'] : 0;

    $kpi_progress = 0;
    if ($cycleId) {
        $stmtKPI = $pdo->prepare("SELECT total_final_score FROM kpi_summaries WHERE user_id = ? AND evaluation_cycle_id = ?");
        $stmtKPI->execute([$teacher_id, $cycleId]);
        $kpi_progress = $stmtKPI->fetchColumn() ?: 0;
    }
    $teacher['kpi_progress'] = $kpi_progress;

    // Return data with 'data' key to match frontend expectation
    echo json_encode([
        'success' => true,
        'data' => $teacher
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
}