<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/kpi_functions.php';

checkPermission(['giangvien']);

$user_id = $_SESSION['user_id'];
$current_cycle = getCurrentEvaluationCycle();

// Handle Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = processKpiSubmission($user_id, $current_cycle['id'], $_POST);
    if ($result['success']) {
        $success_message = "Đã nộp minh chứng thành công!";
    } else {
        $error_message = $result['message'];
    }
}

// Fetch Assigned Tasks (All statuses)
$sql = "SELECT d.*, i.indicator_code, i.indicator_name, i.measurement_unit, i.description, u.full_name as assigner_name 
        FROM lecturer_kpi_data d
        JOIN kpi_indicators i ON d.kpi_indicator_id = i.id
        LEFT JOIN users u ON d.assigned_by = u.id
        WHERE d.user_id = ? AND d.evaluation_cycle_id = ?
        ORDER BY d.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id, $current_cycle['id']]);
$assigned_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Công việc được giao - Hệ thống KPI</title>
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
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>

    <div class="dashboard-container">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 text-primary fw-bold">
                                <i class="fas fa-tasks me-2"></i>Công việc được phân công
                                <span class="badge bg-primary ms-2 rounded-pill"><?php echo count($assigned_tasks); ?></span>
                            </h5>
                        </div>
                        <div class="card-body bg-light">
                            
                            <?php if (isset($success_message)): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($error_message)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($assigned_tasks)): ?>
                                <div class="text-center py-5">
                                    <div class="mb-3">
                                        <i class="fas fa-clipboard-check fa-4x text-muted opacity-50"></i>
                                    </div>
                                    <h5 class="text-muted">Không có công việc nào được phân công</h5>
                                    <p class="text-muted small">Các nhiệm vụ mới sẽ xuất hiện tại đây khi được Trưởng khoa giao.</p>
                                </div>
                            <?php else: ?>
                                <?php
                                    // Group tasks
                                    $tasks_todo = [];
                                    $tasks_pending = [];
                                    $tasks_completed = [];

                                    foreach ($assigned_tasks as $task) {
                                        if ($task['status'] === 'approved') {
                                            $tasks_completed[] = $task;
                                        } elseif ($task['status'] === 'pending') {
                                            $tasks_pending[] = $task;
                                        } else {
                                            $tasks_todo[] = $task; // assigned, rejected, draft
                                        }
                                    }
                                ?>

                                <!-- Tabs -->
                                <ul class="nav nav-tabs mb-4" id="taskTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active fw-bold" id="todo-tab" data-bs-toggle="tab" data-bs-target="#todo" type="button" role="tab">
                                            <i class="fas fa-edit me-2"></i>Cần thực hiện 
                                            <span class="badge bg-danger ms-2 rounded-pill"><?php echo count($tasks_todo); ?></span>
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-bold" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">
                                            <i class="fas fa-clock me-2"></i>Đang chờ duyệt
                                            <span class="badge bg-warning text-dark ms-2 rounded-pill"><?php echo count($tasks_pending); ?></span>
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-bold" id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed" type="button" role="tab">
                                            <i class="fas fa-check-circle me-2"></i>Đã hoàn thành
                                            <span class="badge bg-success ms-2 rounded-pill"><?php echo count($tasks_completed); ?></span>
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content" id="taskTabsContent">
                                    <!-- TAB: Cần thực hiện -->
                                    <div class="tab-pane fade show active" id="todo" role="tabpanel">
                                        <?php if (empty($tasks_todo)): ?>
                                            <div class="text-center py-5 text-muted">Không có công việc nào cần thực hiện.</div>
                                        <?php else: ?>
                                            <div class="row g-4">
                                                <?php foreach ($tasks_todo as $task): 
                                                    // Reuse display logic
                                                    $status_class = 'bg-secondary';
                                                    $status_text = 'Chưa nộp';
                                                    if ($task['status'] === 'rejected') { $status_class = 'bg-danger'; $status_text = 'Bị từ chối'; }
                                                    elseif ($task['status'] === 'draft') { $status_class = 'bg-info text-dark'; $status_text = 'Lưu nháp'; }
                                                ?>
                                                    <!-- INLINE CARD -->
                                                    <div class="col-12">
                                                        <div class="card border-0 shadow-sm task-card border-start border-4 <?php echo ($task['status'] === 'rejected') ? 'border-danger' : 'border-primary'; ?>">
                                                            <div class="card-body p-4">
                                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                                    <div>
                                                                        <span class="badge bg-light text-dark border me-2"><?php echo htmlspecialchars($task['indicator_code']); ?></span>
                                                                        <h5 class="d-inline fw-bold"><?php echo htmlspecialchars($task['indicator_name']); ?></h5>
                                                                    </div>
                                                                    <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                                </div>
                                                                
                                                                <div class="row">
                                                                    <div class="col-md-7 border-end">
                                                                        <div class="small text-muted mb-3">
                                                                            <i class="fas fa-user-tag me-1"></i>Giao bởi: <strong><?php echo htmlspecialchars($task['assigner_name']); ?></strong>
                                                                            <span class="mx-2">|</span>
                                                                            <i class="far fa-clock me-1"></i>Hạn chót: <span class="text-danger fw-bold"><?php echo date('d/m/Y', strtotime($task['deadline'])); ?></span>
                                                                        </div>
                                                                        <div class="bg-light p-3 rounded mb-3">
                                                                            <label class="small text-muted fw-bold">YÊU CẦU:</label>
                                                                            <div><?php echo nl2br(htmlspecialchars($task['notes'] ?? 'Không có ghi chú')); ?></div>
                                                                        </div>
                                                                        <?php if ($task['status'] === 'rejected' && !empty($task['rejection_reason'])): ?>
                                                                            <div class="alert alert-danger bg-danger bg-opacity-10 border-danger small">
                                                                                <strong><i class="fas fa-times-circle me-1"></i>Lý do từ chối:</strong>
                                                                                <?php echo nl2br(htmlspecialchars($task['rejection_reason'])); ?>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="col-md-5 ps-md-4">
                                                                        <form method="POST" enctype="multipart/form-data">
                                                                            <input type="hidden" name="action" value="submit">
                                                                            <input type="hidden" name="indicator_id" value="<?php echo $task['kpi_indicator_id']; ?>">
                                                                            <!-- Note: original form used array input names like actual_value[id]. Keeping that or simplifying? 
                                                                                 The PHP handler at top uses processKpiSubmission which likely expects array inputs if passing $_POST.
                                                                                 Let's check code at line 13: processKpiSubmission($user_id, $current_cycle['id'], $_POST);
                                                                                 I should keep the array format `actual_value[id]` to be safe.
                                                                            -->
                                                                            <div class="mb-2">
                                                                                <label class="form-label small fw-bold">Kết quả (<?php echo htmlspecialchars($task['measurement_unit']); ?>)</label>
                                                                                <input type="number" step="0.01" class="form-control" name="actual_value[<?php echo $task['kpi_indicator_id']; ?>]" 
                                                                                       value="<?php echo htmlspecialchars($task['actual_value'] ?? ''); ?>" required placeholder="Nhập số liệu...">
                                                                            </div>
                                                                            <div class="mb-2">
                                                                                <label class="form-label small fw-bold">Minh chứng</label>
                                                                                <input type="file" class="form-control" name="evidence_file[<?php echo $task['kpi_indicator_id']; ?>]" 
                                                                                    <?php echo empty($task['evidence_file_url']) ? 'required' : ''; ?>>
                                                                                <?php if (!empty($task['evidence_file_url'])): ?>
                                                                                    <div class="mt-1">
                                                                                         <a href="<?php echo htmlspecialchars($task['evidence_file_url']); ?>" target="_blank" class="small text-decoration-none">
                                                                                            <i class="fas fa-paperclip"></i> Xem file cũ
                                                                                         </a>
                                                                                    </div>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-bold">Mô tả</label>
                                                                                <textarea class="form-control" rows="2" name="evidence_description[<?php echo $task['kpi_indicator_id']; ?>]"
                                                                                          placeholder="Mô tả chi tiết..."><?php echo htmlspecialchars($task['evidence_description'] ?? ''); ?></textarea>
                                                                            </div>
                                                                            <div class="d-grid">
                                                                                <button type="submit" class="btn btn-primary btn-sm">
                                                                                    <i class="fas fa-paper-plane me-2"></i><?php echo ($task['status'] === 'rejected') ? 'Nộp lại' : 'Nộp báo cáo'; ?>
                                                                                </button>
                                                                            </div>
                                                                        </form>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- TAB: Đang chờ duyệt -->
                                    <div class="tab-pane fade" id="pending" role="tabpanel">
                                        <?php if (empty($tasks_pending)): ?>
                                            <div class="text-center py-5 text-muted">Không có công việc nào đang chờ duyệt.</div>
                                        <?php else: ?>
                                            <div class="row g-4">
                                                <?php foreach ($tasks_pending as $task): ?>
                                                    <div class="col-md-6">
                                                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                                                            <div class="card-body">
                                                                <div class="d-flex justify-content-between mb-2">
                                                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                                                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($task['submitted_at'])); ?></small>
                                                                </div>
                                                                <h6 class="fw-bold text-truncate" title="<?php echo htmlspecialchars($task['indicator_name']); ?>">
                                                                    <?php echo htmlspecialchars($task['indicator_name']); ?>
                                                                </h6>
                                                                <div class="small text-muted mb-2">Kết quả: <strong><?php echo htmlspecialchars($task['actual_value']); ?></strong> <?php echo htmlspecialchars($task['measurement_unit']); ?></div>
                                                                
                                                                <div class="d-flex gap-2 mt-3">
                                                                    <?php if (!empty($task['evidence_file_url'])): ?>
                                                                        <a href="<?php echo htmlspecialchars($task['evidence_file_url']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary flex-fill">
                                                                            <i class="fas fa-file-alt me-1"></i>Minh chứng
                                                                        </a>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- TAB: Đã hoàn thành -->
                                    <div class="tab-pane fade" id="completed" role="tabpanel">
                                        <?php if (empty($tasks_completed)): ?>
                                            <div class="text-center py-5 text-muted">Chưa có công việc nào hoàn thành.</div>
                                        <?php else: ?>
                                            <div class="table-responsive bg-white rounded shadow-sm">
                                                <table class="table table-hover align-middle mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>KPI</th>
                                                            <th>Kết quả</th>
                                                            <th>Điểm (Auto)</th>
                                                            <th>Điểm (Chốt)</th>
                                                            <th>Ngày duyệt</th>
                                                            <th>Người duyệt</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($tasks_completed as $task): ?>
                                                            <tr>
                                                                <td>
                                                                    <div class="fw-bold text-truncate" style="max-width: 300px;" title="<?php echo htmlspecialchars($task['indicator_name']); ?>">
                                                                        <?php echo htmlspecialchars($task['indicator_name']); ?>
                                                                    </div>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($task['indicator_code']); ?></small>
                                                                </td>
                                                                <td><?php echo htmlspecialchars($task['actual_value']); ?> <?php echo htmlspecialchars($task['measurement_unit']); ?></td>
                                                                <td><?php echo htmlspecialchars($task['auto_calculated_score']); ?></td>
                                                                <td class="fw-bold text-primary"><?php echo htmlspecialchars($task['final_score']); ?></td>
                                                                <td><?php echo date('d/m/Y', strtotime($task['approved_at'])); ?></td>
                                                                <td><span class="badge bg-light text-dark border"><i class="fas fa-check me-1"></i>Trưởng khoa</span></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
    <script>
        // JavaScript cho toggle sidebar (tương tự index.php)
        if(document.getElementById('sidebarToggle')) {
            document.getElementById('sidebarToggle').addEventListener('click', function() {
                document.body.classList.toggle('collapsed');
            });
        }
    </script>
</body>
</html>
