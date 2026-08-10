<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesItem;

$items = DailySalesItem::where('type', 'TRXX')
    ->select('item_name')
    ->selectRaw('count(*) as cnt, sum(amount) as total_amount, sum(laba) as total_laba')
    ->groupBy('item_name')
    ->orderByDesc('cnt')
    ->limit(100)
    ->get();

echo "--- TOP 100 TRXX ITEMS BY COUNT ---\n";
foreach ($items as $item) {
    echo "Item: {$item->item_name} | Count: {$item->cnt} | Amount: {$item->total_amount} | Laba: {$item->total_laba}\n";
}
