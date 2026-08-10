<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$filePath = 'Kelengkapan Data/OtomaX/JANUARI/29 JAN.xlsx';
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

echo 'Headers in 29 JAN.xlsx: ' . implode(' | ', $header) . PHP_EOL;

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
    
    if (str_contains(strtolower($inboxText), '410') || str_contains(strtolower($ketText), '410')) {
        $found++;
        echo 'Row ' . $rowNumber . ' | Reseller: ' . ($row[$resellerColIdx] ?? '') . ' | Inbox: ' . $inboxText . ' | Ket: ' . $ketText . PHP_EOL;
    }
}
echo 'Total ketemu: ' . $found . PHP_EOL;
