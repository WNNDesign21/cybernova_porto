<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$startStr = '2026-07-01';
$endStr = '2026-07-31';

$test = DB::table('employees as e')
    ->join('users as u', 'u.id', '=', 'e.user_id')
    ->leftJoin('daily_sales_items as dsi', function ($join) use ($startStr, $endStr) {
        $join->on('dsi.sales_code', '=', 'e.employee_code')
             ->join('daily_sales_reports as dsr', function ($sub) use ($startStr, $endStr) {
                 $sub->on('dsr.id', '=', 'dsi.daily_sales_report_id')
                     ->whereBetween('dsr.date', [$startStr, $endStr]);
             });
    })
    ->where('e.is_active', 1)
    ->where('dsi.type', 'TARIK_TUNAI')
    ->select('e.employee_code', 'u.name', DB::raw('SUM(dsi.amount) as omset_tt'), DB::raw('SUM(dsi.laba) as laba_tt'))
    ->groupBy('e.employee_code', 'u.name')
    ->get();

print_r($test->toArray());
