<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin', 'truongkhoa']);

try {
    // Lấy dữ liệu từ form gửi lên
    $program_code = trim($_POST['program_code'] ?? '');
    $program_name = trim($_POST['program_name'] ?? '');
    $department_id = $_POST['department_id'] ?? null;
    $he_dao_tao = trim($_POST['he_dao_tao'] ?? 'Đại học');

    if ($program_code === '' || $program_name === '') {
        throw new Exception("Vui lòng nhập đầy đủ thông tin.");
    }

    // Kiểm tra CTĐT đã tồn tại chưa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_programs WHERE program_code = ?");
    $stmt->execute([$program_code]);
    $exists = $stmt->fetchColumn();

    if ($exists) {
        // Nếu có rồi => Cập nhật
        $stmt = $pdo->prepare("
            UPDATE training_programs 
            SET program_name = ?, department_id = ?, he_dao_tao = ?, updated_at = NOW()
            WHERE program_code = ?
        ");
        $stmt->execute([$program_name, $department_id, $he_dao_tao, $program_code]);

        echo json_encode([
            'success' => true,
            'message' => "Đã cập nhật chương trình đào tạo [$program_code]"
        ]);
    } else {
        // Nếu chưa có => Thêm mới
        $stmt = $pdo->prepare("
            INSERT INTO training_programs (program_code, program_name, department_id, he_dao_tao, created_at, updated_at)
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$program_code, $program_name, $department_id, $he_dao_tao]);

        echo json_encode([
            'success' => true,
            'message' => "Đã thêm chương trình đào tạo mới [$program_code]"
        ]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Lỗi server: " . $e->getMessage()
    ]);
}
