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
    <title>Quản lý Chương trình đào tạo</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap 5 -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        .card-header {
            font-weight: 600;
        }
        .table th {
            background-color: #f8f9fa;
        }
        /* Main Content */
.main-content {
  margin-left: 280px;
  margin-top: 80px;
  transition: all 0.3s ease;
  padding: 20px;
}

/* Khi thu gọn sidebar */
body.collapsed .sidebar {
  width: 80px;
}
body.collapsed .header {
  left: 80px;
  width: calc(100% - 80px);
}
body.collapsed .main-content {
  margin-left: 80px;
}

/* Ẩn text khi thu gọn */
body.collapsed .sidebar .nav-link span {
  display: none;
}
body.collapsed .sidebar h4,
body.collapsed .sidebar small {
  display: none;
}
.sidebar-logo {
  width: 60px;
  height: 60px;
  object-fit: contain;
  transition: all 0.3s ease;
}

/* Khi sidebar thu gọn */
body.collapsed .sidebar-logo {
  width: 40px;
  height: 100px;
}

/* Style cho phần nhóm khoa */
.department-section {
    margin-bottom: 2rem;
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    overflow: hidden;
}

.department-header {
    background-color: #0d95f0ff;
    color: white;
    padding: 1rem 1.5rem;
    font-weight: 600;
    font-size: 1.1rem;
    border-bottom: 1px solid #dee2e6;
}

.department-content {
    padding: 0;
}

.department-table {
    margin-bottom: 0;
}

.department-table thead th {
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
}

.no-programs {
    padding: 1.5rem;
    text-align: center;
    color: #6c757d;
    font-style: italic;
}
    </style>
</head>
<body>

<div class="main-content">

    <!-- TAB CHÍNH -->
    <ul class="nav nav-tabs" id="programTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="ctdt-tab" data-bs-toggle="tab" data-bs-target="#tab-ctdt" type="button">Chương trình đào tạo</button>
        </li>
    </ul>

    <div class="tab-content mt-3">
        <!-- TAB CHƯƠNG TRÌNH -->
        <div class="tab-pane fade show active" id="tab-ctdt">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">Thêm / Cập nhật Chương trình đào tạo</div>
                <div class="card-body">
                    <form id="formCTDT">
                        <input type="hidden" name="id" id="ctdt_id">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">Khoa phụ trách</label>
                                <select name="department_id" id="department_id" class="form-select">
                                    <?php
                                    $stmt = $pdo->query("SELECT id, department_name FROM departments");
                                    while ($r = $stmt->fetch()) {
                                        echo "<option value='{$r['id']}'>{$r['department_name']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Mã chương trình</label>
                                <input type="text" name="program_code" id="program_code" class="form-control" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Tên chương trình</label>
                                <input type="text" name="program_name" id="program_name" class="form-control" required>
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button class="btn btn-success w-100">
                                    <i class="fas fa-save me-1"></i> Lưu
                                </button>
                            </div>

                        </div>
                    </form>
                </div>

            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">Danh sách Chương trình đào tạo</div>
                <div class="card-body">
                    <div id="departmentListContainer">
                        <!-- Nội dung danh sách sẽ được thêm vào đây bởi JavaScript -->
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</div>

<script>
document.getElementById("sidebarToggle").addEventListener("click", function() {
  document.body.classList.toggle("collapsed");
});
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/training_programs.js"></script>
</body>
</html>