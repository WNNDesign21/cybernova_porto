<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attendance;
use App\Models\Employee;

echo "=== CARI KARYAWAN DENGAN HADIR VALID >= 30 HARI DI JUNI 2026 ===\n";

$employees = Employee::where('is_active', true)->with('user')->get();

foreach ($employees as $employee) {
    $atts = Attendance::where('employee_id', $employee->id)
        ->where(function($q) {
            $q->whereDate('clock_in', '>=', '2026-06-01')
              ->whereDate('clock_in', '<=', '2026-06-30')
              ->orWhere(function($sub) {
                  $sub->whereNull('clock_in')
                      ->whereDate('created_at', '>=', '2026-06-01')
                      ->whereDate('created_at', '<=', '2026-06-30');
              });
        })
        ->get();

    // Di DB local, mari hitung total_valid (Approved Tier2)
    $totalHadir = $atts->whereIn('status', ['present', 'forgot'])->where('approval_status', 'tier2_approved')->count();
    $totalSakit = $atts->where('status', 'sick')->where('approval_status', 'tier2_approved')->count();
    $totalIzin = $atts->where('status', 'leave')->where('approval_status', 'tier2_approved')->count();
    $validDays = $totalHadir + $totalSakit + $totalIzin;

    echo "Nama: " . ($employee->user->name ?? $employee->employee_code) . " (ID: {$employee->id}) => Valid: {$validDays} Hari | Pending: " . $atts->whereIn('approval_status', ['pending', 'tier1_approved'])->count() . " | Ditolak: " . $atts->where('approval_status', 'rejected')->count() . "\n";
}
