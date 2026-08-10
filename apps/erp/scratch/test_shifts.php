<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Helpers\ShiftHelper;
use App\Models\Attendance;

$shifts = ShiftHelper::getShifts();
echo "--- ALL SHIFTS KEYS ---\n";
print_r(array_keys($shifts));

echo "\n--- TESTING LATE MINUTES ---\n";
$shiftName = 'Store Shift Longshift 02 (IN 08)';
$clockIn = '2026-06-22 09:01:00';
$lateMins = ShiftHelper::getLateMinutes($shiftName, $clockIn);
echo "Shift: $shiftName\n";
echo "Clock In: $clockIn\n";
echo "Late Minutes: $lateMins\n";

$office2 = 'Office Shift 2';
$clockIn2 = '2026-06-22 09:03:00';
echo "\nShift: $office2\n";
echo "Clock In: $clockIn2\n";
echo "Late Minutes: " . ShiftHelper::getLateMinutes($office2, $clockIn2) . "\n";
