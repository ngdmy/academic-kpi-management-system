<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

checkPermission(['admin', 'truongkhoa']);
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit;
}

if (empty($_POST['subject_id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin học phần']);
    exit;
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File upload không thành công']);
    exit;
}

$subject_id = intval($_POST['subject_id']);

// Kiểm tra mã môn học
$stmt = $pdo->prepare("SELECT subject_code FROM subjects WHERE id = ?");
$stmt->execute([$subject_id]);
$subject = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subject) {
    echo json_encode(['success' => false, 'message' => 'Học phần không tồn tại']);
    exit;
}

$subject_code = $subject['subject_code'];

// Kiểm tra file Excel
$allowed_extensions = ['xlsx', 'xls'];
$file_extension = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    echo json_encode(['success' => false, 'message' => 'Chỉ chấp nhận file Excel']);
    exit;
}

try {
    require_once '../../vendor/autoload.php';

    $inputFileName = $_FILES['excel_file']['tmp_name'];

    $reader = $file_extension === 'xlsx'
        ? new \PhpOffice\PhpSpreadsheet\Reader\Xlsx()
        : new \PhpOffice\PhpSpreadsheet\Reader\Xls();

    $spreadsheet = $reader->load($inputFileName);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    // 1. Lấy mã môn học ở B1
    $excel_subject_code = trim($sheet->getCell('B1')->getValue());

    // Kiểm tra mã môn
    if (strcasecmp($excel_subject_code, $subject_code) !== 0) {
         echo json_encode([
            'success' => false, 
            'message' => "Mã môn trong file ($excel_subject_code) không khớp với mã môn đang chọn ($subject_code)"
        ]);
        exit;
    }

    $imported_count = 0;
    $skipped_count = 0;

    // 2. Duyệt từ dòng 4 (index 3 trong mảng 0-based nếu toArray lấy cả sheet)
    // Tuy nhiên toArray() trả về mảng index 0 tương ứng dòng 1.
    // Nên dòng 4 tương ứng index 3.
    
    $rowCount = count($rows);

    for ($i = 3; $i < $rowCount; $i++) {
        $row = $rows[$i];

        // Cấu trúc mới:
        // A (0): Tên đề mục (bắt buộc)
        // B (1): Nội dung Lý thuyết
        // C (2): Nội dung Thực hành

        $topic_title = isset($row[0]) ? trim($row[0]) : '';
        $ly_thuyet   = isset($row[1]) ? trim($row[1]) : '';
        $thuc_hanh   = isset($row[2]) ? trim($row[2]) : '';

        // Bỏ qua nếu không có tên đề mục
        if (empty($topic_title)) {
            $skipped_count++;
            continue;
        }

        // ----- IMPORT LÝ THUYẾT (type = 0) -----
        // Nếu cột B có nội dung => Là đề mục lý thuyết hoặc có phần lý thuyết
        if (!empty($ly_thuyet)) {
            $insert = $pdo->prepare("
                INSERT INTO subject_topics (subject_id, topic_title, type, content, created_at)
                VALUES (?, ?, 0, ?, NOW())
            ");
            $insert->execute([$subject_id, $topic_title, $ly_thuyet]);
            $imported_count++;
        }

        // ----- IMPORT THỰC HÀNH (type = 1) -----
        // Nếu cột C có nội dung => Là đề mục thực hành hoặc có phần thực hành
        if (!empty($thuc_hanh)) {
            $insert = $pdo->prepare("
                INSERT INTO subject_topics (subject_id, topic_title, type, content, created_at)
                VALUES (?, ?, 1, ?, NOW())
            ");
            $insert->execute([$subject_id, $topic_title, $thuc_hanh]);
            $imported_count++;
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Import thành công',
        'imported_count' => $imported_count,
        'skipped_count' => $skipped_count
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => "Lỗi xử lý Excel: " . $e->getMessage()
    ]);
}
?>
