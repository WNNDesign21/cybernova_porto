<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = __DIR__ . '/../Kelengkapan Data/Beban/JAN 2026.xlsx';

$reader = IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);

$sheet = $spreadsheet->getActiveSheet();
$highestRow = $sheet->getHighestRow();
$highestColumn = $sheet->getHighestColumn();
echo "Highest Row: $highestRow\n";
for ($row = $highestRow - 10; $row <= $highestRow; $row++) {
    $rowData = [];
    for ($col = 'A'; $col <= $highestColumn; $col++) {
        $rowData[] = $sheet->getCell($col . $row)->getValue();
    }
    echo "Row $row: " . implode(" | ", $rowData) . "\n";
}
