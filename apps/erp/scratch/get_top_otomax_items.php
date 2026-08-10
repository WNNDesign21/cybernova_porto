<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== TOP 30 PRODUK OTOMAX TERBANYAK TRANSAKSI (Tabel daily_sales_items) ===\n\n";

$topOtomax = DB::table('daily_sales_items')
    ->where('type', 'TRXX')
    ->select('item_name', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(amount) as total_omset'), DB::raw('SUM(laba) as total_laba'))
    ->groupBy('item_name')
    ->orderByDesc('total_trx')
    ->limit(30)
    ->get();

printf("%-5s | %-25s | %-12s | %-18s | %-18s\n", "No", "Nama Produk Otomax", "Total Trx", "Total Omset (Rp)", "Total Laba (Rp)");
echo str_repeat("-", 85) . "\n";

foreach ($topOtomax as $idx => $item) {
    printf("%-5d | %-25s | %-12s | Rp %-15s | Rp %-15s\n",
        ($idx + 1),
        $item->item_name,
        number_format($item->total_trx, 0, ',', '.'),
        number_format($item->total_omset, 0, ',', '.'),
        number_format($item->total_laba, 0, ',', '.')
    );
}

echo str_repeat("-", 85) . "\n";
echo "Total jenis produk Otomax yang ada di data transaksi harian: " . DB::table('daily_sales_items')->where('type', 'TRXX')->distinct('item_name')->count('item_name') . " item\n";
