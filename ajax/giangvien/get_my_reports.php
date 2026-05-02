<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/kpi_functions.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userId = $_SESSION['user_id'];
$currentCycle = getCurrentEvaluationCycle();
$cycleId = $currentCycle ? $currentCycle['id'] : 0;

try {
    // Fetch KPI data for current user and cycle
    // We map this to the "Reports" structure expected by the frontend
    $sql = "SELECT 
                lkd.id,
                lkd.evidence_description as content,
                lkd.status,
                lkd.created_at,
                lkd.submitted_at,
                lkd.evidence_file_url as proof_file_url,
                'Current' as report_month, /* Dummy month or extract from content */
                i.id as kpi_indicator_id,
                i.indicator_code,
                i.indicator_name,
                g.group_name
            FROM lecturer_kpi_data lkd
            JOIN kpi_indicators i ON lkd.kpi_indicator_id = i.id
            LEFT JOIN kpi_groups g ON i.kpi_group_id = g.id
            WHERE lkd.user_id = ? AND lkd.evaluation_cycle_id = ?
            ORDER BY lkd.updated_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $cycleId]);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Post-process to extract 'month' if possible or fake it
    // And handle file path if needed (logic in save_report stores relative path)
    foreach ($reports as &$report) {
        // Try to parse Month from Content if it matches "Tháng: YYYY-MM"
        if (preg_match('/Tháng: (\d{4}-\d{2})\s*/', $report['content'], $matches)) {
            $report['report_month'] = $matches[1];
            // Remove the month line from content for clean editing
            $report['content'] = str_replace($matches[0], '', $report['content']);
        } else {
             $report['report_month'] = date('Y-m', strtotime($report['created_at']));
        }
        
        // Article Link extraction
        if (preg_match('/Link bài báo: (https?:\/\/[^\s]+)\s*/', $report['content'], $matches)) {
            $report['article_link'] = $matches[1];
            // Remove the link line from content
            $report['content'] = str_replace($matches[0], '', $report['content']);
        }
        
        // Remove "Nội dung: " prefix if present (it's added in save_report)
        $report['content'] = preg_replace('/^Nội dung:\s*/m', '', $report['content']);
        $report['content'] = trim($report['content']);

        // Proof file name for display
        if ($report['proof_file_url']) {
             $report['proof_file'] = basename($report['proof_file_url']);
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $reports
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
