<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

try {
    $departmentId = $_SESSION['department_id'];
    
    $stmt = $pdo->prepare("SELECT program_code, program_name, duration FROM training_programs WHERE department_id = ?");
    $stmt->execute([$departmentId]);
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $programs
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
