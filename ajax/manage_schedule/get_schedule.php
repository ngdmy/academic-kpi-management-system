<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";
checkPermission(['admin']);

header('Content-Type: application/json; charset=utf-8');

try {
    $semester_id = $_GET['semester_id'] ?? '';

    $sql = "SELECT 
                s.id,
                s.giangvien_id,
                u.full_name,
                s.semester_id,
                th.nam_hocky,
                s.program_code,
                p.program_name,
                s.subject_id,
                sub.subject_code,
                sub.subject_name,
                s.class_code_id,
                c.class_code,
                s.week_start,
                s.week_end
            FROM schedules s
            LEFT JOIN users u ON s.giangvien_id = u.id
            LEFT JOIN subjects sub ON s.subject_id = sub.id
            LEFT JOIN training_programs p ON s.program_code = p.program_code
            LEFT JOIN class_code c ON s.class_code_id = c.id
            LEFT JOIN thoigian_hocky th ON s.semester_id = th.id_nhhk
            WHERE (:semester_id = '' OR s.semester_id = :semester_id)
            ORDER BY s.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['semester_id' => $semester_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'schedules' => $rows]);

} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
