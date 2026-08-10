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

$outlets = \App\Models\Outlet::all()->keyBy(function($o) {
    return strtolower(trim($o->code));
});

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
$empColIdx = array_search('id karyawan', $header);

echo 'Reseller Col: ' . $resellerColIdx . ' | Inbox Col: ' . $inboxColIdx . ' | Ket Col: ' . $ketColIdx . ' | Emp Col: ' . $empColIdx . PHP_EOL;

$counts = [];
$rowNumber = 1;
while ($rowIterator->next()) {
    $rowNumber++;
    $row = [];
    foreach ($rowIterator->current()->getCellIterator() as $cell) {
        $row[] = $cell->getCalculatedValue();
    }
    
    $empText = $empColIdx !== false ? ($row[$empColIdx] ?? '') : '';
    $inboxText = $inboxColIdx !== false ? ($row[$inboxColIdx] ?? '') : '';
    $ketText = $ketColIdx !== false ? ($row[$ketColIdx] ?? '') : '';
    
    $empCode = null;
    if (!empty($empText) && strtolower($empText) !== '<null>') {
        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $empText, $m)) {
            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }
    }
    if (!$empCode && !empty($inboxText)) {
        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $inboxText, $m)) {
            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }
    }
    if (!$empCode && !empty($ketText)) {
        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $ketText, $m)) {
            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
        }
    }

    if ($empCode === 'MS410') {
        $reseller = $resellerColIdx !== false ? trim($row[$resellerColIdx] ?? '') : '';
        echo 'Row ' . $rowNumber . ': MS410 found. Reseller: ' . $reseller . PHP_EOL;
    }
}
