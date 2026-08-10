<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/../Kelengkapan Data/Beban/JAN 2026.xlsx';

echo "Loading file: $file...\n";
if (!file_exists($file)) {
    echo "File does not exist!\n";
    exit;
}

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
