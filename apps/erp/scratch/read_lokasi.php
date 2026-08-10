<?php
require __DIR__ . '/../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

$spreadsheet = IOFactory::load(__DIR__ . '/../Kelengkapan Data/LOKASI CABANG.xlsx');
$sheet = $spreadsheet->getActiveSheet();
$rows = $sheet->toArray(null, true, true, true);
foreach($rows as $i => $row) {
    echo $i . ': ' . implode(' | ', array_map(fn($v) => (string)$v, array_values($row))) . PHP_EOL;
}
