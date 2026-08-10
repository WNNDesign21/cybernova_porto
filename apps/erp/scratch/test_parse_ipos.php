<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

$file = __DIR__ . '/../Kelengkapan Data/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';
$filename = basename($file);

echo "Parsing file: $filename\n";

try {
    $array = Excel::toArray(new class implements \Maatwebsite\Excel\Concerns\ToArray {
        public function array(array $array) { return $array; }
    }, $file);
    
    $rows = $array[0] ?? [];
    echo "Total rows: " . count($rows) . "\n";
    $header = $rows[0] ?? [];
    
    // Detect format
    $isTrxx = false;
    $inboxColIndex = -1;
    $ketColIndex = -1;
    $empColIndex = -1;
    $priceColIndex = -1;
    $produkColIndex = -1;
    $dateColIndex = -1;
    $labaColIndex = -1;
    
    foreach ($header as $idx => $colName) {
        $colClean = strtolower(trim($colName));
        if ($colClean === 'pesan inbox') {
            $isTrxx = true;
            $inboxColIndex = $idx;
        } elseif ($colClean === 'keterangan') {
            $ketColIndex = $idx;
        } elseif ($colClean === 'id karyawan') {
            $empColIndex = $idx;
            $isTrxx = true;
        } elseif ($colClean === 'hrg. jual' || $colClean === 'harga jual') {
            $priceColIndex = $idx;
        } elseif ($colClean === 'produk') {
            $produkColIndex = $idx;
        } elseif ($colClean === 'tgl. entri' || $colClean === 'tanggal') {
            $dateColIndex = $idx;
        } elseif ($colClean === 'laba') {
            $labaColIndex = $idx;
        }
    }
    
    echo "Is TRXX: " . ($isTrxx ? 'Yes' : 'No') . "\n";
    echo "Inbox col index: $inboxColIndex\n";
    echo "Date col index: $dateColIndex\n";
    
    $dataRows = array_slice($rows, 1);
    
    $totalQty = 0;
    $totalAmount = 0;
    $totalLaba = 0;
    
    foreach ($dataRows as $idx => $row) {
        if ($isTrxx) {
            $inboxText = $inboxColIndex !== -1 ? ($row[$inboxColIndex] ?? '') : '';
            $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
            $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
            
            $totalQty += 1;
            $totalAmount += $price;
            $totalLaba += $laba;
        }
    }
    
    echo "Parsed counts:\n";
    echo "Total Qty: $totalQty\n";
    echo "Total Amount: $totalAmount\n";
    echo "Total Laba: $totalLaba\n";
    
} catch (\Exception $e) {
    echo "Error parsing: " . $e->getMessage() . "\n";
}
