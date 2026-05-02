<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['admin', 'truongkhoa']);
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Học phần</title>
    <link rel="stylesheet" href="../css/admin.css">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 10px; }
        .nav-tabs .nav-link.active { background-color: #0d6efd; color: #fff !important; }
        .table th { background-color: #0d6efd; color: #fff; }
        .file-upload {
            border: 2px dashed #ccc;
            border-radius: 10px;
            text-align: center;
            padding: 25px;
            background: #fff;
        }
        .file-upload:hover { border-color: #0d6efd; background: #f0f8ff; }
        /* Mặc định */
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

        /* Style cho phần nhóm khoa và chương trình */
        .department-section {
            margin-bottom: 2rem;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            overflow: hidden;
        }

        .department-header {
            background-color: #30acffff; /* Dark green */
            color: white;
            padding: 1rem 1.5rem;
            font-weight: 600;
            font-size: 1.1rem;
            border-bottom: 1px solid #dee2e6;
        }

        .program-section {
            margin: 1rem;
            border: 1px solid #e9ecef;
            border-radius: 0.375rem;
            overflow: hidden;
        }

        .program-header {
            background-color: #289964ff; /* Green */
            color: white;
            padding: 0.75rem 1rem;
            font-weight: 600;
            font-size: 1rem;
        }

        .program-content {
            padding: 0;
        }

        .program-table {
            margin-bottom: 0;
            font-size: 0.9rem;
        }

        .program-table thead th {
            background-color: #e9ecef;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }

        .no-subjects {
            padding: 1.5rem;
            text-align: center;
            color: #6c757d;
            font-style: italic;
            background-color: #f8f9fa;
        }

        .collapse-btn {
            background: none;
            border: none;
            color: white;
            float: right;
            cursor: pointer;
        }

        .import-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #0d6efd;
        }
        
        /* Fix modal z-index */
        .modal {
            z-index: 1055 !important;
        }
        .modal-backdrop {
            z-index: 1050 !important;
        }

        /* --- NEW STYLES FOR TOPICS TAB REDESIGN --- */
        .filter-card {
            background: #fff;
            border-left: 5px solid #0d6efd;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 25px;
        }
        .filter-step {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .filter-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .filter-icon {
            display: inline-block;
            width: 24px;
            text-align: center;
            margin-right: 5px;
            color: #0d6efd;
        }

        .manage-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            margin-bottom: 20px;
        }
        .manage-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #343a40;
            margin: 0;
        }
        
        .topic-tabs .nav-link {
            border-radius: 50px;
            padding: 8px 25px;
            margin-right: 10px;
            font-weight: 500;
            border: 1px solid #dee2e6;
            color: #495057;
            background: #fff;
            transition: all 0.2s;
        }
        .topic-tabs .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
            border-color: #0d6efd;
            box-shadow: 0 4px 6px rgba(13, 110, 253, 0.2);
        }
        .topic-table th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        .topic-table td {
            vertical-align: middle;
        }
        .btn-action-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: transform 0.2s;
        }
        .btn-action-icon:hover {
            transform: scale(1.1);
        }
        
        /* Search highlight */
        .highlight-search {
            background-color: #fff3cd !important;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }
    </style>
</head>
<body>
<div class="main-content">

    <!-- Thống kê đã bị xóa theo yêu cầu -->

    <!-- Tabs -->
    <ul class="nav nav-tabs" id="subjectTabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-subjects">Danh sách học phần</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-topics">Nội dung & Đề mục</button></li>
    </ul>
    <div class="tab-content mt-3">
        <!-- Tab 1: Học phần -->
        <div class="tab-pane fade show active" id="tab-subjects">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">Thêm / Cập nhật Học phần</div>
                <div class="card-body">
                    <form id="formSubject">
                        <input type="hidden" id="subject_id">
                    <div class="row g-3">

                        <!-- CHỌN KHOA -->
                        <div class="col-md-3">
                            <label>Thuộc khoa</label>
                            <select id="department_id" class="form-control" required>
                                <option value="">-- Chọn khoa --</option>
                            </select>
                        </div>

                        <!-- CHỌN CHƯƠNG TRÌNH ĐÀO TẠO -->
                        <div class="col-md-3">
                            <label>Chương trình đào tạo</label>
                            <select id="program_code" class="form-control" required>
                                <option value="">-- Chọn CTĐT --</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label>Mã học phần</label>
                            <input type="text" id="subject_code" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label>Tên học phần</label>
                            <input type="text" id="subject_name" class="form-control" required>
                        </div>

                        <div class="col-md-2">
                            <label>Tín chỉ</label>
                            <input type="number" id="credits" class="form-control" min="1" required>
                        </div>

                        <div class="col-md-1">
                            <label>LT</label>
                            <input type="number" id="theory_hours" class="form-control" min="0">
                        </div>

                        <div class="col-md-1">
                            <label>TH</label>
                            <input type="number" id="practice_hours" class="form-control" min="0">
                        </div>

                        <div class="col-md-1 d-flex align-items-end">
                            <button class="btn btn-success w-100"><i class="fas fa-save"></i></button>
                        </div>

                    </div>

                    </form>
                </div>
            </div>


            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                    <span>Danh sách Học phần</span>
                    <div class="input-group" style="width: 350px;">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" 
                               id="searchSubject" 
                               class="form-control border-start-0 ps-0" 
                               placeholder="Tìm kiếm mã hoặc tên học phần..."
                               style="background-color: white;">
                    </div>
                </div>
                <div class="card-body">
                    <div id="departmentListContainer">
                        <!-- Nội dung danh sách sẽ được thêm vào đây bởi JavaScript -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 2: Đề mục (REDESIGNED) -->
        <div class="tab-pane fade" id="tab-topics">
            
            <!-- 1. Selection Filter Card -->
            <div class="filter-card">
                <div class="row g-3">
                    <div class="col-md-4 border-end">
                        <div class="filter-step">
                            <label class="filter-label"><i class="fas fa-building filter-icon"></i>Bước 1: Chọn Khoa</label>
                            <select id="topic_department" class="form-select form-select-lg shadow-sm border-0 bg-light">
                                <option value="">-- Chọn khoa --</option>
                                <?php
                                $stmt = $pdo->query("SELECT id, department_name FROM departments");
                                while ($r = $stmt->fetch()) {
                                    echo "<option value='{$r['id']}'>{$r['department_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 border-end">
                         <div class="filter-step">
                            <label class="filter-label"><i class="fas fa-graduation-cap filter-icon"></i>Bước 2: Chọn Chương trình</label>
                            <select id="topic_program" class="form-select form-select-lg shadow-sm border-0 bg-light">
                                <option value="">-- Chọn CTĐT --</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="filter-step">
                            <label class="filter-label"><i class="fas fa-book-open filter-icon"></i>Bước 3: Chọn Học phần</label>
                            <select id="topic_subject" class="form-select form-select-lg shadow-sm border-0 bg-light">
                                <option value="">-- Chọn học phần --</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Action Toolbar -->
            <div class="manage-toolbar">
                <h4 class="manage-title"><i class="fas fa-list-ul me-2 text-primary"></i>Danh sách Đề mục</h4>
                <div class="d-flex gap-2">
                    <a href="../ajax/manage_subjects/download_sample_import.php" class="btn btn-outline-secondary btn-sm" target="_blank">
                        <i class="fas fa-file-download me-1"></i> File mẫu
                    </a>
                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#topicModal">
                         <i class="fas fa-file-excel me-1"></i> Import Excel
                    </button>
                    <!-- Sửa lại: Nút Import Excel ở trên nên đổi thành nút mở modal import hoặc là trigger input.
                         Theo JS cũ, import nằm trong modal. Nhưng người dùng muốn import tiện hơn.
                         Tạm thời ta giữ nút "Thêm đề mục" là chính. Import tính sau nếu user yêu cầu form bên ngoài.
                    -->
                    <button class="btn btn-success btn-sm px-3" id="addTopic">
                        <i class="fas fa-plus me-1"></i> Thêm mới
                    </button>
                </div>
            </div>

            <!-- 3. Content Tabs & Tables -->
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <!-- Tabs pills -->
                    <ul class="nav nav-pills topic-tabs mb-4 justify-content-center" id="topicsSubTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="theory-tab" data-bs-toggle="pill" data-bs-target="#theory-content" type="button" role="tab">
                                <i class="fas fa-book me-2"></i>Lý thuyết
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="practice-tab" data-bs-toggle="pill" data-bs-target="#practice-content" type="button" role="tab">
                                <i class="fas fa-tools me-2"></i>Thực hành
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab Lý thuyết -->
                        <div class="tab-pane fade show active" id="theory-content" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle topic-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%" class="text-center">#</th>
                                            <th width="30%">Tên đề mục</th>
                                            <th width="50%">Nội dung chi tiết</th>
                                            <th width="15%" class="text-center">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableTopicsTheory">
                                        <tr><td colspan="4" class="text-center text-muted py-4">Vui lòng chọn học phần để xem dữ liệu</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Tab Thực hành -->
                        <div class="tab-pane fade" id="practice-content" role="tabpanel">
                             <div class="table-responsive">
                                <table class="table table-hover align-middle topic-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%" class="text-center">#</th>
                                            <th width="30%">Tên đề mục</th>
                                            <th width="50%">Nội dung chi tiết</th>
                                            <th width="15%" class="text-center">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableTopicsPractice">
                                        <tr><td colspan="4" class="text-center text-muted py-4">Vui lòng chọn học phần để xem dữ liệu</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Thêm/Sửa Đề mục -->
<!-- Modal Thêm/Sửa Đề mục -->
<div class="modal fade" id="topicModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="topicModalTitle">Thêm đề mục mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Form Thêm/Sửa -->
                <form id="formTopic">
                    <input type="hidden" id="topic_id">
                    <input type="hidden" id="topic_subject_id">

                    <div class="mb-3">
                        <label>Tên đề mục</label>
                        <input type="text" id="topic_title" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label>Loại đề mục</label>
                        <select id="topic_type" class="form-select">
                            <option value="">-- Chọn loại --</option>
                            <option value="0">Lý thuyết</option>
                            <option value="1">Thực hành</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Nội dung</label>
                        <textarea id="topic_content" class="form-control" rows="4"></textarea>
                    </div>

                    <hr>

                    <!-- Import Excel -->
                    <div class="mb-3">
                        <label>Import nhiều đề mục từ file Excel</label>
                        <input type="file" id="excel_file_modal" class="form-control" accept=".xlsx,.xls">
                        <small class="text-muted">
                            File Excel cần đúng mẫu: <br>
                            - B1: Mã môn học <br>
                            - Dòng 4 trở đi: Cột A (Tên đề mục), B (Lý thuyết), C (Thực hành)
                        </small>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="saveTopic">Lưu đề mục</button>
                <button type="button" class="btn btn-success" id="importExcelTopic">
                    <i class="fas fa-upload me-1"></i> Import Excel
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/subjects.js"></script>
<script>
document.getElementById("sidebarToggle").addEventListener("click", function() {
  document.body.classList.toggle("collapsed");
});
</script>
</body>
</html>