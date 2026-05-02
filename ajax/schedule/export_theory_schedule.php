<?php
require_once '../../vendor/autoload.php';
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

redirectIfNotLoggedIn();
checkPermission(['giangvien', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Invalid request method');
}

$class_code_id = $_POST['class_code_id'] ?? null;
$schedule_json = $_POST['schedule_data'] ?? '[]';
$schedule_data = json_decode($schedule_json, true);

if (!$class_code_id) {
    die('Missing class_code_id');
}

// Fetch class details
$sql = "
    SELECT 
    cc.class_code,
    s.subject_code,
    s.subject_name,
    s.theory_hours,
    s.practice_hours,
    s.credits,
    t.nam_hocky AS semester_name,
    t.short_code AS semester_code,
    t.start_date,
    u.full_name AS lecturer_name,
    d.department_name
    FROM class_code cc
    JOIN subjects s ON cc.subject_id = s.id
    JOIN thoigian_hocky t ON cc.semester_id = t.id_nhhk
    JOIN users u ON cc.giangvien_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE cc.id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$class_code_id]);
$class_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class_info) {
    die('Class not found');
}

// Create Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set default font
$spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(11);

// --- HEADER SECTION ---

// Logo (A1:B3)
$sheet->mergeCells('A1:B3');
$drawing = new Drawing();
$drawing->setName('Logo');
$drawing->setDescription('Logo');
$drawing->setPath('../../img/logo.png'); // Adjust path if needed
$drawing->setCoordinates('A1');
$drawing->setHeight(60);
$drawing->setOffsetX(100);
$drawing->setOffsetY(0);
$drawing->setWorksheet($sheet);

// Title (C1:H3)
$sheet->mergeCells('C1:H3');
$sheet->setCellValue('C1', 'LỊCH TRÌNH GIẢNG DẠY LÝ THUYẾT');
$sheet->getStyle('C1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_GREEN));
$sheet->getStyle('C1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

// Code and Date (I1:J3)
$sheet->mergeCells('I1:J3');
$effective_date = date('d/m/Y', strtotime($class_info['start_date']));
$sheet->setCellValue('I1', "Mã số: BM-DT-22-00\nNgày hiệu lực: " . $effective_date);
$sheet->getStyle('I1')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
$sheet->getStyle('I1')->getFont()->setBold(true);

// Info Rows
// Row 4: Khoa
$sheet->mergeCells('A4:C4');
$sheet->setCellValue('A4', 'Khoa: ' . mb_strtoupper($class_info['department_name'] ?? ''));

// Row 5: Nam hoc, Hoc ky, Tong so gio
$sheet->mergeCells('A5:C5');
$full = $class_info['semester_name']; 
list($nam_hoc, $hoc_ky) = array_map('trim', explode(',', $full));

$sheet->setCellValue('A5', 'Năm học: ' . $nam_hoc);
$sheet->setCellValue('D5', 'Học kỳ: ' . $hoc_ky);

$sheet->setCellValue('I5', 'Tổng số giờ giảng: ' . ($class_info['theory_hours'] + $class_info['practice_hours']));

// Row 6: Ma hoc phan, Ten hoc phan, So gio truc tiep
$sheet->mergeCells('A6:C6');
$sheet->setCellValue('A6', 'Mã số học phần: ' . $class_info['subject_code']);

$sheet->setCellValue('D6', 'Tên học phần: ' . $class_info['subject_name']);
$sheet->getStyle('D6')->getFont()->setBold(true);

$sheet->setCellValue('I6', 'Số giờ giảng trực tiếp: ' . $class_info['theory_hours']); // Theory hours usually

// Row 7: Can bo giang day, Can bo giang day chinh, So gio truc tuyen
$sheet->mergeCells('A7:C7');
$sheet->setCellValue('A7', 'Cán bộ giảng dạy: ' . mb_strtoupper($class_info['lecturer_name']));

$sheet->setCellValue('D7', 'Cán bộ giảng dạy chính: ' . mb_strtoupper($class_info['lecturer_name']));
$sheet->getStyle('D7')->getFont()->setBold(true);

// Online hours logic
$total_online_hours = 0;
foreach ($schedule_data as $item) {
    if (isset($item['online_hours'])) {
        $total_online_hours += floatval($item['online_hours']);
    } elseif (isset($item['note']) && preg_match('/Trực tuyến:\s*([\d\.]+)\s*giờ/i', $item['note'], $matches)) {
        $total_online_hours += floatval($matches[1]);
    }
}

$sheet->setCellValue('I7', 'Số giờ giảng trực tuyến: ' . sprintf('%02d', $total_online_hours));

// --- TABLE HEADER (Row 9-10) ---
// A9:A10 Month
$sheet->mergeCells('A9:A10');
$sheet->setCellValue('A9', 'Tháng');

// B9:B10 Week
$sheet->mergeCells('B9:B10');
$sheet->setCellValue('B9', 'Tuần lễ');

// C9:C10 Content
$sheet->mergeCells('C9:C10');
$sheet->setCellValue('C9', "Tóm tắt nội dung giảng dạy\ntrong tuần\n(trực tiếp và trực tuyến)");

// D9:F9 Time Program
$sheet->mergeCells('D9:F9');
$sheet->setCellValue('D9', 'Thời gian phân theo chương trình');

// D10 Theory
$sheet->setCellValue('D10', "Bài\ngiảng");

// E10 Exercise
$sheet->setCellValue('E10', "Bài\ntập");

// F10 Practice
$sheet->setCellValue('F10', "Thực\nhành");

// G9:H9 Actual Time
$sheet->mergeCells('G9:H9');
$sheet->setCellValue('G9', "Thời gian\nthực tế thực hiện");

// G10:H10 Class Code
$sheet->mergeCells('G10:H10');
$sheet->setCellValue('G10', $class_info['class_code']);

// I9:I10 Preparation
$sheet->mergeCells('I9:I10');
$sheet->setCellValue('I9', "Công việc chuẩn bị\ntrước cho giảng dạy\n(trực tiếp và trực tuyến)");

// J9:J10 Note
$sheet->mergeCells('J9:J10');
$sheet->setCellValue('J9', 'Ghi chú');


// Style Header
$headerStyle = [
    'font' => ['bold' => true, 'size' => 10],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
        'wrapText' => true
    ],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];
$sheet->getStyle('A9:J10')->applyFromArray($headerStyle);

// Set Column Widths
$sheet->getColumnDimension('A')->setWidth(10);
$sheet->getColumnDimension('B')->setWidth(10);
$sheet->getColumnDimension('C')->setWidth(35);
$sheet->getColumnDimension('D')->setWidth(8);
$sheet->getColumnDimension('E')->setWidth(8);
$sheet->getColumnDimension('F')->setWidth(8);
$sheet->getColumnDimension('G')->setWidth(10);
$sheet->getColumnDimension('H')->setWidth(20);
$sheet->getColumnDimension('I')->setWidth(25);
$sheet->getColumnDimension('J')->setWidth(20);
$sheet->getRowDimension(9)->setRowHeight(30);
$sheet->getRowDimension(10)->setRowHeight(40);

// --- DATA ROWS ---
$row = 11;

if (!empty($schedule_data)) {
    foreach ($schedule_data as $item) {
        // Month (A)
        $date_obj = DateTime::createFromFormat('d/m/Y', $item['date_formatted']);
        $month = $date_obj ? $date_obj->format('m') : '';
        $sheet->setCellValue('A' . $row, intval($month));
        
        // Week (B)
        $sheet->setCellValue('B' . $row, $item['week']);
        
        // Content (C)
        $title = str_replace('<br>', "\n", $item['topic_title'] ?? '');
        $sheet->setCellValue('C' . $row, $title);
        
        // Theory Periods (D)
        $sheet->setCellValue('D' . $row, $item['periods']);
        
        // Empty cols E, F
        
        // Actual Time (G:H) - Empty
        $sheet->mergeCells('G' . $row . ':H' . $row);
        
        // Preparation (I) & Note (J)
        $prep_text = "Đề cương + Bài giảng";
        $note_text = $item['note'] ?? '';
        
        // If online hours are present in this row, add "Học liệu số" to preparation
        // Check if note contains "Trực tuyến" or if online_hours > 0
        if ((isset($item['online_hours']) && $item['online_hours'] > 0) || (strpos($note_text, 'Trực tuyến') !== false)) {
             $prep_text .= "\nHọc liệu số";
        }
        
        $sheet->setCellValue('I' . $row, $prep_text);
        $sheet->setCellValue('J' . $row, $note_text);
        
        $sheet->getRowDimension($row)->setRowHeight(-1); // Auto height
        $row++;
    }
}

// Style Data Table
$dataStyle = [
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_CENTER,
        'wrapText' => true
    ]
];
$sheet->getStyle('A11:J' . ($row - 1))->applyFromArray($dataStyle);
$sheet->getStyle('A11:B' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('D11:F' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('I11:J' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Footer (Signatures)
$row += 1;
$sheet->setCellValue('I' . $row, 'Vĩnh Long, ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y'));
$sheet->getStyle('I' . $row)->getFont()->setItalic(true);

$row++;
$sheet->setCellValue('A' . $row, 'Kiểm tra tình hình thực hiện lịch giảng dạy');
$sheet->setCellValue('E' . $row, 'Khoa Công nghệ thông tin');
$sheet->setCellValue('I' . $row, 'Cán bộ giảng dạy');
$sheet->getStyle('A' . $row . ':I' . $row)->getFont()->setBold(true);

$row += 4;
$sheet->setCellValue('A' . $row, 'Người kiểm tra');
$sheet->setCellValue('I' . $row, $class_info['lecturer_name']);
$sheet->getStyle('A' . $row . ':I' . $row)->getFont()->setBold(true);


// Output
$filename = 'Lich_Trinh_Ly_Thuyet_' . $class_info['class_code'] . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
