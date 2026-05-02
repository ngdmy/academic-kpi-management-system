<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);
include 'includes/header.php';
include 'includes/sidebar.php';
// Get Dean's department
$dept_id = $_SESSION['department_id'];

// Fetch Lecturers in the same department
$stmt = $pdo->prepare("SELECT id, full_name, username FROM users WHERE department_id = ? AND user_type = 'giangvien' AND is_active = 1");
$stmt->execute([$dept_id]);
$lecturers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch KPI Indicators (grouped)
$stmt = $pdo->query("SELECT i.id, i.indicator_code, i.indicator_name, g.group_name 
                     FROM kpi_indicators i 
                     JOIN kpi_groups g ON i.kpi_group_id = g.id 
                     WHERE i.is_active = 1 
                     ORDER BY g.display_order, i.indicator_code");
$kpis = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch All Evaluation Cycles
$stmt = $pdo->query("SELECT id, cycle_name, status FROM evaluation_cycles ORDER BY start_date DESC");
$cycles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Find active cycle id for default selection
$active_cycle_id = null;
foreach ($cycles as $c) {
    if ($c['status'] == 'active') {
        $active_cycle_id = $c['id'];
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phân công công việc - Trưởng khoa</title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/truongkhoa.css">
</head>
<body>

    <div class="main-content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white py-3">
                            <h5 class="mb-0 fw-bold">
                                <i class="fas fa-tasks me-2"></i>Phân công công việc cho Giảng viên
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($cycles)): ?>
                                <div class="alert alert-warning d-flex align-items-center" role="alert">
                                    <i class="fas fa-exclamation-triangle me-3 fa-2x"></i>
                                    <div>
                                        <strong>Chưa có kỳ đánh giá nào!</strong><br>
                                        Vui lòng tạo kỳ đánh giá trong phần quản lý trước khi phân công.
                                    </div>
                                </div>
                            <?php else: ?>
                                <form action="process_assignment.php" method="POST" id="assignForm">
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h6 class="mb-0 text-muted">Điền thông tin phân công</h6>
                                        <a href="manage_assignments.php" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-list-ul me-2"></i>Quản lý phân công
                                        </a>
                                    </div>

                                    <div class="mb-4">
                                        <label for="cycle_id" class="form-label">Chọn Kỳ đánh giá (Học kỳ) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="fas fa-calendar-alt"></i></span>
                                            <select class="form-select" id="cycle_id" name="cycle_id" required>
                                                <option value="">-- Chọn kỳ đánh giá --</option>
                                                <?php foreach ($cycles as $c): ?>
                                                    <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $active_cycle_id) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($c['cycle_name']); ?> 
                                                        <?php echo ($c['status'] == 'active') ? '(Đang hoạt động)' : ''; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Chọn Giảng viên <span class="text-danger">*</span></label>
                                        <div class="card p-3" style="max-height: 200px; overflow-y: auto;">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" id="selectAllLecturers">
                                                <label class="form-check-label fw-bold" for="selectAllLecturers">Chọn tất cả</label>
                                            </div>
                                            <hr class="my-2">
                                            <?php foreach ($lecturers as $lecturer): ?>
                                                <div class="form-check">
                                                    <input class="form-check-input lecturer-checkbox" type="checkbox" name="lecturer_ids[]" 
                                                           value="<?php echo $lecturer['id']; ?>" id="lecturer_<?php echo $lecturer['id']; ?>">
                                                    <label class="form-check-label" for="lecturer_<?php echo $lecturer['id']; ?>">
                                                        <?php echo htmlspecialchars($lecturer['full_name'] . ' (' . $lecturer['username'] . ')'); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="form-text text-muted">Có thể chọn nhiều giảng viên cùng lúc.</div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="kpi_id" class="form-label">Chọn Công việc (KPI) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="fas fa-clipboard-list"></i></span>
                                            <select class="form-select" id="kpi_id" name="kpi_id" required>
                                                <option value="">-- Chọn công việc --</option>
                                                <?php 
                                                $current_group = '';
                                                foreach ($kpis as $kpi): 
                                                    if ($current_group != $kpi['group_name']):
                                                        if ($current_group != '') echo '</optgroup>';
                                                        $current_group = $kpi['group_name'];
                                                        echo '<optgroup label="' . htmlspecialchars($current_group) . '">';
                                                    endif;
                                                ?>
                                                    <option value="<?php echo $kpi['id']; ?>">
                                                        <?php echo htmlspecialchars($kpi['indicator_code'] . ' - ' . $kpi['indicator_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                                <?php if ($current_group != '') echo '</optgroup>'; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <label for="target_value" class="form-label">Chỉ tiêu (Tùy chọn)</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="fas fa-bullseye"></i></span>
                                                <input type="number" step="0.01" class="form-control" id="target_value" name="target_value" placeholder="Nhập số lượng/giá trị...">
                                            </div>
                                            <div class="form-text text-muted">Để trống nếu sử dụng chỉ tiêu mặc định.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="deadline" class="form-label">Hạn chót (Deadline) <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="far fa-calendar-alt"></i></span>
                                                <input type="date" class="form-control" id="deadline" name="deadline" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="note" class="form-label">Ghi chú / Yêu cầu thêm</label>
                                        <textarea class="form-control" id="note" name="note" rows="4" placeholder="Nhập hướng dẫn chi tiết hoặc yêu cầu cụ thể cho giảng viên..."></textarea>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="reset" class="btn btn-light border">
                                            <i class="fas fa-undo me-2"></i>Làm mới
                                        </button>
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-paper-plane me-2"></i>Gửi phân công
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set min date for deadline to today
        const today = new Date().toISOString().split("T")[0];
        document.getElementById('deadline').min = today;

        // Select All Lecturers
        document.getElementById('selectAllLecturers').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.lecturer-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    </script>
</body>
</html>
