<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

header('Content-Type: application/json');

try {
    $user_id = $_SESSION['user_id'];
    $semester_id = $_GET['semester_id'] ?? null;

    // Build query to get all class codes for this lecturer
    $sql = "
        SELECT 
            cc.id,
            cc.class_code,
            cc.semester_id,
            s.subject_code,
            s.subject_name,
            t.nam_hocky as semester_text,
            cc.program_code,
            cc.enrollment
        FROM class_code cc
        JOIN subjects s ON cc.subject_id = s.id
        JOIN thoigian_hocky t ON cc.semester_id = t.id_nhhk
        WHERE cc.giangvien_id = ?
    ";

    $params = [$user_id];

    // Add semester filter if provided
    if ($semester_id) {
        $sql .= " AND cc.semester_id = ?";
        $params[] = $semester_id;
    }

    $sql .= " ORDER BY t.id_nhhk DESC, s.subject_code ASC, cc.class_code ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'schedules' => $schedules
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi database: ' . $e->getMessage()
    ]);
}
