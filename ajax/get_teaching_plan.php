<?php
// ajax/get_teaching_plan.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
session_start();

$subject_id = intval($_GET['subject_id'] ?? 0);
$type = $_GET['type'] ?? 'LT';

if (!$subject_id) {
    echo json_encode(['success'=>false,'message'=>'Missing subject_id']);
    exit;
}

try {
    // 1) ưu tiên lấy teaching_plans nếu admin đã tạo
    $stmt = $pdo->prepare("SELECT tp.id, tp.week_number, tp.hours, tp.content, tp.topic_id, st.topic_title
                           FROM teaching_plans tp
                           LEFT JOIN subject_topics st ON tp.topic_id = st.id
                           WHERE tp.subject_id = ? AND tp.type = ?
                           ORDER BY tp.week_number ASC");
    $stmt->execute([$subject_id, $type]);
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($plans)) {
        echo json_encode(['success'=>true,'source'=>'plans','data'=>$plans]);
        exit;
    }

    // 2) nếu không có plans -> lấy từ subject_topics theo type
    $stmt2 = $pdo->prepare("SELECT id, topic_title, content, hours 
                            FROM subject_topics 
                            WHERE subject_id = ? AND `type` = ?
                            ORDER BY id ASC");
    $stmt2->execute([$subject_id, $type]);
    $topics = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success'=>true,'source'=>'topics','data'=>$topics]);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
