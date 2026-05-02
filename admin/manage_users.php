<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

checkPermission(['admin']);
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý người dùng</title>
    <link href="../css/admin-users.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
     <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<?php
// --- Đếm số lượng người dùng theo loại ---
$totalAll = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$totalGV = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'giangvien'")->fetchColumn();

$totalTK = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'truongkhoa'")->fetchColumn();

$totalLocked = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 0")->fetchColumn();
?>
</head>
<body class="bg-light">

<div class="main-content">
    <!-- Tabs -->
    <ul class="nav nav-tabs" id="userTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="list-tab" data-bs-toggle="tab" data-bs-target="#tab-list" type="button">
                <i class="fas fa-list"></i> Danh sách người dùng
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="add-tab" data-bs-toggle="tab" data-bs-target="#tab-add" type="button">
                <i class="fas fa-user-plus"></i> Thêm người dùng
            </button>
        </li>
    </ul>

    <div class="tab-content mt-3">
        <!-- Danh sách -->
        <div class="tab-pane fade show active" id="tab-list">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-table me-2"></i>Danh sách người dùng</span>
                    <input type="text" id="searchUser" class="form-control w-25" placeholder="🔍 Tìm kiếm...">
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-center">
                                <th>#</th>
                                <th>Họ và tên</th>
                                <th>Email</th>
                                <th>Loại tài khoản</th>
                                <th>Khoa</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="tableUsers">
                            <!-- Dữ liệu sẽ được load bằng AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Thêm / sửa -->
        <div class="tab-pane fade" id="tab-add">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white"><i class="fas fa-user-edit me-2"></i>Thêm hoặc chỉnh sửa người dùng</div>
                <div class="card-body">
                    <form id="userForm">
                        <input type="hidden" name="id" id="user_id">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label>Họ và tên</label>
                                <input type="text" name="full_name" id="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label>Email</label>
                                <input type="email" name="email" id="email" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label>Mật khẩu</label>
                                <div class="input-group">
                                    <input type="password" name="password" id="password" class="form-control" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label>Loại tài khoản</label>
                                <select name="user_type" id="user_type" class="form-select" required>
                                    <option value="giangvien">Giảng viên</option>
                                    <option value="truongkhoa">Trưởng khoa</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Khoa</label>
                                <select name="department_id" id="department_id" class="form-select">
                                    <option value="">-- Chọn khoa --</option>
                                    <?php
                                    $stmt = $pdo->query("SELECT id, department_name FROM departments");
                                    while ($r = $stmt->fetch()) echo "<option value='{$r['id']}'>{$r['department_name']}</option>";
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Trạng thái</label>
                                <select name="is_active" id="is_active" class="form-select">
                                    <option value="1">Hoạt động</option>
                                    <option value="0">Khóa</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3 text-end">
                            <button type="submit" class="btn btn-success"><i class="fas fa-save me-2"></i>Lưu người dùng</button>
                            <button type="reset" class="btn btn-secondary"><i class="fas fa-rotate-left me-2"></i>Làm mới</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/user.js"></script>
<script>
document.getElementById("sidebarToggle").addEventListener("click", function() {
  document.body.classList.toggle("collapsed");
});
</script>
</body>
</html>
