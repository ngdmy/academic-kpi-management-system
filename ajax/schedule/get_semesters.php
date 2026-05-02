<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// ⚙️ Chỉ cho phép truy cập nếu đã đăng nhập
redirectIfNotLoggedIn();

header('Content-Type: application/json; charset=UTF-8');

try {
    // Kiểm tra kết nối
    if (!isset($pdo)) {
        throw new Exception("Kết nối PDO chưa được khởi tạo.");
    }

    // ✅ Lấy tất cả học kỳ (cả quá khứ & hiện tại)
    $sql = "
        SELECT 
            id_nhhk, 
            nam_hocky, 
            DATE_FORMAT(start_date, '%Y-%m-%d') AS start_date, 
            DATE_FORMAT(end_date, '%Y-%m-%d') AS end_date, 
            short_code
        FROM thoigian_hocky
        ORDER BY start_date DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $semesters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'semesters' => $semesters
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi PDO: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi hệ thống: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
