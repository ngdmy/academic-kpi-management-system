<?php
// includes/notification_functions.php

/**
 * Gửi thông báo cho người dùng
 *
 * @param int $user_id ID người nhận
 * @param string $title Tiêu đề
 * @param string $message Nội dung
 * @param string|null $link Link liên kết (tùy chọn)
 * @param string $type Loại thông báo (system, assignment, submission, etc.)
 * @param int|null $sender_id ID người gửi (tùy chọn)
 * @return bool
 */
function sendNotification($user_id, $title, $message, $link = null, $type = 'system', $sender_id = null) {
    global $pdo;
    
    try {
        $sql = "INSERT INTO notifications (user_id, sender_id, title, message, link, type, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $sender_id, $title, $message, $link, $type]);
        return true;
    } catch (PDOException $e) {
        // Log error silently usually, or rethrow
        error_log("Notification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Gửi email thông báo (Giả lập hoặc dùng mail() cơ bản)
 *
 * @param string $toEmail Email người nhận
 * @param string $subject Tiêu đề
 * @param string $body Nội dung (HTML)
 * @return bool
 */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader if not already loaded
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

function sendEmail($toEmail, $subject, $body) {
    // --- MÔI TRƯỜNG LAN/LOCALHOST (Ghi log) ---
    // Log vào file để debug
    $logContent = "--------------------------------------------------\n";
    $logContent .= "Time: " . date('Y-m-d H:i:s') . "\n";
    $logContent .= "To: " . $toEmail . "\n";
    $logContent .= "Subject: " . $subject . "\n";
    $logContent .= "Body: " . strip_tags($body) . "\n"; 
    $logContent .= "--------------------------------------------------\n\n";
    file_put_contents(__DIR__ . '/../email_logs.txt', $logContent, FILE_APPEND);


    // --- MÔI TRƯỜNG HOSTING & GMAIL SMTP (Gửi thật) ---
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        // Kiểm tra xem user/pass đã được cấu hình chưa
        if (!defined('SMTP_USER') || SMTP_USER === 'your_email@gmail.com') {
             error_log("Email sending skipped: SMTP Not Configured.");
             return false;
        }
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Enable TLS encryption
        $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $mail->CharSet    = 'UTF-8';

        // Recipients
        $mail->setFrom(SMTP_USER, 'KPI Management System');
        $mail->addAddress($toEmail);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Đánh dấu thông báo đã đọc
 */
function markNotificationAsRead($notification_id, $user_id) {
    global $pdo;
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$notification_id, $user_id]);
}

/**
 * Lấy danh sách thông báo của user
 */
function getUserNotifications($user_id, $limit = 10, $unread_only = true) {
    global $pdo;
    
    $sql = "SELECT * FROM notifications WHERE user_id = ?";
    
    if ($unread_only) {
        $sql .= " AND is_read = 0";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Đếm số thông báo chưa đọc
 */
function getUnreadNotificationCount($user_id) {
    global $pdo;
    $sql = "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

/**
 * Format thời gian hiển thị (VD: 2 giờ trước)
 */
function humanTiming ($time)
{
    $time = time() - $time; // to get the time since that moment
    $time = ($time<1)? 1 : $time;
    $tokens = array (
        31536000 => 'năm',
        2592000 => 'tháng',
        604800 => 'tuần',
        86400 => 'ngày',
        3600 => 'giờ',
        60 => 'phút',
        1 => 'giây'
    );

    foreach ($tokens as $unit => $text) {
        if ($time < $unit) continue;
        $numberOfUnits = floor($time / $unit);
        return $numberOfUnits.' '.$text;
    }
}
?>
