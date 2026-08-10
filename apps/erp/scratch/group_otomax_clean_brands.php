<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== REKAP MASTER BRAND/PRODUK OTOMAX (DIBERSIHKAN DARI NOMINAL) ===\n\n";

$rawItems = DB::table('daily_sales_items')
    ->where('type', 'TRXX')
    ->select('item_name', 'amount', 'laba')
    ->get();

$groupedProducts = [];

foreach ($rawItems as $row) {
    $name = trim($row->item_name);
    
    // Parsing ekstrak nama brand/kategori utama tanpa angka nominal di belakang
    // Contoh: DANA50 -> DANA, PF20 -> TOKEN PLN (PF), BRI1 -> BRI, FH2 -> TELKOMSEL (FH)
    $cleanName = preg_replace('/[0-9]+.*$/', '', $name);
    $cleanName = trim($cleanName);

    if (empty($cleanName)) {
        $cleanName = $name;
    }

    if (!isset($groupedProducts[$cleanName])) {
        $groupedProducts[$cleanName] = [
            'brand' => $cleanName,
            'total_trx' => 0,
            'total_omset' => 0,
            'total_laba' => 0,
            'sample_items' => []
        ];
    }

    $groupedProducts[$cleanName]['total_trx'] += 1;
    $groupedProducts[$cleanName]['total_omset'] += (float)$row->amount;
    $groupedProducts[$cleanName]['total_laba'] += (float)$row->laba;
    
    if (count($groupedProducts[$cleanName]['sample_items']) < 5 && !in_array($name, $groupedProducts[$cleanName]['sample_items'])) {
        $groupedProducts[$cleanName]['sample_items'][] = $name;
    }
}

// Sort berdasarkan total transaksi terbanyak
usort($groupedProducts, function($a, $b) {
    return $b['total_trx'] <=> $a['total_trx'];
});

printf("%-5s | %-20s | %-12s | %-18s | %-18s | %-25s\n", "No", "Nama Brand Otomax", "Total Trx", "Total Omset (Rp)", "Total Laba (Rp)", "Contoh Item Kode");
echo str_repeat("-", 115) . "\n";

foreach ($groupedProducts as $idx => $item) {
    printf("%-5d | %-20s | %-12s | Rp %-15s | Rp %-15s | %-25s\n",
        ($idx + 1),
        $item['brand'],
        number_format($item['total_trx'], 0, ',', '.'),
        number_format($item['total_omset'], 0, ',', '.'),
        number_format($item['total_laba'], 0, ',', '.'),
        implode(', ', array_slice($item['sample_items'], 0, 3))
    );
}

echo str_repeat("-", 115) . "\n";
echo "Total Kategori/Brand Otomax murni yang dihasilkan: " . count($groupedProducts) . " Brand\n";
