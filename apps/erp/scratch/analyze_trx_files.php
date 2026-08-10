<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;

class GenericImport implements ToArray {
    public function array(array $array) { return $array; }
}

$file11 = __DIR__ . '/../Kelengkapan Data/TRXX 11 JUNI.xlsx';
$file21 = __DIR__ . '/../Kelengkapan Data/TRX 21 JUNI 2026.xlsx';

function analyzeExcel($filePath, $name) {
    if (!file_exists($filePath)) {
        echo "File $name not found at: $filePath\n";
        return;
    }
    echo "=== ANALYZING: $name ===\n";
    $data = Excel::toArray(new GenericImport, $filePath);
    $sheet = $data[0] ?? [];
    if (empty($sheet)) {
        echo "Sheet is empty.\n";
        return;
    }
    echo "Total rows: " . count($sheet) . "\n";
    
    // Print first 5 rows to see headers and structure
    for ($i = 0; $i < min(5, count($sheet)); $i++) {
        echo "Row $i: ";
        print_r($sheet[$i]);
    }
    echo "\n";
}

analyzeExcel($file11, "TRXX 11 JUNI.xlsx");
analyzeExcel($file21, "TRX 21 JUNI 2026.xlsx");
