<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    checkPermission(['admin', 'truongkhoa']);
    
    $programCode = $_GET['program_code'] ?? '';
    
    if (!$programCode) {
        echo json_encode(['success' => false, 'message' => 'Thiếu program_code']);
        exit;
    }
    
    $sql = "SELECT s.id, s.subject_code, s.subject_name
            FROM subjects s
            INNER JOIN subject_program sp ON s.id = sp.subject_id
            WHERE sp.program_code = ? AND s.is_active = 1
            ORDER BY s.subject_code";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$programCode]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $subjects
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>