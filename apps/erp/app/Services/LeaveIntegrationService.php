<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;

/**
 * LeaveIntegrationService
 * Bridge antara Leave Engine dan modul lain (Absensi, Payroll, KPI).
 * Semua hook/event dari modul lain masuk lewat service ini.
 */
class LeaveIntegrationService
{
    public function __construct(
        protected LeaveSettingService $settings,
    ) {}

    /**
     * Cek apakah karyawan sedang dalam cuti yang disetujui pada tanggal tertentu.
     * Digunakan oleh: ClockIn → blokir total jika true.
     */
    public function isOnApprovedLeave(int $employeeId, string $date): bool
    {
        return LeaveRequest::where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->exists();
    }

    /**
     * Ambil detail pengajuan cuti yang aktif pada tanggal tertentu.
     * Digunakan untuk tampilkan pesan di halaman clock-in.
     */
    public function getActiveLeaveRequest(int $employeeId, string $date): ?LeaveRequest
    {
        return LeaveRequest::with('leaveType')
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();
    }

    /**
     * Hitung jumlah hari cuti berbayar karyawan dalam satu bulan.
     * Digunakan oleh: Payroll → hari cuti berbayar dihitung sebagai hari kerja.
     */
    public function getPaidLeaveDays(int $employeeId, int $month, int $year): float
    {
        return (float) Attendance::where('employee_id', $employeeId)
            ->where('status', 'leave')
            ->whereYear('clock_in', $year)
            ->whereMonth('clock_in', $month)
            ->whereNotNull('leave_request_id')
            ->count();
    }

    /**
     * Hitung jumlah hari cuti tanpa saldo (unpaid) dalam satu bulan.
     * Karyawan cuti tapi saldo habis → tercatat alpha, dipotong gaji.
     * Digunakan oleh: Payroll.
     */
    public function getUnpaidLeaveDays(int $employeeId, int $month, int $year): float
    {
        // Cuti tanpa leave_request_id (input manual absensi 'leave' tanpa pengajuan resmi)
        return (float) Attendance::where('employee_id', $employeeId)
            ->where('status', 'leave')
            ->whereYear('clock_in', $year)
            ->whereMonth('clock_in', $month)
            ->whereNull('leave_request_id')
            ->count();
    }

    /**
     * Apakah hari absensi karyawan tertentu adalah cuti berbayar?
     * Digunakan oleh KPI calculator → cuti berbayar = dianggap hadir.
     */
    public function isPaidLeaveDay(int $employeeId, string $date): bool
    {
        return Attendance::where('employee_id', $employeeId)
            ->whereDate('clock_in', $date)
            ->where('status', 'leave')
            ->whereNotNull('leave_request_id')
            ->exists();
    }

    /**
     * Hitung hari efektif hadir untuk KPI (termasuk cuti berbayar, exclude unpaid).
     * Digunakan oleh: KpiCalculatorService.
     */
    public function getEffectiveWorkDaysForKpi(int $employeeId, int $month, int $year): float
    {
        $present = Attendance::where('employee_id', $employeeId)
            ->whereIn('status', ['present', 'late'])
            ->whereYear('clock_in', $year)
            ->whereMonth('clock_in', $month)
            ->count();

        $paidLeave = $this->getPaidLeaveDays($employeeId, $month, $year);

        return $present + $paidLeave;
    }


    /**
     * Sinkronisasi: jika absensi dikoreksi ke status selain 'leave',
     * dan absensi tersebut sebelumnya terhubung ke leave_request,
     * update leave_request_id menjadi NULL agar tidak double-count.
     */
    public function onAttendanceCorrected(Attendance $attendance): void
    {
        if ($attendance->leave_request_id && $attendance->status !== 'leave') {
            $attendance->update(['leave_request_id' => null]);
        }
    }
}
