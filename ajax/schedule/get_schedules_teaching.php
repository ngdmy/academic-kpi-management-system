<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkPermission(['admin','giangvien']);

header('Content-Type: application/json');

$semester_id = $_GET['semester_id'] ?? '';
$user_id = $_SESSION['user_id']; // ID giảng viên đang đăng nhập

try {
    $sql = "
        SELECT 
            s.id,
            s.giangvien_id,
            s.semester_id,
            s.program_code,
            s.subject_id,
            cn.class_code,
            cn.id AS class_code_id,
            u.full_name,
            th.nam_hocky as semester_text,
            p.program_name, 
            sub.subject_code,
            sub.subject_name
        FROM schedules s
        LEFT JOIN users u ON s.giangvien_id = u.id
        LEFT JOIN thoigian_hocky th ON s.semester_id = th.id_nhhk
        LEFT JOIN training_programs p ON s.program_code = p.program_code
        LEFT JOIN subjects sub ON s.subject_id = sub.id
        LEFT JOIN class_code cn ON cn.subject_id = s.subject_id 
                         AND cn.semester_id = s.semester_id
                         AND cn.giangvien_id = s.giangvien_id
        WHERE s.giangvien_id = ? 
    ";

    $params = [$user_id];

    if ($semester_id) {
        $sql .= " AND s.semester_id = ?";
        $params[] = $semester_id;
    }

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
