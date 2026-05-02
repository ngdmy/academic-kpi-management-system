<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    checkPermission(['admin', 'truongkhoa']);
    
    // Lấy subject_id từ request
    $subjectId = $_GET['subject_id'] ?? null;
    
    if (!$subjectId || !is_numeric($subjectId)) {
        echo json_encode(['success' => false, 'message' => 'Thiếu ID học phần hợp lệ.']);
        exit;
    }
    
    // SQL truy vấn đề mục dựa trên subject_id
    // Bảng: subject_topics (subject_id, topic_title, content, type)
    $sql = "SELECT
                id,
                subject_id, 
                topic_title, 
                content, 
                type 
            FROM subject_topics 
            WHERE subject_id = ? 
            ORDER BY id ASC"; // Sắp xếp theo ID để đảm bảo thứ tự
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$subjectId]);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $topics
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>