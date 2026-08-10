<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$filePath = __DIR__ . '/../Kelengkapan Data/DASAR TARGET KPI TOKO PER HARI.xlsx';

if (!file_exists($filePath)) {
    die("File not found: $filePath\n");
}

$spreadsheet = IOFactory::load($filePath);
$sheet = $spreadsheet->getActiveSheet();
$rows = $sheet->toArray(null, true, true, true);

echo "=== KPI Target Excel Data Dump ===\n";
foreach ($rows as $index => $row) {
    echo "Row $index: " . json_encode($row) . "\n";
}
