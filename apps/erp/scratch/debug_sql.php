<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== DETAIL SQL DATA 2026-02-01 ===\n\n";

$rows = DB::table('daily_sales_items')
    ->where('daily_sales_report_id', 298)
    ->whereIn('sales_code', ['TKCAB02', 'TKCAB05'])
    ->get();

foreach ($rows as $r) {
    echo "ID: {$r->id} | Code: {$r->sales_code} | Item: {$r->item_name} | Type: {$r->type} | Amount: {$r->amount} | Laba: {$r->laba}\n";
}

$rows2 = DB::table('daily_sales_items')
    ->where('daily_sales_report_id', 946)
    ->whereIn('sales_code', ['MS000', 'MS005'])
    ->get();

echo "\nReport 946:\n";
foreach ($rows2 as $r) {
    if ($r->amount > 100000 || $r->laba > 50000) {
        echo "ID: {$r->id} | Code: {$r->sales_code} | Item: {$r->item_name} | Amount: {$r->amount} | Laba: {$r->laba}\n";
    }
}
