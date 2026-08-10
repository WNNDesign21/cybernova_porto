<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "--- DATA PRODUK OTOMAX DARI DAILY SALES ITEMS (type = TRXX) ---\n\n";

$trxxItems = DB::table('daily_sales_items')
    ->where('type', 'TRXX')
    ->select('category', 'item_name', DB::raw('COUNT(*) as total_trx'))
    ->groupBy('category', 'item_name')
    ->orderByDesc('total_trx')
    ->get();

echo "Total Variasi Produk Otomax Terdaftar: " . count($trxxItems) . "\n\n";

foreach ($trxxItems as $idx => $item) {
    echo ($idx + 1) . ". [Kategori: " . ($item->category ?: 'Tanpa Kategori') . "] - Nama: " . $item->item_name . " (Total Transaksi: " . $item->total_trx . "x)\n";
}

echo "\n--- KATEGORI UNIK OTOMAX ---\n";
$categories = DB::table('daily_sales_items')
    ->where('type', 'TRXX')
    ->select('category', DB::raw('COUNT(*) as total_trx'))
    ->groupBy('category')
    ->get();

foreach ($categories as $c) {
    echo "- " . ($c->category ?: 'Tanpa Kategori') . " (" . $c->total_trx . " transaksi)\n";
}
