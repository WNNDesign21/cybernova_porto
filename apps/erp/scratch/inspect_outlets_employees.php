<?php
putenv('DB_HOST=localhost');
$_ENV['DB_HOST'] = 'localhost';

require __DIR__ . '/../vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\Outlet;
use App\Models\Employee;

echo "--- OUTLETS AND EMPLOYEES ---\n";
$outlets = Outlet::all();
foreach ($outlets as $o) {
    $employees = Employee::where('outlet_id', $o->id)->pluck('employee_code')->toArray();
    echo "Outlet: {$o->code} ({$o->name}) - Emps: " . implode(', ', $employees) . "\n";
}
