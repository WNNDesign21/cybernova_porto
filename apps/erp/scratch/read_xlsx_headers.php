<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/../Kelengkapan Data/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';

echo "Loading file: $file...\n";
$spreadsheet = IOFactory::load($file);
$sheet = $spreadsheet->getActiveSheet();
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
    echo "Row $index: " . implode(" | ", array_slice($row, 0, 15)) . "\n";
}
