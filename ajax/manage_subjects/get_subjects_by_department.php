<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    checkPermission(['admin', 'truongkhoa']);
    
    // Lấy danh sách học phần với thông tin khoa và chương trình đào tạo
    $sql = "SELECT 
                s.id,
                s.subject_code,
                s.subject_name,
                s.credits,
                s.theory_hours,
                s.practice_hours,
                p.program_code,
                p.program_name,
                p.department_id,
                d.department_name
            FROM subjects s
            LEFT JOIN subject_program sp ON s.id = sp.subject_id
            LEFT JOIN training_programs p ON sp.program_code = p.program_code
            LEFT JOIN departments d ON p.department_id = d.id
            WHERE s.is_active = 1
            ORDER BY d.department_name, p.program_name, s.subject_code";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Đếm tổng số học phần
    $countSql = "SELECT COUNT(*) as total FROM subjects WHERE is_active = 1";
    $countStmt = $pdo->query($countSql);
    $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo json_encode([
        'success' => true,
        'data' => $subjects,
        'total_subjects' => $total
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>