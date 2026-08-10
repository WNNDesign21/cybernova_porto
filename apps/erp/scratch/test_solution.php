<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;

echo "Total: " . Employee::count() . "\n";
echo "Null employee_code: " . Employee::whereNull('employee_code')->count() . "\n";
echo "Null NIK: " . Employee::whereNull('nik')->count() . "\n";
echo "Empty employee_code: " . Employee::where('employee_code', '')->count() . "\n";
