<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['admin','truongkhoa']);

$id = $_POST['topic_id'] ?? '';
$subject_id = $_POST['subject_id'] ?? '';
$topic_title = $_POST['topic_title'] ?? '';
$type = $_POST['type'] ?? 0;
$content = $_POST['content'] ?? '';

if (!$subject_id || !$topic_title || !$content) {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu bắt buộc']);
    exit;
}

try {
    if ($id == '') {
        // Insert đề mục mới
        $stmt = $pdo->prepare("INSERT INTO subject_topics(subject_id, topic_title, type, content) 
                               VALUES (?, ?, ?, ?)");
        $stmt->execute([$subject_id, $topic_title, $type, $content]);
        echo json_encode(['success' => true, 'message' => "Đã thêm đề mục"]);
    } else {
        // Update đề mục
        $stmt = $pdo->prepare("UPDATE subject_topics 
                               SET topic_title=?, type=?, content=?
                               WHERE id=?");
        $stmt->execute([$topic_title, $type, $content, $id]);
        echo json_encode(['success' => true, 'message' => "Đã cập nhật đề mục"]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Lỗi: " . $e->getMessage()]);
}
?>