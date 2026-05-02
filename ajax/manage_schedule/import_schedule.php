<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php'; // Autoload for PhpSpreadsheet

checkPermission(['admin']);
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
    exit;
}

// 1. Validate Inputs
$semester_id = $_POST['semester_id'] ?? '';

if (empty($semester_id)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng chọn Học kỳ trước khi import']);
    exit;
}

$week_start = !empty($_POST['week_start']) ? $_POST['week_start'] : null;
$week_end = !empty($_POST['week_end']) ? $_POST['week_end'] : null;

if (!isset($_FILES['excelFile']) || $_FILES['excelFile']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File upload không thành công']);
    exit;
}

// 2. Process Excel
$allowed_extensions = ['xlsx', 'xls'];
$file_extension = strtolower(pathinfo($_FILES['excelFile']['name'], PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    echo json_encode(['success' => false, 'message' => 'Chỉ chấp nhận file Excel (.xlsx, .xls)']);
    exit;
}

try {
    $inputFileName = $_FILES['excelFile']['tmp_name'];
    $reader = $file_extension === 'xlsx'
        ? new \PhpOffice\PhpSpreadsheet\Reader\Xlsx()
        : new \PhpOffice\PhpSpreadsheet\Reader\Xls();

    $spreadsheet = $reader->load($inputFileName);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    // 3. Validate Lecturer Name from Cell A2 (Row 2, Column 1 - Index 1, 0)
    $excel_lecturer_name = trim($rows[1][0] ?? '');
    
    if (empty($excel_lecturer_name)) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy tên giảng viên ở ô A2']);
        exit;
    }

    // Find Lecturer in DB
    $stmt = $pdo->prepare("SELECT id, department_id FROM users WHERE full_name = ? AND user_type = 'giangvien'");
    $stmt->execute([$excel_lecturer_name]);
    $lecturer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lecturer) {
        echo json_encode(['success' => false, 'message' => "Giảng viên '$excel_lecturer_name' không tồn tại trong hệ thống"]);
        exit;
    }

    $giangvien_id = $lecturer['id'];
    $lecturer_department_id = $lecturer['department_id'];

    // 4. Process Class Codes from Row 2 onwards (Index 1)
    // Row 1 is headers, data starts at Row 2
    $data_rows = array_slice($rows, 1);

    $classes_to_import = [];
    $errors = [];

    // Prepare statements
    // Find Subject by matching Class Code and get department info
    $findSubject = $pdo->prepare("
        SELECT s.id, s.subject_code, sp.program_code, tp.department_id
        FROM subjects s 
        LEFT JOIN subject_program sp ON s.id = sp.subject_id
        LEFT JOIN training_programs tp ON sp.program_code = tp.program_code
        WHERE ? LIKE CONCAT('%', s.subject_code, '%')
        ORDER BY LENGTH(s.subject_code) DESC
        LIMIT 1
    ");

    // Check existing class_code
    $checkClassCode = $pdo->prepare("
        SELECT id, giangvien_id FROM class_code 
        WHERE class_code = ? AND semester_id = ?
    ");

    // 🔍 PHASE 1: VALIDATE ALL CLASS CODES FIRST (NO INSERTION YET)
    foreach ($data_rows as $index => $row) {
        // Skip header row if it somehow got included
        if ($index === 0 && $row[0] === 'Tên giảng viên') {
            continue;
        }
        
        $class_code = trim($row[1] ?? ''); // Column B (Mã lớp)
        $enrollment = isset($row[2]) ? (int) trim($row[2]) : 0; // Column C (Sỉ số)

        if (empty($class_code)) {
            continue;
        }

        $row_num = $index + 2; // Row number in Excel (data starts at row 2)
        
        // ✅ VALIDATE NGOAIGIO ENROLLMENT LIMIT
        if (stripos($class_code, 'Ngoaigio') !== false && $enrollment > 6) {
            $errors[] = "Dòng $row_num: Lớp Ngoaigio '$class_code' chỉ được phép tối đa 6 sinh viên (hiện tại: $enrollment)";
            continue;
        }

        // 1️⃣ Find Subject
        $findSubject->execute([$class_code]);
        $subject = $findSubject->fetch(PDO::FETCH_ASSOC);

        if (!$subject) {
            $errors[] = "Dòng $row_num: Không tìm thấy môn học nào trong mã lớp '$class_code'";
            continue;
        }

        $subject_id = $subject['id'];
        $program_code = $subject['program_code'];
        $subject_department_id = $subject['department_id'];

        // 🔒 DEPARTMENT VALIDATION
        if ($subject_department_id && $lecturer_department_id && $subject_department_id != $lecturer_department_id) {
            $errors[] = "Dòng $row_num: Giảng viên '$excel_lecturer_name' không thuộc khoa quản lý môn học trong mã lớp '$class_code'";
            continue;
        }

        // 2️⃣ CHECK IF CLASS CODE ALREADY EXISTS
        $checkClassCode->execute([$class_code, $semester_id]);
        $existing = $checkClassCode->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Get the lecturer name who owns this class
            $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
            $stmt->execute([$existing['giangvien_id']]);
            $existing_lecturer = $stmt->fetchColumn();
            
            $errors[] = "Dòng $row_num: Mã lớp '$class_code' đã tồn tại trong hệ thống (được phân công cho: $existing_lecturer)";
            continue;
        }

        // If validation passed, add to import list
        $classes_to_import[] = [
            'class_code' => $class_code,
            'subject_id' => $subject_id,
            'program_code' => $program_code,
            'enrollment' => $enrollment,
            'row_num' => $row_num
        ];
    }

    // ❌ IF THERE ARE ANY ERRORS, REJECT THE ENTIRE IMPORT
    if (!empty($errors)) {
        $error_msg = "Import bị từ chối do có lỗi:\n" . implode("\n", $errors);
        echo json_encode([
            'success' => false,
            'message' => $error_msg,
            'errors' => $errors
        ]);
        exit;
    }

    // ✅ IF NO ERRORS, PROCEED WITH IMPORT
    if (empty($classes_to_import)) {
        echo json_encode([
            'success' => false,
            'message' => 'Không có mã lớp hợp lệ nào để import'
        ]);
        exit;
    }

    // 🔄 PHASE 2: INSERT ALL DATA (TRANSACTION)
    $pdo->beginTransaction();

    try {
        $checkSchedule = $pdo->prepare("
            SELECT id FROM schedules 
            WHERE semester_id = ? AND giangvien_id = ? AND subject_id = ?
        ");

        $insertSchedule = $pdo->prepare("
            INSERT INTO schedules (giangvien_id, semester_id, program_code, subject_id, week_start, week_end, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");

        $insertClassCode = $pdo->prepare("
            INSERT INTO class_code (class_code, subject_id, giangvien_id, semester_id, program_code, enrollment, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        $imported_count = 0;

        foreach ($classes_to_import as $class) {
            // Insert/Update Schedule (Assignment)
            $checkSchedule->execute([$semester_id, $giangvien_id, $class['subject_id']]);
            if (!$checkSchedule->fetch()) {
                $insertSchedule->execute([
                    $giangvien_id, 
                    $semester_id, 
                    $class['program_code'], 
                    $class['subject_id'], 
                    $week_start, 
                    $week_end
                ]);
            }

            // Insert Class Code
            $insertClassCode->execute([
                $class['class_code'],
                $class['subject_id'],
                $giangvien_id,
                $semester_id,
                $class['program_code'],
                $class['enrollment']
            ]);

            $imported_count++;
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => "Import thành công $imported_count mã lớp cho giảng viên '$excel_lecturer_name'",
            'imported' => $imported_count
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi khi lưu dữ liệu: ' . $e->getMessage()
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi xử lý: ' . $e->getMessage()
    ]);
}
