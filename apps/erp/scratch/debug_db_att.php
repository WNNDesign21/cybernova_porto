<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;

$user = User::where('name', 'like', '%ANDRE ARDIANSYAH%')->first();
$emp = $user->employee;

$attendances = Attendance::where('employee_id', $emp->id)
    ->whereMonth('clock_in', 7)
    ->whereYear('clock_in', 2026)
    ->get();

echo "ATTENDANCE TABLE DIRECT QUERY FOR ANDRE ARDIANSYAH (JULI 2026):\n";
echo "Total records in DB: " . $attendances->count() . "\n\n";

foreach ($attendances as $a) {
    echo sprintf("ID: %4d | Date: %s | Status: %-10s | Shift: %-25s | Approval: %s\n",
        $a->id, Carbon::parse($a->clock_in)->toDateString(), $a->status, $a->shift_name, $a->approval_status
    );
}
