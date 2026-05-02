  <?php
  if (session_status() === PHP_SESSION_NONE) session_start();
  ?>

  <div class="header">
    <div class="container-fluid d-flex justify-content-between align-items-center">

      <!-- Toggle Sidebar -->
      <button class="toggle-btn" id="sidebarToggle">
        <i class="fas fa-bars"></i>
      </button>

      <!-- Right Section: Notifications + User -->
      <div class="d-flex align-items-center">

        <!-- User Dropdown -->
        <div class="dropdown user-dropdown">
          <a class="dropdown-toggle d-flex align-items-center text-decoration-none" href="#" id="userDropdown"
            data-bs-toggle="dropdown" aria-expanded="false">
            <div class="user-avatar me-2">
              <?php 
                $name = $_SESSION['full_name'] ?? 'Admin';
                echo strtoupper(mb_substr($name, 0, 1, 'UTF-8'));
              ?>
            </div>
            <div class="user-info d-none d-md-block">
              <div class="user-name text-white fw-bold"><?php echo $_SESSION['full_name'] ?? 'Admin'; ?></div>
              <div class="user-role text-white-50 small">Quản trị viên</div>
            </div>
            <i class="fas fa-caret-down text-white ms-2"></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i> Cài đặt</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Đăng xuất</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
