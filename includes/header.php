<?php
// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Load notification functions if not already loaded
if (!function_exists('getUserNotifications')) {
    require_once __DIR__ . '/notification_functions.php';
}

// Fetch only unread notifications for header (3 most recent)
$headerNotifications = getUserNotifications($_SESSION['user_id'], 3, true); // true = unread only
$headerUnreadCount = getUnreadNotificationCount($_SESSION['user_id']);
?>
<!-- Header -->
 <link rel="stylesheet" href="../css/header.css">
<div class="header">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                
            </div>
            
            <div class="d-flex align-items-center">
                <!-- Notifications -->
                <div class="dropdown me-3">
                    <a class="position-relative text-white" href="#" role="button" id="notificationDropdown" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell fs-5"></i>
                        <?php if ($headerUnreadCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $headerUnreadCount; ?>
                            <span class="visually-hidden">Thông báo chưa đọc</span>
                        </span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="min-width: 320px; max-height: 400px; overflow-y: auto;">
                        <li><h6 class="dropdown-header">Thông báo mới</h6></li>
                        <?php if (empty($headerNotifications)): ?>
                            <li>
                                <div class="dropdown-item text-center text-muted py-3">
                                    <i class="fas fa-bell-slash mb-2"></i>
                                    <div>Không có thông báo</div>
                                </div>
                            </li>
                        <?php else: ?>
                            <?php foreach ($headerNotifications as $notif): 
                                $notifType = $notif['type'] ?? 'info';
                                $iconClass = 'fas fa-info-circle text-primary';
                                
                                if ($notifType == 'approval') {
                                    $iconClass = 'fas fa-check-circle text-success';
                                } elseif ($notifType == 'rejection') {
                                    $iconClass = 'fas fa-times-circle text-danger';
                                } elseif ($notifType == 'assignment') {
                                    $iconClass = 'fas fa-clipboard-list text-warning';
                                }
                            ?>
                            <li>
                                <a class="dropdown-item notification-item-link <?php echo ($notif['is_read'] == 0) ? 'bg-light' : ''; ?>" 
                                   href="<?php echo $notif['link'] ?? '#'; ?>"
                                   data-notification-id="<?php echo $notif['id']; ?>"
                                   data-is-read="<?php echo $notif['is_read']; ?>">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <i class="<?php echo $iconClass; ?>"></i>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <div class="fw-bold"><?php echo htmlspecialchars($notif['title']); ?></div>
                                            <small class="text-muted"><?php echo humanTiming(strtotime($notif['created_at'])); ?> trước</small>
                                        </div>
                                    </div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center" href="<?php echo ($_SESSION['role'] ?? 'giangvien'); ?>/notifications.php">Xem tất cả thông báo</a></li>
                    </ul>
                </div>

                <!-- User Dropdown -->
                <div class="user-dropdown">
                    <a class="dropdown-toggle d-flex align-items-center text-decoration-none" href="#" 
                       role="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="user-avatar me-2">
                            <?php 
                            // Hiển thị chữ cái đầu của tên người dùng
                            $name = $_SESSION['full_name'] ?? 'User';
                            $firstLetter = mb_substr($name, 0, 1, 'UTF-8');
                            echo strtoupper($firstLetter);
                            ?>
                        </div>
                        <div class="user-info d-none d-md-block">
                            <div class="user-name text-white fw-bold"><?php echo $_SESSION['full_name']; ?></div>
                            <div class="user-role text-white-50 small">
                                <?php 
                                $role = $_SESSION['role'] ?? 'giangvien';
                                echo ucfirst($role);
                                ?>
                            </div>
                        </div>
                        <i class="fas fa-caret-down text-white ms-2"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li>
                            <a class="dropdown-item" href="../giangvien/profile.php">
                                <i class="fas fa-user-circle me-2"></i> Hồ sơ cá nhân
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="../giangvien/settings.php">
                                <i class="fas fa-cog me-2"></i> Cài đặt
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Đăng xuất
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Handle notification clicks to mark as read
document.addEventListener('DOMContentLoaded', function() {
    const notificationItems = document.querySelectorAll('.notification-item-link');
    
    notificationItems.forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault(); // Prevent default link behavior
            
            const notificationId = this.getAttribute('data-notification-id');
            const isRead = this.getAttribute('data-is-read');
            const link = this.getAttribute('href');
            
            // Only mark as read if it's unread
            if (isRead === '0' && notificationId) {
                // Send AJAX request to mark as read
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
                        // Update badge count
                        const badge = document.querySelector('#notificationDropdown .badge');
                        if (badge) {
                            if (data.unread_count > 0) {
                                badge.textContent = data.unread_count;
                            } else {
                                badge.remove();
                            }
                        }
                        
                        // Remove bg-light from this item
                        this.classList.remove('bg-light');
                        this.setAttribute('data-is-read', '1');
                        
                        // Redirect to link if exists
                        if (link && link !== '#') {
                            setTimeout(() => {
                                window.location.href = link;
                            }, 200);
                        }
                    }
                })
                .catch(error => console.error('Error marking notification as read:', error));
            } else if (link && link !== '#') {
                // Already read, just redirect
                window.location.href = link;
            }
        });
    });
});
</script>