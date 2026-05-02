<?php
// admin/schedule_management.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
checkPermission(['admin']);

// 1️⃣ Lấy danh sách giảng viên
$giangviens = $pdo->query("
    SELECT id, full_name 
    FROM users 
    WHERE user_type = 'giangvien' 
    ORDER BY full_name
")->fetchAll(PDO::FETCH_ASSOC);

// 2️⃣ Lấy danh sách học kỳ (mới nhất trước)
$hockys = $pdo->query("
    SELECT id_nhhk, nam_hocky, short_code, start_date, end_date
    FROM thoigian_hocky 
    ORDER BY id_nhhk DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Quản lý Phân công giảng dạy</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border-radius: 8px; }
        .required { color: #d00; }
        .table-fixed tbody { max-height: 420px; overflow-y: auto; display: block; }
        .table-fixed thead, .table-fixed tbody tr { display: table; width: 100%; table-layout: fixed; }
        .loading { opacity: 0.6; pointer-events: none; }
        .semester-filter { background-color: #e3f2fd; border-radius: 5px; padding: 15px; margin-bottom: 20px; }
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
    </style>
</head>
<body>
<div class="main-content">


    <div class="card shadow-sm mb-3">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="fas fa-calendar-plus me-2"></i>Thêm / Cập nhật phân công giảng dạy</span>
        </div>
        <div class="card-body">
            <form id="scheduleForm" class="row g-3">
                <input type="hidden" id="schedule_id" name="id" value="">
                <input type="hidden" id="giangvien_id" name="giangvien_id" value="">
                <input type="hidden" id="program_code" name="program_code" value="">
                <input type="hidden" id="subject_id" name="subject_id" value="">
                
                <!-- Học kỳ -->
                <div class="col-md-6">
                    <label class="form-label">Học kỳ <span class="required">*</span></label>
                    <div class="input-group">
                        <select id="semester_id" name="semester_id" class="form-select" required>
                            <option value="">-- Chọn học kỳ --</option>
                            <?php foreach($hockys as $hk): ?>
                                <option value="<?=htmlspecialchars($hk['id_nhhk'])?>" 
                                        data-start-date="<?=htmlspecialchars($hk['start_date'])?>"
                                        data-end-date="<?=htmlspecialchars($hk['end_date'])?>">
                                    <?=htmlspecialchars($hk['nam_hocky'])?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#createSemesterModal" title="Thêm học kỳ mới">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>





                <!-- Tuần học -->
                <div class="col-md-6">
                    <label class="form-label">Tuần bắt đầu</label>
                    <input type="date" id="week_start" name="week_start" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tuần kết thúc</label>
                    <input type="date" id="week_end" name="week_end" class="form-control">
                </div>

                <div class="col-12 text-end">
                    <button type="button" class="btn btn-info text-white me-2" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="fas fa-file-excel me-1"></i>Import Excel
                    </button>
                    <button type="submit" class="btn btn-success" id="saveBtn">
                        <i class="fas fa-save me-1"></i>Lưu phân công
                    </button>
                    <button type="button" class="btn btn-secondary" id="resetBtn">
                        <i class="fas fa-redo me-1"></i>Đặt lại
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">
            <i class="fas fa-list me-2"></i>Danh sách phân công giảng dạy
            <span id="currentSemesterText" class="float-end fw-normal"></span>
        </div>
        <div class="card-body">
            <!-- Filter Section -->
            <div class="row g-3 mb-4 p-3 bg-light rounded border">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Lọc theo Học kỳ:</label>
                    <select id="filter_semester" class="form-select">
                        <option value="">-- Tất cả học kỳ --</option>
                        <?php foreach($hockys as $hk): ?>
                            <option value="<?=htmlspecialchars($hk['id_nhhk'])?>">
                                <?=htmlspecialchars($hk['nam_hocky'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Lọc theo Giảng viên:</label>
                    <select id="filter_lecturer" class="form-select">
                        <option value="">-- Tất cả giảng viên --</option>
                        <?php foreach($giangviens as $gv): ?>
                            <option value="<?=htmlspecialchars($gv['id'])?>">
                                <?=htmlspecialchars($gv['full_name'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th style="width:3%;">#</th>
                            <th style="width:12%;">Giảng viên</th>
                            <th style="width:15%;">Học kỳ</th>
                            <th style="width:20%;">Môn học</th>
                            <th style="width:10%;">Mã lớp</th>
                            <th style="width:10%;">Sỉ số</th>
                            <th style="width:15%;">Thời gian</th>
                            <th style="width:8%;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="schedulesTableBody">
                        <tr>
                            <td colspan="8" class="text-center text-muted">Chọn học kỳ để xem phân công...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>                      
</div>

<!-- Modal Import Excel -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Phân công từ Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="importForm" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Chọn file Excel</label>
                        <input type="file" class="form-control" id="excelFile" name="excelFile" accept=".xlsx, .xls" required>
                    </div>
                    <div class="d-flex justify-content-between">
                         <a href="#" id="btnDownloadTemplate" class="btn btn-outline-success">
                            <i class="fas fa-file-download me-1"></i>Tải file mẫu
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-1"></i>Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Schedule -->
<div class="modal fade" id="editScheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chỉnh sửa Phân công</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editScheduleForm">
                    <input type="hidden" id="edit_schedule_id" name="id">
                    <input type="hidden" id="edit_program_code" name="program_code">
                    <input type="hidden" id="edit_subject_id" name="subject_id">

                    <div class="mb-3">
                        <label class="form-label">Học kỳ <span class="required">*</span></label>
                        <div class="input-group">
                            <select id="edit_semester_id" name="semester_id" class="form-select" required>
                                <option value="">-- Chọn học kỳ --</option>
                                <?php foreach($hockys as $hk): ?>
                                    <option value="<?=htmlspecialchars($hk['id_nhhk'])?>">
                                        <?=htmlspecialchars($hk['nam_hocky'])?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#createSemesterModal" title="Thêm học kỳ mới">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Giảng viên <span class="required">*</span></label>
                        <select id="edit_giangvien_id" name="giangvien_id" class="form-select" required>
                            <option value="">-- Chọn giảng viên --</option>
                            <?php foreach($giangviens as $gv): ?>
                                <option value="<?=htmlspecialchars($gv['id'])?>">
                                    <?=htmlspecialchars($gv['full_name'])?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tuần bắt đầu</label>
                        <input type="date" id="edit_week_start" name="week_start" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tuần kết thúc</label>
                        <input type="date" id="edit_week_end" name="week_end" class="form-control">
                    </div>

                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary" id="updateScheduleBtn">
                            <i class="fas fa-save me-1"></i>Cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Create Semester -->
<div class="modal fade" id="createSemesterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thêm Học Kỳ Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="createSemesterForm">
                    <div class="mb-3">
                        <label class="form-label">Tên học kỳ <span class="required">*</span></label>
                        <input type="text" class="form-control" name="nam_hocky" placeholder="VD: 2025-2026, HK1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mã ngắn (Short Code) <span class="required">*</span></label>
                        <input type="text" class="form-control" name="short_code" placeholder="VD: 251" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ngày bắt đầu <span class="required">*</span></label>
                            <input type="date" class="form-control" name="start_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ngày kết thúc <span class="required">*</span></label>
                            <input type="date" class="form-control" name="end_date" required>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Lưu học kỳ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/teaching_schedules.js"></script>
<script>
// Auto-populate week dates when semester is selected
document.getElementById('semester_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const startDate = selectedOption.getAttribute('data-start-date');
    const endDate = selectedOption.getAttribute('data-end-date');
    
    if (startDate && endDate) {
        document.getElementById('week_start').value = startDate;
        document.getElementById('week_end').value = endDate;
    } else {
        // Clear fields if no semester selected
        document.getElementById('week_start').value = '';
        document.getElementById('week_end').value = '';
    }
});

document.getElementById("sidebarToggle").addEventListener("click", function() {
  document.body.classList.toggle("collapsed");
});
</script>
</body>
</html>
