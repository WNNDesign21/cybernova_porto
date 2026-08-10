<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesItem;

$types = DailySalesItem::select('type', 'category')
    ->selectRaw('count(*) as cnt, sum(amount) as total_amount, sum(laba) as total_laba')
    ->groupBy('type', 'category')
    ->get();

echo "--- DISTINCT TYPES AND CATEGORIES ---\n";
foreach ($types as $t) {
    echo "Type: {$t->type} | Category: {$t->category} | Count: {$t->cnt} | Amount: {$t->total_amount} | Laba: {$t->total_laba}\n";
}

$sample_names = DailySalesItem::select('item_name', 'type', 'category')
    ->where('item_name', 'like', '%otomax%')
    ->orWhere('item_name', 'like', '%tarik%')
    ->orWhere('item_name', 'like', '%tunai%')
    ->orWhere('item_name', 'like', '%ipos%')
    ->limit(20)
    ->get();

echo "\n--- SAMPLE NAMES LIKE otomax/tarik/tunai/ipos ---\n";
foreach ($sample_names as $s) {
    echo "Item: {$s->item_name} | Type: {$s->type} | Category: {$s->category}\n";
}
