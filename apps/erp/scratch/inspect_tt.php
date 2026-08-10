<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$types = DB::table('daily_sales_items')
    ->select('type', DB::raw('count(*) as count'), DB::raw('sum(amount) as omset'), DB::raw('sum(laba) as laba'))
    ->groupBy('type')
    ->get();

print_r($types->toArray());

echo "\n--- SAMPLE TARIK TUNAI / ITEM NAME LIKE TARIK --- \n";
$tt = DB::table('daily_sales_items')
    ->where('type', 'like', '%TARIK%')
    ->orWhere('item_name', 'like', '%TARIK%')
    ->limit(5)
    ->get();

print_r($tt->toArray());
