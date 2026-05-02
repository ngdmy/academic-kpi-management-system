<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<link rel="stylesheet" href="../css/truongkhoa.css">

<title>Quản lý Giảng viên</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<div class="main-content">
    <div class="teacher-management">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="stats-summary">
                <small class="text-muted">
                    Tổng: <span id="totalTeachers">0</span> | 
                    Đang hoạt động: <span id="activeTeachers">0</span> | 
                    KPI chờ duyệt: <span id="pendingKPI">0</span>
                </small>
            </div>
        </div>

        <!-- Filters -->
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="search-form" style="display:flex; gap:8px; align-items:center;">
                    <input type="text" id="searchKeyword" placeholder="Tìm giảng viên..."
                        class="form-control" style="max-width:250px;" />

                    <button type="button" onclick="loadTeachers(1)" class="btn btn-primary">
                        <i class="fa fa-search"></i> Tìm
                    </button>
                </div>
            </div>

            <div class="col-md-4">
                <select class="form-select" id="statusFilter">
                    <option value="all">Tất cả trạng thái</option>
                    <option value="active">Đang hoạt động</option>
                    <option value="inactive">Không hoạt động</option>
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" id="kpiFilter">
                    <option value="all">Tất cả KPI</option>
                    <option value="completed">Đã hoàn thành</option>
                    <option value="pending">Chờ duyệt</option>
                    <option value="late">Trễ hạn</option>
                </select>
            </div>
        </div>

        <!-- Teachers Table -->
        <div class="teacher-table">
            <div class="table-header">
                <h3><i class="fas fa-chalkboard-teacher me-2"></i>Danh sách giảng viên</h3>
            </div>
            <div class="table-container">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Tên giảng viên</th>
                            <th>Email</th>
                            <th>Trạng thái</th>
                            <th>Số học phần</th>
                            <th>KPI</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="teachersTable">
                        <!-- Dữ liệu sẽ được thêm bằng JavaScript -->
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <nav class="p-3">
                <ul class="pagination justify-content-center mb-0" id="pagination">
                    <!-- Pagination sẽ được thêm bằng JavaScript -->
                </ul>
            </nav>
        </div>
    </div>
</div>

<!-- Modal chi tiết giảng viên -->
<div class="modal fade teacher-modal" id="teacherDetailModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thông tin chi tiết giảng viên: <span id="teacherNameModalTitle"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body">
                
                <ul class="nav nav-tabs" id="teacherTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="base-info-tab" data-bs-toggle="tab" data-bs-target="#base-info" type="button" role="tab" aria-controls="base-info" aria-selected="true">
                            <i class="fas fa-info-circle me-1"></i> Thông tin cơ bản
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="load-tab" data-bs-toggle="tab" data-bs-target="#teaching-load" type="button" role="tab" aria-controls="teaching-load" aria-selected="false">
                            <i class="fas fa-chart-bar me-1"></i> Khối lượng giảng dạy
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="subjects-tab" data-bs-toggle="tab" data-bs-target="#assigned-subjects" type="button" role="tab" aria-controls="assigned-subjects" aria-selected="false">
                            <i class="fas fa-book me-1"></i> Học phần
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="kpi-tab" data-bs-toggle="tab" data-bs-target="#kpi-progress" type="button" role="tab" aria-controls="kpi-progress" aria-selected="false">
                            <i class="fas fa-tasks me-1"></i> Tiến độ KPI
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content p-3 border border-top-0">
                    
                    <div class="tab-pane fade show active" id="base-info" role="tabpanel" aria-labelledby="base-info-tab">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Họ và tên:</span>
                                <span class="info-value" id="teacherName">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Email:</span>
                                <span class="info-value" id="teacherEmail">-</span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Trạng thái:</span>
                                <span class="info-value" id="teacherStatus">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="teaching-load" role="tabpanel" aria-labelledby="load-tab">
                        <div class="teaching-load text-center">
                            <div class="load-number" id="teachingLoadNumber">0</div>
                            <div class="load-label">Giờ chuẩn / học kỳ</div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="assigned-subjects" role="tabpanel" aria-labelledby="subjects-tab">
                        <div class="subject-history" id="subjectHistoryList">
                            <i>Đang tải...</i>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="kpi-progress" role="tabpanel" aria-labelledby="kpi-tab">
                        <div class="kpi-progress">
                            <div class="progress">
                                <div id="kpiProgressBar" class="progress-bar bg-success" 
                                     role="progressbar" style="width: 0%"></div>
                            </div>
                            <div class="progress-label">
                                <span>Tiến độ hoàn thành</span>
                                <span id="kpiProgressText">0%</span>
                            </div>
                        </div>
                        <p class="text-muted mt-3">Chi tiết nhiệm vụ KPI sẽ được hiển thị tại đây.</p>
                    </div>

                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>
<script src="../js/truongkhoa/faculty_teachers.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>