<?php
// ajax/get_admin_programs.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$dept_id = $_SESSION['department_id'] ?? null;
if (!$dept_id) {
    echo json_encode(['success'=>false,'message'=>'No department set']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT program_code, program_name FROM training_programs WHERE department_id = ? ORDER BY program_name");
    $stmt->execute([$dept_id]);
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'programs'=>$programs]);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
