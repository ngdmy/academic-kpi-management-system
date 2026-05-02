<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['admin','truongkhoa']);

$id = $_POST['subject_id'] ?? '';
$department_id = $_POST['department_id'] ?? '';
$subject_code = $_POST['subject_code'] ?? '';
$subject_name = $_POST['subject_name'] ?? '';
$credits = $_POST['credits'] ?? 0;
$theory = $_POST['theory_hours'] ?? 0;
$practice = $_POST['practice_hours'] ?? 0;
$program_code = $_POST['program_code'] ?? '';

if (!$subject_code || !$subject_name || !$program_code) {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu']);
    exit;
}

try {
    if ($id == '') {
        // Insert học phần
        $stmt = $pdo->prepare("INSERT INTO subjects(subject_code, subject_name, credits, theory_hours, practice_hours, is_active)
                               VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$subject_code, $subject_name, $credits, $theory, $practice]);
        $newId = $pdo->lastInsertId();

        // Gán vào chương trình đào tạo
        $stmt2 = $pdo->prepare("INSERT INTO subject_program(subject_id, program_code) VALUES (?, ?)");
        $stmt2->execute([$newId, $program_code]);

        echo json_encode(['success' => true, 'message' => "Đã thêm học phần"]);
    } else {
        // Update học phần
        $stmt = $pdo->prepare("UPDATE subjects 
                               SET subject_code=?, subject_name=?, credits=?, theory_hours=?, practice_hours=?
                               WHERE id=?");
        $stmt->execute([$subject_code, $subject_name, $credits, $theory, $practice, $id]);

        // Cập nhật CTĐT
        $pdo->prepare("DELETE FROM subject_program WHERE subject_id=?")->execute([$id]);
        $pdo->prepare("INSERT INTO subject_program(subject_id, program_code) VALUES (?, ?)")->execute([$id, $program_code]);

        echo json_encode(['success' => true, 'message' => "Đã cập nhật học phần"]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Lỗi: " . $e->getMessage()]);
}
