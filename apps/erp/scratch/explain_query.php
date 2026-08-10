<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

// Ambil sample report IDs
$startDate = '2026-02-01';
$endDate = '2026-07-31';

$reportIds = DB::table('daily_sales_reports')
    ->whereBetween('date', [$startDate, $endDate])
    ->pluck('id')
    ->toArray();

echo "Total daily_sales_items: " . DB::table('daily_sales_items')->count() . "\n";
echo "Total reportIds: " . count($reportIds) . "\n\n";

if (!empty($reportIds)) {
    $idsString = implode(',', $reportIds);
    
    echo "=== EXPLAIN QUERY BARU (TANPA JOIN) ===\n";
    $explainNew = DB::select("
        EXPLAIN SELECT
            daily_sales_report_id,
            sales_code,
            SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba,
            SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0.0 END) as otomax_laba,
            SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0.0 END) as tarik_tunai_laba
        FROM daily_sales_items
        WHERE daily_sales_report_id IN ($idsString)
        GROUP BY daily_sales_report_id, sales_code
    ");
    
    foreach ($explainNew as $row) {
        print_r($row);
    }
}
