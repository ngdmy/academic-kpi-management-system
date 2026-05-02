<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin', 'truongkhoa']);

try {
    $sql = "
        SELECT 
            tp.program_code AS id,   -- Dùng program_code làm id
            tp.program_code,
            tp.program_name,
            tp.department_id,
            tp.he_dao_tao,
            d.department_name
        FROM training_programs tp
        LEFT JOIN departments d ON tp.department_id = d.id
        ORDER BY d.department_name ASC, tp.program_name ASC
    ";

    $stmt = $pdo->query($sql);
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $programs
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
