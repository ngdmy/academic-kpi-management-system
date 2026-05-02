<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['admin','truongkhoa']);

$stmt = $pdo->query("SELECT id, department_name FROM departments ORDER BY department_name");
echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
?>
