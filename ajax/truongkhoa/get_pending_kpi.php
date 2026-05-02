<?php
require_once '../../includes/config.php';
session_start();

$department_id = $_SESSION['department_id'];

$stmt = $pdo->prepare("
    SELECT k.id, k.title, k.created_at, u.full_name 
    FROM kpi_requests k
    JOIN users u ON k.lecturer_id = u.id
    WHERE u.department_id = ? AND k.status = 'pending'
");
$stmt->execute([$department_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
