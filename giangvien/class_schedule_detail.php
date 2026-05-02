<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

// Get class code ID from URL
$class_code_id = $_GET['id'] ?? null;

if (!$class_code_id) {
    header('Location: teaching_schedule.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết lớp học phần - Hệ thống KPI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/teaching_schedule.css">
    <style>
        .info-card {
            background: #3290fcfa;
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .info-card h3 {
            margin: 0 0 10px 0;
            font-size: 1.5em;
        }
        .info-item {
            margin: 5px 0;
        }
        .weekday-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin: 20px 0;
        }
        .weekday-checkbox {
            display: none;
        }
        .weekday-label {
            display: block;
            padding: 12px;
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .weekday-checkbox:checked + .weekday-label {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .weekday-label:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        #schedulePreview {
            display: none;
            margin-top: 30px;
        }
        .holiday-note {
            color: #dc3545;
            font-style: italic;
        }
        .content-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.85em;
            font-weight: 500;
            transition: all 0.3s ease; /* Add transition for smooth animations */
        }
        .content-badge:hover {
            transform: scale(1.05); /* Example hover animation */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .content-theory {
            background: linear-gradient(135deg, #667eea 0%, #5332a0ff 100%);
            color: white;
        }
        .content-practice {
            background: linear-gradient(135deg, #93fbedff 0%, #f5576c 100%);
            color: white;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateX(-10px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        @keyframes fadeOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(-10px);
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="dashboard-container">
        <div class="container">
            <header class="mb-4">
                <div class="d-flex justify-content-between align-items-center ">
                    <h1>Chi tiết lớp học phần</h1>
                    <a href="teaching_schedule.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </header>

            <main>
                <!-- Thông tin lớp học phần -->
                <div class="info-card" id="classInfo">
                    <div class="d-flex align-items-center mb-3">
                        <i class="fas fa-book fa-2x me-3"></i>
                        <div>
                            <h3 id="className">Đang tải...</h3>
                            <p class="mb-0" id="classDetails"></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="info-item">
                                <i class="fas fa-code me-2"></i>
                                <strong>Mã lớp:</strong> <span id="classCode">-</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                             <div class="info-item">
                                <i class="fas fa-users me-2"></i>
                                <strong>Sỉ số:</strong> 
                                <span id="enrollmentDisplay" class="fw-bold">-</span>
                                <div id="enrollmentEditContainer" class="d-none">
                                    <input type="number" id="enrollmentInput" class="form-control form-control-sm d-inline-block" style="width: 70px;" min="0">
                                </div>
                                <button class="btn btn-sm btn-link text-white p-0 ms-2" id="editEnrollmentBtn" title="Chỉnh sửa">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <div id="enrollmentActions" class="d-none d-inline-block ms-2">
                                    <button class="btn btn-sm btn-success py-0 px-2" id="saveEnrollmentBtn" title="Lưu">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger py-0 px-2" id="cancelEnrollmentBtn" title="Hủy">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-item">
                                <i class="fas fa-calendar me-2"></i>
                                <strong>Học kỳ:</strong> <span id="semester">-</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-item">
                                <i class="fas fa-clock me-2"></i>
                                <strong>Thời gian:</strong> <span id="duration">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form tạo lịch trình -->
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Tạo lịch trình giảng dạy</h5>
                    </div>
                    <div class="card-body">
                        <form id="scheduleForm">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label for="sessionsPerWeek" class="form-label">Số buổi trong 1 tuần *</label>
                                    <select id="sessionsPerWeek" class="form-select" required>
                                        <option value="">-- Chọn số buổi --</option>
                                        <option value="1">1 buổi/tuần</option>
                                        <option value="2">2 buổi/tuần</option>
                                        <option value="3">3 buổi/tuần</option>
                                        <option value="4">4 buổi/tuần</option>
                                        <option value="5">5 buổi/tuần</option>
                                        <option value="6">6 buổi/tuần</option>
                                        <option value="7">7 buổi/tuần</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="periodsPerSession" class="form-label">Số tiết trong 1 buổi *</label>
                                    <input type="number" id="periodsPerSession" class="form-control" min="1" max="10" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Chọn các thứ trong tuần *</label>
                                <div class="weekday-selector">
                                    <div>
                                        <input type="checkbox" id="day2" value="2" class="weekday-checkbox">
                                        <label for="day2" class="weekday-label">Thứ 2</label>
                                    </div>
                                    <div>
                                        <input type="checkbox" id="day3" value="3" class="weekday-checkbox">
                                        <label for="day3" class="weekday-label">Thứ 3</label>
                                    </div>
                                    <div>
                                        <input type="checkbox" id="day4" value="4" class="weekday-checkbox">
                                        <label for="day4" class="weekday-label">Thứ 4</label>
                                    </div>
                                    <div>
                                        <input type="checkbox" id="day5" value="5" class="weekday-checkbox">
                                        <label for="day5" class="weekday-label">Thứ 5</label>
                                    </div>
                                    <div>
                                        <input type="checkbox" id="day6" value="6" class="weekday-checkbox">
                                        <label for="day6" class="weekday-label">Thứ 6</label>
                                    </div>
                                    <div>
                                        <input type="checkbox" id="day7" value="7" class="weekday-checkbox">
                                        <label for="day7" class="weekday-label">Thứ 7</label>
                                    </div>
                                    <div>
                                        <input type="checkbox" id="day8" value="8" class="weekday-checkbox">
                                        <label for="day8" class="weekday-label">Chủ nhật</label>
                                    </div>
                                </div>
                                <small class="text-muted" id="selectionHint">Vui lòng chọn số thứ bằng với số buổi/tuần</small>
                            </div>

                            <button type="submit" id="generateBtn" class="btn btn-primary btn-lg w-100" disabled>
                                <i class="fas fa-magic me-2"></i>Tạo lịch trình
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Preview lịch trình -->
                <div id="schedulePreview">
                    <div class="card shadow-sm mt-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Lịch trình giảng dạy</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Tuần</th>
                                            <th>Ngày</th>
                                            <th>Thứ</th>
                                            <th>Số tiết</th>
                                            <th>Nội dung</th>
                                            <th>Ghi chú</th>
                                        </tr>
                                    </thead>
                                    <tbody id="scheduleTableBody">
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3">
                                <button class="btn btn-success" id="exportExcelBtn">
                                    <i class="fas fa-file-excel me-2"></i>Xuất Excel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                document.body.classList.toggle('collapsed');
            });
        }

        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('mobile-open');
            });
        }

        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const mobileToggle = document.getElementById('mobileMenuToggle');
            
            if (window.innerWidth <= 768 && 
                sidebar && mobileToggle &&
                !sidebar.contains(event.target) && 
                !mobileToggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        });
    </script>

    <script src="../js/class_schedule_detail.js"></script>
</body>
</html>
