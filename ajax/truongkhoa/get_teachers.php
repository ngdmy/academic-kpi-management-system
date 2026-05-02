<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

try {
    $departmentId = $_SESSION['department_id'];
    
    // Parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $kpiStatus = isset($_GET['kpi_status']) ? $_GET['kpi_status'] : 'all';

    // Base conditions
    $where = "u.user_type = 'giangvien' AND u.department_id = ?";
    $params = [$departmentId];

    // Filter by keyword
    if ($keyword) {
        $where .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }

    // Filter by status
    if ($status !== 'all') {
        $where .= " AND u.is_active = ?";
        $params[] = ($status === 'active' ? 1 : 0);
    }

    // Get current evaluation cycle
    $stmtCycle = $pdo->query("SELECT id FROM evaluation_cycles WHERE status = 'active' LIMIT 1");
    $currentCycle = $stmtCycle->fetch(PDO::FETCH_ASSOC);
    $cycleId = $currentCycle ? $currentCycle['id'] : 0;

    // Count total records for pagination
    $countSql = "SELECT COUNT(*) FROM users u WHERE $where";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    // 1. Get Totals for Calculation (Assumes all active indicators are assigned to everyone, or we just count assigned ones)
    // Ideally we count how many are assigned to this user.
    // Progress = (Submitted / Total Assigned) * 100
    
    // Main Query
    $sql = "
        SELECT 
            t.*,
            CASE 
                WHEN pending_count > 0 THEN 'pending'
                WHEN approved_count > 0 AND pending_count = 0 THEN 'approved'
                WHEN submitted_count > 0 THEN 'judging' -- submitted but maybe waiting for final summary?
                ELSE 'inactive' -- or 'draft'
            END as kpi_status_derived,
            
            CASE 
                WHEN total_assigned > 0 THEN CEIL((submitted_count / total_assigned) * 100)
                ELSE 0 
            END as real_progress
            
        FROM (
            SELECT 
                u.id,
                u.full_name,
                u.email,
                u.is_active,
                (SELECT COUNT(*) FROM schedules s WHERE s.giangvien_id = u.id) AS subject_count,
                
                -- KPI Counts
                (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = u.id AND evaluation_cycle_id = ? AND assigned_by IS NOT NULL) as total_assigned,
                (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = u.id AND evaluation_cycle_id = ? AND status != 'assigned' AND status != 'draft') as submitted_count,
                (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = u.id AND evaluation_cycle_id = ? AND status = 'pending') as pending_count,
                (SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = u.id AND evaluation_cycle_id = ? AND status = 'approved') as approved_count,
                COALESCE(ks.total_final_score, 0) as final_score
                
            FROM users u
            LEFT JOIN kpi_summaries ks ON u.id = ks.user_id AND ks.evaluation_cycle_id = ?
            WHERE $where
        ) t
    ";

    // Parameters for subqueries and WHERE clause
    // Subqueries need cycleId. Main WHERE needs departmentId and others.
    // Order: cycleId (x5 for 5 subqueries/joins) + WHERE params
    
    $finalParams = array_merge(
        [$cycleId, $cycleId, $cycleId, $cycleId, $cycleId], 
        $params
    );

    // Filter by KPI Status (Using Having on derived table would be cleaner but fetching all and sorting/limiting is complex with complex subqueries in MySQL view)
    // For pagination to work correctly with filtering, we absolutely must put the filter in the WHERE/HAVING clause of the count and select.
    // Since this is becoming complex, let's append the HAVING clause.
    
    if ($kpiStatus !== 'all') {
        if ($kpiStatus === 'pending') {
            $sql .= " WHERE pending_count > 0";
        } elseif ($kpiStatus === 'completed') {
            $sql .= " WHERE approved_count > 0 AND pending_count = 0"; // Simplified 'completed' definition
        } elseif ($kpiStatus === 'late') {
            // Late logic is hard without deadlines on data. Skipping for now or based on cycle end date.
        }
    }
    
    $sql .= " ORDER BY t.full_name ASC LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($finalParams);
    $teachersRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for response
    $teachers = [];
    foreach ($teachersRaw as $row) {
        $teachers[] = [
            'id' => $row['id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'is_active' => $row['is_active'],
            'subject_count' => $row['subject_count'],
            'kpi_progress' => $row['real_progress'], // Use the calculated percentage
            'kpi_status' => $row['kpi_status_derived']
        ];
    }

    // Stats Logic (unchanged)
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type='giangvien' AND department_id=?");
    $stmtTotal->execute([$departmentId]);
    $totalTeachers = $stmtTotal->fetchColumn();

    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type='giangvien' AND department_id=? AND is_active=1");
    $stmtActive->execute([$departmentId]);
    $activeTeachers = $stmtActive->fetchColumn();
    
    // Recalculate pending KPI strictly
    $stmtPending = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) 
        FROM lecturer_kpi_data 
        WHERE evaluation_cycle_id = ? AND status = 'pending'
        AND user_id IN (SELECT id FROM users WHERE department_id = ?)
    ");
    $stmtPending->execute([$cycleId, $departmentId]);
    $pendingKPI = $stmtPending->fetchColumn();

    echo json_encode([
        "success" => true,
        "data" => $teachers,
        "pagination" => [
            "current_page" => $page,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords,
            "limit" => $limit
        ],
        "stats" => [
            "total" => $totalTeachers,
            "active" => $activeTeachers,
            "pending_kpi" => $pendingKPI
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Lỗi server: " . $e->getMessage()
    ]);
}
