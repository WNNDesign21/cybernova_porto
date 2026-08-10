<?php
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$dir = "d:/MitraSubur/Kelengkapan Data/Aturan/";
$files = glob($dir . "*.xlsx");

foreach ($files as $file) {
    echo "\n==================================================\n";
    echo "FILE: " . basename($file) . "\n";
    try {
        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        
        echo "Total Rows: " . count($rows) . "\n";
        echo "Headers (Row 1):\n";
        print_r($rows[1] ?? []);
        
        echo "Sample Row 2:\n";
        print_r($rows[2] ?? []);
        
        echo "Sample Row 3:\n";
        print_r($rows[3] ?? []);
    } catch (\Exception $e) {
        echo "Error reading file: " . $e->getMessage() . "\n";
    }
}
