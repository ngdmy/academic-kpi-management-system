<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['admin']);

$stmt = $pdo->query("
    SELECT d.department_name, COALESCE(AVG(k.average_score), 0) AS avg_kpi
    FROM departments d
    LEFT JOIN kpi_summaries k ON k.department_id = d.id
    GROUP BY d.id
");

$departments = [];
$kpi_values = [];

foreach ($stmt as $row) {
    $departments[] = $row['department_name'];
    $kpi_values[] = round($row['avg_kpi'], 2);
}

echo json_encode([
    'departments' => $departments,
    'kpi_values' => $kpi_values
]);
