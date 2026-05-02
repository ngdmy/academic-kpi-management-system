<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);

include 'includes/header.php';
include 'includes/sidebar.php';

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cycleId = isset($_GET['cycle_id']) ? (int)$_GET['cycle_id'] : 0;
$semesterId = isset($_GET['semester_id']) ? (int)$_GET['semester_id'] : 0;

if (!$userId || !$cycleId || !$semesterId) {
    echo "<div class='main-content'><div class='alert alert-danger'>Thiếu thông tin tham số. Vui lòng quay lại và thử lại.</div></div>";
    exit;
}

// 1. Get User Info
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch();

if (!$user) {
    echo "<div class='main-content'><div class='alert alert-danger'>Không tìm thấy giảng viên.</div></div>";
    exit;
}

// 2. Get Teaching Load (Semester)
$stmtTeaching = $pdo->prepare("
    SELECT 
        s.subject_code, s.subject_name, s.credits,
        cc.enrollment, cc.class_code,
        (s.theory_hours + s.practice_hours) as total_hours
    FROM class_code cc
    JOIN subjects s ON cc.subject_id = s.id
    WHERE cc.giangvien_id = ? AND cc.semester_id = ?
");
$stmtTeaching->execute([$userId, $semesterId]);
$subjects = $stmtTeaching->fetchAll();

$totalStudents = 0;
$totalHours = 0;
foreach ($subjects as $sub) {
    $totalStudents += $sub['enrollment'];
    $totalHours += $sub['total_hours'];
}

// 3. Get KPI Info (Cycle) - Summary
$stmtKPI = $pdo->prepare("
    SELECT * FROM kpi_summaries 
    WHERE user_id = ? AND evaluation_cycle_id = ?
");
$stmtKPI->execute([$userId, $cycleId]);
$kpiSummary = $stmtKPI->fetch();

// 4. Get ALL Approved Tasks with proper joins
$stmtTasks = $pdo->prepare("
    SELECT lkd.*, ki.indicator_code, ki.indicator_name, ki.measurement_unit, ki.target_value as default_target,
           kg.group_name,
           u.full_name as assigner_name
    FROM lecturer_kpi_data lkd
    JOIN kpi_indicators ki ON lkd.kpi_indicator_id = ki.id
    LEFT JOIN kpi_groups kg ON ki.kpi_group_id = kg.id
    LEFT JOIN users u ON lkd.assigned_by = u.id
    WHERE lkd.user_id = ? AND lkd.evaluation_cycle_id = ? AND lkd.status = 'approved'
    ORDER BY lkd.updated_at DESC
");
$stmtTasks->execute([$userId, $cycleId]);
$allApprovedTasks = $stmtTasks->fetchAll();

// Categorize Tasks
$completedResearch = [];
$completedAssigned = [];
$otherCompleted = [];

foreach ($allApprovedTasks as $task) {
    $isResearch = (stripos($task['group_name'], 'Nghiên cứu') !== false) || (stripos($task['group_name'], 'NCKH') !== false);
    $isAssigned = !empty($task['assigned_by']);

    if ($isResearch) {
        $completedResearch[] = $task;
    }
    
    // Note: A task can be both Research and Assigned.
    if ($isAssigned) {
        $completedAssigned[] = $task;
    }

    if (!$isResearch && !$isAssigned) {
        $otherCompleted[] = $task;
    }
}

// 5. Get Assigned Tasks (Including Pending/InProgress for visibility)
$stmtAssigned = $pdo->prepare("
    SELECT lkd.*, ki.indicator_code, ki.indicator_name, ki.measurement_unit, 
           u.full_name as assigner_name
    FROM lecturer_kpi_data lkd
    JOIN kpi_indicators ki ON lkd.kpi_indicator_id = ki.id
    LEFT JOIN users u ON lkd.assigned_by = u.id
    WHERE lkd.user_id = ? AND lkd.evaluation_cycle_id = ? AND lkd.assigned_by IS NOT NULL
    ORDER BY lkd.created_at DESC
");
$stmtAssigned->execute([$userId, $cycleId]);
$allAssignedTasks = $stmtAssigned->fetchAll();

?>
<!-- UI -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="../css/truongkhoa.css">

<div class="main-content">
    <div class="container-fluid">
        <!-- Breadcrumb / Back -->
        <div class="mb-4">
            <a href="faculty_report.php" class="btn btn-secondary mb-3">
                <i class="fas fa-arrow-left me-2"></i>Quay lại danh sách
            </a>
            <h2 class="page-title"><i class="fas fa-user-tie me-2"></i>Chi tiết Giảng viên: <?= htmlspecialchars($user['full_name']) ?></h2>
            <div class="text-muted"><?= htmlspecialchars($user['email']) ?></div>
        </div>

        <div class="row">
            <!-- Left Column: KPI Stats & Info -->
            <div class="col-md-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Thông tin chung</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Trạng thái:</span>
                                <span class="badge bg-<?= $user['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $user['is_active'] ? 'Đang hoạt động' : 'Không hoạt động' ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Tổng sinh viên:</span>
                                <strong><?= $totalStudents ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Tổng giờ giảng:</span>
                                <strong><?= $totalHours ?></strong>
                            </li>
                        </ul>
                    </div>
                </div>


            </div>

            <!-- Right Column: Details -->
            <div class="col-md-8">
                
                <!-- Teaching Load -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 text-primary"><i class="fas fa-book-reader me-2"></i>Khối lượng giảng dạy</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã HP</th>
                                    <th>Tên học phần</th>
                                    <th>Lớp QC</th>
                                    <th class="text-center">Số TC</th>
                                    <th class="text-center">Số SV</th>
                                    <th class="text-center">Số giờ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($subjects) > 0): ?>
                                    <?php foreach($subjects as $sub): ?>
                                    <tr>
                                        <td><?= $sub['subject_code'] ?></td>
                                        <td><?= $sub['subject_name'] ?></td>
                                        <td><?= $sub['class_code'] ?></td>
                                        <td class="text-center"><?= $sub['credits'] ?></td>
                                        <td class="text-center"><?= $sub['enrollment'] ?></td>
                                        <td class="text-center"><?= $sub['total_hours'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center text-muted">Không có dữ liệu giảng dạy cho học kỳ này.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Assigned Tasks -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 text-warning"><i class="fas fa-tasks me-2"></i>Công việc được giao</h5>
                    </div>
                    <div class="card-body">
                         <?php if (count($allAssignedTasks) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Công việc</th>
                                            <th>Người giao</th>
                                            <th class="text-center">Trạng thái</th>
                                            <th class="text-center">Kết quả</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($allAssignedTasks as $task): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($task['indicator_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($task['indicator_code']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($task['assigner_name']) ?></td>
                                            <td class="text-center">
                                                <?php 
                                                    $statusClass = 'secondary';
                                                    $statusText = 'Chưa nộp';
                                                    if ($task['status'] === 'approved') { $statusClass = 'success'; $statusText = 'Đã duyệt'; }
                                                    elseif ($task['status'] === 'pending') { $statusClass = 'warning'; $statusText = 'Chờ duyệt'; }
                                                    elseif ($task['status'] === 'rejected') { $statusClass = 'danger'; $statusText = 'Bị từ chối'; }
                                                ?>
                                                <span class="badge bg-<?= $statusClass ?>"><?= $statusText ?></span>
                                            </td>
                                            <td class="text-center fw-bold">
                                                <?= $task['actual_value'] ? $task['actual_value'] . ' ' . $task['measurement_unit'] : '-' ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-2">
                                Không có công việc được giao nào.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Research Tasks -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 text-info"><i class="fas fa-flask me-2"></i>Nghiên cứu khoa học đã hoàn thành</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($completedResearch) > 0): ?>
                             <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Đề tài / Công trình</th>
                                            <th class="text-center">ĐVT</th>
                                            <th class="text-center">Kết quả</th>
                                            <th>Minh chứng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($completedResearch as $task): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($task['indicator_name']) ?></td>
                                            <td class="text-center"><?= $task['measurement_unit'] ?></td>
                                            <td class="text-center fw-bold"><?= $task['actual_value'] ?></td>
                                            <td>
                                                <?php if($task['evidence_file_url']): ?>
                                                    <a href="<?= htmlspecialchars($task['evidence_file_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-link"></i> Xem
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Không có</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                             <div class="text-center text-muted py-2">
                                Chưa có công trình NCKH hoàn thành nào.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Other Completed Tasks -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 text-success"><i class="fas fa-check-circle me-2"></i>Các KPI hoàn thành khác</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($otherCompleted) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tiêu chí</th>
                                            <th class="text-center">Nhóm</th>
                                            <th class="text-center">Kết quả</th>
                                            <th>Minh chứng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($otherCompleted as $task): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($task['indicator_name']) ?></td>
                                            <td class="text-center badge bg-light text-dark border mt-2"><?= htmlspecialchars($task['group_name']) ?></td>
                                            <td class="text-center fw-bold"><?= $task['actual_value'] ?> <?= $task['measurement_unit'] ?></td>
                                            <td>
                                                <?php if($task['evidence_file_url']): ?>
                                                    <a href="<?= htmlspecialchars($task['evidence_file_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-link"></i> Xem
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Không có</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3 text-muted">
                                <p>Không có KPI khác.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
