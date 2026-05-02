<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin', 'truongkhoa']);

if (!isset($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Thiếu ID chương trình đào tạo.'
    ]);
    exit;
}

$id = $_GET['id'];

try {
    $stmt = $pdo->prepare("
        SELECT 
            program_code,
            program_name,
            department_id,
            duration,
            he_dao_tao,
            description,
            created_at,
            updated_at
        FROM training_programs
        WHERE program_code = ?
    ");
    $stmt->execute([$id]);
    $program = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$program) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy chương trình đào tạo.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data' => $program
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
    exit;
}
