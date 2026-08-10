<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== positions columns ===\n";
$cols = DB::select("DESCRIBE positions");
foreach ($cols as $c) echo "  {$c->Field} ({$c->Type})\n";

echo "\n=== sample positions rows ===\n";
$rows = DB::table('positions')->limit(5)->get();
foreach ($rows as $r) {
    echo "  " . json_encode($r) . "\n";
}

echo "\n=== TRXX DANA Jul 2026 total ===\n";
$total = DB::table('daily_sales_items')
    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
    ->where('daily_sales_items.type', 'TRXX')
    ->where('daily_sales_items.item_name', 'like', '%DANA%')
    ->whereBetween('daily_sales_reports.date', ['2026-07-01', '2026-07-31'])
    ->select(DB::raw('COUNT(*) as cnt'), DB::raw('SUM(daily_sales_items.amount) as total'))
    ->first();
echo "  count:{$total->cnt} | total_amount:{$total->total}\n";

echo "\n=== 5 sample employees dengan position_id ===\n";
$emps = DB::table('employees')
    ->join('users', 'employees.user_id', '=', 'users.id')
    ->select('employees.employee_code', 'users.name', 'employees.position_id', 'employees.outlet_id')
    ->limit(5)->get();
foreach ($emps as $e) {
    echo "  code:{$e->employee_code} | name:{$e->name} | pos_id:{$e->position_id} | outlet:{$e->outlet_id}\n";
}
