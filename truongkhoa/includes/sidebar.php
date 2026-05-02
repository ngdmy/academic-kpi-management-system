<?php
if (!isset($_SESSION)) session_start();
?>

<!-- SIDEBAR TRƯỞNG KHOA -->
<aside class="sidebar">
    <div class="sidebar-header text-center py-3">
        <img src="../img/logo.png" alt="Logo" class="sidebar-logo mb-2">
        <p style="font-size: 20px; font-weight: bold;" class="sidebar-title">TRƯỞNG KHOA</p>
        <small class="sidebar-subtitle"><?php echo $_SESSION['department_name'] ?? ''; ?></small>
    </div>

    <ul class="nav flex-column">

        <li class="nav-item">
            <a href="index.php" 
               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i><span>Dashboard</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="faculty_teachers.php" 
               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'faculty_teachers.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i><span>Quản lý Giảng viên</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="faculty_subjects.php" 
               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'faculty_subjects.php' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i><span>Quản lý học phần</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="faculty_kpi.php"
               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'faculty_kpi.php' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-check"></i><span>Quản lý KPI</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="assign_task.php"
               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'assign_task.php' ? 'active' : ''; ?>">
                <i class="fas fa-tasks"></i><span>Phân công công việc</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="faculty_report.php"
               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'faculty_report.php' ? 'active' : ''; ?>">
                <i class="fas fa-graduation-cap"></i><span>Báo cáo</span>
            </a>
        </li>

    </ul>
</aside>
