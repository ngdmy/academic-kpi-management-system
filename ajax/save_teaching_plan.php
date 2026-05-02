<?php
// ajax/save_teaching_plan.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!$payload) {
    echo json_encode(['success'=>false,'message'=>'Missing payload']);
    exit;
}

$subject_id = intval($payload['subject_id'] ?? 0);
$type = $payload['type'] === 'TH' ? 'TH' : 'LT';
$rows = $payload['rows'] ?? []; // each row: week_number, hours, topic_id (optional), content

if (!$subject_id || !is_array($rows)) {
    echo json_encode(['success'=>false,'message'=>'Invalid data']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Option: delete existing plans for this subject+type then insert new
    $del = $pdo->prepare("DELETE FROM teaching_plans WHERE subject_id = ? AND type = ?");
    $del->execute([$subject_id, $type]);

    $ins = $pdo->prepare("INSERT INTO teaching_plans (subject_id, topic_id, week_number, hours, content, type, created_by)
                          VALUES (?, ?, ?, ?, ?, ?, ?)");

    foreach ($rows as $r) {
        $topic_id = isset($r['topic_id']) ? intval($r['topic_id']) : null;
        $week = intval($r['week_number'] ?? 0);
        $hours = intval($r['hours'] ?? 0);
        $content = $r['content'] ?? null;
        $ins->execute([$subject_id, $topic_id, $week, $hours, $content, $type, $_SESSION['user_id']]);
    }

    $pdo->commit();
    echo json_encode(['success'=>true,'message'=>'Saved successfully']);
} catch (Throwable $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
