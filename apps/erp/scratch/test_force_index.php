<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$startDate = '2026-02-01';
$endDate = '2026-07-31';

$reportIds = DB::table('daily_sales_reports')
    ->whereBetween('date', [$startDate, $endDate])
    ->pluck('id')
    ->toArray();

if (empty($reportIds)) {
    echo "No report IDs found.\n";
    exit;
}

$idsString = implode(',', $reportIds);

echo "=== BENCHMARK FORCE INDEX VS NO INDEX ===\n\n";

// 1. Tanpa Force Index (Query Biasa)
$t0 = microtime(true);
$res1 = DB::select("
    SELECT
        daily_sales_report_id,
        sales_code,
        SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba
    FROM daily_sales_items
    WHERE daily_sales_report_id IN ($idsString)
    GROUP BY daily_sales_report_id, sales_code
");
$t1 = microtime(true);
echo "1. Tanpa Force Index : " . number_format($t1 - $t0, 4) . " detik (Count: " . count($res1) . ")\n";

// 2. Dengan Force Index
$t2 = microtime(true);
// Di Laravel/MySQL, kita bisa gunakan FORCE INDEX
$res2 = DB::select("
    SELECT
        daily_sales_report_id,
        sales_code,
        SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba
    FROM daily_sales_items FORCE INDEX (daily_sales_items_daily_sales_report_id_foreign)
    WHERE daily_sales_report_id IN ($idsString)
    GROUP BY daily_sales_report_id, sales_code
");
$t3 = microtime(true);
echo "2. Dengan Force Index: " . number_format($t3 - $t2, 4) . " detik (Count: " . count($res2) . ")\n";

// EXPLAIN dengan Force Index
echo "\n=== EXPLAIN DENGAN FORCE INDEX ===\n";
$explainForce = DB::select("
    EXPLAIN SELECT
        daily_sales_report_id,
        sales_code,
        SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba
    FROM daily_sales_items FORCE INDEX (daily_sales_items_daily_sales_report_id_foreign)
    WHERE daily_sales_report_id IN ($idsString)
    GROUP BY daily_sales_report_id, sales_code
");
foreach ($explainForce as $row) {
    print_r($row);
}
