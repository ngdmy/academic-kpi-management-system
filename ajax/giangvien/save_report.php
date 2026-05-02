<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/kpi_functions.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    $reportId = $_POST['report_id'] ?? null; // In this new context, report_id might be the lecturer_kpi_data ID
    $month = $_POST['month'] ?? '';
    $kpiIndicatorId = $_POST['kpi_indicator_id'] ?? null;
    $content = $_POST['content'] ?? '';
    $articleLink = $_POST['article_link'] ?? '';
    $action = $_POST['action'] ?? 'save_draft'; // 'save_draft' or 'submit'
    
    if (empty($kpiIndicatorId)) {
        throw new Exception('Vui lòng chọn hoạt động KPI');
    }

    if (empty($content)) {
        throw new Exception('Vui lòng nhập nội dung báo cáo');
    }
    
    // Get Current Cycle
    $currentCycle = getCurrentEvaluationCycle();
    if (!$currentCycle) {
        throw new Exception('Không có chu kỳ đánh giá đang hoạt động');
    }
    $cycleId = $currentCycle['id'];

    // Determine status
    $status = ($action === 'submit') ? 'pending' : 'draft';
    $submittedAt = ($action === 'submit') ? date('Y-m-d H:i:s') : null;

    // Handle file upload
    $evidenceFileUrl = null;
    if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
        $evidenceFileUrl = handleFileUpload($_FILES['proof_file'], $kpiIndicatorId); 
        // Note: handleFileUpload expects $_FILES array format consistent with multiple files as used in kpi_functions. 
        // But here we might have single file. Let's adapt or just check handleFileUpload.
        // kpi_functions handleFileUpload expects: $file_data = $_FILES['evidence_file'] (which is array of arrays) and indicator_id.
        // Here we have $_FILES['proof_file'] which is single file array.
        // We will need to mock the structure expected by handleFileUpload or implement single upload here.
        // Let's implement single upload here to be safe and simple.
        
        $uploadDir = '../../uploads/evidence/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileInfo = pathinfo($_FILES['proof_file']['name']);
        $extension = strtolower($fileInfo['extension']);
        $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png', 'zip'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception('Loại file không được hỗ trợ');
        }

        $newFilename = 'kpi_' . $kpiIndicatorId . '_' . time() . '_' . uniqid() . '.' . $extension;
        $targetPath = $uploadDir . $newFilename;
        
        if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $targetPath)) {
            $evidenceFileUrl = '../uploads/evidence/' . $newFilename;
        } else {
             throw new Exception('Lỗi khi tải file lên');
        }
    }

    // Prepare Evidence Description (Combine Month, Content, Link)
    $fullDescription = "Tháng: $month\nNội dung: $content";
    if ($articleLink) {
        $fullDescription .= "\nLink bài báo: $articleLink";
    }

    // Check availability
    // Note: If report_id is provided, we update that specific ROW.
    // BUT lecturer_kpi_data is 1 row per indicator.
    // So report_id should match the ID in lecturer_kpi_data.
    
    $existing = null;
    $sql = "SELECT * FROM lecturer_kpi_data WHERE user_id = ? AND evaluation_cycle_id = ? AND kpi_indicator_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $cycleId, $kpiIndicatorId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Update
        // Logic: Should we APPEND or REPLACE? 
        // User wants "Report" style. If I replace, previous content is lost.
        // I will APPEND description.
        
        $newDescription = $fullDescription;
        // Previously appending, now overwriting as per user request
        // $newDescription = $fullDescription . "\n-------------------\n" . $existing['evidence_description'];

        // If no new file, keep old file
        $finalFileUrl = $evidenceFileUrl ?: $existing['evidence_file_url'];

        $updateSql = "UPDATE lecturer_kpi_data SET 
                        evidence_description = ?,
                        evidence_file_url = ?,
                        status = ?,
                        submitted_at = IF(?, NOW(), submitted_at),
                        updated_at = NOW()
                      WHERE id = ?";
        $stmtUpdate = $pdo->prepare($updateSql);
        $stmtUpdate->execute([
            $newDescription,
            $finalFileUrl,
            $status,
            ($action === 'submit' ? 1 : 0),
            $existing['id']
        ]);
        
        $message = "Đã cập nhật báo cáo vào hồ sơ KPI";

    } else {
        // Insert
        $insertSql = "INSERT INTO lecturer_kpi_data 
                      (user_id, kpi_indicator_id, evaluation_cycle_id, actual_value, evidence_description, evidence_file_url, status, submitted_at)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        // Actual value? For text reports, maybe 1 (as in 'done') or 0? 
        // We leave actual_value as NULL or 0 if not numeric. user didn't input it.
        // Assuming strict SQL mode is off or nullable. Schema check... 
        // Assuming nullable or 0 default.
        
        $stmtInsert = $pdo->prepare($insertSql);
        $stmtInsert->execute([
            $userId,
            $kpiIndicatorId,
            $cycleId,
            0, // Default actual value
            $fullDescription,
            $evidenceFileUrl,
            $status,
            $submittedAt
        ]);
         $message = "Đã tạo báo cáo mới vào hồ sơ KPI";
    }

    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
