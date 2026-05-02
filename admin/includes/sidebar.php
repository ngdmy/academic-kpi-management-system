<div class="sidebar">
  <div class="sidebar-header text-center py-3">
   <img src="../img/logo.png" alt="Logo KPI" class="sidebar-logo mb-2">
    <h4 class="text-white mt-2 mb-0">KPI SYSTEM</h4>
    <small class="text-white-50">Admin</small>
  </div>

  <ul class="nav flex-column">
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php"><i class="fas fa-home"></i><span>Trang tổng quan</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : ''; ?>" href="manage_users.php"><i class="fas fa-users"></i><span>Người dùng</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_departments.php' ? 'active' : ''; ?>" href="manage_departments.php"><i class="fas fa-building"></i><span>Khoa</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_programs.php' ? 'active' : ''; ?>" href="manage_programs.php"><i class="fas fa-graduation-cap"></i><span>CT Đào tạo</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_subjects.php' ? 'active' : ''; ?>" href="manage_subjects.php"><i class="fas fa-book"></i><span>Học phần</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_schedule.php' ? 'active' : ''; ?>" href="manage_schedule.php"><i class="fas fa-calendar-alt"></i><span>Phân công giảng dạy</span></a></li>
    <!-- <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'kpi_overview.php' ? 'active' : ''; ?>" href="kpi_overview.php"><i class="fas fa-chart-bar"></i><span>Báo cáo KPI</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'kpi_rules.php' ? 'active' : ''; ?>" href="kpi_rules.php"><i class="fas fa-cogs"></i><span>Quy định KPI</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'backup.php' ? 'active' : ''; ?>" href="backup.php"><i class="fas fa-database"></i><span>Sao lưu dữ liệu</span></a></li>
    <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" href="settings.php"><i class="fas fa-gear"></i><span>Cấu hình hệ thống</span></a></li> -->
  </ul>

  <div class="sidebar-footer text-center mt-auto p-3">
    <small class="text-white-50">© 2025 KPI System</small>
  </div>
</div>
