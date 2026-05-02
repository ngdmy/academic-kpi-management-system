<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userId = $_SESSION['user_id'];
$month = $_GET['month'] ?? '';

if (empty($month)) {
    echo json_encode(['success' => false, 'message' => 'Missing month parameter']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM monthly_reports WHERE user_id = ? AND report_month = ?");
    $stmt->execute([$userId, $month]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($report) {
         // Construct full URL for file if needed, or just return filename
         // Assuming frontend handles path prepending or we send full path
         if ($report['proof_file']) {
             $report['proof_file_url'] = BASE_URL . '/uploads/reports/' . $report['proof_file'];
         }
         echo json_encode(['success' => true, 'data' => $report]);
    } else {
        echo json_encode(['success' => true, 'data' => null]);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
