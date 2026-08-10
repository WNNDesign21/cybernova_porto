<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$ttEmpCodes = DB::table('daily_sales_items')
    ->where('type', 'TARIK_TUNAI')
    ->whereNotNull('sales_code')
    ->distinct()
    ->pluck('sales_code')
    ->take(10)
    ->toArray();

echo "Sample sales_code di TARIK_TUNAI:\n";
print_r($ttEmpCodes);

$matched = DB::table('employees')
    ->whereIn('employee_code', $ttEmpCodes)
    ->get(['id', 'employee_code', 'outlet_id']);

echo "\nMatched Employees:\n";
print_r($matched->toArray());

$outlets = DB::table('outlets')
    ->whereIn('code', $ttEmpCodes)
    ->get(['id', 'code', 'name']);

echo "\nMatched Outlets:\n";
print_r($outlets->toArray());
