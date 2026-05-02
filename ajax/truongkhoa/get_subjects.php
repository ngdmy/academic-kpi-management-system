<?php
require_once '../../includes/config.php';
session_start();

$department_id = $_SESSION['department_id'];

$stmt = $pdo->prepare("
    SELECT s.id, s.subject_code, s.subject_name, s.credits 
    FROM subjects s
    JOIN subject_program sp ON s.id = sp.subject_id
    JOIN training_programs tp ON sp.program_code = tp.program_code
    WHERE tp.department_id = ?
");
$stmt->execute([$department_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
