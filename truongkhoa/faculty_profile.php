<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);

include 'includes/header.php';
include 'includes/sidebar.php';

$id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();
?>
<!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="../css/truongkhoa.css">

<div class="main-content">
    <div class="row">
        <!-- Overview Card -->
        <div class="col-md-4 mb-4">
            <div class="dashboard-card card-primary h-100 text-center">
                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                    <div class="user-avatar mb-3" style="width: 100px; height: 100px; font-size: 40px; background: #db3434;">
                        <?php echo strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8')); ?>
                    </div>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($user['full_name']) ?></h5>
                    <p class="text-muted mb-2">Trưởng khoa</p>
                    <div class="badge bg-light text-dark border px-3 py-2 mb-3">
                        <?= htmlspecialchars($_SESSION['department_name'] ?? 'Khoa chưa cập nhật') ?>
                    </div>
                    
                    <div class="text-start w-100 mt-3 pt-3 border-top">
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 11px;">Thông tin liên hệ</small>
                        <div class="mt-2 text-muted small">
                            <i class="fas fa-envelope me-2"></i> <?= htmlspecialchars($user['email']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Form Card -->
        <div class="col-md-8 mb-4">
            <div class="dashboard-card h-100">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                    <div class="card-icon mb-0 me-3" style="width: 40px; height: 40px; font-size: 18px; background: rgba(52, 152, 219, 0.1); color: #3498db;">
                        <i class="fas fa-user-edit"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Chỉnh sửa thông tin</h5>
                        <small class="text-muted">Cập nhật thông tin cá nhân của bạn</small>
                    </div>
                </div>

                <form method="POST" action="../ajax/manage_faculty/update_profile.php" id="profileForm">
                    <input type="hidden" name="id" value="<?= $user['id'] ?>">

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold text-secondary small text-uppercase">Họ và tên</label>
                            <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-secondary small text-uppercase">Email</label>
                            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-light border-start border-primary border-4 p-3 bg-light">
                                <div class="d-flex">
                                    <i class="fas fa-info-circle text-primary mt-1 me-3"></i>
                                    <div>
                                        <label class="form-label fw-bold text-dark mb-1">Đổi mật khẩu</label>
                                        <p class="small text-muted mb-2">Để trống nếu bạn không muốn thay đổi mật khẩu hiện tại.</p>
                                        <input type="password" class="form-control" name="password" placeholder="Nhập mật khẩu mới...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-end mt-4">
                             <button type="button" class="btn btn-light me-2" onclick="window.history.back()">Hủy bỏ</button>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save me-2"></i>Lưu thay đổi
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>