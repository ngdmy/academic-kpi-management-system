<?php
require_once 'includes/config.php';

try {
    // Create monthly_reports table
    $sql = "CREATE TABLE IF NOT EXISTS monthly_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        report_month VARCHAR(7) NOT NULL COMMENT 'Format: YYYY-MM',
        kpi_indicator_id INT DEFAULT NULL COMMENT 'Optional: Link to specific KPI',
        content TEXT,
        proof_file VARCHAR(255),
        article_link VARCHAR(255),
        status ENUM('draft', 'pending', 'approved', 'rejected') DEFAULT 'draft',
        feedback TEXT,
        submitted_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_month (user_id, report_month),
        INDEX idx_status (status),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (kpi_indicator_id) REFERENCES kpi_indicators(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
    echo "✓ Table 'monthly_reports' created successfully.\n\n";
    
    // Verify the table structure
    echo "Verifying table structure:\n";
    echo "=========================\n\n";
    
    $stmt = $pdo->query("DESCRIBE monthly_reports");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Columns:\n";
    foreach ($columns as $col) {
        echo "  - {$col['Field']} ({$col['Type']}) {$col['Null']} {$col['Key']} {$col['Default']}\n";
    }
    
    // Check foreign keys
    echo "\nForeign Keys:\n";
    $stmt = $pdo->query("
        SELECT 
            CONSTRAINT_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'monthly_reports'
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $fks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($fks)) {
        echo "  ⚠ WARNING: No foreign keys found!\n";
    } else {
        foreach ($fks as $fk) {
            echo "  - {$fk['CONSTRAINT_NAME']}: {$fk['COLUMN_NAME']} -> {$fk['REFERENCED_TABLE_NAME']}.{$fk['REFERENCED_COLUMN_NAME']}\n";
        }
        
        // Get additional FK info from REFERENTIAL_CONSTRAINTS
        echo "\nForeign Key Rules:\n";
        $stmt = $pdo->query("
            SELECT 
                CONSTRAINT_NAME,
                DELETE_RULE,
                UPDATE_RULE
            FROM information_schema.REFERENTIAL_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
            AND TABLE_NAME = 'monthly_reports'
        ");
        $fkRules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($fkRules as $rule) {
            echo "  - {$rule['CONSTRAINT_NAME']}: ON DELETE {$rule['DELETE_RULE']}, ON UPDATE {$rule['UPDATE_RULE']}\n";
        }
    }
    
    // Check indexes
    echo "\nIndexes:\n";
    $stmt = $pdo->query("SHOW INDEX FROM monthly_reports");
    $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $indexGroups = [];
    foreach ($indexes as $idx) {
        $indexGroups[$idx['Key_name']][] = $idx['Column_name'];
    }
    
    foreach ($indexGroups as $name => $columns) {
        echo "  - {$name}: " . implode(', ', $columns) . "\n";
    }
    
    echo "\n✓ Table verification complete!\n";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
