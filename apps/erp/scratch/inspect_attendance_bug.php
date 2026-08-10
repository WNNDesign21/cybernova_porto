<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;

$employee = Employee::whereHas('user', function($q) {
    $q->where('name', 'like', '%Ririn%');
})->first();

if (!$employee) {
    echo "Employee Ririn not found\n";
    exit;
}

echo "Employee Name: " . $employee->user->name . " (ID: {$employee->id})\n";
echo "Outlet: " . ($employee->outlet->name ?? 'None') . "\n\n";

echo "All Attendances for Employee:\n";
$attendances = Attendance::where('employee_id', $employee->id)->orderBy('clock_in', 'desc')->get();
foreach ($attendances as $att) {
    echo "ID: {$att->id} | Date/ClockIn: {$att->clock_in} | ClockOut: {$att->clock_out} | Status: {$att->status} | Shift: {$att->shift_name} | Rule: {$att->rule_code} | Approval: {$att->approval_status}\n";
}

echo "\nChecking Carbon::today(): " . Carbon::today()->toDateTimeString() . "\n";
echo "Checking now()->subHours(24): " . now()->subHours(24)->toDateTimeString() . "\n";
echo "DB Default Timezone: " . config('app.timezone') . "\n";
echo "PHP Default Timezone: " . date_default_timezone_get() . "\n";
