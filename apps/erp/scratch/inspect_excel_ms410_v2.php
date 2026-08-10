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
    $header[] = strtolower(trim($cell->getCalculatedValue()));
}

$resellerColIdx = array_search('kode reseller', $header);
$inboxColIdx = array_search('pesan inbox', $header);
$ketColIdx = array_search('keterangan', $header);

$rowNumber = 1;
$found = 0;
while ($rowIterator->next()) {
    $rowNumber++;
    $row = [];
    foreach ($rowIterator->current()->getCellIterator() as $cell) {
        $row[] = $cell->getCalculatedValue();
    }
    
    $inboxText = $inboxColIdx !== false ? ($row[$inboxColIdx] ?? '') : '';
    $ketText = $ketColIdx !== false ? ($row[$ketColIdx] ?? '') : '';
    
    $isMS410 = false;
    if (preg_match('/(?:ms|mst|mz)410/i', $inboxText) || preg_match('/(?:ms|mst|mz)410/i', $ketText)) {
        $isMS410 = true;
    }

    if ($isMS410) {
        $found++;
        $reseller = $resellerColIdx !== false ? trim($row[$resellerColIdx] ?? '') : '';
        echo 'Row ' . $rowNumber . ': MS410 found. Reseller: ' . $reseller . ' | Inbox: ' . $inboxText . ' | Ket: ' . $ketText . PHP_EOL;
    }
}
echo 'Pencarian Selesai. Total ditemukan: ' . $found . PHP_EOL;
