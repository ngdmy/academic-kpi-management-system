<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin']);

try {
    // Đếm tổng số chương trình
    $stmt1 = $pdo->query("SELECT COUNT(*) AS total_programs FROM training_programs");
    $totalPrograms = $stmt1->fetch(PDO::FETCH_ASSOC)['total_programs'];

    // Đếm tổng số học phần (nếu có bảng subjects)
    $stmt2 = $pdo->query("SELECT COUNT(*) AS total_subjects FROM subjects");
    $totalSubjects = $stmt2->fetch(PDO::FETCH_ASSOC)['total_subjects'];

    echo json_encode([
        'success' => true,
        'total_programs' => (int)$totalPrograms,
        'total_subjects' => (int)$totalSubjects
    ]);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
    exit;
}
