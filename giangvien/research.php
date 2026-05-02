<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/header.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nghiên cứu Khoa học - Hệ thống KPI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/dashboard.css" rel="stylesheet">
    <link href="../css/giangvien.css" rel="stylesheet">
    <style>
        .research-container {
            margin-left: 280px;
            margin-top: 70px;
            padding: 25px;
            min-height: calc(100vh - 70px);
            background: #f8f9fa;
            transition: margin-left 0.3s ease;
        }

        body.collapsed .research-container {
            margin-left: 80px;
        }

        @media (max-width: 768px) {
            .research-container {
                margin-left: 0;
            }
        }
        
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .research-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .research-stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #0d6efd;
            transition: transform 0.3s ease;
        }

        .research-stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #0d6efd;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .research-tabs {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }
        
        .nav-tabs {
            border-bottom: 1px solid #dee2e6;
            padding: 0 1rem;
        }

        .nav-tabs .nav-link {
            border: none;
            padding: 1rem 1.5rem;
            color: #6c757d;
            font-weight: 500;
            background: transparent;
        }
        
        .nav-tabs .nav-link.active {
            color: #0d6efd;
            border-bottom: 3px solid #0d6efd;
            background: transparent;
        }
        
        .tab-content {
            padding: 2rem;
        }
        
        .research-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #dee2e6;
            transition: background 0.3s ease;
        }
        
        .research-item:hover {
            background: #f8f9fa;
        }
        
        .research-item:last-child {
            border-bottom: none;
        }
        
        .research-info h5 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .research-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
            color: #6c757d;
            flex-wrap: wrap;
        }
        
        .research-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-completed { background: rgba(39, 174, 96, 0.1); color: #198754; }
        .status-inprogress { background: rgba(243, 156, 18, 0.1); color: #fd7e14; }
        .status-cancelled { background: rgba(235, 87, 87, 0.1); color: #dc3545; }
        .status-published { background: rgba(39, 174, 96, 0.1); color: #198754; }
        .status-submitted { background: rgba(243, 156, 18, 0.1); color: #fd7e14; }
        .status-draft { background: rgba(108, 117, 125, 0.1); color: #6c757d; }
        
        .kpi-score {
            background: #0d6efd;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-action {
            padding: 0.5rem;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #6c757d;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .btn-action:hover {
            background: #e9ecef;
            color: #2c3e50;
        }
        
        .btn-action.edit:hover { background: #0d6efd; color: white; }
        .btn-action.delete:hover { background: #dc3545; color: white; }
        .btn-action.view:hover { background: #0dcaf0; color: white; }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .action-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .action-card:hover {
            transform: translateY(-3px);
            border-color: #0d6efd;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }
        
        .action-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }
        
        .action-desc {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .export-options {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-bottom: 1rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Research Type Modal Styles */
        .research-type-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            height: 100%;
        }

        .research-type-card:hover {
            border-color: #0d6efd;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .research-type-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }

        .research-type-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #2c3e50;
        }

        .research-type-desc {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .coauthor-item .input-group {
            gap: 0.5rem;
        }

        .coauthor-item .input-group .form-control {
            flex: 1;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="research-container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="welcome-title">
                        <i class="fas fa-flask me-2"></i>Nghiên Cứu Khoa Học
                    </h1>
                    <p class="welcome-subtitle">Quản lý và đăng ký các hoạt động nghiên cứu khoa học</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" onclick="exportToExcel()">
                        <i class="fas fa-file-excel me-2"></i>Xuất Excel
                    </button>
                    <button class="btn btn-outline-danger" onclick="exportToPDF()">
                        <i class="fas fa-file-pdf me-2"></i>Xuất PDF
                    </button>
                    <button class="btn btn-primary" onclick="showResearchTypeModal()">
                        <i class="fas fa-plus me-2"></i>Thêm mới
                    </button>
                </div>
            </div>
        </div>

        <!-- Research Statistics -->
        <div class="research-stats">
            <div class="research-stat-card">
                <div class="stat-number">245</div>
                <div class="stat-label">Tổng điểm KPI</div>
            </div>
            <div class="research-stat-card">
                <div class="stat-number">15</div>
                <div class="stat-label">Công trình NCKH</div>
            </div>
            <div class="research-stat-card">
                <div class="stat-number">8</div>
                <div class="stat-label">Bài báo đã công bố</div>
            </div>
            <div class="research-stat-card">
                <div class="stat-number">3</div>
                <div class="stat-label">Đang thực hiện</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="action-card" onclick="openResearchForm('project')">
                <div class="action-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-project-diagram"></i>
                </div>
                <div class="action-title">Đăng ký Đề tài</div>
                <div class="action-desc">Khai báo đề tài NCKH mới</div>
            </div>
            
            <div class="action-card" onclick="openResearchForm('publication')">
                <div class="action-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-book"></i>
                </div>
                <div class="action-title">Bài báo Khoa học</div>
                <div class="action-desc">Đăng ký công bố mới</div>
            </div>
            
            <div class="action-card" onclick="openResearchForm('innovation')">
                <div class="action-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div class="action-title">Sáng kiến</div>
                <div class="action-desc">Đăng ký sáng kiến, giải pháp</div>
            </div>
            
            <div class="action-card" onclick="openResearchForm('student')">
                <div class="action-icon bg-info bg-opacity-10 text-info">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="action-title">Hướng dẫn SV</div>
                <div class="action-desc">Đăng ký hướng dẫn nghiên cứu</div>
            </div>
        </div>

        <!-- Research Tabs -->
        <div class="research-tabs">
            <ul class="nav nav-tabs" id="researchTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="projects-tab" data-bs-toggle="tab" data-bs-target="#projects" type="button">
                        <i class="fas fa-project-diagram me-2"></i>Đề tài NCKH
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="publications-tab" data-bs-toggle="tab" data-bs-target="#publications" type="button">
                        <i class="fas fa-book me-2"></i>Bài báo Khoa học
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="innovations-tab" data-bs-toggle="tab" data-bs-target="#innovations" type="button">
                        <i class="fas fa-lightbulb me-2"></i>Sáng kiến
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="students-tab" data-bs-toggle="tab" data-bs-target="#students" type="button">
                        <i class="fas fa-user-graduate me-2"></i>Hướng dẫn SV
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="kpi-tab" data-bs-toggle="tab" data-bs-target="#kpi" type="button">
                        <i class="fas fa-chart-line me-2"></i>Điểm KPI
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="researchTabsContent">
                <!-- Projects Tab -->
                <div class="tab-pane fade show active" id="projects">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Danh sách đề tài nghiên cứu</h5>
                        <div class="export-options">
                            <select class="form-select form-select-sm" style="width: auto;">
                                <option>Tất cả trạng thái</option>
                                <option>Đang thực hiện</option>
                                <option>Đã nghiệm thu</option>
                                <option>Đã hủy</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="research-list">
                        <!-- Project Item 1 -->
                        <div class="research-item">
                            <div class="research-info">
                                <h5>Nghiên cứu ứng dụng AI trong giáo dục trực tuyến</h5>
                                <div class="research-meta">
                                    <span><i class="fas fa-hashtag me-1"></i>Mã: DT2024.001</span>
                                    <span><i class="fas fa-landmark me-1"></i>Cấp Bộ</span>
                                    <span><i class="fas fa-calendar me-1"></i>01/2024 - 12/2024</span>
                                    <span><i class="fas fa-money-bill me-1"></i>500 triệu VNĐ</span>
                                    <span><i class="fas fa-user me-1"></i>Chủ nhiệm đề tài</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-score">50 điểm</span>
                                <span class="research-status status-inprogress">Đang thực hiện</span>
                                <div class="action-buttons">
                                    <button class="btn-action view" title="Xem chi tiết" onclick="viewDetails('project', 1)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action edit" title="Chỉnh sửa" onclick="editItem('project', 1)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action delete" title="Xóa" onclick="deleteItem('project', 1)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Project Item 2 -->
                        <div class="research-item">
                            <div class="research-info">
                                <h5>Phát triển hệ thống quản lý học tập thông minh</h5>
                                <div class="research-meta">
                                    <span><i class="fas fa-hashtag me-1"></i>Mã: DT2023.045</span>
                                    <span><i class="fas fa-university me-1"></i>Cấp Trường</span>
                                    <span><i class="fas fa-calendar me-1"></i>06/2023 - 12/2023</span>
                                    <span><i class="fas fa-money-bill me-1"></i>100 triệu VNĐ</span>
                                    <span><i class="fas fa-user me-1"></i>Thành viên</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-score">20 điểm</span>
                                <span class="research-status status-completed">Đã nghiệm thu</span>
                                <div class="action-buttons">
                                    <button class="btn-action view" title="Xem chi tiết" onclick="viewDetails('project', 2)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action edit" title="Chỉnh sửa" onclick="editItem('project', 2)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Publications Tab -->
                <div class="tab-pane fade" id="publications">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Danh sách bài báo khoa học</h5>
                        <div class="export-options">
                            <select class="form-select form-select-sm" style="width: auto;">
                                <option>Tất cả loại</option>
                                <option>Tạp chí quốc tế</option>
                                <option>Tạp chí trong nước</option>
                                <option>Hội thảo quốc tế</option>
                                <option>Hội thảo trong nước</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="research-list">
                        <!-- Publication Item 1 -->
                        <div class="research-item">
                            <div class="research-info">
                                <h5>Artificial Intelligence in Education: Opportunities and Challenges</h5>
                                <div class="research-meta">
                                    <span><i class="fas fa-book me-1"></i>Tạp chí Q1 - Scopus</span>
                                    <span><i class="fas fa-calendar me-1"></i>03/2024</span>
                                    <span><i class="fas fa-hashtag me-1"></i>DOI: 10.1234/abc.2024</span>
                                    <span><i class="fas fa-users me-1"></i>3 tác giả</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-score">30 điểm</span>
                                <span class="research-status status-published">Đã công bố</span>
                                <div class="action-buttons">
                                    <button class="btn-action view" title="Xem chi tiết" onclick="viewDetails('publication', 1)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action edit" title="Chỉnh sửa" onclick="editItem('publication', 1)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Publication Item 2 -->
                        <div class="research-item">
                            <div class="research-info">
                                <h5>Giải pháp nâng cao chất lượng đào tạo trực tuyến</h5>
                                <div class="research-meta">
                                    <span><i class="fas fa-graduation-cap me-1"></i>Hội thảo quốc gia</span>
                                    <span><i class="fas fa-calendar me-1"></i>01/2024</span>
                                    <span><i class="fas fa-hashtag me-1"></i>ISBN: 978-1234567890</span>
                                    <span><i class="fas fa-users me-1"></i>2 tác giả</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-score">15 điểm</span>
                                <span class="research-status status-published">Đã công bố</span>
                                <div class="action-buttons">
                                    <button class="btn-action view" title="Xem chi tiết" onclick="viewDetails('publication', 2)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action edit" title="Chỉnh sửa" onclick="editItem('publication', 2)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Innovations Tab -->
                <div class="tab-pane fade" id="innovations">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Danh sách sáng kiến, giải pháp</h5>
                    </div>
                    
                    <div class="research-list">
                        <!-- Innovation Item 1 -->
                        <div class="research-item">
                            <div class="research-info">
                                <h5>Giải pháp quản lý phòng thí nghiệm ảo</h5>
                                <div class="research-meta">
                                    <span><i class="fas fa-cogs me-1"></i>Giải pháp kỹ thuật</span>
                                    <span><i class="fas fa-calendar me-1"></i>12/2023</span>
                                    <span><i class="fas fa-hashtag me-1"></i>SK2023.078</span>
                                    <span><i class="fas fa-building me-1"></i>Đã chuyển giao</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-score">25 điểm</span>
                                <span class="research-status status-completed">Đã ứng dụng</span>
                                <div class="action-buttons">
                                    <button class="btn-action view" title="Xem chi tiết" onclick="viewDetails('innovation', 1)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-action edit" title="Chỉnh sửa" onclick="editItem('innovation', 1)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Student Guidance Tab -->
                <div class="tab-pane fade" id="students">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Hướng dẫn sinh viên nghiên cứu</h5>
                    </div>
                    
                    <div class="research-list">
                        <!-- Student Item 1 -->
                        <div class="research-item">
                            <div class="research-info">
                                <h5>Hướng dẫn khóa luận tốt nghiệp - Nguyễn Văn A</h5>
                                <div class="research-meta">
                                    <span><i class="fas fa-user-graduate me-1"></i>Khóa luận tốt nghiệp</span>
                                    <span><i class="fas fa-calendar me-1"></i>2023-2024</span>
                                    <span><i class="fas fa-star me-1"></i>Điểm: 9.0/10</span>
                                    <span><i class="fas fa-trophy me-1"></i>Giải nhì cấp trường</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-score">8 điểm</span>
                                <span class="research-status status-completed">Đã hoàn thành</span>
                                <div class="action-buttons">
                                    <button class="btn-action view" title="Xem chi tiết" onclick="viewDetails('student', 1)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- KPI Tab -->
                <div class="tab-pane fade" id="kpi">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Bảng điểm KPI Nghiên cứu khoa học</h5>
                        <div class="export-options">
                            <select class="form-select form-select-sm" onchange="filterKPI(this.value)">
                                <option value="all">Tất cả năm</option>
                                <option value="2024">Năm 2024</option>
                                <option value="2023">Năm 2023</option>
                                <option value="2022">Năm 2022</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Tiêu chí</th>
                                    <th>Số lượng</th>
                                    <th>Điểm/quy đổi</th>
                                    <th>Tổng điểm</th>
                                    <th>Minh chứng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td>Bài báo quốc tế Q1</td>
                                    <td>2</td>
                                    <td>30 điểm/bài</td>
                                    <td class="fw-bold text-success">60</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewEvidence('evidence1')">
                                            <i class="fas fa-file-pdf me-1"></i>Xem
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Bài báo trong nước</td>
                                    <td>5</td>
                                    <td>10 điểm/bài</td>
                                    <td class="fw-bold text-success">50</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewEvidence('evidence2')">
                                            <i class="fas fa-file-pdf me-1"></i>Xem
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td>Đề tài cấp Bộ</td>
                                    <td>1</td>
                                    <td>50 điểm/đề tài</td>
                                    <td class="fw-bold text-success">50</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewEvidence('evidence3')">
                                            <i class="fas fa-file-pdf me-1"></i>Xem
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td>4</td>
                                    <td>Hướng dẫn SV đạt giải</td>
                                    <td>3</td>
                                    <td>5 điểm/giải</td>
                                    <td class="fw-bold text-success">15</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewEvidence('evidence4')">
                                            <i class="fas fa-file-pdf me-1"></i>Xem
                                        </button>
                                    </td>
                                </tr>
                                <tr class="table-warning">
                                    <td colspan="4" class="fw-bold">Tổng điểm KPI NCKH</td>
                                    <td colspan="2" class="fw-bold text-success fs-5">245 điểm</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Kiểm tra xem DOM đã load xong chưa
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM fully loaded');
            
            // Sidebar toggle
            const sidebarToggle = document.getElementById('sidebarToggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    document.body.classList.toggle('collapsed');
                });
            }

            // Mobile menu toggle
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            if (mobileMenuToggle) {
                mobileMenuToggle.addEventListener('click', function() {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar) {
                        sidebar.classList.toggle('mobile-open');
                    }
                });
            }

            // Đóng sidebar khi click ra ngoài trên mobile
            document.addEventListener('click', function(event) {
                const sidebar = document.querySelector('.sidebar');
                const mobileToggle = document.getElementById('mobileMenuToggle');
                
                if (window.innerWidth <= 768 && sidebar && mobileToggle) {
                    if (!sidebar.contains(event.target) && !mobileToggle.contains(event.target)) {
                        sidebar.classList.remove('mobile-open');
                    }
                }
            });
        });

        // Hiển thị modal chọn loại nghiên cứu
        function showResearchTypeModal() {
            const modalHTML = `
                <div class="modal fade" id="researchTypeModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-md">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-plus me-2"></i>Chọn loại nghiên cứu
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="research-type-card" onclick="openResearchForm('project')">
                                            <div class="research-type-icon bg-primary bg-opacity-10 text-primary">
                                                <i class="fas fa-project-diagram"></i>
                                            </div>
                                            <div class="research-type-title">Đề tài NCKH</div>
                                            <div class="research-type-desc">Đăng ký đề tài nghiên cứu mới</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="research-type-card" onclick="openResearchForm('publication')">
                                            <div class="research-type-icon bg-success bg-opacity-10 text-success">
                                                <i class="fas fa-book"></i>
                                            </div>
                                            <div class="research-type-title">Bài báo Khoa học</div>
                                            <div class="research-type-desc">Đăng ký công bố khoa học</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="research-type-card" onclick="openResearchForm('innovation')">
                                            <div class="research-type-icon bg-warning bg-opacity-10 text-warning">
                                                <i class="fas fa-lightbulb"></i>
                                            </div>
                                            <div class="research-type-title">Sáng kiến</div>
                                            <div class="research-type-desc">Đăng ký sáng kiến, giải pháp</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="research-type-card" onclick="openResearchForm('student')">
                                            <div class="research-type-icon bg-info bg-opacity-10 text-info">
                                                <i class="fas fa-user-graduate"></i>
                                            </div>
                                            <div class="research-type-title">Hướng dẫn SV</div>
                                            <div class="research-type-desc">Đăng ký hướng dẫn nghiên cứu</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Thêm modal vào body nếu chưa tồn tại
            if (!document.getElementById('researchTypeModal')) {
                document.body.insertAdjacentHTML('beforeend', modalHTML);
            }
            
            // Hiển thị modal
            const researchTypeModal = new bootstrap.Modal(document.getElementById('researchTypeModal'));
            researchTypeModal.show();
            
            // Xóa modal khi đóng
            document.getElementById('researchTypeModal').addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        }

        function openResearchForm(type) {
            // Đóng modal chọn loại nghiên cứu
            const researchTypeModal = bootstrap.Modal.getInstance(document.getElementById('researchTypeModal'));
            if (researchTypeModal) {
                researchTypeModal.hide();
            }
            
            // Mở modal form tương ứng
            switch(type) {
                case 'project':
                    openProjectForm();
                    break;
                case 'publication':
                    openPublicationForm();
                    break;
                case 'innovation':
                    alert('Mở form đăng ký sáng kiến');
                    break;
                case 'student':
                    alert('Mở form đăng ký hướng dẫn sinh viên');
                    break;
            }
        }

        function openProjectForm() {
            const modalHTML = `
                <div class="modal fade" id="projectFormModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-project-diagram me-2"></i>Đăng ký Đề tài NCKH
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="projectForm">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Mã đề tài <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="project_code" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Tên đề tài <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="project_name" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Cấp đề tài <span class="text-danger">*</span></label>
                                            <select class="form-select" name="project_level" required>
                                                <option value="">Chọn cấp đề tài</option>
                                                <option value="state">Cấp Nhà nước</option>
                                                <option value="ministry">Cấp Bộ</option>
                                                <option value="university">Cấp Trường</option>
                                                <option value="department">Cấp Khoa</option>
                                                <option value="enterprise">Hợp tác doanh nghiệp</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Vai trò <span class="text-danger">*</span></label>
                                            <select class="form-select" name="project_role" required>
                                                <option value="">Chọn vai trò</option>
                                                <option value="leader">Chủ nhiệm đề tài</option>
                                                <option value="secretary">Thư ký</option>
                                                <option value="member">Thành viên</option>
                                                <option value="collaborator">Cộng tác viên</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Kinh phí (VNĐ)</label>
                                            <input type="number" class="form-control" name="project_budget">
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Thời gian bắt đầu <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" name="start_date" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Thời gian kết thúc</label>
                                            <input type="date" class="form-control" name="end_date">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Mô tả đề tài</label>
                                        <textarea class="form-control" name="project_description" rows="3"></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Trạng thái <span class="text-danger">*</span></label>
                                        <select class="form-select" name="project_status" required>
                                            <option value="in_progress">Đang thực hiện</option>
                                            <option value="completed">Đã nghiệm thu</option>
                                            <option value="cancelled">Đã hủy</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Minh chứng đính kèm</label>
                                        <input type="file" class="form-control" name="project_evidence" accept=".pdf,.doc,.docx,.jpg,.png">
                                        <div class="form-text">Hỗ trợ file PDF, DOC, DOCX, JPG, PNG (Tối đa 10MB)</div>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                <button type="button" class="btn btn-primary" onclick="saveProject()">
                                    <i class="fas fa-save me-2"></i>Lưu đề tài
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            showFormModal(modalHTML, 'projectFormModal');
        }

        function openPublicationForm() {
            const modalHTML = `
                <div class="modal fade" id="publicationFormModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    <i class="fas fa-book me-2"></i>Đăng ký Bài báo Khoa học
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="publicationForm">
                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Tên bài báo <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="publication_title" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Loại bài báo <span class="text-danger">*</span></label>
                                            <select class="form-select" name="publication_type" required>
                                                <option value="">Chọn loại bài báo</option>
                                                <option value="journal_international">Tạp chí quốc tế</option>
                                                <option value="journal_domestic">Tạp chí trong nước</option>
                                                <option value="conference_international">Hội thảo quốc tế</option>
                                                <option value="conference_domestic">Hội thảo trong nước</option>
                                                <option value="vlute">Bài báo VLUTE</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Tên tạp chí/Hội thảo <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="journal_name" required>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Năm xuất bản <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" name="publication_year" min="2000" max="2030" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">ISSN/ISBN/DOI</label>
                                            <input type="text" class="form-control" name="publication_code">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Impact Factor (nếu có)</label>
                                            <input type="number" step="0.01" class="form-control" name="impact_factor">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Link bài báo</label>
                                        <input type="url" class="form-control" name="publication_url" placeholder="https://...">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Tác giả đồng nghiệp</label>
                                        <div id="coauthorsList">
                                            <div class="coauthor-item mb-2">
                                                <div class="input-group">
                                                    <input type="text" class="form-control" placeholder="Họ và tên đồng tác giả">
                                                    <input type="text" class="form-control" placeholder="Đơn vị công tác">
                                                    <button type="button" class="btn btn-outline-danger" onclick="removeCoauthor(this)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addCoauthor()">
                                            <i class="fas fa-plus me-1"></i>Thêm đồng tác giả
                                        </button>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Minh chứng đính kèm</label>
                                        <input type="file" class="form-control" name="publication_evidence" accept=".pdf,.doc,.docx,.jpg,.png">
                                        <div class="form-text">File bài báo, giấy chấp nhận đăng, ảnh chụp trang bìa...</div>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                <button type="button" class="btn btn-primary" onclick="savePublication()">
                                    <i class="fas fa-save me-2"></i>Lưu bài báo
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            showFormModal(modalHTML, 'publicationFormModal');
        }

        function showFormModal(modalHTML, modalId) {
            // Xóa modal cũ nếu tồn tại
            const oldModal = document.getElementById(modalId);
            if (oldModal) {
                oldModal.remove();
            }
            
            // Thêm modal mới
            document.body.insertAdjacentHTML('beforeend', modalHTML);
            
            // Hiển thị modal
            const modal = new bootstrap.Modal(document.getElementById(modalId));
            modal.show();
            
            // Xóa modal khi đóng
            document.getElementById(modalId).addEventListener('hidden.bs.modal', function() {
                this.remove();
            });
        }

        // Thêm đồng tác giả
        function addCoauthor() {
            const coauthorsList = document.getElementById('coauthorsList');
            if (coauthorsList) {
                const coauthorItem = document.createElement('div');
                coauthorItem.className = 'coauthor-item mb-2';
                coauthorItem.innerHTML = `
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Họ và tên đồng tác giả">
                        <input type="text" class="form-control" placeholder="Đơn vị công tác">
                        <button type="button" class="btn btn-outline-danger" onclick="removeCoauthor(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                coauthorsList.appendChild(coauthorItem);
            }
        }

        // Xóa đồng tác giả
        function removeCoauthor(button) {
            button.closest('.coauthor-item').remove();
        }

        // Lưu đề tài
        function saveProject() {
            const form = document.getElementById('projectForm');
            if (form && !form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            alert('Đề tài đã được lưu thành công!');
            const modal = bootstrap.Modal.getInstance(document.getElementById('projectFormModal'));
            if (modal) {
                modal.hide();
            }
        }

        // Lưu bài báo
        function savePublication() {
            const form = document.getElementById('publicationForm');
            if (form && !form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            alert('Bài báo đã được lưu thành công!');
            const modal = bootstrap.Modal.getInstance(document.getElementById('publicationFormModal'));
            if (modal) {
                modal.hide();
            }
        }

        // Các hàm export và filter khác
        function exportToExcel() {
            alert('Xuất dữ liệu ra Excel...');
        }

        function exportToPDF() {
            alert('Xuất dữ liệu ra PDF...');
        }

        function filterKPI(year) {
            alert('Lọc KPI theo năm: ' + year);
        }

        function viewDetails(type, id) {
            alert('Xem chi tiết ' + type + ' ID: ' + id);
        }

        function viewEvidence(evidenceId) {
            alert('Xem minh chứng: ' + evidenceId);
        }

        function editItem(type, id) {
            alert('Chỉnh sửa ' + type + ' ID: ' + id);
        }

        function deleteItem(type, id) {
            if (confirm('Bạn có chắc chắn muốn xóa mục này?')) {
                alert('Đã xóa ' + type + ' ID: ' + id);
            }
        }
    </script>
</body>
</html>