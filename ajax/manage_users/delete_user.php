<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin']);

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID người dùng']);
    exit;
}

try {
    // Start transaction for data integrity
    $pdo->beginTransaction();

    // Delete related KPI data
    $stmt = $pdo->prepare("DELETE FROM lecturer_kpi_data WHERE user_id = ?");
    $stmt->execute([$id]);
    $kpiDeleted = $stmt->rowCount();

    // Delete related schedules
    $stmt = $pdo->prepare("DELETE FROM schedules WHERE giangvien_id = ?");
    $stmt->execute([$id]);
    $scheduleDeleted = $stmt->rowCount();

    // Delete related notifications (as sender or receiver)
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? OR sender_id = ?");
    $stmt->execute([$id, $id]);
    $notifDeleted = $stmt->rowCount();

    // Delete related activity logs
    $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ?");
    $stmt->execute([$id]);
    $logsDeleted = $stmt->rowCount();

    // Delete the user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    // Commit transaction
    $pdo->commit();

    $message = "Đã xóa người dùng thành công";
    if ($kpiDeleted > 0 || $scheduleDeleted > 0 || $notifDeleted > 0 || $logsDeleted > 0) {
        $message .= " (cùng với $kpiDeleted bản ghi KPI, $scheduleDeleted phân công, $notifDeleted thông báo, $logsDeleted nhật ký)";
    }

    echo json_encode(['success' => true, 'message' => $message]);
} catch (Throwable $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi server: ' . $e->getMessage()]);
}
