<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/../Kelengkapan Data/LAPORAN ADMIN AKUTANSI 2026 v1.xlsx';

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
    if ($count >= 20) {
        break;
    }
}

foreach ($rows as $index => $row) {
    echo "Row " . ($index + 1) . ": " . implode(" | ", array_slice($row, 0, 10)) . "\n";
}
