<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$filePath = 'Kelengkapan Data/OtomaX/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';
if (!file_exists($filePath)) {
    echo 'File tidak ditemukan' . PHP_EOL;
    exit;
}

$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);
$sheet = $spreadsheet->getActiveSheet();

$header = [];
foreach ($sheet->getRowIterator() as $row) {
    $cellIterator = $row->getCellIterator();
    $cellIterator->setIterateOnlyExistingCells(false);
    foreach ($cellIterator as $cell) {
        $header[] = $cell->getCalculatedValue();
    }
    break;
}

echo 'Header excel: ' . implode(' | ', $header) . PHP_EOL;
