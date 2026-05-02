<?php
require_once '../../vendor/autoload.php';
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

checkPermission(['admin']);

// Check for giangvien_id to pre-fill name
$giangvien_name = '';
if (isset($_GET['giangvien_id']) && !empty($_GET['giangvien_id'])) {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$_GET['giangvien_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $giangvien_name = $user['full_name'];
    }
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// --- NEW STRUCTURE: Row 1 = Headers, Row 2+ = Data ---

// Row 1: Headers
$sheet->setCellValue('A1', 'Tên giảng viên');
$sheet->setCellValue('B1', 'Mã lớp');
$sheet->setCellValue('C1', 'Sỉ số');

$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4472C4']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
];
$sheet->getStyle('A1:C1')->applyFromArray($headerStyle);

// Row 2+: Sample Data
$sheet->setCellValue('A2', $giangvien_name ?: 'ThS. Phạm Văn An');
$sheet->setCellValue('B2', '261_TH1512_03_Ngoaigio');
$sheet->setCellValue('C2', 6);

$sheet->setCellValue('A3', $giangvien_name ?: 'ThS. Phạm Văn An');
$sheet->setCellValue('B3', 'TH1234');
$sheet->setCellValue('C3', 50);

// Add Data Validation for Enrollment Column (C2:C1000)
// Formula: If class code contains "Ngoaigio", max enrollment is 6, otherwise must be > 0
for ($row = 2; $row <= 1000; $row++) {
    $validation = $sheet->getCell('C' . $row)->getDataValidation();
    $validation->setType(DataValidation::TYPE_CUSTOM);
    $validation->setErrorStyle(DataValidation::STYLE_STOP);
    $validation->setAllowBlank(false);
    $validation->setShowInputMessage(true);
    $validation->setShowErrorMessage(true);
    $validation->setErrorTitle('Lỗi sỉ số');
    $validation->setError('Lớp Ngoaigio chỉ được nhập tối đa 6 sinh viên');
    $validation->setPromptTitle('Nhập sỉ số');
    $validation->setPrompt('Lớp Ngoaigio: tối đa 6 SV. Lớp khác: phải > 0');
    $validation->setFormula1('IF(ISNUMBER(SEARCH("Ngoaigio",B' . $row . ')),AND(C' . $row . '>0,C' . $row . '<=6),C' . $row . '>0)');
}

// Column Widths
$sheet->getColumnDimension('A')->setWidth(25);
$sheet->getColumnDimension('B')->setWidth(30);
$sheet->getColumnDimension('C')->setWidth(15);

// Set filename
$filename = 'Schedule_Import_Template.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
