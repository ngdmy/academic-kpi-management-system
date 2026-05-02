<?php
require_once __DIR__ . '/../../includes/config.php';

try {
    // Check if column exists
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = :dbname 
        AND TABLE_NAME = 'class_code' 
        AND COLUMN_NAME = 'enrollment'
    ");
    $stmt->execute(['dbname' => 'kpi']); // Assumed DB name, but config usually sets connection
    // Actually, let's just try to add it and catch exception if it exists or use IF NOT EXISTS logic if db supports it (MariaDB/MySQL usually need procedure or just catch error)
    
    // Simpler approach: Try adding it, ignore if duplicate column error
    $sql = "ALTER TABLE class_code ADD COLUMN enrollment INT DEFAULT 0 AFTER is_active";
    $pdo->exec($sql);
    echo "Column 'enrollment' added successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column 'enrollment' already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>
