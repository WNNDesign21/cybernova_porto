<?php
ini_set('memory_limit', '1024M');
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = __DIR__ . '/../Kelengkapan Data/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';

echo "Parsing file efficiently...\n";

try {
    $reader = IOFactory::createReaderForFile($file);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($file);
    $sheet = $spreadsheet->getActiveSheet();
    
    $totalRows = 0;
    foreach ($sheet->getRowIterator() as $row) {
        $totalRows++;
        if ($totalRows % 5000 === 0) {
            echo "Read $totalRows rows...\n";
        }
    }
    echo "Done! Total rows: $totalRows\n";
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
