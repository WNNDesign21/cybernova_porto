<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

echo "=== MEMBERSIHKAN SELURUH CACHE BREAKDOWN ===\n";

$reports = DB::table('daily_sales_reports')->pluck('id');
foreach ($reports as $id) {
    Cache::forget("ledger_breakdown_rep_{$id}");
}

echo "Cache berhasil dibersihkan untuk " . $reports->count() . " report ID.\n";
