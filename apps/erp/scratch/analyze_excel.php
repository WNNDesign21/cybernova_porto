<?php
require 'vendor/autoload.php';

$filePath = 'Kelengkapan Data/IPOS/IPOS Detail Produk/LAP PENJUALAN PER SALES MEI TGL15 (1).xls';
$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);
$sheet = $spreadsheet->getActiveSheet();

$totalQty = 0;
$totalRows = 0;
$emptyRows = 0;
$zeroPriceRows = 0;

foreach ($sheet->getRowIterator() as $index => $row) {
    if ($index === 1) continue; // Skip header
    
    $cells = [];
    foreach ($row->getCellIterator() as $cell) {
        $cells[] = $cell->getCalculatedValue();
    }
    
    if (empty($cells[0])) {
        $emptyRows++;
        continue;
    }
    
    $qty = isset($cells[5]) ? (int)$cells[5] : 0;
    $price = isset($cells[6]) ? (float)$cells[6] : 0.0;
    
    if ($price == 0) {
        $zeroPriceRows++;
        echo 'Row ' . $index . ' has 0 price. Code: ' . $cells[0] . ', Item: ' . $cells[2] . ', Qty: ' . $qty . ', Price: ' . $price . PHP_EOL;
        continue;
    }
    
    $totalQty += $qty;
    $totalRows++;
}

echo 'Total Qty: ' . $totalQty . PHP_EOL;
echo 'Total Rows: ' . $totalRows . PHP_EOL;
echo 'Empty: ' . $emptyRows . PHP_EOL;
echo 'Zero Price: ' . $zeroPriceRows . PHP_EOL;
