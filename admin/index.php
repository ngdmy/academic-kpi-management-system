<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['admin']);

include 'includes/header.php';
include 'includes/sidebar.php';

// --- Lấy danh sách Trưởng Khoa ---
$stmt = $pdo->prepare("SELECT id, full_name, email, department_id FROM users WHERE user_type = 'truongkhoa' AND is_active = 1");
$stmt->execute();
$listTruongKhoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy thêm tên khoa để hiển thị đẹp hơn
$deptMap = [];
$stmDept = $pdo->query("SELECT id, department_name FROM departments");
while ($r = $stmDept->fetch()) {
    $deptMap[$r['id']] = $r['department_name'];
}
?>



<title>Trang quản trị</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../css/admin.css">

<style>
    .dashboard-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: none;
        border-radius: 12px;
        overflow: hidden;
    }
    .dashboard-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important;
    }
    .card-icon {
        font-size: 2.5rem;
        opacity: 0.8;
    }
    .card-title {
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.9rem;
        letter-spacing: 0.5px;
    }
    .card-link {
        text-decoration: none;
        color: inherit;
    }
    /* Gradients */
    .bg-gradient-primary-custom { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; }
    .bg-gradient-success-custom { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
    .bg-gradient-warning-custom { background: linear-gradient(135deg, #fddb92 0%, #d1fdff 100%); color: #333; } /* Light gradient */
    .bg-gradient-info-custom { background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%); color: white; }
    .bg-gradient-danger-custom { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 99%, #fecfef 100%); color: white; }
    .bg-gradient-dark-custom { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
    
     /* Simpler solid/gradient mix for better contrast */
    .card-blue { background: linear-gradient(45deg, #4099ff, #73b4ff); color: white; }
    .card-green { background: linear-gradient(45deg, #2ed8b6, #59e0c5); color: white; }
    .card-pink { background: linear-gradient(45deg, #FF5370, #ff869a); color: white; }
    .card-yellow { background: linear-gradient(45deg, #FFB64D, #ffcb80); color: white; }
    .card-purple { background: linear-gradient(45deg, #a18cd1, #fbc2eb); color: white; }
    
</style>

<div class="main-content">
    <div class="container-fluid p-4">
        <div class="row mb-4">
            <div class="col-12">
                <h3 class="fw-bold text-gray-800 border-start border-5 border-primary ps-3">Tổng quan hệ thống</h3>
                <p class="text-muted ps-3">Chào mừng trở lại, Trang quản trị hệ thống KPI</p>
            </div>
        </div>

        <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5">
            <!-- Manage Users -->
            <div class="col">
                <a href="manage_users.php" class="card-link">
                    <div class="card dashboard-card card-blue h-100 shadow-sm">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="card-title">Người dùng</div>
                                </div>
                                <i class="fas fa-users card-icon"></i>
                            </div>
                            <div class="small bg-white bg-opacity-25 p-2 rounded text-center">
                                Quản lý giảng viên & tài khoản
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Manage Departments -->
            <div class="col">
                <a href="manage_departments.php" class="card-link">
                    <div class="card dashboard-card card-green h-100 shadow-sm">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="card-title">Khoa / Bộ môn</div>
                                </div>
                                <i class="fas fa-building card-icon"></i>
                            </div>
                            <div class="small bg-white bg-opacity-25 p-2 rounded text-center">
                                Quản lý cơ cấu tổ chức
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Manage Programs -->
            <div class="col">
                <a href="manage_programs.php" class="card-link">
                    <div class="card dashboard-card card-yellow h-100 shadow-sm">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="card-title">CT Đào tạo</div>
                                </div>
                                <i class="fas fa-graduation-cap card-icon"></i>
                            </div>
                            <div class="small bg-white bg-opacity-25 p-2 rounded text-center">
                                Quản lý chương trình học
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Manage Subjects -->
            <div class="col">
                <a href="manage_subjects.php" class="card-link">
                    <div class="card dashboard-card card-pink h-100 shadow-sm">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="card-title">Học phần</div>
                                </div>
                                <i class="fas fa-book card-icon"></i>
                            </div>
                             <div class="small bg-white bg-opacity-25 p-2 rounded text-center">
                                Quản lý danh sách môn học
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Manage Schedule -->
            <div class="col">
                <a href="manage_schedule.php" class="card-link">
                    <div class="card dashboard-card card-purple h-100 shadow-sm">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <div class="card-title">Phân công</div>
                                </div>
                                <i class="fas fa-calendar-alt card-icon"></i>
                            </div>
                            <div class="small bg-white bg-opacity-25 p-2 rounded text-center">
                                Quản lý lịch giảng dạy
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        
        <!-- Danh sách Trưởng Khoa -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-user-tie me-2"></i>Danh sách Trưởng Khoa</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Họ tên</th>
                                        <th>Email</th>
                                        <th>Khoa / Bộ môn</th>
                                        <th class="text-end pe-4">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($listTruongKhoa)): ?>
                                        <tr><td colspan="4" class="text-center py-3 text-muted">Chưa có trưởng khoa nào</td></tr>
                                    <?php else: ?>
                                        <?php foreach($listTruongKhoa as $tk): ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-dark"><?=htmlspecialchars($tk['full_name'])?></td>
                                                <td><?=htmlspecialchars($tk['email'])?></td>
                                                <td>
                                                    <span class="badge bg-info text-dark">
                                                        <?=htmlspecialchars($deptMap[$tk['department_id']] ?? 'Chưa phân khoa')?>
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <a href="manage_users.php?edit_user_id=<?=htmlspecialchars($tk['id'])?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-edit me-1"></i>Sửa & Cập nhật
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

