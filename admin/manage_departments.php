<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['admin']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Khoa</title>
    <link rel="stylesheet" href="../css/admin-departments.css">
    <link rel="stylesheet" href="../css/admin.css">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <?php
    // 1. TÍNH TỔNG SỐ KHOA
    try {
        $totalKhoa = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
    } catch (PDOException $e) {
        $totalKhoa = 0; 
    }

    // 2. TÍNH TỔNG SỐ GIẢNG VIÊN
    try {
        $totalGV = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'giangvien'")->fetchColumn();
    } catch (PDOException $e) {
        $totalGV = 0;
    }
    ?>

    <div class="main-content">
        <div class="container-fluid">
            

            <ul class="nav nav-tabs" id="deptTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="khoa-tab" data-bs-toggle="tab" data-bs-target="#tab-khoa" type="button">Khoa</button>
                </li>
            </ul>

            <div class="tab-content mt-3">
                <!-- TAB KHOA -->
                <div class="tab-pane fade show active" id="tab-khoa">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">Thêm / Cập nhật Khoa</div>
                        <div class="card-body">
                            <form id="formKhoa">
                                <input type="hidden" name="id" id="khoa_id">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Tên khoa</label>
                                        <input type="text" name="department_name" id="khoa_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Mã khoa</label>
                                        <input type="text" name="department_code" id="khoa_code" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Trưởng khoa</label>
                                        <select name="head_id" id="khoa_head" class="form-select">
                                            <option value="">-- Chọn giảng viên --</option>
                                            <?php
                                            $stmt = $pdo->query("SELECT id, full_name FROM users WHERE user_type='giangvien'");
                                            while ($r = $stmt->fetch()) {
                                                echo "<option value='{$r['id']}'>{$r['full_name']}</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-1 d-flex align-items-end">
                                        <button type="submit" class="btn btn-success w-100">Lưu</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card shadow-sm">
                        <div class="card-header bg-secondary text-white">Danh sách Khoa</div>
                        <div class="card-body">
                            <table class="table table-hover align-middle" id="tableKhoa">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Mã khoa</th>
                                        <th>Tên khoa</th>
                                        <th>Trưởng khoa</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="5" class="text-center">Đang tải dữ liệu...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Đặt thư viện JS ở cuối body -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/departments.js"></script>
    
    <script>
    document.getElementById("sidebarToggle").addEventListener("click", function() {
        document.body.classList.toggle("collapsed");
    });
    </script>
</body>
</html>