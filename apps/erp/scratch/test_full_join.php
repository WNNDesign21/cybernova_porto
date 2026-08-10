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
        $join->on(function($onQuery) {
            $onQuery->on('dsi.sales_code', '=', 'e.employee_code')
                    ->orOn('dsi.sales_code', '=', 'e.nik');
        })
        ->join('daily_sales_reports as dsr', function ($sub) use ($startStr, $endStr) {
            $sub->on('dsr.id', '=', 'dsi.daily_sales_report_id')
                ->whereBetween('dsr.date', [$startStr, $endStr]);
        });
    })
    ->where('e.is_active', 1)
    ->where('u.email', '!=', 'system@mitrasubur.com')
    ->select(
        'e.id', 'e.employee_code', 'u.name',
        DB::raw("COALESCE(SUM(CASE WHEN dsi.type IN ('IPOS_FINANCE', 'IPOS_DETAIL') THEN dsi.amount ELSE 0 END), 0) as omset_ipos"),
        DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TRXX' THEN dsi.amount ELSE 0 END), 0) as omset_otomax"),
        DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TARIK_TUNAI' THEN dsi.amount ELSE 0 END), 0) as omset_tarik_tunai"),
        DB::raw("COALESCE(SUM(CASE WHEN dsi.type IN ('IPOS_FINANCE', 'IPOS_DETAIL') THEN dsi.laba ELSE 0 END), 0) as laba_ipos"),
        DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TRXX' THEN dsi.laba ELSE 0 END), 0) as laba_otomax"),
        DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TARIK_TUNAI' THEN dsi.laba ELSE 0 END), 0) as laba_tarik_tunai"),
        DB::raw('COALESCE(SUM(dsi.amount), 0) as total_omzet'),
        DB::raw('COALESCE(SUM(dsi.laba), 0) as total_laba')
    )
    ->groupBy('e.id', 'e.employee_code', 'u.name')
    ->orderBy('total_laba', 'desc')
    ->take(10)
    ->get();

print_r($test->toArray());
