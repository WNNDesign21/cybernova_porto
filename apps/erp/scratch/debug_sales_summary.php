<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== SALES SUMMARIES ON 2026-02-01 ===\n\n";

$sales = DB::table('sales_summaries')
    ->join('outlets', 'sales_summaries.outlet_id', '=', 'outlets.id')
    ->join('employees', 'sales_summaries.employee_id', '=', 'employees.id')
    ->whereDate('sales_summaries.date', '2026-02-01')
    ->select('sales_summaries.*', 'outlets.code as outlet_code', 'employees.employee_code')
    ->get();

foreach ($sales as $s) {
    echo "ID: {$s->id} | Outlet: {$s->outlet_code} | Employee Code: {$s->employee_code} | Total Laba: {$s->total_laba}\n";
}
