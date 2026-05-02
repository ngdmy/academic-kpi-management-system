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

    <!-- Statistics Cards -->


    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tìm kiếm</label>
                    <input type="text" id="searchKeyword" class="form-control" placeholder="Tìm theo mã hoặc tên học phần...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Chương trình đào tạo</label>
                    <select id="programFilter" class="form-select">
                        <option value="">-- Tất cả CTĐT --</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Trạng thái phân công</label>
                    <select id="assignmentFilter" class="form-select">
                        <option value="all">Tất cả</option>
                        <option value="assigned">Đã phân công</option>
                        <option value="unassigned">Chưa phân công</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Subjects Table -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-book me-2"></i>Danh sách học phần</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Mã HP</th>
                            <th>Tên học phần</th>
                            <th class="text-center">Tín chỉ</th>
                            <th>Giảng viên phân công</th>
                            <th class="text-center">Trạng thái</th>
                            <!-- <th class="text-center">Thao tác</th> -->
                        </tr>
                    </thead>
                    <tbody id="subjectsTable">
                        <tr><td colspan="6" class="text-center text-muted">Đang tải...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <nav>
                <ul class="pagination justify-content-center" id="pagination"></ul>
            </nav>
        </div>
    </div>
</div>

<!-- Subject Detail Modal -->
<div class="modal fade" id="subjectDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Chi tiết học phần</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Subject Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p><strong>Mã học phần:</strong> <span id="subjectCodeDetail"></span></p>
                        <p><strong>Tên học phần:</strong> <span id="subjectNameDetail"></span></p>
                        <p><strong>Tín chỉ:</strong> <span id="creditsDetail"></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Giờ lý thuyết:</strong> <span id="theoryHoursDetail"></span></p>
                        <p><strong>Giờ thực hành:</strong> <span id="practiceHoursDetail"></span></p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <strong>Mô tả:</strong>
                    <p id="descriptionDetail" class="text-muted"></p>
                </div>

                <hr>

                <!-- Assignments -->
                <h6 class="mb-3">Lịch sử phân công</h6>
                <div id="assignmentsList" class="mb-4">
                    <i>Đang tải...</i>
                </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/truongkhoa/faculty_subjects.js"></script>