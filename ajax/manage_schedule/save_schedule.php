<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";
checkPermission(['admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

try {
    $giangvien_id = $_POST['giangvien_id'] ?? '';
    $semester_id = $_POST['semester_id'] ?? '';
    $program_code = $_POST['program_code'] ?? '';
    $subject_id = $_POST['subject_id'] ?? '';
    $week_start = $_POST['week_start'] ?? '';
    $week_end = $_POST['week_end'] ?? '';
    $schedule_id = $_POST['id'] ?? '';

    // Validation
    if (empty($giangvien_id) || empty($semester_id) || empty($program_code) || empty($subject_id)) {
        throw new Exception('Vui lòng điền đầy đủ thông tin bắt buộc');
    }
    
    if ($schedule_id) {
        // Update existing schedule
        $pdo->beginTransaction();
        
        try {
            // First, get the old values to know which class_code entries to update
            $stmt = $pdo->prepare("SELECT giangvien_id, subject_id, semester_id FROM schedules WHERE id = ?");
            $stmt->execute([$schedule_id]);
            $oldSchedule = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$oldSchedule) {
                throw new Exception('Không tìm thấy phân công để cập nhật');
            }
            
            // Update the schedule
            $stmt = $pdo->prepare("
                UPDATE schedules 
                SET giangvien_id = ?, semester_id = ?, program_code = ?, subject_id = ?, 
                    week_start = ?, week_end = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$giangvien_id, $semester_id, $program_code, $subject_id, $week_start, $week_end, $schedule_id]);
            
            // 🔄 Update all related class_code entries IN THE SAME SEMESTER
            // Update based on old giangvien_id, subject_id AND semester_id to new values
            $stmt = $pdo->prepare("
                UPDATE class_code 
                SET giangvien_id = ?, semester_id = ?, program_code = ?, subject_id = ?, updated_at = NOW()
                WHERE giangvien_id = ? AND subject_id = ? AND semester_id = ?
            ");
            $stmt->execute([
                $giangvien_id, 
                $semester_id, 
                $program_code, 
                $subject_id,
                $oldSchedule['giangvien_id'],
                $oldSchedule['subject_id'],
                $oldSchedule['semester_id']  // Only update class codes in the same semester
            ]);
            
            $updatedClassCodes = $stmt->rowCount();
            
            $pdo->commit();
            
            $message = "Cập nhật phân công thành công! Đã cập nhật $updatedClassCodes mã lớp liên quan.";
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    } else {
        // Insert new schedule
        $stmt = $pdo->prepare("
            INSERT INTO schedules (giangvien_id, semester_id, program_code, subject_id, week_start, week_end, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$giangvien_id, $semester_id, $program_code, $subject_id, $week_start, $week_end]);
        $message = 'Thêm phân công thành công!';
    }

    echo json_encode(['status' => 'success', 'message' => $message]);
    
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}