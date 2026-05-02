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
$sheet->mergeCells('C1:G3');
$sheet->setCellValue('C1', 'HỆ THỐNG CÁC BÀI HỌC THỰC HÀNH');
$sheet->getStyle('C1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLUE));
$sheet->getStyle('C1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

// Code and Date (I1:J3)
$sheet->mergeCells('H1:I3');
$effective_date = date('d/m/Y', strtotime($class_info['start_date']));
$sheet->setCellValue('H1', "Mã số: BM-DT-23-00\nNgày hiệu lực:\n" . $effective_date);
$sheet->getStyle('H1')->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
$sheet->getStyle('H1')->getFont()->setBold(true);

// Info Rows
// Row 4: Khoa
$sheet->mergeCells('A4:B4');
$sheet->setCellValue('A4', 'Khoa: ' . mb_strtoupper($class_info['department_name'] ?? ''));

// Row 5: Nam hoc, Hoc ky, Tong so gio
$sheet->mergeCells('A5:B5');
$full = $class_info['semester_name']; 
list($nam_hoc, $hoc_ky) = array_map('trim', explode(',', $full));

$sheet->setCellValue('A5', 'Năm học: ' . $nam_hoc);
$sheet->setCellValue('D5', 'Học kỳ: ' . $hoc_ky);

$sheet->setCellValue('F5', 'Tổng số giờ giảng: ' . ($class_info['theory_hours'] + $class_info['practice_hours']));

// Row 6: Ma hoc phan, Ten hoc phan, So gio truc tiep
$sheet->mergeCells('A6:B6');
$sheet->setCellValue('A6', 'Mã số học phần: ' . $class_info['subject_code']);

$sheet->setCellValue('D6', 'Tên học phần: ' . $class_info['subject_name']);
$sheet->getStyle('D6')->getFont()->setBold(true);

$sheet->setCellValue('F6', 'Số giờ giảng trực tiếp: ' . $class_info['practice_hours']); // Assuming practice schedule shows practice hours

// Row 7: Can bo giang day, Can bo giang day chinh, So gio truc tuyen
$sheet->mergeCells('A7:B7');
$sheet->setCellValue('A7', 'Cán bộ giảng dạy: ' . mb_strtoupper($class_info['lecturer_name']));

$sheet->setCellValue('D7', 'Cán bộ giảng dạy chính: ' . mb_strtoupper($class_info['lecturer_name']));

// Online hours logic
$total_online_hours = 0;
foreach ($schedule_data as $item) {
    if (isset($item['online_hours'])) {
        $total_online_hours += floatval($item['online_hours']);
    } elseif (isset($item['note']) && preg_match('/Trực tuyến:\s*([\d\.]+)\s*giờ/i', $item['note'], $matches)) {
        $total_online_hours += floatval($matches[1]);
    }
}

$sheet->setCellValue('F7', 'Số giờ giảng trực tuyến: ' . sprintf('%02d', $total_online_hours));

// --- TABLE HEADER (Row 9-10) ---
$headers = [
    'A' => 'TT',
    'B' => 'TÊN ĐỀ MỤC TRONG CHƯƠNG TRÌNH',
    'C' => 'SỐ GIỜ QUY ĐỊNH CỦA ĐỀ MỤC',
    'D' => 'THỨ TỰ BÀI HỌC ĐỂ THỰC HIỆN',
    'E' => 'NỘI DUNG VÀ YÊU CẦU CỦA BÀI HỌC',
    'F' => 'THỜI GIAN THỰC HIỆN',
    'G' => 'GHI CHÚ',
    'H' => 'Ngày bắt đầu',
    'I' => 'Tuần bắt đầu'
];

foreach ($headers as $col => $text) {
    $sheet->mergeCells($col . '9:' . $col . '10');
    $sheet->setCellValue($col . '9', $text);
}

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
$sheet->getStyle('A9:I10')->applyFromArray($headerStyle);

// Set Column Widths
$sheet->getColumnDimension('A')->setWidth(5);
$sheet->getColumnDimension('B')->setWidth(35);
$sheet->getColumnDimension('C')->setWidth(10);
$sheet->getColumnDimension('D')->setWidth(10);
$sheet->getColumnDimension('E')->setWidth(40);
$sheet->getColumnDimension('F')->setWidth(15);
$sheet->getColumnDimension('G')->setWidth(15);
$sheet->getColumnDimension('H')->setWidth(15);
$sheet->getColumnDimension('I')->setWidth(10);
$sheet->getRowDimension(10)->setRowHeight(50);

// --- DATA ROWS ---
$row = 11;
$stt = 1;

if (!empty($schedule_data)) {
    foreach ($schedule_data as $item) {
        $sheet->setCellValue('A' . $row, $stt);
        
        // Topic Title (B)
        // Convert <br> to newline
        $title = str_replace('<br>', "\n", $item['topic_title'] ?? '');
        $sheet->setCellValue('B' . $row, $title);
        
        // Hours (C) - Periods per session
        $sheet->setCellValue('C' . $row, $item['periods'] ?? 6);
        
        // Order (D) - Just using STT for now or week? User said "THỨ TỰ BÀI HỌC". Let's use STT.
        $sheet->setCellValue('D' . $row, $stt); // Or maybe empty?
        
        // Content (E)
        $content = str_replace('<br>', "\n", $item['topic_content'] ?? '');
        $sheet->setCellValue('E' . $row, $content);
        
        // Time (F) - "Tuần X"
        $sheet->setCellValue('F' . $row, 'Tuần ' . ($item['week'] ?? ''));
        
        // Note (G)
        $sheet->setCellValue('G' . $row, $item['note'] ?? '');
        
        // Start Date (H)
        $date = $item['date_formatted'] ?? '';
        $sheet->setCellValue('H' . $row, $date);
        
        // Start Week (I)
        $sheet->setCellValue('I' . $row, $item['week'] ?? '');
        
        $sheet->getRowDimension($row)->setRowHeight(-1); // Auto height
        $row++;
        $stt++;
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
$sheet->getStyle('A11:I' . ($row - 1))->applyFromArray($dataStyle);
$sheet->getStyle('A11:A' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('C11:D' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('F11:I' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Footer (Signatures)
$row += 2;
$sheet->setCellValue('F' . $row, 'Vĩnh Long, ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y'));
$sheet->getStyle('F' . $row)->getFont()->setItalic(true);

$row++;
$sheet->setCellValue('A' . $row, 'Kiểm tra tình hình thực hiện lịch giảng dạy');
$sheet->setCellValue('D' . $row, 'Khoa Công nghệ thông tin');
$sheet->setCellValue('F' . $row, 'Cán bộ giảng dạy');
$sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);

$row += 4;
$sheet->setCellValue('A' . $row, 'Người kiểm tra');
$sheet->setCellValue('F' . $row, $class_info['lecturer_name']);
$sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);


// Output
$filename = 'Lich_Trinh_Thuc_Hanh_' . $class_info['class_code'] . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
