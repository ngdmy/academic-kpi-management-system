<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['truongkhoa']);

header("Content-Type: application/json");

if (!isset($_GET['user_id']) || !isset($_GET['cycle_id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin bắt buộc']);
    exit;
}

$userId = (int)$_GET['user_id'];
$cycleId = (int)$_GET['cycle_id'];
$departmentId = $_SESSION['department_id'];

try {
    // Verify user belongs to department
    $stmtUser = $pdo->prepare("SELECT id, full_name, email, avatar_url FROM users WHERE id = ? AND department_id = ?");
    $stmtUser->execute([$userId, $departmentId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Giảng viên không thuộc khoa của bạn']);
        exit;
    }

    // Get KPI Summary
    $stmtSummary = $pdo->prepare("
        SELECT * FROM kpi_summaries 
        WHERE user_id = ? AND evaluation_cycle_id = ?
    ");
    $stmtSummary->execute([$userId, $cycleId]);
    $summary = $stmtSummary->fetch(PDO::FETCH_ASSOC);

    // Get KPI Details
    $stmtDetails = $pdo->prepare("
        SELECT 
            lkd.*,
            ki.indicator_code,
            ki.indicator_name,
            ki.measurement_unit as unit,
            ki.target_value,
            ki.weight,
            kg.group_name,
            kg.id as group_id
        FROM lecturer_kpi_data lkd
        JOIN kpi_indicators ki ON lkd.kpi_indicator_id = ki.id
        JOIN kpi_groups kg ON ki.kpi_group_id = kg.id
        WHERE lkd.user_id = ? AND lkd.evaluation_cycle_id = ?
        ORDER BY kg.id, ki.id
    ");
    $stmtDetails->execute([$userId, $cycleId]);
    $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

    // Group details by KPI Group
    $groupedDetails = [];
    foreach ($details as $item) {
        $groupId = $item['group_id'];
        if (!isset($groupedDetails[$groupId])) {
            $groupedDetails[$groupId] = [
                'group_name' => $item['group_name'],
                'items' => []
            ];
        }
        $groupedDetails[$groupId]['items'][] = $item;
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'user' => $user,
            'summary' => $summary,
            'details' => array_values($groupedDetails)
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi server: ' . $e->getMessage()
    ]);
}
