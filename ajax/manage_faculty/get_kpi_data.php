<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    $evaluationCycleId = $_GET['evaluation_cycle_id'] ?? null;
    $departmentId = $_GET['department_id'] ?? null;

    if (!$evaluationCycleId || !$departmentId) {
        echo json_encode(["success" => false, "message" => "Thiếu tham số"]);
        exit;
    }

    // JOIN users để lấy department_id
    $sql = "
        SELECT 
            ks.id,
            u.full_name,
            ks.total_auto_score,
            ks.total_final_score,
            ks.teaching_score,
            ks.research_score,
            ks.service_score,
            ks.ranking,
            ks.overall_rating,
            ks.is_finalized
        FROM kpi_summaries ks
        JOIN users u ON ks.user_id = u.id
        WHERE ks.evaluation_cycle_id = :cycle_id
          AND u.department_id = :dept_id
        ORDER BY u.full_name
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':cycle_id' => $evaluationCycleId,
        ':dept_id' => $departmentId
    ]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $data
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Lỗi server: " . $e->getMessage()
    ]);
}
