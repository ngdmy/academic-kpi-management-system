<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    // Fetch all active KPI indicators with group information
    $stmt = $pdo->query("
        SELECT 
            i.id, 
            i.indicator_code, 
            i.indicator_name, 
            g.group_name,
            g.id as group_id
        FROM kpi_indicators i 
        JOIN kpi_groups g ON i.kpi_group_id = g.id 
        WHERE i.is_active = 1 
        ORDER BY g.display_order, i.indicator_code
    ");
    
    $indicators = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $indicators
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
