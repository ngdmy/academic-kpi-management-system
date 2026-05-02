<?php
require_once '../../vendor/autoload.php';
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

checkPermission(['truongkhoa']);

$departmentId = $_SESSION['department_id'];
// Although 'Cycle' is less relevant for 'Semester Schedule', we keep it if needed for filtering user validity? 
// But the user requested "Từng giáo viên đã phân công" (Assigned classes), so filtering by Semester Schedule is key.
$semesterId = isset($_GET['semester_id']) ? (int)$_GET['semester_id'] : 0;
// We can use keyword filter for lecturers
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// 1. Get Semester Info
if (!$semesterId) {
    // Default to latest
    $stmtSem = $pdo->query("SELECT id_nhhk, ten_nhhk FROM thoigian_hocky ORDER BY id_nhhk DESC LIMIT 1");
    $sem = $stmtSem->fetch(PDO::FETCH_ASSOC);
    $semesterId = $sem['id_nhhk'];
    $semesterName = $sem['ten_nhhk'];
} else {
    $stmtSem = $pdo->prepare("SELECT nam_hocky FROM thoigian_hocky WHERE id_nhhk = ?");
    $stmtSem->execute([$semesterId]);
    $semesterName = $stmtSem->fetchColumn();
}

// 2. Fetch Lecturers
$where = "u.user_type = 'giangvien' AND u.department_id = ?";
$params = [$departmentId];
if ($keyword) {
    $where .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

$sqlTeachers = "SELECT u.id, u.full_name FROM users u WHERE $where ORDER BY u.full_name ASC";
$stmtTeachers = $pdo->prepare($sqlTeachers);
$stmtTeachers->execute($params);
$teachers = $stmtTeachers->fetchAll(PDO::FETCH_ASSOC);

// 3. Prepare Schedule Query
// We need: Class Code, Subject Name, Enrollment, Periods (Theory/Practice?)
// Note: Logic says "Giờ làm việc LÝ THUYẾT". Usually this implies Theoretical hours conversion.
// We map Subject Hours or Schedule periods? "30 tiết" usually comes from Subject Definition or Class Schedule allocation.
// We'll use `subjects.theory_hours` as base if distinct? Or `class_code.periods`?
// Let's assume `subjects.theory_hours` is what "30 tiết" refers to for 'Giảng dạy lớp'.
// For 'Đồ Án', it's calculated per student.

$sqlSchedule = "
    SELECT 
        cc.class_code,
        cc.enrollment,
        s.subject_name,
        s.subject_code,
        s.theory_hours,
        s.practice_hours
    FROM class_code cc
    JOIN subjects s ON cc.subject_id = s.id
    WHERE cc.giangvien_id = ? AND cc.semester_id = ?
    ORDER BY s.subject_name ASC
";
$stmtSchedule = $pdo->prepare($sqlSchedule);

// 4. Create Spreadsheet with 2 Sheets
$spreadsheet = new Spreadsheet();

// Helper function to create a sheet
function createSheet($spreadsheet, $sheetIndex, $sheetTitle, $semesterName, $teachers, $stmtSchedule, $semesterId, $filterType) {
    global $pdo;
    
    if ($sheetIndex > 0) {
        $spreadsheet->createSheet($sheetIndex);
    }
    $sheet = $spreadsheet->getSheet($sheetIndex);
    $sheet->setTitle($sheetTitle);
    
    // Set Fonts
    $sheet->getParent()->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(11);
    
    // --- Header Rows ---
    $sheet->mergeCells('A1:G1');
    $sheet->setCellValue('A1', "TRƯỜNG ĐẠI HỌC SPKT VĨNH LONG\nKHOA CÔNG NGHỆ THÔNG TIN");
    $sheet->getStyle('A1')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A1')->getFont()->setBold(true);
    
    // Row 2: Title
    $sheetTypeText = ($filterType === 'theory') ? 'LÝ THUYẾT' : 'THỰC HÀNH';
    $sheet->mergeCells('A2:G2');
    $sheet->setCellValue('A2', "BẢNG KÊ GIỜ LÀM VIỆC {$sheetTypeText} QUY RA GIỜ CHUẨN\n" . mb_strtoupper($semesterName, 'UTF-8'));
    $sheet->getStyle('A2')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
    $sheet->getRowDimension(2)->setRowHeight(40);
    
    // Row 4: Table Headers
    $headers = [
        'A' => 'STT',
        'B' => 'Cán bộ giảng dạy',
        'C' => 'Công việc',
        'D' => 'Hệ số',
        'E' => 'Quy ra giờ chuẩn',
        'F' => 'Số giờ Đại học',
        'G' => 'Ghi chú'
    ];
    $row = 4;
    foreach ($headers as $col => $text) {
        $sheet->setCellValue($col . $row, $text);
    }
    // Header Style
    $sheet->getStyle("A$row:G$row")->getFont()->setBold(true);
    $sheet->getStyle("A$row:G$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle("A$row:G$row")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getRowDimension($row)->setRowHeight(30);
    
    // Column Widths
    $sheet->getColumnDimension('A')->setWidth(5);
    $sheet->getColumnDimension('B')->setWidth(25);
    $sheet->getColumnDimension('C')->setWidth(45);
    $sheet->getColumnDimension('D')->setWidth(8);
    $sheet->getColumnDimension('E')->setWidth(20);
    $sheet->getColumnDimension('F')->setWidth(12);
    $sheet->getColumnDimension('G')->setWidth(15);
    
    // --- Data Loop ---
    $row++;
    $stt = 1;
    
    foreach ($teachers as $teacher) {
        $tId = $teacher['id'];
        $stmtSchedule->execute([$tId, $semesterId]);
        $allClasses = $stmtSchedule->fetchAll(PDO::FETCH_ASSOC);
        
        // Filter classes based on type
        $classes = [];
        foreach ($allClasses as $cls) {
            $code = $cls['class_code'];
            $hasBT = (stripos($code, '_BT_') !== false || stripos($code, '_BT') !== false);
            
            if ($filterType === 'theory' && !$hasBT) {
                $classes[] = $cls;
            } elseif ($filterType === 'practice' && $hasBT) {
                $classes[] = $cls;
            }
        }
        
        if (empty($classes)) continue;
        
        $startRow = $row;
        $totalHours = 0;
        
        // Output Teacher Name
        $sheet->setCellValue('A' . $row, $stt);
        $sheet->setCellValue('B' . $row, $teacher['full_name']);
        
        foreach ($classes as $index => $cls) {
            $subjectName = $cls['subject_name'];
            $code = $cls['class_code']; 
            $enrollment = (int)$cls['enrollment'];
            
            // Determine Type
            $lowerName = mb_strtolower($subjectName, 'UTF-8');
            $isProject = strpos($lowerName, 'đồ án') !== false;
            $isThesis = strpos($lowerName, 'khóa luận') !== false;
            
            $workName = "";
            $coeff = "";
            $formula = "";
            $hours = 0;
            $note = "";
            
            if ($isProject) {
                $workName = "Hướng dẫn đồ án " . $code;
                $factor = 3; 
                $coeff = "";
                $hours = $factor * $enrollment;
                $formula = "{$factor} tiết * {$enrollment} ĐA";
                $note = "$enrollment ĐA";
            } elseif ($isThesis) {
                $workName = "Hướng dẫn khóa luận " . $code;
                $factor = 15;
                $coeff = "";
                $hours = $factor * $enrollment;
                $formula = "{$factor} tiết * {$enrollment} KLTN";
                $note = "$enrollment KL";
            } else {
                // Normal Teaching
                $workName = "Giảng dạy lớp " . $code;
                $baseHours = (int)$cls['theory_hours'];
                if ($baseHours == 0) $baseHours = 30;
                
                $calculatedCoeff = 0;
                if ($enrollment >= 50) {
                     $calculatedCoeff = (floor($enrollment / 10) - 4) * 0.1;
                     $calculatedCoeff = round($calculatedCoeff, 1);
                }
                
                $coeff = ($calculatedCoeff > 0) ? $calculatedCoeff : ""; 
                
                if ($calculatedCoeff > 0) {
                     $hours = $baseHours * $calculatedCoeff;
                     $formula = "{$baseHours} tiết * {$calculatedCoeff}";
                } else {
                     $hours = 0; 
                     $formula = ""; 
                }
                
                $note = "$enrollment SV";
            }
            
            // Print Row
            if ($index > 0) {
                $sheet->setCellValue('A' . $row, '');
                $sheet->setCellValue('B' . $row, '');
            }
            
            $sheet->setCellValue('C' . $row, $workName);
            $sheet->setCellValue('D' . $row, $coeff);
            $sheet->setCellValue('E' . $row, $formula);
            $sheet->setCellValue('F' . $row, $hours > 0 ? $hours : '');
            $sheet->setCellValue('G' . $row, $note);
            
            // Alignments
            $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            
            $totalHours += $hours;
            $row++;
        }
        
        // Total Row
        $sheet->setCellValue('C' . $row, 'Tổng cộng');
        $sheet->setCellValue('F' . $row, $totalHours);
        
        // Style Total Row
        $sheet->getStyle("A$row:G$row")->getFont()->setBold(true);
        $sheet->getStyle("A$row:G$row")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD3D3D3');
        $sheet->getStyle('C'. $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F'. $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Merge STT and Name for the block
        if ($row - 1 > $startRow) {
            $sheet->mergeCells("A$startRow:A" . ($row - 1));
            $sheet->mergeCells("B$startRow:B" . ($row - 1));
            $sheet->getStyle("A$startRow:A" . ($row - 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B$startRow:B" . ($row - 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B$startRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $sheet->getStyle("A$startRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B$startRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        
        $row++;
        $stt++;
    }
    
    // Borders for all data
    $lastRow = $row - 1;
    $sheet->getStyle("A4:G$lastRow")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
}

// Create Sheet 1: Theory (Lý thuyết - no BT)
createSheet($spreadsheet, 0, 'Lý thuyết', $semesterName, $teachers, $stmtSchedule, $semesterId, 'theory');

// Create Sheet 2: Practice (Thực hành - has BT)
createSheet($spreadsheet, 1, 'Thực hành', $semesterName, $teachers, $stmtSchedule, $semesterId, 'practice');

// Set active sheet to first one
$spreadsheet->setActiveSheetIndex(0);

// Output
$filename = 'Bang_ke_gio_chuan_' . date('Ymd_His') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>
