<?php
session_start();
var_dump($_SESSION['user_id'], $_SESSION['role']);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit;
}

// Kiểm tra quyền
if (!checkPermission(['giangvien'])) {
    echo json_encode(['success' => false, 'message' => 'Không có quyền thực hiện']);
    exit;
}

$semester_id = $_POST['semester'] ?? '';
$subject_id = $_POST['subject'] ?? '';
$class_code = $_POST['classCode'] ?? '';

// Validate dữ liệu
if (empty($semester_id) || empty($subject_id) || empty($class_code)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin']);
    exit;
}

// Validate mã lớp (chỉ cho phép chữ, số, gạch dưới)
if (!preg_match('/^[a-zA-Z0-9_]+$/', $class_code)) {
    echo json_encode(['success' => false, 'message' => 'Mã lớp chỉ được chứa chữ cái, số và gạch dưới']);
    exit;
}

try {
    // Kiểm tra xem mã lớp đã tồn tại chưa trong bảng class_code
    $check_sql = "SELECT COUNT(*) FROM class_code WHERE class_code = ? AND semester_id = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$class_code, $semester_id]);
    $exists = $check_stmt->fetchColumn();

    if ($exists > 0) {
        echo json_encode(['success' => false, 'message' => 'Mã lớp đã tồn tại trong học kỳ này']);
        exit;
    }

    // Lấy thông tin học kỳ
    $semester_sql = "SELECT start_date, end_date FROM thoigian_hocky WHERE id_nhhk = ?";
    $semester_stmt = $pdo->prepare($semester_sql);
    $semester_stmt->execute([$semester_id]);
    $semester = $semester_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$semester) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy thông tin học kỳ']);
        exit;
    }

    // Lấy chương trình đào tạo từ môn học
    $program_sql = "SELECT program_code FROM subject_program WHERE subject_id = ? LIMIT 1";
    $program_stmt = $pdo->prepare($program_sql);
    $program_stmt->execute([$subject_id]);
    $program = $program_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$program) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy chương trình đào tạo cho môn học']);
        exit;
    }

    // Bắt đầu transaction
    $pdo->beginTransaction();

    // 1. Tạo class_code mới
    $class_sql = "INSERT INTO class_code (class_code, subject_id, giangvien_id, semester_id, program_code, created_at, updated_at) 
                  VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
    
    $class_stmt = $pdo->prepare($class_sql);
    $class_result = $class_stmt->execute([
        $class_code,
        $subject_id,
        $_SESSION['user_id'],
        $semester_id,
        $program['program_code']
    ]);

    if (!$class_result) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Lỗi khi tạo mã lớp']);
        exit;
    }

    $class_code_id = $pdo->lastInsertId();

    // 2. Tạo schedule mới với class_code_id
    $schedule_sql = "INSERT INTO schedules (giangvien_id, semester_id, program_code, subject_id, 
                     class_code_id, week_start, week_end, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
    
    $schedule_stmt = $pdo->prepare($schedule_sql);
    $schedule_result = $schedule_stmt->execute([
        $_SESSION['user_id'],
        $semester_id,
        $program['program_code'],
        $subject_id,
        $class_code_id,
        $semester['start_date'],
        $semester['end_date']
    ]);

    if (!$schedule_result) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Lỗi khi tạo lịch trình']);
        exit;
    }

    // Commit transaction
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Tạo lớp học phần thành công!',
        'class_code_id' => $class_code_id
    ]);

} catch (PDOException $e) {
    // Rollback nếu có lỗi
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Database error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra khi tạo lớp học phần. Vui lòng thử lại.'
    ]);
}
?>