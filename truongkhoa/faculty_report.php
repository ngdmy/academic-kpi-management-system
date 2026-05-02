<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../css/truongkhoa.css">

<div class="main-content">
    <div class="report-container">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="page-title"><i class="fas fa-chart-line me-2"></i>Báo cáo tổng hợp</h2>
            <button id="exportBtn" class="btn btn-success">
                <i class="fas fa-file-excel me-2"></i>Xuất Excel
            </button>
        </div>

        <!-- Filters -->
        <div class="card mb-4 shadow-sm">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Chu kỳ KPI</label>
                        <select id="cycleFilter" class="form-select">
                            <!-- Options via JS -->
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Học kỳ (Giảng dạy)</label>
                        <select id="semesterFilter" class="form-select">
                            <!-- Options via JS -->
                        </select>
                    </div>
                    <div class="col-md-4">
                         <label class="form-label fw-bold">Tìm kiếm giảng viên</label>
                         <input type="text" id="searchKeyword" class="form-control" placeholder="Nhập tên hoặc email...">
                    </div>
                     <div class="col-md-2 d-flex align-items-end">
                        <button id="btnFilter" class="btn btn-primary w-100"><i class="fas fa-filter me-2"></i>Lọc</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Danh sách Giảng viên</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="50">STT</th>
                                <th>Giảng viên</th>
                                <th class="text-center">Số SV</th>
                                <th class="text-center">Giờ giảng</th>
                                <th class="text-center">Tổng KPI</th>
                                <th class="text-center">Hoàn thành</th>
                                <th class="text-center">Chờ duyệt</th>
                            </tr>
                        </thead>
                        <tbody id="reportTableBody">
                            <tr><td colspan="7" class="text-center py-4">Đang tải dữ liệu...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                 <div class="text-muted" id="tableInfo">Hiển thị 0 giảng viên</div>
                 <nav>
                     <ul class="pagination mb-0" id="pagination"></ul>
                 </nav>
            </div>
        </div>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/truongkhoa/faculty_report.js"></script>
