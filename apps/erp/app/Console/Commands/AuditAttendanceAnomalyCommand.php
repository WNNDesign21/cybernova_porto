<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Attendance;
use App\Models\Payroll;
use App\Helpers\ShiftHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AuditAttendanceAnomalyCommand extends Command
{
    protected $signature = 'app:audit-anomaly
                            {--month= : Bulan yang di-audit (1-12, default: bulan berjalan)}
                            {--year=  : Tahun yang di-audit (default: tahun berjalan)}';

    protected $description = 'Pindai dan laporkan anomali data absensi, payroll, dan gaji digital';

    public function handle(): int
    {
        $month = (int) ($this->option('month') ?: now()->month);
        $year  = (int) ($this->option('year')  ?: now()->year);
        $label = Carbon::create($year, $month, 1)->translatedFormat('F Y');

        $this->info("");
        $this->info("╔══════════════════════════════════════════════════════╗");
        $this->info("║     AUDIT ANOMALI ABSENSI & PAYROLL — {$label}  ");
        $this->info("╚══════════════════════════════════════════════════════╝");
        $this->info("");

        $totalAnomalies = 0;

        // ─── Cek 1: Absensi tier2_approved tanpa payroll ────────────────────
        $this->line("🔍 [1/6] Memeriksa absensi tier2_approved tanpa record payroll...");
        $approvedEmployeeIds = Attendance::where('approval_status', 'tier2_approved')
            ->whereMonth('clock_in', $month)
            ->whereYear('clock_in', $year)
            ->whereIn('status', ['present', 'forgot'])
            ->distinct()
            ->pluck('employee_id');

        $missingPayroll = $approvedEmployeeIds->filter(function ($empId) use ($month, $year) {
            return !Payroll::where('employee_id', $empId)
                ->where('month', $month)
                ->where('year', $year)
                ->exists();
        });

        if ($missingPayroll->isEmpty()) {
            $this->info("   ✅ Tidak ada anomali.");
        } else {
            $this->warn("   ⚠️  {$missingPayroll->count()} karyawan belum memiliki record payroll bulan ini:");
            $this->table(['Employee ID'], $missingPayroll->map(fn($id) => [$id])->toArray());
            $totalAnomalies += $missingPayroll->count();
        }

        // ─── Cek 2: Absensi dayoff/sick/leave yang terhitung terlambat ───────
        $this->line("");
        $this->line("🔍 [2/6] Memeriksa absensi dayoff/sick/leave yang salah hitung terlambat...");
        $nonPresentAttendances = Attendance::whereIn('status', ['dayoff', 'sick', 'leave'])
            ->whereMonth('clock_in', $month)
            ->whereYear('clock_in', $year)
            ->whereNotNull('clock_in')
            ->get();

        $wrongLate = $nonPresentAttendances->filter(function ($attn) {
            return ShiftHelper::getLateMinutes($attn->shift_name, $attn->clock_in) > 0;
        });

        if ($wrongLate->isEmpty()) {
            $this->info("   ✅ Tidak ada anomali (semua sudah benar setelah perbaikan Step 1).");
        } else {
            $this->warn("   ⚠️  {$wrongLate->count()} record masih salah hitung:");
            $this->table(
                ['ID', 'Employee ID', 'Status', 'Clock In', 'Shift'],
                $wrongLate->take(10)->map(fn($a) => [$a->id, $a->employee_id, $a->status, $a->clock_in, $a->shift_name])->toArray()
            );
            $totalAnomalies += $wrongLate->count();
        }

        // ─── Cek 3: Absensi clock_out < clock_in ─────────────────────────────
        $this->line("");
        $this->line("🔍 [3/6] Memeriksa absensi clock_out lebih awal dari clock_in...");
        $wrongClockOrder = Attendance::whereNotNull('clock_in')
            ->whereNotNull('clock_out')
            ->whereMonth('clock_in', $month)
            ->whereYear('clock_in', $year)
            ->whereRaw('clock_out < clock_in')
            ->select('id', 'employee_id', 'shift_name', 'clock_in', 'clock_out', 'status')
            ->get();

        if ($wrongClockOrder->isEmpty()) {
            $this->info("   ✅ Tidak ada anomali.");
        } else {
            $this->warn("   ⚠️  {$wrongClockOrder->count()} record clock_out < clock_in:");
            $this->table(
                ['ID', 'Employee ID', 'Status', 'Clock In', 'Clock Out'],
                $wrongClockOrder->take(10)->map(fn($a) => [$a->id, $a->employee_id, $a->status, $a->clock_in, $a->clock_out])->toArray()
            );
            $totalAnomalies += $wrongClockOrder->count();
        }

        // ─── Cek 4: Absensi present tanpa shift_name ─────────────────────────
        $this->line("");
        $this->line("🔍 [4/6] Memeriksa absensi 'present' tanpa shift_name...");
        $noShift = Attendance::where('status', 'present')
            ->whereMonth('clock_in', $month)
            ->whereYear('clock_in', $year)
            ->where(function ($q) {
                $q->whereNull('shift_name')->orWhere('shift_name', '');
            })
            ->select('id', 'employee_id', 'clock_in', 'approval_status')
            ->get();

        if ($noShift->isEmpty()) {
            $this->info("   ✅ Tidak ada anomali.");
        } else {
            $this->warn("   ⚠️  {$noShift->count()} record 'present' tanpa shift_name:");
            $this->table(
                ['ID', 'Employee ID', 'Clock In', 'Approval Status'],
                $noShift->take(10)->map(fn($a) => [$a->id, $a->employee_id, $a->clock_in, $a->approval_status])->toArray()
            );
            $totalAnomalies += $noShift->count();
        }

        // ─── Cek 5: Payroll dengan net_pay negatif ────────────────────────────
        $this->line("");
        $this->line("🔍 [5/6] Memeriksa payroll dengan nilai net_pay negatif...");
        $negativePayroll = Payroll::where('month', $month)
            ->where('year', $year)
            ->where('net_pay', '<', 0)
            ->select('id', 'employee_id', 'net_pay')
            ->get();

        if ($negativePayroll->isEmpty()) {
            $this->info("   ✅ Tidak ada anomali.");
        } else {
            $this->warn("   ⚠️  {$negativePayroll->count()} record payroll dengan net_pay negatif:");
            $this->table(
                ['Payroll ID', 'Employee ID', 'Net Pay'],
                $negativePayroll->map(fn($p) => [$p->id, $p->employee_id, number_format($p->net_pay)])->toArray()
            );
            $totalAnomalies += $negativePayroll->count();
        }

        // ─── Cek 6: Absensi tier2_approved di bulan berjalan, status tidak valid
        $this->line("");
        $this->line("🔍 [6/6] Memeriksa absensi tier2_approved dengan status tidak dikenal...");
        $knownStatuses = ['present', 'forgot', 'sick', 'leave', 'dayoff'];
        $unknownStatus = Attendance::where('approval_status', 'tier2_approved')
            ->whereMonth('clock_in', $month)
            ->whereYear('clock_in', $year)
            ->whereNotIn('status', $knownStatuses)
            ->select('id', 'employee_id', 'status', 'clock_in')
            ->get();

        if ($unknownStatus->isEmpty()) {
            $this->info("   ✅ Tidak ada anomali.");
        } else {
            $this->warn("   ⚠️  {$unknownStatus->count()} record dengan status tidak dikenal:");
            $this->table(
                ['ID', 'Employee ID', 'Status', 'Clock In'],
                $unknownStatus->take(10)->map(fn($a) => [$a->id, $a->employee_id, $a->status, $a->clock_in])->toArray()
            );
            $totalAnomalies += $unknownStatus->count();
        }

        // ─── Ringkasan ────────────────────────────────────────────────────────
        $this->info("");
        $this->info("══════════════════════════════════════════════════════");
        if ($totalAnomalies === 0) {
            $this->info("✅  TIDAK ADA ANOMALI DITEMUKAN untuk periode {$label}.");
        } else {
            $this->warn("⚠️   TOTAL ANOMALI DITEMUKAN: {$totalAnomalies} record untuk periode {$label}.");
            $this->warn("     Segera tinjau dan perbaiki data di atas.");
        }
        $this->info("══════════════════════════════════════════════════════");
        $this->info("");

        return $totalAnomalies > 0 ? self::FAILURE : self::SUCCESS;
    }
}
