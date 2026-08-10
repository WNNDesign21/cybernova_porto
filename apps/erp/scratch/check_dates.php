<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$range = DB::table('daily_sales_reports')
    ->select(DB::raw('MIN(date) as min_date'), DB::raw('MAX(date) as max_date'))
    ->first();

echo "Range Date daily_sales_reports: " . $range->min_date . " s/d " . $range->max_date . "\n";

$ttDates = DB::table('daily_sales_items')
    ->join('daily_sales_reports', 'daily_sales_reports.id', '=', 'daily_sales_items.daily_sales_report_id')
    ->where('daily_sales_items.type', 'TARIK_TUNAI')
    ->select(DB::raw('MIN(daily_sales_reports.date) as min_date'), DB::raw('MAX(daily_sales_reports.date) as max_date'))
    ->first();

echo "Range Date TARIK_TUNAI: " . $ttDates->min_date . " s/d " . $ttDates->max_date . "\n";
