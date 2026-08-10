<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesItem;
use App\Models\Employee;

$items = DailySalesItem::whereNotNull('sales_code')
    ->where('sales_code', '!=', '')
    ->where('sales_code', '!=', 'MS000')
    ->take(5)
    ->get();

foreach ($items as $item) {
    echo "Item: {$item->sales_code} - {$item->sales_name}\n";
    $byNik = Employee::where('nik', $item->sales_code)->first();
    echo "  -> NIK Match: " . ($byNik ? $byNik->user->name : "None") . "\n";
    $byCode = Employee::where('employee_code', $item->sales_code)->first();
    echo "  -> Code Match: " . ($byCode ? $byCode->user->name : "None") . "\n";
}
