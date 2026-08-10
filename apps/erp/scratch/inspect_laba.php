<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$filePath = 'Kelengkapan Data/Tarik Tunai/TARIK TUNAI JAN 2026.xlsx';

if (!file_exists($filePath)) {
    die("File tidak ditemukan.\n");
}

$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(false); // agar formulanya terbaca
$spreadsheet = $reader->load($filePath);
$sheet = $spreadsheet->getActiveSheet();

$formulaCount = 0;
$valueCount = 0;
$totalRows = 0;

$sumValue = 0;
$sumCalculated = 0;

foreach ($sheet->getRowIterator() as $idx => $row) {
    if ($idx === 1) continue; // Skip header
    
    $cell = $sheet->getCell('I' . $idx); // Column I is index 8
    $val = $cell->getValue();
    $calc = $cell->getCalculatedValue();
    
    $totalRows++;
    
    if (strpos((string)$val, '=') === 0) {
        $formulaCount++;
    } else {
        $valueCount++;
    }
    
    $sumValue += (float)$val;
    $sumCalculated += (float)$calc;
}

echo "Total data rows checked: {$totalRows}\n";
echo "Rows with formulas: {$formulaCount}\n";
echo "Rows with static values: {$valueCount}\n";
echo "Sum of raw values: " . number_format($sumValue, 2, ',', '.') . "\n";
echo "Sum of calculated values: " . number_format($sumCalculated, 2, ',', '.') . "\n";
