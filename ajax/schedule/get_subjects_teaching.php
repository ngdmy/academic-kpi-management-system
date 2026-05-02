<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');
redirectIfNotLoggedIn();

if (empty($_GET['semester_id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin học kỳ.']);
    exit;
}

$semester_id = $_GET['semester_id'];

try {
    if (!isset($pdo)) {
        throw new Exception('Lỗi: Kết nối cơ sở dữ liệu chưa được khởi tạo.');
    }

    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Lỗi: Không xác định được giảng viên đang đăng nhập.');
    }

    $user_id = $_SESSION['user_id'];

    // 🔹 Lấy danh sách môn học mà giảng viên này được phân công trong học kỳ đó
    $sql = "
    SELECT DISTINCT 
        s.id AS subject_id,
        s.subject_code,
        s.subject_name,
        s.credits,
        s.theory_hours,
        s.practice_hours,
        tp.program_code
    FROM schedules sch
    INNER JOIN subjects s ON sch.subject_id = s.id
    LEFT JOIN subject_program sp ON sp.subject_id = s.id
    LEFT JOIN training_programs tp ON tp.program_code = sp.program_code
    WHERE sch.giangvien_id = ? 
      AND sch.semester_id = ?
    ORDER BY s.subject_code
";


    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $semester_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($subjects)) {
        echo json_encode([
            'success' => false,
            'message' => 'Không có môn học nào được phân công trong học kỳ này.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ✅ Trả dữ liệu về
    echo json_encode([
        'success' => true,
        'subjects' => $subjects
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi PDO: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
