<?php

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';


checkPermission(['admin', 'truongkhoa']);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // Lấy danh sách người dùng
    $sql = "SELECT 
                u.id, 
                u.full_name, 
                u.email, 
                u.user_type, 
                u.department_id, 
                d.department_name, 
                u.is_active
            FROM users u
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
        $s = "%$search%";
        $params[] = $s;
        $params[] = $s;
    }

    $sql .= " ORDER BY u.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy thống kê tổng số
    $stmt2 = $pdo->query("
        SELECT 
            COUNT(*) AS total,
            SUM(user_type='giangvien') AS giangvien,
            SUM(user_type='truongkhoa') AS truongkhoa,
            SUM(is_active=0) AS locked
        FROM users
    ");
    $counts = $stmt2->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'users' => $users,
        'counts' => $counts
    ]);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
    exit;
}
