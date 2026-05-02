<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";
checkPermission(['admin']);

header('Content-Type: application/json');

$semester_id = $_GET['semester_id'] ?? '';

try {
    $sql = "
        SELECT 
            s.id,
            s.giangvien_id,
            s.semester_id,
            s.program_code,
            s.subject_id,
            s.week_start,
            s.week_end,
            s.created_at,
            u.full_name,
            th.nam_hocky as semester_text,
            p.program_name, 
            sub.subject_code,
            sub.subject_name,
            sub.credits,
            GROUP_CONCAT(CONCAT(cc.class_code, '|', cc.enrollment) ORDER BY cc.class_code SEPARATOR ';;') as class_details
        FROM schedules s
        LEFT JOIN users u ON s.giangvien_id = u.id
        LEFT JOIN thoigian_hocky th ON s.semester_id = th.id_nhhk
        LEFT JOIN training_programs p ON s.program_code = p.program_code
        LEFT JOIN subjects sub ON s.subject_id = sub.id
        LEFT JOIN class_code cc ON s.giangvien_id = cc.giangvien_id 
            AND s.subject_id = cc.subject_id 
            AND s.semester_id = cc.semester_id
    ";
    
    $giangvien_id = $_GET['giangvien_id'] ?? '';

    // Xây dựng điều kiện WHERE động
    $where = [];
    $params = [];

    if ($semester_id) {
        $where[] = "s.semester_id = ?";
        $params[] = $semester_id;
    }
    if ($giangvien_id) {
        $where[] = "s.giangvien_id = ?";
        $params[] = $giangvien_id;
    }

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    // Luôn GROUP BY... để tránh lỗi SQL Mode only_full_group_by
    $sql .= " GROUP BY s.id, s.giangvien_id, s.semester_id, s.program_code, s.subject_id, 
                     s.week_start, s.week_end, s.created_at, u.full_name, 
                     th.nam_hocky, p.program_name, sub.subject_code, sub.subject_name, sub.credits";

    // Thêm ORDER BY để sắp xếp dễ nhìn (Mới xếp trên)
    $sql .= " ORDER BY s.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'schedules' => $schedules
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}