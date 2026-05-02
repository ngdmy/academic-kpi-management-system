<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = "Báo cáo tháng";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - KPI System</title>
    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/giangvien.css" rel="stylesheet">
    <style>
        .dashboard-container {
            margin-left: 280px;
            margin-top: 70px;
            padding: 25px;
            transition: all 0.3s ease;
            min-height: calc(100vh - 70px);
            background: #f8f9fa;
        }
        @media (max-width: 992px) {
            .dashboard-container {
                margin-left: 0;
            }
        }
        .report-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .report-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            padding: 30px;
            margin-bottom: 30px;
        }
        .form-label {
            font-weight: 500;
            color: #2c3e50;
        }
        .file-upload-preview {
            display: flex;
            align-items: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            margin-top: 10px;
        }
        .file-icon {
            font-size: 24px;
            margin-right: 15px;
            color: #0d6efd;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .reports-table {
            font-size: 0.9rem;
        }
        .reports-table td {
            vertical-align: middle;
        }
    </style>
</head>
<body>
    
    <!-- Header -->
    <?php include '../includes/header.php'; ?>
    
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="dashboard-container">
        <div class="container-fluid">
            <!-- Breadcrumb -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="mb-0 text-primary">
                        <i class="fas fa-chart-bar me-2"></i>Báo cáo tháng
                    </h4>
                </div>
            </div>

            <div class="report-container">
                <!-- Form Section -->
                <div class="report-card">
                    <h5 class="mb-4"><i class="fas fa-edit me-2"></i>Tạo báo cáo mới</h5>
                    <form id="reportForm" enctype="multipart/form-data">
                        <input type="hidden" id="reportId" name="report_id">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="reportMonth" class="form-label">Chọn tháng báo cáo <span class="text-danger">*</span></label>
                                <input type="month" class="form-control" id="reportMonth" name="month" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kpiIndicator" class="form-label">Hoạt động KPI <span class="text-danger">*</span></label>
                                <select class="form-select" id="kpiIndicator" name="kpi_indicator_id" required>
                                    <option value="">-- Chọn hoạt động KPI --</option>
                                </select>
                                <small class="text-muted">Chọn KPI tương ứng với báo cáo này</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="reportContent" class="form-label">Nội dung công việc đã thực hiện <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="reportContent" name="content" rows="6" placeholder="Nhập chi tiết các công việc đã thực hiện trong tháng..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="proofFile" class="form-label">
                                File minh chứng (Word, Excel, PDF)
                                <span id="fileRequired" class="text-danger d-none">*</span>
                            </label>
                            <input type="file" class="form-control" id="proofFile" name="proof_file" accept=".doc,.docx,.xls,.xlsx,.pdf,.zip,.rar">
                            <div id="currentFile" class="file-upload-preview d-none">
                                <i class="fas fa-file-alt file-icon"></i>
                                <div>
                                    <div class="fw-bold filename">filename.pdf</div>
                                    <small><a href="#" target="_blank" class="text-decoration-none file-link">Tải xuống/Xem</a></small>
                                </div>
                            </div>
                            <small class="text-muted" id="fileHint">Nếu không có file minh chứng, có thể bỏ qua.</small>
                        </div>

                        <div class="mb-4">
                            <label for="articleLink" class="form-label">
                                Link bài báo khoa học
                                <span id="linkRequired" class="text-danger d-none">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-link"></i></span>
                                <input type="url" class="form-control" id="articleLink" name="article_link" placeholder="https://...">
                            </div>
                            <small class="text-muted" id="linkHint">Nếu có bài báo khoa học liên quan.</small>
                        </div>

                        <div class="text-end">
                            <button type="button" class="btn btn-secondary me-2" onclick="resetForm()">
                                <i class="fas fa-redo me-2"></i>Làm mới
                            </button>
                            <button type="button" class="btn btn-outline-primary me-2" id="btnSaveDraft">
                                <i class="fas fa-save me-2"></i>Lưu nháp
                            </button>
                            <button type="button" class="btn btn-primary" id="btnSubmit">
                                <i class="fas fa-paper-plane me-2"></i>Gửi báo cáo
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Reports List Section -->
                <div class="report-card">
                    <h5 class="mb-4"><i class="fas fa-list me-2"></i>Danh sách báo cáo đã tạo</h5>
                    <div class="table-responsive">
                        <table class="table table-hover reports-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Tháng</th>
                                    <th>Hoạt động KPI</th>
                                    <th>Nội dung</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày tạo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="reportsTableBody">
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                        <i class="fas fa-spinner fa-spin me-2"></i>Đang tải...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Report Modal -->
    <div class="modal fade" id="viewReportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-file-alt me-2"></i>Chi tiết báo cáo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewReportContent">
                    <div class="text-center py-5">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
        <script>
        // JavaScript cho toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.body.classList.toggle('collapsed');
        });

        // JavaScript cho mobile menu
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('mobile-open');
        });

        // Đóng sidebar khi click ra ngoài trên mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const mobileToggle = document.getElementById('mobileMenuToggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                !mobileToggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        });
    </script>
    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
        let kpiList = [];
        let currentEditingId = null;
        
        $(document).ready(function() {
            // Set default month to current month
            const now = new Date();
            const month = now.getMonth() + 1;
            const year = now.getFullYear();
            const currentMonth = `${year}-${month.toString().padStart(2, '0')}`;
            $('#reportMonth').val(currentMonth);

            // Load KPI list
            loadKpiList();
            
            // Load reports list
            loadReportsList();

            // Handle KPI selection change
            $('#kpiIndicator').change(function() {
                updateRequirements();
            });

            // Handle save draft
            $('#btnSaveDraft').click(function() {
                submitReport('save_draft');
            });

            // Handle submit
            $('#btnSubmit').click(function() {
                submitReport('submit');
            });
        });

        function loadKpiList() {
            $.ajax({
                url: '../ajax/giangvien/get_kpi_list.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const res = JSON.parse(response);
                        if (res.success) {
                            kpiList = res.data;
                            let options = '<option value="">-- Chọn hoạt động KPI --</option>';
                            let currentGroup = '';
                            
                            res.data.forEach(function(kpi) {
                                if (kpi.group_name !== currentGroup) {
                                    if (currentGroup !== '') {
                                        options += '</optgroup>';
                                    }
                                    options += `<optgroup label="${kpi.group_name}">`;
                                    currentGroup = kpi.group_name;
                                }
                                options += `<option value="${kpi.id}" data-group="${kpi.group_name}">${kpi.indicator_code} - ${kpi.indicator_name}</option>`;
                            });
                            
                            if (currentGroup !== '') {
                                options += '</optgroup>';
                            }
                            
                            $('#kpiIndicator').html(options);
                        }
                    } catch (e) {
                        console.error('Error parsing KPI list', response);
                    }
                }
            });
        }

        function updateRequirements() {
            const selectedKpiId = $('#kpiIndicator').val();
            
            // Default requirements
            $('#fileRequired, #linkRequired').addClass('d-none');
            $('#proofFile, #articleLink').prop('required', false);
            $('#fileHint').text('Nếu không có file minh chứng, có thể bỏ qua.');
            $('#linkHint').text('Nếu có bài báo khoa học liên quan.');

            if (selectedKpiId) {
                const selectedKpi = kpiList.find(k => k.id == selectedKpiId);
                if (selectedKpi && (selectedKpi.group_name.toLowerCase().includes('nghiên cứu') || selectedKpi.group_name.toLowerCase().includes('nckh'))) {
                    $('#fileRequired, #linkRequired').removeClass('d-none');
                    $('#proofFile, #articleLink').prop('required', true);
                    $('#fileHint').text('Bắt buộc đối với hoạt động nghiên cứu khoa học.');
                    $('#linkHint').text('Bắt buộc đối với hoạt động nghiên cứu khoa học.');
                }
            }
        }

        function submitReport(action) {
            if (!$('#reportForm')[0].checkValidity()) {
                $('#reportForm')[0].reportValidity();
                return;
            }

            const formData = new FormData($('#reportForm')[0]);
            formData.append('action', action);

            const btn = (action === 'submit') ? $('#btnSubmit') : $('#btnSaveDraft');
            const originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Đang xử lý...');

            $.ajax({
                url: '../ajax/giangvien/save_report.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    try {
                        const res = JSON.parse(response);
                        if (res.success) {
                            alert(res.message);
                            resetForm(true);
                            loadReportsList();
                        } else {
                            alert('Lỗi: ' + res.message);
                        }
                    } catch (e) {
                        alert('Đã xảy ra lỗi không xác định');
                        console.error(response);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Lỗi kết nối: ' + error);
                },
                complete: function() {
                    btn.prop('disabled', false).html(originalText);
                }
            });
        }

        function loadReportsList() {
            $.ajax({
                url: '../ajax/giangvien/get_my_reports.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const res = JSON.parse(response);
                        if (res.success) {
                            displayReports(res.data);
                        }
                    } catch (e) {
                        console.error('Error parsing reports list', response);
                    }
                }
            });
        }

        function displayReports(reports) {
            const tbody = $('#reportsTableBody');
            tbody.empty();

            if (reports.length === 0) {
                tbody.html('<tr><td colspan="6" class="text-center text-muted">Chưa có báo cáo nào</td></tr>');
                return;
            }

            reports.forEach(function(report) {
                const statusBadges = {
                    'draft': '<span class="badge bg-secondary status-badge">Nháp</span>',
                    'pending': '<span class="badge bg-warning text-dark status-badge">Chờ duyệt</span>',
                    'approved': '<span class="badge bg-success status-badge">Đã duyệt</span>',
                    'rejected': '<span class="badge bg-danger status-badge">Từ chối</span>'
                };

                const kpiInfo = report.indicator_name 
                    ? `<small class="text-muted">${report.indicator_code}</small><br>${report.indicator_name}`
                    : '<span class="text-muted">--</span>';

                const contentPreview = report.content.length > 50 
                    ? report.content.substring(0, 50) + '...' 
                    : report.content;

                const canEdit = report.status !== 'approved';
                const editBtn = canEdit 
                    ? `<button class="btn btn-sm btn-outline-primary me-1" onclick="editReport(${report.id})"><i class="fas fa-edit"></i></button>`
                    : '';

                const viewBtn = `<button class="btn btn-sm btn-outline-info" onclick="viewReport(${report.id})"><i class="fas fa-eye"></i></button>`;

                const row = `
                    <tr>
                        <td>${report.report_month}</td>
                        <td>${kpiInfo}</td>
                        <td>${contentPreview}</td>
                        <td>${statusBadges[report.status]}</td>
                        <td>${new Date(report.created_at).toLocaleDateString('vi-VN')}</td>
                        <td>${editBtn}${viewBtn}</td>
                    </tr>
                `;
                tbody.append(row);
            });
        }

        function editReport(reportId) {
            $.ajax({
                url: '../ajax/giangvien/get_my_reports.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const res = JSON.parse(response);
                        if (res.success) {
                            const report = res.data.find(r => r.id == reportId);
                            if (report) {
                                $('#reportId').val(report.id);
                                $('#reportMonth').val(report.report_month);
                                $('#kpiIndicator').val(report.kpi_indicator_id || '');
                                $('#reportContent').val(report.content);
                                $('#articleLink').val(report.article_link || '');
                                
                                if (report.proof_file) {
                                    $('#currentFile').removeClass('d-none');
                                    $('#currentFile .filename').text(report.proof_file);
                                    $('#currentFile .file-link').attr('href', report.proof_file_url);
                                }
                                
                                updateRequirements();
                                $('html, body').animate({ scrollTop: 0 }, 'smooth');
                            }
                        }
                    } catch (e) {
                        console.error('Error loading report', response);
                    }
                }
            });
        }

        function viewReport(reportId) {
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('viewReportModal'));
            modal.show();
            
            // Load report data
            $.ajax({
                url: '../ajax/giangvien/get_my_reports.php',
                type: 'GET',
                success: function(response) {
                    try {
                        const res = JSON.parse(response);
                        if (res.success) {
                            const report = res.data.find(r => r.id == reportId);
                            if (report) {
                                displayReportDetails(report);
                            } else {
                                $('#viewReportContent').html('<div class="alert alert-danger">Không tìm thấy báo cáo</div>');
                            }
                        }
                    } catch (e) {
                        $('#viewReportContent').html('<div class="alert alert-danger">Lỗi tải dữ liệu</div>');
                        console.error('Error loading report', response);
                    }
                }
            });
        }
        
        function displayReportDetails(report) {
            const statusBadges = {
                'draft': '<span class="badge bg-secondary">Nháp</span>',
                'pending': '<span class="badge bg-warning text-dark">Chờ duyệt</span>',
                'approved': '<span class="badge bg-success">Đã duyệt</span>',
                'rejected': '<span class="badge bg-danger">Từ chối</span>'
            };
            
            let html = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Tháng báo cáo:</strong><br>
                        <span class="text-primary">${report.report_month}</span>
                    </div>
                    <div class="col-md-6">
                        <strong>Trạng thái:</strong><br>
                        ${statusBadges[report.status]}
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Hoạt động KPI:</strong><br>
                    <span class="text-muted">${report.indicator_code || '--'}</span><br>
                    ${report.indicator_name || '--'}
                </div>
                
                <div class="mb-3">
                    <strong>Nội dung công việc:</strong>
                    <div class="border rounded p-3 bg-light mt-2">
                        ${report.content.replace(/\n/g, '<br>')}
                    </div>
                </div>
            `;
            
            if (report.proof_file) {
                html += `
                    <div class="mb-3">
                        <strong>File minh chứng:</strong><br>
                        <a href="${report.proof_file_url}" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fas fa-download me-2"></i>${report.proof_file}
                        </a>
                    </div>
                `;
            }
            
            if (report.article_link) {
                html += `
                    <div class="mb-3">
                        <strong>Link bài báo:</strong><br>
                        <a href="${report.article_link}" target="_blank" class="text-decoration-none">
                            <i class="fas fa-external-link-alt me-2"></i>${report.article_link}
                        </a>
                    </div>
                `;
            }
            
            if (report.rejection_reason) {
                html += `
                    <div class="alert alert-danger">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Lý do từ chối:</strong><br>
                        ${report.rejection_reason}
                    </div>
                `;
            }
            
            html += `
                <div class="row text-muted small">
                    <div class="col-md-6">
                        <strong>Ngày tạo:</strong> ${new Date(report.created_at).toLocaleString('vi-VN')}
                    </div>
                    <div class="col-md-6">
                        <strong>Cập nhật:</strong> ${new Date(report.updated_at).toLocaleString('vi-VN')}
                    </div>
                </div>
            `;
            
            $('#viewReportContent').html(html);
        }

        function resetForm(skipConfirm = false) {
            if(!skipConfirm && !confirm('Bạn có chắc muốn làm mới form không? Dữ liệu chưa lưu sẽ bị mất.')) {
                return;
            }
            
            $('#reportForm')[0].reset();
            $('#reportId').val('');
            $('#currentFile').addClass('d-none');
            
            // Reset month to current
            const now = new Date();
            const month = now.getMonth() + 1;
            const year = now.getFullYear();
            const currentMonth = `${year}-${month.toString().padStart(2, '0')}`;
            $('#reportMonth').val(currentMonth);
            
            updateRequirements();
        }
    </script>

</body>
</html>
