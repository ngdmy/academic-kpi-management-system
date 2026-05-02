<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

header('Content-Type: application/json');

try {
    $class_code_id = $_GET['id'] ?? null;

    if (!$class_code_id) {
        throw new Exception('Thiếu ID lớp học phần');
    }

    // Get class code details with subject and semester info
    $sql = "
        SELECT 
            cc.id,
            cc.class_code,
            cc.semester_id,
            s.subject_code,
            s.subject_name,
            s.credits,
            s.theory_hours,
            s.practice_hours,
            t.nam_hocky as semester_name,
            t.start_date as start_date,
            t.end_date as end_date,
            t.end_date as end_date,
            cc.program_code,
            cc.enrollment
        FROM class_code cc
        JOIN subjects s ON cc.subject_id = s.id
        JOIN thoigian_hocky t ON cc.semester_id = t.id_nhhk
        WHERE cc.id = ? AND cc.giangvien_id = ?
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$class_code_id, $_SESSION['user_id']]);
    $classDetail = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$classDetail) {
        throw new Exception('Không tìm thấy lớp học phần hoặc bạn không có quyền truy cập');
    }

    echo json_encode([
        'success' => true,
        'data' => $classDetail
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
