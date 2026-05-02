<?php
require_once "../../includes/config.php";

$giangvien_id = $_GET['giangvien_id'] ?? null;
if (!$giangvien_id) {
    echo json_encode(['success' => false, 'message' => 'Thiếu giảng viên']);
    exit;
}

// Lấy department_id của giảng viên
$stmt = $pdo->prepare("SELECT department_id FROM users WHERE id = ?");
$stmt->execute([$giangvien_id]);
$dep = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dep) {
    echo json_encode(['success' => false, 'message' => 'Không tìm thấy giảng viên']);
    exit;
}

$stmt = $pdo->prepare("SELECT program_code, program_name FROM training_programs WHERE department_id = ?");
$stmt->execute([$dep['department_id']]);
$programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'programs' => $programs]);
