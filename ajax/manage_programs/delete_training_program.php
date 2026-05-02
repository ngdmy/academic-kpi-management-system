<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkPermission(['admin', 'truongkhoa']);

try {
    $program_code = $_POST['id'] ?? '';

    if ($program_code === '') {
        throw new Exception("Thiếu mã chương trình cần xóa.");
    }

    // Kiểm tra CTĐT có tồn tại không
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_programs WHERE program_code = ?");
    $stmt->execute([$program_code]);
    if ($stmt->fetchColumn() == 0) {
        throw new Exception("Không tìm thấy chương trình đào tạo [$program_code].");
    }

    // Xóa CTĐT
    $stmt = $pdo->prepare("DELETE FROM training_programs WHERE program_code = ?");
    $stmt->execute([$program_code]);

    echo json_encode([
        'success' => true,
        'message' => "Đã xóa chương trình đào tạo [$program_code] thành công."
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Lỗi server: " . $e->getMessage()
    ]);
}
