<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Check permission
checkPermission(['admin']);

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Get inputs
    $nam_hocky = $_POST['nam_hocky'] ?? '';
    $short_code = $_POST['short_code'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';

    // Validate
    if (empty($nam_hocky) || empty($short_code) || empty($start_date) || empty($end_date)) {
        throw new Exception('Vui lòng điền đầy đủ thông tin');
    }

    // Check if short_code already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM thoigian_hocky WHERE short_code = ?");
    $stmt->execute([$short_code]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Mã học kỳ đã tồn tại');
    }

    // Insert
    $sql = "INSERT INTO thoigian_hocky (nam_hocky, short_code, start_date, end_date) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nam_hocky, $short_code, $start_date, $end_date]);

    $newId = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Tạo học kỳ thành công',
        'data' => [
            'id' => $newId,
            'nam_hocky' => $nam_hocky,
            'short_code' => $short_code
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
