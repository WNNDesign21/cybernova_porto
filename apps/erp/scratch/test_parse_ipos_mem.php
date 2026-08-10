<?php
ini_set('memory_limit', '2048M');
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Maatwebsite\Excel\Facades\Excel;

$file = __DIR__ . '/../Kelengkapan Data/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';

echo "Parsing file with 2GB memory limit...\n";

try {
    $array = Excel::toArray(new class implements \Maatwebsite\Excel\Concerns\ToArray {
        public function array(array $array) { return $array; }
    }, $file);
    
    $rows = $array[0] ?? [];
    echo "Total rows: " . count($rows) . "\n";
    $header = $rows[0] ?? [];
    echo "Header: " . implode(" | ", $header) . "\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
