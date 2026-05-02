<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

try {
    $departmentId = $_SESSION['department_id'];
    
    //Parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
    $programCode = isset($_GET['program_code']) ? trim($_GET['program_code']) : '';
    $assignmentStatus = isset($_GET['assignment_status']) ? $_GET['assignment_status'] : 'all';

    // Base query - get subjects through programs that belong to the department
    $where = "EXISTS (
        SELECT 1 FROM subject_program sp
        JOIN training_programs p ON sp.program_code = p.program_code
        WHERE sp.subject_id = s.id
        AND p.department_id = ?
    )";
    $params = [$departmentId];

    // Filter by keyword
    if ($keyword) {
        $where .= " AND (s.subject_code LIKE ? OR s.subject_name LIKE ?)";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }

    // Filter by program - check if subject is in schedules or class_code with the program
    // if ($programCode) {
    //     $where .= " AND (EXISTS (SELECT 1 FROM schedules sch WHERE sch.subject_id = s.id AND sch.program_code = ?) 
    //                 OR EXISTS (SELECT 1 FROM class_code cc WHERE cc.subject_id = s.id AND cc.program_code = ?))";
    //     $params[] = $programCode;
    //     $params[] = $programCode;
    // }
    if ($programCode) {
        $where .= " AND EXISTS (
            SELECT 1 FROM subject_program sp
            WHERE sp.subject_id = s.id
            AND sp.program_code = ?
        )";
        $params[] = $programCode;
    }


    // Count total records
    $countSql = "
        SELECT COUNT(DISTINCT s.id) 
        FROM subjects s
        WHERE $where
    ";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = $stmtCount->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);

    // Main query with assignment info
    $sql = "
        SELECT DISTINCT
            s.id,
            s.subject_code,
            s.subject_name,
            s.credits,
            s.theory_hours,
            s.practice_hours,
            GROUP_CONCAT(DISTINCT u.full_name SEPARATOR ', ') AS assigned_teachers,
            CASE 
                WHEN COUNT(sch.id) > 0 THEN 'assigned'
                ELSE 'unassigned'
            END AS assignment_status
        FROM subjects s
        LEFT JOIN schedules sch ON s.id = sch.subject_id
        LEFT JOIN users u ON sch.giangvien_id = u.id
        WHERE $where
        GROUP BY s.id
    ";

    // Filter by assignment status (post-group filter)
    if ($assignmentStatus !== 'all') {
        $sql .= " HAVING assignment_status = ?";
        $params[] = $assignmentStatus;
    }

    $sql .= " ORDER BY s.subject_code ASC LIMIT $limit OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Stats
    $stmtTotal = $pdo->prepare("
        SELECT COUNT(DISTINCT s.id) 
        FROM subjects s
        WHERE EXISTS (
            SELECT 1 FROM subject_program sp
            JOIN training_programs p ON sp.program_code = p.program_code
            WHERE sp.subject_id = s.id
            AND p.department_id = ?
        )
    ");
    $stmtTotal->execute([$departmentId]);
    $totalSubjects = $stmtTotal->fetchColumn();

    $stmtAssigned = $pdo->prepare("
        SELECT COUNT(DISTINCT sch.subject_id) 
        FROM schedules sch
        JOIN subjects s ON sch.subject_id = s.id
        WHERE EXISTS (
            SELECT 1 FROM subject_program sp
            JOIN training_programs p ON sp.program_code = p.program_code
            WHERE sp.subject_id = s.id
            AND p.department_id = ?
        )
    ");
    $stmtAssigned->execute([$departmentId]);
    $assignedSubjects = $stmtAssigned->fetchColumn();

    echo json_encode([
        "success" => true,
        "data" => $subjects,
        "pagination" => [
            "current_page" => $page,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords,
            "limit" => $limit
        ],
        "stats" => [
            "total" => $totalSubjects,
            "assigned" => $assignedSubjects,
            "unassigned" => $totalSubjects - $assignedSubjects
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Lỗi server: " . $e->getMessage()
    ]);
}
