<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/notification_functions.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userId = $_SESSION['user_id'];
$notificationId = $_POST['notification_id'] ?? null;

if (!$notificationId) {
    echo json_encode(['success' => false, 'message' => 'Missing notification ID']);
    exit();
}

try {
    $result = markNotificationAsRead($notificationId, $userId);
    
    if ($result) {
        // Get updated unread count
        $unreadCount = getUnreadNotificationCount($userId);
        
        echo json_encode([
            'success' => true,
            'unread_count' => $unreadCount
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to mark as read']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
