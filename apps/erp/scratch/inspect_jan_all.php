<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = __DIR__ . '/../Kelengkapan Data/Beban/JAN 2026.xlsx';
if (!file_exists($filePath)) {
    die("File not found at: $filePath\n");
}

$reader = IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);

foreach ($spreadsheet->getSheetNames() as $sheetName) {
    echo "Sheet: $sheetName\n";
    $sheet = $spreadsheet->getSheetByName($sheetName);
    $highestRow = $sheet->getHighestRow();
    $highestColumn = $sheet->getHighestColumn();
    for ($row = 1; $row <= $highestRow; $row++) {
        $rowData = [];
        for ($col = 'A'; $col <= $highestColumn; $col++) {
            $rowData[] = $sheet->getCell($col . $row)->getValue();
        }
        // Print rows that have data
        if (count(array_filter($rowData)) > 0) {
            // Check if it looks like a header or summary
            echo "Row $row: " . implode(" | ", $rowData) . "\n";
        }
    }
}
