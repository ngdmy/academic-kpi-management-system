<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $lecturer_ids = isset($_POST['lecturer_ids']) ? (array)$_POST['lecturer_ids'] : [];
        $kpi_id = $_POST['kpi_id'];
        $cycle_id = $_POST['cycle_id'];
        $target_value = !empty($_POST['target_value']) ? $_POST['target_value'] : null;
        $deadline = $_POST['deadline'];
        $note = $_POST['note'];
        $assigned_by = $_SESSION['user_id'];

        if (empty($lecturer_ids)) {
            echo "<script>alert('Vui lòng chọn ít nhất một giảng viên!'); window.history.back();</script>";
            exit;
        }

        // Get KPI Name once for all notifications
        $stmt = $pdo->prepare("SELECT indicator_name FROM kpi_indicators WHERE id = ?");
        $stmt->execute([$kpi_id]);
        $kpi_name = $stmt->fetchColumn();

        $success_count = 0;

        // Loop through each lecturer
        foreach ($lecturer_ids as $lecturer_id) {
            $lecturer_id = (int)$lecturer_id; // Ensure it's an integer
            
            // Prepare note with target value if provided
            $final_note = $note;
            if ($target_value !== null) {
                $final_note .= "\n[Chỉ tiêu được giao: $target_value]";
            }

            // Check if already exists
            $stmt = $pdo->prepare("SELECT id FROM lecturer_kpi_data WHERE user_id = ? AND kpi_indicator_id = ? AND evaluation_cycle_id = ?");
            $stmt->execute([$lecturer_id, $kpi_id, $cycle_id]);
            $existing = $stmt->fetch();

            if ($existing) {
                // Update existing
                $sql = "UPDATE lecturer_kpi_data SET 
                        status = 'assigned', 
                        assigned_by = ?, 
                        deadline = ?, 
                        notes = ?, 
                        updated_at = NOW() 
                        WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$assigned_by, $deadline, $final_note, $existing['id']]);
            } else {
                // Insert new
                $sql = "INSERT INTO lecturer_kpi_data (user_id, kpi_indicator_id, evaluation_cycle_id, status, assigned_by, deadline, notes, created_at) 
                        VALUES (?, ?, ?, 'assigned', ?, ?, ?, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$lecturer_id, $kpi_id, $cycle_id, $assigned_by, $deadline, $final_note]);
            }

            // Send notification and email to this lecturer
            $title = "Phân công công việc mới";
            $message = "Bạn đã được Trưởng khoa phân công công việc: $kpi_name.\n";
            $message .= "Hạn chót: " . date('d/m/Y', strtotime($deadline));
            if (!empty($note)) {
                $message .= "\n\nGhi chú: " . $note;
            }

            // In-app Notification (if function exists)
            if (file_exists('../includes/notification_functions.php')) {
                require_once '../includes/notification_functions.php';
                if (function_exists('sendNotification')) {
                    sendNotification(
                        $lecturer_id, 
                        $title, 
                        $message, 
                        "assigned_tasks.php", 
                        "assignment", 
                        $assigned_by
                    );
                }
            }

            // Email Notification
            $stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
            $stmt->execute([$lecturer_id]);
            $lecturer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($lecturer && !empty($lecturer['email'])) {
                if (file_exists('../includes/notification_functions.php') && function_exists('sendEmail')) {
                    $emailSubject = "[KPI System] " . $title;
                    $emailBody = "<h3>Xin chào " . htmlspecialchars($lecturer['full_name']) . ",</h3>";
                    $emailBody .= "<p>" . nl2br(htmlspecialchars($message)) . "</p>";
                    $emailBody .= "<p>Vui lòng đăng nhập hệ thống để xem chi tiết.</p>";
                    $emailBody .= "<hr><small>Đây là email tự động, vui lòng không trả lời.</small>";
                    
                    sendEmail($lecturer['email'], $emailSubject, $emailBody);
                }
            }

            $success_count++;
        }

        // Redirect back with success
        echo "<script>alert('Phân công thành công cho $success_count giảng viên!'); window.location.href='assign_task.php';</script>";

    } catch (PDOException $e) {
        echo "Lỗi: " . $e->getMessage();
    }
} else {
    header("Location: assign_task.php");
    exit;
}
?>
