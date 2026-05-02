<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

try {
    $departmentId = $_SESSION['department_id'];
    $cycleId = isset($_GET['cycle_id']) ? (int)$_GET['cycle_id'] : 0;
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    if (!$cycleId) {
        // Default to the latest cycle if not provided
        $stmtCycle = $pdo->query("SELECT id FROM evaluation_cycles ORDER BY start_date DESC LIMIT 1");
        $cycleId = $stmtCycle->fetchColumn();
    }

    if (!$cycleId) {
        echo json_encode(['success' => true, 'data' => [], 'pagination' => []]);
        exit;
    }

    // Base query
    $where = "u.department_id = ? AND u.user_type = 'giangvien'";
    $params = [$departmentId];

    // Filter by keyword
    if ($keyword) {
        $where .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }

    // Build the query
    $sql = "
        SELECT 
            t.*,
            CASE 
                WHEN pending_count > 0 THEN 'pending'
                WHEN approved_count > 0 AND pending_count = 0 THEN 'approved'
                ELSE 'draft'
            END as status
        FROM (
            SELECT 
                u.id as user_id,
                u.full_name,
                u.email,
                u.avatar_url,
                ks.id as summary_id,
                ks.total_final_score,
                ks.approved_by,
                ks.updated_at as submission_date,
                (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = u.id AND evaluation_cycle_id = ? AND status = 'pending') as pending_count,
                (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = u.id AND evaluation_cycle_id = ? AND status = 'approved') as approved_count
            FROM users u
            LEFT JOIN kpi_summaries ks ON u.id = ks.user_id AND ks.evaluation_cycle_id = ?
            WHERE $where
        ) t
    ";
    
    // Params: cycleId (sub1), cycleId (sub2), cycleId (join), departmentId, [keywords...]
    // We need to reconstruct params array carefully.
    $newParams = [$cycleId, $cycleId, $cycleId]; // Check if previous step messed up params?
    // Actually the previous step replaced lines 39-62.
    // I should simply replace the whole query block again to be safe.
    // Re-setting params manually here to avoid confusion with previous modification.
    $params = array_merge([$cycleId, $cycleId, $cycleId], [$departmentId]);
    if ($keyword) {
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }

    // Filter by status
    if ($status !== 'all') {
        $sql .= " HAVING status = ?";
        $params[] = $status;
    }

    // Count total for pagination
    $countSql = "SELECT COUNT(*) FROM ($sql) as sub";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    // Add ordering and limit
    $sql .= " ORDER BY full_name ASC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $lecturers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate stats
    // Total lecturers
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM users WHERE department_id = ? AND user_type = 'giangvien'");
    $stmtTotal->execute([$departmentId]);
    $totalLecturers = $stmtTotal->fetchColumn();

    // Submitted (Pending + Approved)
    $stmtSubmitted = $pdo->prepare("
        SELECT COUNT(*) 
        FROM kpi_summaries ks 
        JOIN users u ON ks.user_id = u.id 
        WHERE u.department_id = ? AND ks.evaluation_cycle_id = ? AND ks.is_finalized = 1
    ");
    $stmtSubmitted->execute([$departmentId, $cycleId]);
    $totalSubmitted = $stmtSubmitted->fetchColumn();

    // Approved
    $stmtApproved = $pdo->prepare("
        SELECT COUNT(*) 
        FROM kpi_summaries ks 
        JOIN users u ON ks.user_id = u.id 
        WHERE u.department_id = ? AND ks.evaluation_cycle_id = ? AND ks.approved_by IS NOT NULL
    ");
    $stmtApproved->execute([$departmentId, $cycleId]);
    $totalApproved = $stmtApproved->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => $lecturers,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'limit' => $limit
        ],
        'stats' => [
            'total_lecturers' => $totalLecturers,
            'submitted' => $totalSubmitted,
            'approved' => $totalApproved,
            'pending' => $totalSubmitted - $totalApproved,
            'not_submitted' => $totalLecturers - $totalSubmitted
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
