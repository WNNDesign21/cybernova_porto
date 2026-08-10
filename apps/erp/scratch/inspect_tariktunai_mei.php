<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Outlet;

$filePath = 'Kelengkapan Data/Tarik Tunai/TARIK TUNAI MARET 2026.xlsx';
if (!file_exists($filePath)) {
    echo "File tidak ditemukan\n";
    exit(1);
}

$reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($filePath);
$sheet = $spreadsheet->getActiveSheet();

$rows = [];
foreach ($sheet->getRowIterator() as $row) {
    $cellIterator = $row->getCellIterator();
    $cellIterator->setIterateOnlyExistingCells(false);
    $cells = [];
    foreach ($cellIterator as $cell) {
        $cells[] = $cell->getCalculatedValue();
    }
    $rows[] = $cells;
}

$dataRows = array_slice($rows, 1);
$outlets = Outlet::all()->keyBy(function($o) {
    return strtolower(trim($o->code));
});

$totalRows = 0;
$totalLaba = 0.0;
$typos = [];
$uniqueOutletsFound = [];

foreach ($dataRows as $idx => $r) {
    $price = isset($r[3]) ? (float)$r[3] : 0.0;
    
    // Lewati baris kosong / baris header kosong di excel
    if ($price == 0 && empty($r[1])) continue;

    $rowNum = $idx + 2;
    $laba = (isset($r[6]) && $r[6] !== '' && $r[6] !== null) ? (float)$r[6] : 3000.0;
    
    // Kode outlet langsung dibaca dari Kolom F (index 5)
    $outletCode = null;
    if (!empty(trim($r[5] ?? ''))) {
        $outletCode = strtolower(trim($r[5]));
    }
    
    $totalRows++;
    $totalLaba += $laba;
    
    if ($outletCode) {
        $uniqueOutletsFound[$outletCode] = ($uniqueOutletsFound[$outletCode] ?? 0) + 1;
        
        // Cek jika outlet_id tidak ditemukan di database
        if (!$outlets->has($outletCode)) {
            $typos[] = [
                'row' => $rowNum,
                'code' => $outletCode,
                'reason' => "Cabang '$outletCode' tidak terdaftar di DB"
            ];
        }
    } else {
        $typos[] = [
            'row' => $rowNum,
            'code' => 'KOSONG',
            'reason' => "Kolom F (Kode Reseller Cabang) kosong"
        ];
    }
}

echo "=== RINGKASAN DATA TARIK TUNAI MARET 2026 ===\n";
echo "Total Transaksi valid: " . number_format($totalRows) . " baris\n";
echo "Total Laba Bersih Terkalkulasi: Rp " . number_format($totalLaba, 2, ',', '.') . "\n\n";

echo "Daftar Cabang yang Terdeteksi:\n";
foreach ($uniqueOutletsFound as $code => $count) {
    $status = $outlets->has($code) ? 'Terdaftar' : 'TIDAK TERDAFTAR';
    echo " - " . strtoupper($code) . ": " . number_format($count) . " transaksi ($status)\n";
}

echo "\n=== TEMUAN POTENSI TYPO/ERROR (" . count($typos) . ") ===\n";
$limitedTypos = array_slice($typos, 0, 15);
foreach ($limitedTypos as $t) {
    echo "Baris {$t['row']} | Kode Cabang: '{$t['code']}' | Ket: {$t['reason']}\n";
}