<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/../Kelengkapan Data/IPOS/IPOS JAN 2026.xlsx';

echo "Loading file: $file...\n";
$reader = IOFactory::createReaderForFile($file);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($file);

echo "Sheet Names:\n";
$sheetNames = $spreadsheet->getSheetNames();
foreach ($sheetNames as $idx => $name) {
    echo "- [$idx] $name\n";
}

foreach ($sheetNames as $sheetName) {
    echo "\n-----------------------------------------\n";
    echo "Sheet: $sheetName\n";
    $sheet = $spreadsheet->getSheetByName($sheetName);
    
    // Read first 15 rows
    $rows = [];
    $count = 0;
    foreach ($sheet->getRowIterator() as $row) {
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);
        $cells = [];
        foreach ($cellIterator as $cell) {
            $cells[] = $cell->getValue();
        }
        $rows[] = $cells;
        $count++;
        if ($count >= 15) {
            break;
        }
    }
    
    foreach ($rows as $index => $row) {
        // filter out null values at the end to keep printout clean
        $trimmedRow = array_values(array_filter($row, fn($v) => $v !== null));
        if (empty($trimmedRow)) continue;
        echo "Row $index: " . implode(" | ", array_slice($row, 0, 15)) . "\n";
    }
}
