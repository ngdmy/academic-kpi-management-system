<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$userId = $_SESSION['user_id'];
$allowedFields = ['full_name', 'phone_number', 'email'];

try {
    // Basic validation and sanitation
    $updates = [];
    $params = [];

    foreach ($allowedFields as $field) {
        if (isset($_POST[$field])) {
            $updates[] = "$field = ?";
            // Handle empty strings as NULL if needed, or just trim
            $params[] = trim($_POST[$field]);
        }
    }

    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'No changes to save']);
        exit();
    }

    // Add user_id to params for WHERE clause
    $params[] = $userId;

    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($params)) {
        echo json_encode(['success' => true, 'message' => 'Cập nhật thông tin thành công']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi khi cập nhật cơ sở dữ liệu']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
