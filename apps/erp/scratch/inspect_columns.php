<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$filePath = 'Kelengkapan Data/OtomaX/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';
$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);
$sheet = $spreadsheet->getActiveSheet();

$rowIterator = $sheet->getRowIterator();
$rowIterator->rewind();
$headerRow = $rowIterator->current();
$header = [];
foreach ($headerRow->getCellIterator() as $cell) {
    $header[] = $cell->getCalculatedValue();
}

$rowIterator->next();
$firstDataRow = $rowIterator->current();
$firstData = [];
foreach ($firstDataRow->getCellIterator() as $cell) {
    $firstData[] = $cell->getCalculatedValue();
}

foreach($header as $idx => $name) {
    echo $idx . ': ' . $name . ' => Value: ' . ($firstData[$idx] ?? 'NULL') . PHP_EOL;
}
