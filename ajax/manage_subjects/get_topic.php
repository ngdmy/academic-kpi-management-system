<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    checkPermission(['admin', 'truongkhoa']);
    
    $topicId = $_GET['id'] ?? null;
    
    if (!$topicId || !is_numeric($topicId)) {
        echo json_encode(['success' => false, 'message' => 'Thiếu ID đề mục hợp lệ.']);
        exit;
    }
    
    $sql = "SELECT id, subject_id, topic_title, type, content 
            FROM subject_topics 
            WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$topicId]);
    $topic = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($topic) {
        echo json_encode([
            'success' => true,
            'data' => $topic
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy đề mục'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>