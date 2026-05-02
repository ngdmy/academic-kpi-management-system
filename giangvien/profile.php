<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'] ?? 'giangvien';

// Fetch user data
try {
    $stmt = $pdo->prepare("
        SELECT u.*, d.department_name 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("User not found!");
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Map fields to display labels based on role
$labels = [
    'username' => 'MSSV', // Default student, will change if not student
    'full_name' => 'Họ tên',
    'department' => 'Khoa',
];

if ($userType == 'admin') {
    $labels['username'] = 'Tên đăng nhập';
} elseif ($userType == 'giangvien' || $userType == 'truongkhoa') {
    $labels['username'] = 'Mã GV';
}

// Sidebar inclusion logic
$sidebarPath = 'includes/sidebar.php';
if ($userType == 'admin') {
    // Check if admin sidebar exists in includes
    if (file_exists('includes/sidebaradmin.php')) {
        $sidebarPath = 'includes/sidebaradmin.php';
    } elseif (file_exists('admin/includes/sidebar.php')) {
        $sidebarPath = 'admin/includes/sidebar.php';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - Hệ thống KPI</title>
    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo BASE_URL; ?>/css/profile.css" rel="stylesheet">
    <link href="../css/giangvien.css" rel="stylesheet">
    <style>
        /* Dashboard Container override if needed to match other pages */
        /* But profile.css handles the main styling. 
           We just need to make sure we have the sidebar margin. 
           We can copy .dashboard-container logic from other pages if we use the same layout 
        */
        body {
            background-color: #f8f9fa;
        }
        
        /* Adjust for sidebar. The sidebar is fixed width 280px usually. */
        .main-wrapper {
            margin-left: 280px;
            margin-top: 70px;
            padding: 25px;
            transition: all 0.3s ease;
            min-height: calc(100vh - 70px);
            background: #f8f9fa;
        }

        /* Responsive handling matching the sidebar JS usually */
        body.collapsed .main-wrapper {
            margin-left: 80px;
        }

        @media (max-width: 768px) {
            .main-wrapper {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    
    <!-- Includes header (Top bar) -->
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    <!-- Includes Sidebar -->
    <?php 
    if (file_exists($sidebarPath)) {
        include $sidebarPath; 
    }
    ?>

    <!-- Main Content -->
    <div class="main-wrapper">
        <div class="profile-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 text-primary">Hồ sơ cá nhân</h4>
                <!-- Back button or other actions -->
            </div>

            <div class="card-sections">
                <!-- Personal Info Card -->
                <div class="profile-card">
                    <div class="card-header-custom">
                        <i class="fas fa-user"></i> Thông tin cá nhân
                    </div>
                    <div class="card-body-custom">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <div class="info-row">
                                    <label class="info-label"><?php echo $labels['username']; ?></label>
                                    <div class="form-control-plaintext"><?php echo htmlspecialchars($user['username']); ?></div>
                                </div>
                                <div class="info-row">
                                    <label class="info-label">Giới tính</label>
                                    <div class="form-control-plaintext editable-field" data-field="gender"><?php echo htmlspecialchars($user['gender'] ?? 'Nam'); // Mock/Default ?></div>
                                </div>

                                <div class="info-row">
                                    <label class="info-label">SĐT</label>
                                    <div class="form-control-plaintext editable-field" data-field="phone_number"><?php echo htmlspecialchars($user['phone_number'] ?? '0706648953'); ?></div>
                                </div>
                            </div>
                            
                            <!-- Right Column -->
                            <div class="col-md-6">
                                <div class="info-row">
                                    <label class="info-label"><?php echo $labels['full_name']; ?></label>
                                    <div class="form-control-plaintext editable-field" data-field="full_name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                </div>


                                <div class="info-row">
                                    <label class="info-label">Email</label>
                                    <div class="form-control-plaintext editable-field" data-field="email"><?php echo htmlspecialchars($user['email']); ?></div>
                                </div>
                                <div class="info-row">
                                    <label class="info-label">Trạng thái</label>
                                    <div class="form-control-plaintext"><?php echo $user['is_active'] ? 'Đang hoạt động' : 'Bị khóa'; ?></div>
                                </div>
                            </div>
                        </div>
                        <button class="btn-edit-profile btn btn-primary">
                            <i class="fas fa-pencil-alt me-2"></i>Chỉnh sửa
                        </button>
                    </div>
                </div>

                <!-- Avatar Card -->
                <div class="profile-card">
                    <div class="card-header-custom">
                        <i class="fas fa-camera"></i> Ảnh đại diện
                    </div>
                    <div class="card-body-custom avatar-container">
                        <div class="avatar-circle">
                            <?php if (!empty($user['avatar_url'])): ?>
                                <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" alt="Avatar">
                            <?php else: ?>
                                <i class="fas fa-user avatar-placeholder"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Info (Class/Teacher) -->
            <div class="profile-card bottom-section">
                <div class="card-header-custom">
                    <i class="fas fa-graduation-cap"></i> Thông tin học vấn / Đơn vị
                </div>
                <div class="card-body-custom">
                    <div class="class-info-grid">
                        <div class="info-group">
                            <label><?php echo $userType == 'giangvien' ? 'Khoa' : 'Lớp'; ?></label>
                            <div class="value"><?php echo htmlspecialchars($user['department_name'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="info-group">
                            <label>Tên đơn vị</label>
                            <div class="value"><?php echo htmlspecialchars($user['department_name'] ?? 'N/A'); ?></div>
                        </div>
                        <?php if ($userType == 'giangvien'): ?>
                        <div class="info-group">
                            <label>Vai trò</label>
                            <div class="value">Giảng viên</div>
                        </div>
                        <div class="info-group">
                            <label>Trình độ</label>
                            <div class="value">Thạc sĩ</div> <!-- Mock -->
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($userType != 'admin'): ?>
                    <div class="mt-4">
                        <h6 class="text-primary mb-3"><i class="fas fa-user-tie me-2"></i>Quản lý trực tiếp</h6>
                        <div class="teacher-grid">
                            <div class="teacher-card">
                                <div class="teacher-name">
                                    <i class="fas fa-user"></i> Trưởng khoa
                                </div>
                                <div class="teacher-info">
                                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($user['department_name'] ?? 'Khoa'); ?>
                                </div>
                                <div class="teacher-info">
                                    <i class="fas fa-envelope"></i> truongkhoa@vlute.edu.vn
                                </div>
                            </div>
                         </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Chỉnh sửa hồ sơ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editProfileForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Họ tên</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" disabled>
                                <small class="text-muted">Không thể chỉnh sửa họ tên</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mã giảng viên</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_phone_number" class="form-label">Số điện thoại</label>
                                <input type="tel" class="form-control" id="edit_phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="edit_email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                        </div>
                        <div class="row">
                            
                            <div class="col-md-6 mb-3">
                                <label for="edit_gender" class="form-label">Giới tính</label>
                                <select class="form-select" id="edit_gender" name="gender">
                                    <option value="Nam" <?php echo ($user['gender'] ?? '') == 'Nam' ? 'selected' : ''; ?>>Nam</option>
                                    <option value="Nữ" <?php echo ($user['gender'] ?? '') == 'Nữ' ? 'selected' : ''; ?>>Nữ</option>
                                    <option value="Khác" <?php echo ($user['gender'] ?? '') == 'Khác' ? 'selected' : ''; ?>>Khác</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label for="edit_cccd" class="form-label">CCCD/CMND</label>
                                <input type="text" class="form-control" id="edit_cccd" name="cccd" value="<?php echo htmlspecialchars($user['cccd'] ?? ''); ?>">
                            </div>
                        </div>

                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-primary" id="btnSaveProfile">Lưu thay đổi</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/sidebar.js"></script>
    <script>
    $(document).ready(function() {
        // Toggle sidebar
        if(document.getElementById('sidebarToggle')) {
            document.getElementById('sidebarToggle').addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
                document.body.classList.toggle('collapsed');
            });
        }

        let isEditing = false;
        const originalContent = {};

        // Toggle Edit Mode
        $('.btn-edit-profile').click(function() {
            if (!isEditing) {
                // Switch to Edit Mode
                isEditing = true;
                $(this).html('<i class="fas fa-save me-2"></i>Lưu thay đổi')
                       .removeClass('btn-edit-profile')
                       .addClass('btn-save-profile btn-success'); // Change style slightly
                
                // Add Cancel button
                $('<button class="btn-cancel-profile btn btn-secondary ms-2"><i class="fas fa-times me-2"></i>Hủy</button>')
                    .insertAfter($(this));

                // Convert specific fields to inputs
                $('.editable-field').each(function() {
                    const field = $(this).data('field');
                    const value = $(this).text().trim();
                    originalContent[field] = value; // Store original value

                    let inputHtml = '';
                    if (field === 'gender') {
                         inputHtml = `<select class="form-select form-select-sm edit-input" name="${field}">
                                        <option value="Nam" ${value === 'Nam' ? 'selected' : ''}>Nam</option>
                                        <option value="Nữ" ${value === 'Nữ' ? 'selected' : ''}>Nữ</option>
                                        <option value="Khác" ${value !== 'Nam' && value !== 'Nữ' ? 'selected' : ''}>Khác</option>
                                      </select>`;

                    } else {
                        inputHtml = `<input type="text" class="form-control form-control-sm edit-input" name="${field}" value="${value}">`;
                    }
                    $(this).html(inputHtml);
                });

            } else {
                // Save Action (Triggered by what was formerly the edit button)
                saveProfile($(this));
            }
        });

        // Delegate click for dynamically added buttons
        $(document).on('click', '.btn-save-profile', function() {
             saveProfile($(this));
        });

        $(document).on('click', '.btn-cancel-profile', function() {
            // Revert changes
            $('.editable-field').each(function() {
                const field = $(this).data('field');
                $(this).text(originalContent[field]);
            });
            
            // Reset buttons
            resetButtons();
        });

        function resetButtons() {
            isEditing = false;
            $('.btn-save-profile').html('<i class="fas fa-pencil-alt me-2"></i>Chỉnh sửa')
                                  .addClass('btn-edit-profile')
                                  .removeClass('btn-save-profile btn-success');
            $('.btn-cancel-profile').remove();
        }

        function saveProfile(btn) {
            const formData = {};
            $('.edit-input').each(function() {
                formData[$(this).attr('name')] = $(this).val();
            });

            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Đang lưu...');
            $('.btn-cancel-profile').prop('disabled', true);

            $.ajax({
                url: '../ajax/giangvien/update_profile.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        location.reload(); 
                    } else {
                        alert('Lỗi: ' + response.message);
                        btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Lưu thay đổi');
                         $('.btn-cancel-profile').prop('disabled', false);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Lỗi kết nối: ' + error);
                    console.error(xhr.responseText);
                    btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Lưu thay đổi');
                     $('.btn-cancel-profile').prop('disabled', false);
                }
            });
        }
    });
    </script>
    
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>
