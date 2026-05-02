<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

try {
    $departmentId = $_SESSION['department_id'];
    $cycleId = isset($_GET['cycle_id']) ? (int)$_GET['cycle_id'] : 0;
    $semesterId = isset($_GET['semester_id']) ? (int)$_GET['semester_id'] : 0;
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Default Cycle if not provided
    if (!$cycleId) {
        $stmtCycle = $pdo->query("SELECT id FROM evaluation_cycles WHERE status='active' ORDER BY start_date DESC LIMIT 1");
        $cycleId = $stmtCycle->fetchColumn();
    }

    // Determine filter conditions
    $where = "u.user_type = 'giangvien' AND u.department_id = ?";
    $params = [$departmentId];

    if ($keyword) {
        $where .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }

    // 1. Get List of Teachers
    // Count First
    $countSql = "SELECT COUNT(*) FROM users u WHERE $where";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    // Fetch Teachers
    $sql = "SELECT u.id, u.full_name, u.email FROM users u WHERE $where ORDER BY u.full_name ASC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Enrich with KPI Stats and Teaching Stats
    $reportData = [];

    // TEACHING STATS QUERY - Needs semester_id
    // If semester_id is 0/null, we might sum all? Or just current? Let's assume current or all if 0.
    // Ideally user selects a semester. If not, maybe we pick latest?
    if (!$semesterId) {
        // Try to get latest semester from thoigian_hocky
        $stmtSem = $pdo->query("SELECT id_nhhk FROM thoigian_hocky ORDER BY id_nhhk DESC LIMIT 1");
        $semesterId = $stmtSem->fetchColumn();
    }

    // Prepare statements for reuse loop
    // KPI Stats: Sum of status from lecturer_kpi_data ? Or use kpi_summaries?
    // Use kpi_summaries for final score.
    // Use lecturer_kpi_data for counts (assigned, completed, pending).
    
    // KPI Stats
    $stmtKPI = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = ? AND evaluation_cycle_id = ?) as total_kpi,
            (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = ? AND evaluation_cycle_id = ? AND status='approved') as completed_kpi,
            (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = ? AND evaluation_cycle_id = ? AND status='pending') as pending_kpi,
            ks.total_final_score
        FROM users u 
        LEFT JOIN kpi_summaries ks ON u.id = ks.user_id AND ks.evaluation_cycle_id = ?
        WHERE u.id = ?
    ");

    // Teaching Stats: Sum of (theory + practice) * enrollment? OR just sum of subject hours?
    // User asked for "số giờ, số lượng sinh viên".
    // Teaching Hours usually = (Theory + Practice) * Class multiplier?
    // Or just simple sum of hours of assigned classes.
    // Let's sum unique class hours.
    // Student Count = Sum of enrollment of assigned classes.
    
    // Logic: Look at `class_code` table for this lecturer and semester.
    // Join `subjects` to get hours.
    $stmtTeaching = $pdo->prepare("
        SELECT 
            SUM(cc.enrollment) as total_students,
            SUM(s.theory_hours + s.practice_hours) as total_hours
        FROM class_code cc
        JOIN subjects s ON cc.subject_id = s.id
        WHERE cc.giangvien_id = ? AND cc.semester_id = ?
    ");

    foreach ($teachers as $teacher) {
        $tId = $teacher['id'];
        
        // Fetch KPI
        $stmtKPI->execute([$tId, $cycleId, $tId, $cycleId, $tId, $cycleId, $cycleId, $tId]);
        $kpiStats = $stmtKPI->fetch(PDO::FETCH_ASSOC);

        // Fetch Teaching
        $stmtTeaching->execute([$tId, $semesterId]);
        $teachingStats = $stmtTeaching->fetch(PDO::FETCH_ASSOC);

        $reportData[] = [
            'id' => $tId,
            'full_name' => $teacher['full_name'],
            'email' => $teacher['email'],
            'total_students' => $teachingStats['total_students'] ?? 0,
            'total_hours' => $teachingStats['total_hours'] ?? 0,
            'total_kpi' => $kpiStats['total_kpi'] ?? 0,
            'completed_kpi' => $kpiStats['completed_kpi'] ?? 0,
            'pending_kpi' => $kpiStats['pending_kpi'] ?? 0,
            'final_score' => $kpiStats['total_final_score']
        ];
    }

    // Get Semesters for filter if needed (sent on every request or just first?)
    // Let's send them to be safe/easy.
    $stmtAllSem = $pdo->query("SELECT id_nhhk as id, nam_hocky as semester_name FROM thoigian_hocky ORDER BY id_nhhk DESC");
    $semesters = $stmtAllSem->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $reportData,
        'semesters' => $semesters,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
