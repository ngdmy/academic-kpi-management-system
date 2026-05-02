<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/notification_functions.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

$userId = $_SESSION['user_id'];
$departmentId = $_SESSION['department_id'];

// --- DATA FETCHING ---

// 1. Notifications (only unread)
$notifications = getUserNotifications($userId, 5, true); // true = unread only
$unreadCount = getUnreadNotificationCount($userId);

// 2. Pending Tasks (KPIs not yet submitted or pending approval)
// We need to count items in lecturer_kpi_data with status 'draft' or 'pending'
$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM lecturer_kpi_data WHERE user_id = ? AND status IN ('draft', 'pending', 'rejected')");
$stmtPending->execute([$userId]);
$pendingCount = $stmtPending->fetchColumn();

// 3. User Summary (Total Score)
// Find the active/latest cycle first
$stmtCycle = $pdo->prepare("SELECT id FROM evaluation_cycles WHERE status = 'active' LIMIT 1");
$stmtCycle->execute();
$currentCycle = $stmtCycle->fetch();
$cycleId = $currentCycle ? $currentCycle['id'] : 0;

$kpiProgress = 0;
$totalScore = 0;
$summary = null;

if ($cycleId) {
    // Get Summary
    $stmtSummary = $pdo->prepare("SELECT * FROM kpi_summaries WHERE user_id = ? AND evaluation_cycle_id = ?");
    $stmtSummary->execute([$userId, $cycleId]);
    $summary = $stmtSummary->fetch();

    if ($summary) {
        $totalScore = $summary['total_final_score'];
        // Assuming max score is roughly 100 for progress bar calculation
        $kpiProgress = min($totalScore, 100); 
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Giảng viên - Hệ thống KPI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Load custom dashboard CSS -->
    <link href="../css/dashboard.css" rel="stylesheet">
    <link href="../css/giangvien.css" rel="stylesheet">
    
    <style>
        /* Layout overrides */
        .dashboard-container {
            margin-left: 280px;
            margin-top: 70px;
            padding: 25px;
            min-height: calc(100vh - 70px);
            background: #f8f9fa;
        }
        @media (max-width: 992px) {
            .dashboard-container {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="dashboard-container">
        
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-content">
                <h1 class="welcome-title">Chào mừng trở lại, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
                <p class="welcome-subtitle">Tổng quan hiệu suất công việc học kỳ này.</p>
                
                <div class="welcome-meta">
                    <span class="meta-item">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Hôm nay: <?php echo date('d/m/Y'); ?>
                    </span>
                    <span class="meta-item">
                        <i class="fas fa-university me-2"></i>
                        <?php
                        $stmtDept = $pdo->prepare("SELECT department_name FROM departments WHERE id = ?");
                        $stmtDept->execute([$departmentId]);
                        $dept = $stmtDept->fetch();
                        echo $dept ? htmlspecialchars($dept['department_name']) : 'Chưa phân khoa';
                        ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Top Row: Quick Actions & Notifications (Vertical Columns) -->
        <div class="row mb-4">
            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="dashboard-card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-bolt me-2"></i>Thao tác nhanh</h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-column gap-3">
                            <a href="teaching_schedule.php" class="action-btn info w-100">
                                <div class="action-icon"><i class="fas fa-calendar-alt"></i></div>
                                <div class="action-text">
                                    <div class="action-title">Lịch giảng dạy</div>
                                    <div class="action-desc">Xem lịch dạy</div>
                                </div>
                            </a>

                            <a href="my_reports.php" class="action-btn success w-100">
                                <div class="action-icon"><i class="fas fa-file-alt"></i></div>
                                <div class="action-text">
                                    <div class="action-title">Báo cáo KPI</div>
                                    <div class="action-desc">Nộp minh chứng</div>
                                </div>
                            </a>

                            <a href="assigned_tasks.php" class="action-btn warning w-100">
                                <div class="action-icon"><i class="fas fa-tasks"></i></div>
                                <div class="action-text">
                                    <div class="action-title">Nhiệm vụ</div>
                                    <div class="action-desc">
                                        <?php if ($pendingCount > 0): ?>
                                            <span class="text-danger fw-bold"><?php echo $pendingCount; ?> cần xử lý</span>
                                        <?php else: ?>
                                            Không có hoạt động
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                            
                            <a href="research.php" class="action-btn secondary w-100">
                                <div class="action-icon"><i class="fas fa-flask"></i></div>
                                <div class="action-text">
                                    <div class="action-title">Nghiên cứu</div>
                                    <div class="action-desc">Đăng ký đề tài</div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="col-md-8">
                <div class="dashboard-card h-100">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-bell me-2"></i>Thông báo
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-danger ms-2 rounded-pill"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="notifications-list p-3" style="max-height: 480px; overflow-y: auto;">
                            <?php if (empty($notifications)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fas fa-bell-slash fa-2x mb-3"></i>
                                    <p>Không có thông báo mới</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifications as $notif): ?>
                                    <div class="notification-item <?php echo ($notif['is_read'] == 0) ? 'unread' : ''; ?> d-flex align-items-start p-3 border-bottom">
                                        <div class="notification-icon me-3 mt-1">
                                            <?php 
                                            $notifType = $notif['type'] ?? 'info';
                                            if ($notifType == 'approval'): 
                                            ?>
                                                <i class="fas fa-check text-success fa-lg"></i>
                                            <?php elseif ($notifType == 'rejection'): ?>
                                                <i class="fas fa-times text-danger fa-lg"></i>
                                            <?php elseif ($notifType == 'assignment'): ?>
                                                <i class="fas fa-clipboard-list text-warning fa-lg"></i>
                                            <?php else: ?>
                                                <i class="fas fa-info text-primary fa-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="notification-content flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></strong>
                                                <small class="text-muted"><?php echo humanTiming(strtotime($notif['created_at'])); ?> trước</small>
                                            </div>
                                            <div class="notification-desc text-muted small"><?php echo htmlspecialchars($notif['message']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Recent Activity (Horizontal Column) -->
        <div class="row">
            <div class="col-12">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-check-circle me-2"></i>Hoạt động gần đây</h3>
                        <a href="my_reports.php" class="text-decoration-none small">Xem tất cả</a>
                    </div>
                    <div class="card-body">
                        <?php
                        $stmtRecent = $pdo->prepare("
                            SELECT lkd.*, ki.indicator_name, ki.indicator_code 
                            FROM lecturer_kpi_data lkd 
                            JOIN kpi_indicators ki ON lkd.kpi_indicator_id = ki.id 
                            WHERE lkd.user_id = ? AND lkd.status IN ('approved', 'rejected', 'pending')
                            ORDER BY lkd.updated_at DESC 
                            LIMIT 5
                        ");
                        $stmtRecent->execute([$userId]);
                        $recentTasks = $stmtRecent->fetchAll();

                        if (empty($recentTasks)) {
                            echo '<div class="text-center py-4 text-muted"><p>Chưa có hoạt động nào gần đây.</p></div>';
                        } else {
                            // Vertical List Layout inside Horizontal Section
                            foreach ($recentTasks as $task) {
                                $statusClass = 'secondary';
                                $statusText = 'Chưa rõ';
                                
                                if ($task['status'] == 'approved') { 
                                    $statusClass = 'success'; $statusText = 'Đã duyệt';
                                }
                                if ($task['status'] == 'pending') { 
                                    $statusClass = 'warning'; $statusText = 'Đang chờ'; 
                                }
                                if ($task['status'] == 'rejected') { 
                                    $statusClass = 'danger'; $statusText = 'Từ chối';
                                }
                                ?>
                                <div class="kpi-item d-flex justify-content-between align-items-center py-3 border-bottom">
                                    <div class="kpi-info d-flex align-items-center">
                                        <div class="status-indicator-dot bg-<?php echo $statusClass; ?> rounded-circle me-3" style="width: 10px; height: 10px;"></div>
                                        <div>
                                            <div class="kpi-name fw-bold text-dark"><?php echo htmlspecialchars($task['indicator_name']); ?></div>
                                            <div class="kpi-meta text-muted small">
                                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($task['indicator_code']); ?> 
                                                <span class="mx-2">•</span>
                                                <i class="far fa-clock me-1"></i><?php echo date('H:i d/m/Y', strtotime($task['updated_at'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="kpi-status">
                                        <span class="badge bg-<?php echo $statusClass; ?> rounded-pill px-3"><?php echo $statusText; ?></span>
                                    </div>
                                </div>
                                <?php
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fix for TypeError: Cannot read properties of null
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    document.body.classList.toggle('collapsed');
                });
            }

            if (mobileMenuToggle) {
                mobileMenuToggle.addEventListener('click', function() {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar) sidebar.classList.toggle('mobile-open');
                });
            }

            // Close sidebar on outside click (Mobile)
            document.addEventListener('click', function(event) {
                const sidebar = document.querySelector('.sidebar');
                if (window.innerWidth <= 768 && sidebar && mobileMenuToggle) {
                    if (!sidebar.contains(event.target) && !mobileMenuToggle.contains(event.target)) {
                        sidebar.classList.remove('mobile-open');
                    }
                }
            });
        });
    </script>
    <script src="../js/giangvien.js"></script>
</body>
</html>
