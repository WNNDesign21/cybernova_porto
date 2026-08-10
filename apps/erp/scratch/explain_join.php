<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$startDate = '2026-02-01';
$endDate = '2026-07-31';

echo "=== EXPLAIN JOIN DIRECT QUERY WITH DATE INDEX ===\n\n";

$explain = DB::select("
    EXPLAIN SELECT
        daily_sales_reports.date,
        daily_sales_items.sales_code,
        SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba
    FROM daily_sales_items
    JOIN daily_sales_reports ON daily_sales_items.daily_sales_report_id = daily_sales_reports.id
    WHERE daily_sales_reports.date BETWEEN '$startDate' AND '$endDate'
    GROUP BY daily_sales_reports.date, daily_sales_items.sales_code
");

foreach ($explain as $row) {
    print_r($row);
}
