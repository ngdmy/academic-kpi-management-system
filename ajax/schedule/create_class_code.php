<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit;
}

checkPermission(['giangvien']);

$classCode  = $_POST['classCode'] ?? '';
$semesterId = $_POST['semester'] ?? '';
$subjectId  = $_POST['subject'] ?? '';

if (!$classCode || !$semesterId || !$subjectId) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin']);
    exit;
}

try {

    // 🔍 Lấy subject_code từ subject_id
    $subStmt = $pdo->prepare("SELECT subject_code FROM subjects WHERE id = ?");
    $subStmt->execute([$subjectId]);
    $subject = $subStmt->fetch(PDO::FETCH_ASSOC);

    if (!$subject) {
        echo json_encode(['success' => false, 'message' => 'Môn học không tồn tại']);
        exit;
    }

    $subjectCode = $subject['subject_code'];

    // 🔐 Kiểm tra mã lớp phải chứa mã môn học
    if (strpos($classCode, $subjectCode) === false) {
        echo json_encode([
            'success' => false,
            'message' => "Mã lớp phải chứa mã môn học ($subjectCode)"
        ]);
        exit;
    }

    // 🔄 Kiểm tra mã lớp trùng
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM class_code WHERE class_code = ? AND semester_id = ?");
    $stmt->execute([$classCode, $semesterId]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'Mã lớp đã tồn tại trong học kỳ này']);
        exit;
    }

    // 📝 Lưu mã lớp vào database
    $stmt = $pdo->prepare("
        INSERT INTO class_code (class_code, subject_id, giangvien_id, semester_id, program_code, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $programCode = $_POST['program_code'] ?? null;
    $stmt->execute([$classCode, $subjectId, $_SESSION['user_id'], $semesterId, $programCode]);


    echo json_encode(['success' => true, 'message' => 'Tạo mã lớp thành công']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi PDO: ' . $e->getMessage()]);
}
