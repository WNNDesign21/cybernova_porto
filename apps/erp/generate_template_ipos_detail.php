<?php

require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('IPOS Detail Produk');

// Header row
$headers = ['KODE SALES', 'NAMA SALES', 'KODE ITEM', 'NAMA ITEM', 'JENIS', 'MEREK', 'QTY', 'Total Harga'];
foreach ($headers as $i => $h) {
    $col = chr(65 + $i);
    $sheet->setCellValue($col . '1', $h);
}

// Header style
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E40AF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBFDBFE']]],
];
$sheet->getStyle('A1:H1')->applyFromArray($headerStyle);

// Contoh data
$examples = [
    ['MS005', 'MIMIN', '0095', 'V ISAT 5GB/8GB', 'OPERATOR', 'OP INDOSAT', 472, '4.490.000'],
    ['MS005', 'MIMIN', '0942', 'V ISAT 2,5GB 5D', 'CLOSING', 'CLOSING', 411, '5.613.000'],
    ['MS005', 'MIMIN', '101187', 'V ISAT 3,5GB 5D', 'OPERATOR', 'OP INDOSAT', 123, '1.812.750'],
    ['MS005', 'MIMIN', '168', 'V AIGO M 2,5GB', 'OPERATOR', 'OP AXIS', 117, '1.514.250'],
    ['MS005', 'MIMIN', '101205', 'V AIGO M 2,5GB', 'OPERATOR', 'OP AXIS', 89, '1.039.000'],
];

foreach ($examples as $r => $row) {
    foreach ($row as $c => $val) {
        $col = chr(65 + $c);
        $sheet->setCellValue($col . ($r + 2), $val);
    }
}

// Row style alternating
$oddStyle = [
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFAFAFA']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
];
$evenStyle = [
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF0F9FF']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBAE6FD']]],
    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
];

for ($i = 2; $i <= 6; $i++) {
    $sheet->getStyle("A{$i}:H{$i}")->applyFromArray($i % 2 == 0 ? $evenStyle : $oddStyle);
    $sheet->getRowDimension($i)->setRowHeight(18);
}

// Catatan section
$sheet->setCellValue('A8', 'CATATAN PENGISIAN:');
$sheet->getStyle('A8')->getFont()->setBold(true)->setSize(11);
$sheet->getStyle('A8')->getFont()->getColor()->setARGB('FF1E40AF');

$notes = [
    9  => '• Kolom A (KODE SALES): Kode karyawan format MSxxx — contoh: MS005',
    10 => '• Kolom E (JENIS): Kategori item — contoh: OPERATOR, CLOSING, WOOK, ANTI GORES, softcase',
    11 => '• Kolom G (QTY): Jumlah item terjual dalam angka bulat (contoh: 472)',
    12 => '• Kolom H (Total Harga): Total harga jual dalam Rupiah (contoh: 4.490.000 atau 4490000)',
    13 => '• Baris header (baris 1) wajib ada dan TIDAK boleh diubah urutan kolomnya',
];
foreach ($notes as $row => $note) {
    $sheet->setCellValue("A{$row}", $note);
    $sheet->getStyle("A{$row}")->getFont()->setSize(10)->setItalic(true);
    $sheet->getStyle("A{$row}")->getFont()->getColor()->setARGB('FF374151');
    $sheet->mergeCells("A{$row}:H{$row}");
}

// Column widths
$widths = ['A' => 16, 'B' => 18, 'C' => 16, 'D' => 28, 'E' => 16, 'F' => 18, 'G' => 10, 'H' => 18];
foreach ($widths as $col => $w) {
    $sheet->getColumnDimension($col)->setWidth($w);
}
$sheet->getRowDimension(1)->setRowHeight(24);

$writer = new Xlsx($spreadsheet);
$writer->save(__DIR__ . '/public/template_ipos_detail_produk.xlsx');
echo 'Template berhasil dibuat: public/template_ipos_detail_produk.xlsx' . PHP_EOL;
