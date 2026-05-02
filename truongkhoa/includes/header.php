<?php
if (!isset($_SESSION)) session_start();
?>

<header class="header">
  <div class="container-fluid d-flex justify-content-between align-items-center w-100 px-0">

    <!-- Nút toggle -->
    <button class="toggle-btn" id="sidebarToggle">
      <i class="fas fa-bars"></i>
    </button>

    <div class="d-flex align-items-center">
        <div class="dropdown user-dropdown">
            <a class="dropdown-toggle text-white d-flex align-items-center text-decoration-none" 
               href="#" data-bs-toggle="dropdown">

                <!-- Avatar -->
                <div class="user-avatar me-2">
                    <?php 
                        echo strtoupper(mb_substr($_SESSION['full_name'], 0, 1, 'UTF-8'));
                    ?>
                </div>

                <!-- Info -->
                <div class="user-info d-none d-md-block">
                    <div class="user-name fw-bold"><?php echo $_SESSION['full_name']; ?></div>
                    <div class="user-role text-white-50 small">Trưởng khoa</div>
                </div>

                <i class="fas fa-caret-down ms-2"></i>
            </a>

            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="faculty_profile.php"><i class="fas fa-user me-2"></i> Hồ sơ</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Đăng xuất</a></li>
            </ul>
        </div>
    </div>

  </div>
</header>

<script>
document.getElementById("sidebarToggle").addEventListener("click", function () {
    document.body.classList.toggle("collapsed");
});
</script>
