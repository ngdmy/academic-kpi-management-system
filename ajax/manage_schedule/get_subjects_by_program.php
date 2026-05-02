<?php
require_once "../../includes/config.php";
$program_code = $_GET['program_code'] ?? null;
if (!$program_code) {
    echo json_encode(['success' => false, 'message' => 'Thiếu mã chương trình']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT s.id, s.subject_code, s.subject_name
    FROM subjects s
    JOIN subject_program sp ON s.id = sp.subject_id
    WHERE sp.program_code = ? AND s.is_active = 1
    ORDER BY s.subject_code
");
$stmt->execute([$program_code]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'subjects' => $subjects]);
?>