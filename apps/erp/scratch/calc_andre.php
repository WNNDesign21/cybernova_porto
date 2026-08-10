<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;

$user = User::where('name', 'like', '%ANDRE ARDIANSYAH%')->first();
$emp = $user->employee;

$start = Carbon::create(2026, 7, 1)->startOfMonth();
$end   = Carbon::create(2026, 7, 1)->endOfMonth();

$effective = AttendanceService::getEffectiveAttendances($emp->id, $start, $end);
['approved' => $approved, 'pending' => $pending] = AttendanceService::splitApprovedPending($effective);

$approvedDates = $approved->keys()->toArray();
$unpaidDays = 0;
$current = $start->copy();
while ($current->lte($end)) {
    $dateStr = $current->format('Y-m-d');
    if ($current->lte(Carbon::today()) && !in_array($dateStr, $approvedDates) && !$pending->has($dateStr)) {
        $unpaidDays++;
    }
    $current->addDay();
}

$workingDays = $emp->working_days ?: 26;
$approvedDaysCount = max(0, $workingDays - $unpaidDays);

echo "Working Days: " . $workingDays . "\n";
echo "Unpaid Days (Alfa): " . $unpaidDays . "\n";
echo "Approved Days Count (Gaji Dikerjakan): " . $approvedDaysCount . "\n";
