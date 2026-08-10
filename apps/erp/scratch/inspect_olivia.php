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

echo "Data Olivia:\n";
print_r($olivia);

$oliviaDirectSales = DB::table('daily_sales_items as dsi')
    ->join('daily_sales_reports as dsr', 'dsr.id', '=', 'dsi.daily_sales_report_id')
    ->whereBetween('dsr.date', [$startStr, $endStr])
    ->where('dsi.sales_code', $olivia->employee_code)
    ->select('dsi.type', DB::raw('SUM(dsi.amount) as total_amount'), DB::raw('SUM(dsi.laba) as total_laba'))
    ->groupBy('dsi.type')
    ->get();

echo "\nPenjualan Langsung Kode Sales Olivia ({$olivia->employee_code}):\n";
print_r($oliviaDirectSales->toArray());

$totalDirectOmset = $oliviaDirectSales->sum('total_amount');
echo "Total Direct Omset Olivia: " . number_format($totalDirectOmset, 0, ',', '.') . "\n";
