<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;

$attendances = Attendance::orderBy('id', 'desc')->take(10)->get();
foreach ($attendances as $att) {
    $emp = $att->employee;
    $name = $emp ? ($emp->user ? $emp->user->name : 'No User') : 'No Employee';
    echo "ID: {$att->id}, Name: {$name}, Clock In: {$att->clock_in}, Status: {$att->status}, Approval Status: {$att->approval_status}, Pending Approver: {$att->pending_approver_role}\n";
}
