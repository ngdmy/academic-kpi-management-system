<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/notification_functions.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

$userId = $_SESSION['user_id'];

// Fetch all notifications (read and unread)
$allNotifications = getUserNotifications($userId, 50, false); // false = get all
$unreadCount = getUnreadNotificationCount($userId);

$pageTitle = "Tất cả thông báo";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - KPI System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/giangvien.css" rel="stylesheet">
    <style>
        .notification-card {
            transition: all 0.2s;
            cursor: pointer;
        }
        .notification-card:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .notification-card.unread {
            background-color: #f8f9fa;
            border-left: 4px solid #0d6efd;
        }
        .notification-card.read {
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-wrapper">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-0 text-primary">
                        <i class="fas fa-bell me-2"></i>Tất cả thông báo
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?> chưa đọc</span>
                        <?php endif; ?>
                    </h4>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-0">
                            <?php if (empty($allNotifications)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fas fa-bell-slash fa-3x mb-3"></i>
                                    <p>Không có thông báo nào</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($allNotifications as $notif): 
                                        $notifType = $notif['type'] ?? 'info';
                                        $iconClass = 'fas fa-info-circle text-primary';
                                        
                                        if ($notifType == 'approval') {
                                            $iconClass = 'fas fa-check-circle text-success';
                                        } elseif ($notifType == 'rejection') {
                                            $iconClass = 'fas fa-times-circle text-danger';
                                        } elseif ($notifType == 'assignment') {
                                            $iconClass = 'fas fa-clipboard-list text-warning';
                                        }
                                        
                                        $isUnread = ($notif['is_read'] == 0);
                                        $cardClass = $isUnread ? 'unread' : 'read';
                                    ?>
                                    <div class="list-group-item notification-card <?php echo $cardClass; ?> notification-item-link" 
                                         data-notification-id="<?php echo $notif['id']; ?>"
                                         data-is-read="<?php echo $notif['is_read']; ?>"
                                         data-link="<?php echo htmlspecialchars($notif['link'] ?? '#'); ?>">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-shrink-0 me-3">
                                                <i class="<?php echo $iconClass; ?> fa-2x"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="mb-0 fw-bold">
                                                        <?php echo htmlspecialchars($notif['title']); ?>
                                                        <?php if ($isUnread): ?>
                                                            <span class="badge bg-primary ms-2">Mới</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <?php echo humanTiming(strtotime($notif['created_at'])); ?> trước
                                                    </small>
                                                </div>
                                                <p class="mb-0 text-muted"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notificationItems = document.querySelectorAll('.notification-item-link');
            
            notificationItems.forEach(function(item) {
                item.addEventListener('click', function(e) {
                    const notificationId = this.getAttribute('data-notification-id');
                    const isRead = this.getAttribute('data-is-read');
                    const link = this.getAttribute('data-link');
                    
                    // Mark as read if unread
                    if (isRead === '0' && notificationId) {
                        fetch('../ajax/mark_notification_read.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'notification_id=' + notificationId
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update UI
                                this.classList.remove('unread');
                                this.classList.add('read');
                                this.setAttribute('data-is-read', '1');
                                
                                // Remove "Mới" badge
                                const badge = this.querySelector('.badge.bg-primary');
                                if (badge) badge.remove();
                                
                                // Update header badge
                                const headerBadge = document.querySelector('#notificationDropdown .badge');
                                if (headerBadge) {
                                    if (data.unread_count > 0) {
                                        headerBadge.textContent = data.unread_count;
                                    } else {
                                        headerBadge.remove();
                                    }
                                }
                                
                                // Redirect to link if exists
                                if (link && link !== '#') {
                                    setTimeout(() => {
                                        window.location.href = link;
                                    }, 300);
                                }
                            }
                        })
                        .catch(error => console.error('Error:', error));
                    } else if (link && link !== '#') {
                        // Already read, just redirect
                        window.location.href = link;
                    }
                });
            });
        });
    </script>
</body>
</html>
