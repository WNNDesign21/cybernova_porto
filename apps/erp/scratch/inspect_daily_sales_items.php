<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$types = DB::table('daily_sales_items')->select('type', DB::raw('SUM(amount) as amt'), DB::raw('SUM(laba) as profit'))->groupBy('type')->get();
foreach ($types as $t) {
    echo "Type: {$t->type} | Sum Amount: {$t->amt} | Sum Laba: {$t->profit}\n";
}

echo "\nChecking DailySalesItem model attributes...\n";
$firstItem = DB::table('daily_sales_items')->first();
print_r($firstItem);
