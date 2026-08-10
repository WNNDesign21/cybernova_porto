<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Services\AttendanceService;
use App\Helpers\ShiftHelper;
use Carbon\Carbon;

$user = User::where('name', 'like', '%ANDRE ARDIANSYAH%')->first();
if (!$user || !$user->employee) { echo "User not found\n"; exit; }
$emp = $user->employee;

$start = Carbon::create(2026, 7, 1)->startOfMonth();
$end   = Carbon::create(2026, 7, 1)->endOfMonth();

$effective = AttendanceService::getEffectiveAttendances($emp->id, $start, $end);
['approved' => $approved] = AttendanceService::splitApprovedPending($effective);

echo "=== CHECK DATA ANDRE ARDIANSYAH JULI 2026 ===\n";
echo "Total Approved Records: " . $approved->count() . "\n\n";

$monthAttendances = $approved->filter(function($a) {
    $statusLower = strtolower(trim($a->status ?? ''));
    $isWork = in_array($statusLower, ['present', 'forgot', 'sick', 'leave'], true);
    $isDayoff = ($statusLower === 'dayoff') || (strtolower(trim($a->shift_name ?? '')) === 'dayoff');
    $isLibNas = ShiftHelper::isNationalHolidayShift($a->shift_name);
    return $isWork && !$isDayoff && !$isLibNas;
})->sortBy('updated_at')->keyBy(function ($item) {
    return Carbon::parse($item->clock_in ?? $item->created_at)->toDateString();
});

echo "Total MonthAttendances (Payroll HK): " . $monthAttendances->count() . "\n\n";

foreach ($approved as $dateKey => $att) {
    $st = strtolower(trim($att->status ?? ''));
    $sh = strtolower(trim($att->shift_name ?? ''));
    $inKeyBy = $monthAttendances->has($dateKey);
    printf("Date: %s | Status: %-10s | Shift: %-25s | In HK: %s\n",
        $dateKey, $st, $sh, ($inKeyBy ? 'YES' : 'NO')
    );
}
