<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);


header("Content-Type: application/json");
ob_start(); // Start buffering capability options


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$recordId = isset($data['record_id']) ? (int)$data['record_id'] : 0;
$userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
$cycleId = isset($data['cycle_id']) ? (int)$data['cycle_id'] : 0;
$action = isset($data['action']) ? $data['action'] : ''; // 'approve' or 'reject'
$reason = isset($data['reason']) ? trim($data['reason']) : '';

if (!$userId || !$cycleId || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Thông tin không hợp lệ']);
    exit;
}

if ($action === 'reject' && empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập lý do từ chối']);
    exit;
}

$departmentId = $_SESSION['department_id'];
$approverId = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // Verify user belongs to department
    $stmtUser = $pdo->prepare("SELECT id FROM users WHERE id = ? AND department_id = ?");
    $stmtUser->execute([$userId, $departmentId]);
    if (!$stmtUser->fetch()) {
        throw new Exception('Giảng viên không thuộc khoa của bạn');
    }

    require_once '../../includes/notification_functions.php';

    // Get Lecturer Info for email
    $stmtLec = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
    $stmtLec->execute([$userId]);
    $lecturer = $stmtLec->fetch();

    if ($recordId) {
        // --- PROCESSS SINGLE ITEM ---
        if ($action === 'approve') {
            $stmt = $pdo->prepare("
                UPDATE lecturer_kpi_data 
                SET status = 'approved', approved_by = ?, approved_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$approverId, $recordId, $userId]);
            $message = 'Đã duyệt minh chứng thành công';
            
            // Notification (Simplified for single item)
            sendNotification($userId, "KPI được duyệt", "Một minh chứng KPI của bạn đã được duyệt.", "my_reports.php", "approval", $approverId);
            
            // Email notification
            if ($lecturer && $lecturer['email']) {
                $emailBody = "<p>Xin chào " . htmlspecialchars($lecturer['full_name']) . ",</p>";
                $emailBody .= "<p>Một minh chứng KPI của bạn đã được Trưởng khoa phê duyệt.</p>";
                $emailBody .= "<p>Vui lòng đăng nhập hệ thống để xem chi tiết.</p>";
                sendEmail($lecturer['email'], "[KPI System] KPI được duyệt", $emailBody);
            }

        } else {
            $stmt = $pdo->prepare("
                UPDATE lecturer_kpi_data 
                SET status = 'rejected', rejection_reason = ?, approved_by = NULL
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$reason, $recordId, $userId]);
            
            // Rejecting one item implies the report is not final/perfect, so unlock summary
            $pdo->prepare("UPDATE kpi_summaries SET is_finalized = 0, approved_by = NULL WHERE user_id = ? AND evaluation_cycle_id = ?")
                ->execute([$userId, $cycleId]);

            $message = 'Đã từ chối minh chứng';
            sendNotification($userId, "KPI bị từ chối", "Một minh chứng KPI của bạn bị từ chối.", "my_reports.php", "rejection", $approverId);
            
            // Email notification
            if ($lecturer && $lecturer['email']) {
                $emailBody = "<p>Xin chào " . htmlspecialchars($lecturer['full_name']) . ",</p>";
                $emailBody .= "<p>Một minh chứng KPI của bạn đã bị từ chối bởi Trưởng khoa.</p>";
                $emailBody .= "<p><strong>Lý do:</strong> " . htmlspecialchars($reason) . "</p>";
                $emailBody .= "<p>Vui lòng đăng nhập hệ thống để xem chi tiết và chỉnh sửa.</p>";
                sendEmail($lecturer['email'], "[KPI System] KPI bị từ chối", $emailBody);
            }
        }

    } else {
        // --- PROCESS BULK (ALL PENDING) ---
        if ($action === 'approve') {
            // Update kpi_summaries
            $stmtSummary = $pdo->prepare("
                UPDATE kpi_summaries 
                SET approved_by = ?, approved_at = NOW()
                WHERE user_id = ? AND evaluation_cycle_id = ?
            ");
            $stmtSummary->execute([$approverId, $userId, $cycleId]);

            // Update lecturer_kpi_data (approve ALL pending)
            $stmtData = $pdo->prepare("
                UPDATE lecturer_kpi_data 
                SET status = 'approved', approved_by = ?, approved_at = NOW()
                WHERE user_id = ? AND evaluation_cycle_id = ? AND status = 'pending'
            ");
            $stmtData->execute([$approverId, $userId, $cycleId]);

            $message = 'Đã duyệt toàn bộ hồ sơ KPI thành công';
            
            // Notify
            $title = "Hồ sơ KPI đã được duyệt";
            $content = "Toàn bộ hồ sơ KPI của bạn trong kỳ này đã được phê duyệt.";
            sendNotification($userId, $title, $content, "my_reports.php", "approval", $approverId);
            
            if ($lecturer && $lecturer['email']) {
                $emailBody = "<p>Xin chào " . htmlspecialchars($lecturer['full_name']) . ",</p>";
                $emailBody .= "<p>Chúc mừng! Hồ sơ KPI của bạn đã được Trưởng khoa phê duyệt hoàn toàn.</p>";
                sendEmail($lecturer['email'], "[KPI System] " . $title, $emailBody);
            }

        } else { // Reject All Pending
             // Update kpi_summaries
             $stmtSummary = $pdo->prepare("
                UPDATE kpi_summaries 
                SET approved_by = NULL, is_finalized = 0
                WHERE user_id = ? AND evaluation_cycle_id = ?
            ");
            $stmtSummary->execute([$userId, $cycleId]);

            // Update lecturer_kpi_data
            $stmtData = $pdo->prepare("
                UPDATE lecturer_kpi_data 
                SET status = 'rejected', rejection_reason = ?, approved_by = NULL
                WHERE user_id = ? AND evaluation_cycle_id = ? AND status = 'pending'
            ");
            $stmtData->execute([$reason, $userId, $cycleId]);

            $message = 'Đã từ chối các mục chờ duyệt';
            
            // Notify
            sendNotification($userId, "Hồ sơ KPI bị trả lại", "Các mục chờ duyệt đã bị từ chối.", "my_reports.php", "rejection", $approverId);
            
            // Email notification
            if ($lecturer && $lecturer['email']) {
                $emailBody = "<p>Xin chào " . htmlspecialchars($lecturer['full_name']) . ",</p>";
                $emailBody .= "<p>Hồ sơ KPI của bạn đã bị trả lại bởi Trưởng khoa.</p>";
                $emailBody .= "<p><strong>Lý do:</strong> " . htmlspecialchars($reason) . "</p>";
                $emailBody .= "<p>Vui lòng đăng nhập hệ thống để xem chi tiết và chỉnh sửa lại.</p>";
                sendEmail($lecturer['email'], "[KPI System] Hồ sơ KPI bị trả lại", $emailBody);
            }
        }
    }


    // ... logic ...
    $pdo->commit();

    // Clear any previous output (warnings etc)
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Clear any previous output
    if(ob_get_length()) ob_clean();
    
    // Log the actual error for debugging
    error_log("Error in approve_kpi.php: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}

