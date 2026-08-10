<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$startStr = '2026-07-01';
$endStr = '2026-07-31';

$olivia = DB::table('employees as e')
    ->join('users as u', 'u.id', '=', 'e.user_id')
    ->where('u.name', 'like', '%OLIVIA%')
    ->select('e.id', 'e.employee_code', 'e.outlet_id', 'u.name')
    ->first();

$iposDetailSum = DB::table('daily_sales_items as dsi')
    ->join('daily_sales_reports as dsr', 'dsr.id', '=', 'dsi.daily_sales_report_id')
    ->whereBetween('dsr.date', [$startStr, $endStr])
    ->where('dsi.sales_code', $olivia->employee_code)
    ->where('dsi.type', 'IPOS_DETAIL')
    ->sum('dsi.amount');

echo "IPOS DETAIL SUM Olivia: " . number_format($iposDetailSum, 0, ',', '.') . "\n";

$iposFinanceSum = DB::table('daily_sales_items as dsi')
    ->join('daily_sales_reports as dsr', 'dsr.id', '=', 'dsi.daily_sales_report_id')
    ->whereBetween('dsr.date', [$startStr, $endStr])
    ->where('dsi.sales_code', $olivia->employee_code)
    ->where('dsi.type', 'IPOS_FINANCE')
    ->sum('dsi.amount');

echo "IPOS FINANCE SUM Olivia: " . number_format($iposFinanceSum, 0, ',', '.') . "\n";

$trxxSum = DB::table('daily_sales_items as dsi')
    ->join('daily_sales_reports as dsr', 'dsr.id', '=', 'dsi.daily_sales_report_id')
    ->whereBetween('dsr.date', [$startStr, $endStr])
    ->where('dsi.sales_code', $olivia->employee_code)
    ->where('dsi.type', 'TRXX')
    ->sum('dsi.amount');

echo "TRXX (Otomax) SUM Olivia: " . number_format($trxxSum, 0, ',', '.') . "\n";
