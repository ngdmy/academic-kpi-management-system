<?php
require_once 'includes/config.php';

try {
    $stmt = $pdo->query("DESCRIBE monthly_reports");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Columns in monthly_reports:\n";
    foreach ($columns as $col) {
        echo $col['Field'] . " (" . $col['Type'] . ")\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
