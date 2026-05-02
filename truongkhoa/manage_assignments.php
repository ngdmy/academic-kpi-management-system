<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);

$dept_id = $_SESSION['department_id'];
$cycle_id = $_GET['cycle_id'] ?? null;

// Fetch cycles for filter
$stmt = $pdo->query("SELECT id, cycle_name, status FROM evaluation_cycles ORDER BY start_date DESC");
$cycles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If no cycle selected, pick active one or first one
if (!$cycle_id) {
    foreach ($cycles as $c) {
        if ($c['status'] == 'active') {
            $cycle_id = $c['id'];
            break;
        }
    }
    if (!$cycle_id && !empty($cycles)) {
        $cycle_id = $cycles[0]['id'];
    }
}

// Fetch Assignments
$assignments = [];
if ($cycle_id) {
    $sql = "SELECT d.id, d.status, d.deadline, d.created_at, d.updated_at,
                   u.full_name as lecturer_name, u.username as lecturer_code,
                   i.indicator_code, i.indicator_name,
                   d.actual_value, d.auto_calculated_score, d.final_score
            FROM lecturer_kpi_data d
            JOIN users u ON d.user_id = u.id
            JOIN kpi_indicators i ON d.kpi_indicator_id = i.id
            WHERE d.evaluation_cycle_id = ? AND u.department_id = ?
            ORDER BY d.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cycle_id, $dept_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý phân công - Trưởng khoa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/truongkhoa.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold text-primary">
                                    <i class="fas fa-list-check me-2"></i>Danh sách phân công
                                </h5>
                                <a href="assign_task.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Phân công mới
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Filter -->
                            <form method="GET" class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Kỳ đánh giá:</label>
                                    <select class="form-select" name="cycle_id" onchange="this.form.submit()">
                                        <?php foreach ($cycles as $c): ?>
                                            <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $cycle_id) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($c['cycle_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </form>

                            <?php if (empty($assignments)): ?>
                                <div class="alert alert-info text-center">
                                    Chưa có phân công nào trong kỳ này.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table id="assignmentTable" class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Giảng viên</th>
                                                <th>Mã KPI</th>
                                                <th>Tên KPI</th>
                                                <th>Hạn chót</th>
                                                <th>Trạng thái</th>
                                                <th>Ngày tạo</th>
                                                <th>Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($assignments as $a): ?>
                                                <?php 
                                                    $status_badge = 'bg-secondary';
                                                    $status_label = 'Chưa nộp';
                                                    switch ($a['status']) {
                                                        case 'pending': $status_badge = 'bg-warning text-dark'; $status_label = 'Chờ duyệt'; break;
                                                        case 'approved': $status_badge = 'bg-success'; $status_label = 'Đã duyệt'; break;
                                                        case 'rejected': $status_badge = 'bg-danger'; $status_label = 'Từ chối'; break;
                                                        case 'draft': $status_badge = 'bg-info text-dark'; $status_label = 'Lưu nháp'; break;
                                                    }
                                                ?>
                                                <tr>
                                                    <td>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($a['lecturer_name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($a['lecturer_code']); ?></small>
                                                    </td>
                                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($a['indicator_code']); ?></span></td>
                                                    <td title="<?php echo htmlspecialchars($a['indicator_name']); ?>">
                                                        <?php echo htmlspecialchars(mb_strimwidth($a['indicator_name'], 0, 50, "...")); ?>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($a['deadline'])); ?></td>
                                                    <td><span class="badge <?php echo $status_badge; ?>"><?php echo $status_label; ?></span></td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($a['created_at'])); ?></td>
                                                    <td>
                                                        <?php if (in_array($a['status'], ['assigned', 'rejected', 'draft'])): ?>
                                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteAssignment(<?php echo $a['id']; ?>)" title="Xóa phân công">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="text-muted small" title="Không thể xóa khi đang xử lý"><i class="fas fa-lock"></i></span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Form -->
    <form id="deleteForm" action="delete_assignment.php" method="POST" style="display:none;">
        <input type="hidden" name="id" id="deleteId">
        <input type="hidden" name="cycle_id" value="<?php echo $cycle_id; ?>">
    </form>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#assignmentTable').DataTable({
                language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/vi.json" },
                order: [[5, 'desc']] // Order by Created At desc
            });
        });

        function deleteAssignment(id) {
            if (confirm('Bạn có chắc chắn muốn xóa phân công này? Hành động này không thể hoàn tác.')) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>
