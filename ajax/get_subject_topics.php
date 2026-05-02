<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json; charset=utf-8');

$subject_id = $_GET['subject_id'] ?? null;
$type_param = $_GET['type'] ?? null;

// Chuyển đổi 'LT'/'TH' sang 0/1
$type = null;
if ($type_param === 'LT') $type = 0;
elseif ($type_param === 'TH') $type = 1;

if (!$subject_id) {
    echo json_encode(['success' => false, 'message' => 'Thiếu subject_id']);
    exit;
}

try {
    $sql = "SELECT id, topic_title, content, type 
            FROM subject_topics 
            WHERE subject_id = ?";
    $params = [$subject_id];

    if ($type !== null) {
        $sql .= " AND type = ?";
        $params[] = $type;
    }

    $sql .= " ORDER BY id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'topics' => $topics]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
