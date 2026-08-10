<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$startDate = '2026-02-01';
$endDate = '2026-07-31';

echo "=== BENCHMARK DIRECT JOIN QUERY (6 BULAN: Feb - Jul 2026) ===\n\n";

$t0 = microtime(true);
$res = DB::select("
    SELECT
        daily_sales_reports.date,
        daily_sales_items.sales_code,
        SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba,
        SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba,
        SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba
    FROM daily_sales_items
    JOIN daily_sales_reports ON daily_sales_items.daily_sales_report_id = daily_sales_reports.id
    WHERE daily_sales_reports.date BETWEEN '$startDate' AND '$endDate'
    GROUP BY daily_sales_reports.date, daily_sales_items.sales_code
");
$t1 = microtime(true);
echo "1. Direct Join Query (Dengan Index): " . number_format($t1 - $t0, 4) . " detik (Count: " . count($res) . ")\n";
