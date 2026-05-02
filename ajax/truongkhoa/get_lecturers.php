<?php
require_once '../../includes/config.php';
session_start();

$department_id = $_SESSION['department_id'];

$stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE user_type='giangvien' AND department_id=?");
$stmt->execute([$department_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
