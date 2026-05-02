<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

try {
    // Tổng số học phần
    $stmt1 = $pdo->query("SELECT COUNT(*) AS total_subjects FROM subjects");
    $subjects = $stmt1->fetch(PDO::FETCH_ASSOC)['total_subjects'];

    // Tổng số đề mục
    $stmt2 = $pdo->query("SELECT COUNT(*) AS total_topics FROM subject_topics");
    $topics = $stmt2->fetch(PDO::FETCH_ASSOC)['total_topics'];

    echo json_encode([
        'success' => true,
        'subjects' => intval($subjects),
        'topics' => intval($topics)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
