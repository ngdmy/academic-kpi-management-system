<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

checkPermission(['admin', 'truongkhoa']);

// Create new Spreadsheet object
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$spreadsheet->getProperties()->setCreator('KPI Management System')
    ->setLastModifiedBy('KPI Management System')
    ->setTitle('Sample Topic Import')
    ->setSubject('Sample Topic Import')
    ->setDescription('Sample Excel file for importing subject topics.');

// --- Set Header Structure ---

// A1: Mã môn học label
$sheet->setCellValue('A1', 'Mã môn học');
$sheet->getStyle('A1')->getFont()->setBold(true);

// B1: Empty for user input (Subject Code)
// Optional: Add a comment or note
$sheet->getComment('B1')->getText()->createTextRun('Nhập mã học phần vào ô này (VD: TH123)');

// Row 3 Headers
$sheet->setCellValue('A3', 'Tên đề mục');
$sheet->setCellValue('B3', 'Lý thuyết');
$sheet->setCellValue('C3', 'Thực hành');

// Style Row 3
$headerStyle = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
    ],
    'fill' => [
        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
        'startColor' => ['argb' => 'FFE0E0E0'],
    ],
];
$sheet->getStyle('A1:B1')->applyFromArray($headerStyle);
$sheet->getStyle('A3:C3')->applyFromArray($headerStyle);

// Set column widths
$sheet->getColumnDimension('A')->setWidth(30);
$sheet->getColumnDimension('B')->setWidth(70);
$sheet->getColumnDimension('C')->setWidth(70);

// Redirect output to a client’s web browser (Xlsx)
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="mau_nhap_de_muc.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
