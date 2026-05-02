<?php
/**
 * Script to update old evidence file paths in database
 * Run this once to fix existing file paths from /uploads/evidence/ to ../uploads/evidence/
 */

require_once 'includes/config.php';

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Update lecturer_kpi_data table
    $sql = "UPDATE lecturer_kpi_data 
            SET evidence_file_url = REPLACE(evidence_file_url, '/uploads/evidence/', '../uploads/evidence/')
            WHERE evidence_file_url LIKE '/uploads/evidence/%'";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $updated_count = $stmt->rowCount();
    
    // Commit transaction
    $pdo->commit();
    
    echo "✓ Cập nhật thành công $updated_count bản ghi!\n";
    echo "Đường dẫn file minh chứng đã được cập nhật từ '/uploads/evidence/' sang '../uploads/evidence/'\n";
    echo "\nBạn có thể xóa file này sau khi chạy xong.";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "✗ Lỗi: " . $e->getMessage();
}
?>
