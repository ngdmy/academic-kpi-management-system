<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<link rel="stylesheet" href="../css/truongkhoa.css">
  
<title>Trang chủ - Trưởng khoa</title>
    
<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<div class="main-content">



    <div class="row mt-4">

        <!-- Thông báo mới nhất -->
        <div class="col-lg-8 mb-4">
            <div class="notification-widget h-100 shadow-sm">
                <div class="notification-header">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-bell text-warning me-2"></i>
                        <h5>Thông báo mới nhất</h5>
                    </div>
                    <?php if (isset($newNotificationsCount) && $newNotificationsCount > 0): ?>
                        <span class="badge bg-danger rounded-pill"><?php echo $newNotificationsCount; ?> mới</span>
                    <?php endif; ?>
                </div>
                <div class="notification-list">
                    <?php
                        require_once '../includes/notification_functions.php';
                        $notifications = getUserNotifications($_SESSION['user_id'], 5);
                        
                        if (empty($notifications)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-2x mb-3 text-secondary opacity-50"></i>
                                <p class="mb-0">Không có thông báo mới</p>
                            </div>
                        <?php else: 
                            foreach ($notifications as $notif):
                                $iconClass = 'info';
                                $icon = 'fa-info';
                                if ($notif['type'] == 'assignment') { $icon = 'fa-tasks'; $iconClass = 'warning'; }
                                if ($notif['type'] == 'submission') { $icon = 'fa-file-upload'; $iconClass = 'success'; }
                                
                                $timeAgo = humanTiming(strtotime($notif['created_at']));
                        ?>
                            <a href="<?php echo htmlspecialchars($notif['link'] ?? '#'); ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                                <div class="notif-icon <?php echo $iconClass; ?>">
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div class="notif-content flex-grow-1">
                                    <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                                    <p class="text-truncate" style="max-width: 400px;"><?php echo htmlspecialchars($notif['message']); ?></p>
                                </div>
                                <div class="notif-time">
                                    <?php echo $timeAgo; ?> trước
                                </div>
                            </a>
                        <?php endforeach; endif; ?>
                </div>
                <div class="card-footer bg-white text-center border-top-0 py-3">
                    <a href="notifications.php" class="text-decoration-none small fw-bold text-primary">
                        Xem tất cả thông báo <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Welcome / Quick Stats (Optional placeholder if needed, using remaining column) -->
        <div class="col-lg-4 mb-4">
             <div class="dashboard-card card-primary h-100 d-flex flex-column justify-content-center align-items-center text-center">
                <div class="mb-3">
                    <div class="user-avatar" style="width: 80px; height: 80px; font-size: 32px; margin: 0 auto;">
                        <?php echo strtoupper(mb_substr($_SESSION['full_name'], 0, 1, 'UTF-8')); ?>
                    </div>
                </div>
                <h5 class="mb-1 text-dark">Xin chào, <?php echo $_SESSION['full_name']; ?></h5>
                <p class="text-muted small mb-3">Trưởng khoa <?php echo $_SESSION['department_name'] ?? ''; ?></p>
                <div class="d-grid gap-2 w-100 px-4">
                    <a href="faculty_profile.php" class="btn btn-outline-secondary btn-sm rounded-pill">Hồ sơ cá nhân</a>
                </div>
             </div>
        </div>
    </div>

    <!-- Stats Overview and Quick Functions -->
    <div class="row">
        <div class="col-12 mb-3">
            <h5 class="text-muted fw-bold text-uppercase small ls-1">Chức năng quản lý</h5>
        </div>

        <!-- Quản lý Giảng viên -->
        <div class="col-md-6 col-xl-4 mb-4">
            <a href="faculty_teachers.php" class="text-decoration-none">
                <div class="dashboard-card card-primary">
                    <div class="card-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="card-title">Quản lý Giảng viên</div>
                    <div class="card-desc">
                        Xem danh sách giảng viên, quản lý thông tin và theo dõi tình hình nhân sự của khoa.
                    </div>
                    <div class="card-link">Truy cập ngay <i class="fas fa-arrow-right"></i></div>
                </div>
            </a>
        </div>

        <!-- Quản lý Học phần -->
        <div class="col-md-6 col-xl-4 mb-4">
            <a href="faculty_subjects.php" class="text-decoration-none">
                <div class="dashboard-card card-success">
                    <div class="card-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="card-title">Quản lý Học phần</div>
                    <div class="card-desc">
                        Quản lý các học phần, chương trình đào tạo và phân công giảng dạy.
                    </div>
                    <div class="card-link">Truy cập ngay <i class="fas fa-arrow-right"></i></div>
                </div>
            </a>
        </div>

        <!-- Quản lý KPI -->
        <div class="col-md-6 col-xl-4 mb-4">
            <a href="faculty_kpi.php" class="text-decoration-none">
                <div class="dashboard-card card-info">
                    <div class="card-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div class="card-title">Quản lý KPI</div>
                    <div class="card-desc">
                        Theo dõi chỉ số KPI của giảng viên, duyệt báo cáo và đánh giá hiệu quả.
                    </div>
                    <div class="card-link">Truy cập ngay <i class="fas fa-arrow-right"></i></div>
                </div>
            </a>
        </div>

        <!-- Phân công công việc -->
        <div class="col-md-6 col-xl-4 mb-4">
            <a href="assign_task.php" class="text-decoration-none">
                <div class="dashboard-card card-warning">
                    <div class="card-icon">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="card-title">Phân công công việc</div>
                    <div class="card-desc">
                        Giao nhiệm vụ cụ thể cho giảng viên và theo dõi tiến độ thực hiện.
                    </div>
                    <div class="card-link">Truy cập ngay <i class="fas fa-arrow-right"></i></div>
                </div>
            </a>
        </div>

        <!-- Báo cáo -->
        <div class="col-md-6 col-xl-4 mb-4">
            <a href="faculty_report.php" class="text-decoration-none">
                <div class="dashboard-card card-danger">
                    <div class="card-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="card-title">Báo cáo & Thống kê</div>
                    <div class="card-desc">
                        Xem các báo cáo tổng hợp, thống kê hoạt động của khoa theo thời gian.
                    </div>
                    <div class="card-link">Truy cập ngay <i class="fas fa-arrow-right"></i></div>
                </div>
            </a>
        </div>

        <!-- Thông báo -->
        <div class="col-md-6 col-xl-4 mb-4">
            <a href="notifications.php" class="text-decoration-none">
                <div class="dashboard-card card-secondary">
                    <div class="card-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="card-title">Hệ thống Thông báo</div>
                    <div class="card-desc">
                        Quản lý và xem tất cả các thông báo trong hệ thống.
                    </div>
                    <div class="card-link">Truy cập ngay <i class="fas fa-arrow-right"></i></div>
                </div>
            </a>
        </div>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
