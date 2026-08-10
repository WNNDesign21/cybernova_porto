<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Payroll;
use App\Services\AttendanceService;
use Carbon\Carbon;

// Cari payroll bulan 7 tahun 2026
$payrolls = Payroll::with('employee')
    ->where('month', 7)
    ->where('year', 2026)
    ->take(3)
    ->get();

foreach ($payrolls as $p) {
    $snap = $p->base_snap;
    $empName = $p->employee->name ?? 'N/A';
    echo "=== [{$p->id}] {$empName} ===\n";
    echo "detail_hadir_snap: " . (isset($snap['detail_hadir_snap']) ? count($snap['detail_hadir_snap']) . " rows" : "NOT SET") . "\n";
    echo "normal_hk_dikerjakan: " . ($snap['normal_hk_dikerjakan'] ?? 'NOT SET') . "\n";

    // Cek getEffectiveAttendances
    $startDate = Carbon::create(2026, 7, 1)->startOfMonth();
    $endDate   = Carbon::create(2026, 7, 1)->endOfMonth();
    $effective = AttendanceService::getEffectiveAttendances($p->employee_id, $startDate, $endDate);
    ['approved' => $approved] = AttendanceService::splitApprovedPending($effective);

    $hadirRows = $approved->filter(function($a) {
        $st = strtolower(trim($a->status ?? ''));
        $sh = strtolower(trim($a->shift_name ?? ''));
        return in_array($st, ['present', 'forgot'], true)
            && $sh !== 'dayoff'
            && !\App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name);
    });

    echo "AttendanceService hadir filtered count: " . $hadirRows->count() . "\n";
    echo "Sample row: "; var_dump($hadirRows->first()?->toArray());
    echo "\n";
}
