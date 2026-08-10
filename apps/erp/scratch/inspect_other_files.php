<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$files = [
    __DIR__ . '/../Kelengkapan Data/Test IPOS 1 Januari 2026.xlsx',
    __DIR__ . '/../Kelengkapan Data/TRX 21 JUNI 2026.xlsx',
];

foreach ($files as $filePath) {
    if (!file_exists($filePath)) {
        echo "File not found: " . basename($filePath) . "\n";
        continue;
    }
    echo "=== FILE: " . basename($filePath) . " ===\n";
    $reader = IOFactory::createReaderForFile($filePath);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($filePath);
    foreach ($spreadsheet->getSheetNames() as $sheetName) {
        echo "  Sheet: $sheetName\n";
        $sheet = $spreadsheet->getSheetByName($sheetName);
        $highestRow = min(5, $sheet->getHighestRow());
        $highestColumn = $sheet->getHighestColumn();
        for ($row = 1; $row <= $highestRow; $row++) {
            $rowData = [];
            for ($col = 'A'; $col <= 'H'; $col++) {
                $rowData[] = $sheet->getCell($col . $row)->getValue();
            }
            if (count(array_filter($rowData)) > 0) {
                echo "    Row $row: " . implode(" | ", $rowData) . "\n";
            }
        }
    }
}
