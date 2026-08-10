<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveAnnualReset;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Support\Facades\DB;

/**
 * LeaveExpiryService
 * Reset saldo tahunan: preview, eksekusi, dan log audit trail.
 */
class LeaveExpiryService
{
    public function __construct(
        protected LeaveSettingService $settings,
        protected LeaveBalanceService $balance,
    ) {}

    /**
     * Cek apakah reset untuk tahun tertentu sudah pernah dijalankan.
     */
    public function hasResetRun(int $year): bool
    {
        return LeaveAnnualReset::where('reset_year', $year)->exists();
    }

    /**
     * Preview: hitung berapa hari yang akan hangus per karyawan.
     * Tidak ada perubahan data — hanya kalkulasi.
     */
    public function previewExpiry(int $year): array
    {
        $carryForward = $this->settings->maxCarryForwardDays();
        $annualTypeId = LeaveType::where('code', 'annual')->value('id');
        if (!$annualTypeId) return [];

        $balances = LeaveBalance::with(['employee.user'])
            ->where('leave_type_id', $annualTypeId)
            ->where('year', $year)
            ->get();

        $preview = [];
        foreach ($balances as $bal) {
            $currentBalance = $bal->current_balance;
            $toExpire       = max(0, $currentBalance - $carryForward);
            if ($toExpire <= 0) continue;

            $preview[] = [
                'employee_id'     => $bal->employee_id,
                'employee_name'   => $bal->employee->user->name ?? '-',
                'current_balance' => $currentBalance,
                'carry_forward'   => min($currentBalance, $carryForward),
                'to_expire'       => $toExpire,
            ];
        }

        return $preview;
    }

    /**
     * Eksekusi reset tahunan untuk semua karyawan.
     * Hanguskan saldo Pool 1 (annual) yang tersisa (dikurangi carry forward).
     * Catat di leave_annual_resets untuk audit.
     *
     * @param  int       $year       Tahun yang di-reset
     * @param  int|null  $userId     NULL = dijalankan otomatis oleh sistem (cron)
     */
    public function runAnnualReset(int $year, ?int $userId = null): LeaveAnnualReset
    {
        if ($this->hasResetRun($year)) {
            throw new \RuntimeException("Reset tahun {$year} sudah pernah dijalankan.");
        }

        return DB::transaction(function () use ($year, $userId) {
            $carryForward = $this->settings->maxCarryForwardDays();
            $annualType   = LeaveType::where('code', 'annual')->first();

            if (!$annualType) {
                throw new \RuntimeException("Tipe cuti 'annual' tidak ditemukan.");
            }

            $balances        = LeaveBalance::with('employee')
                ->where('leave_type_id', $annualType->id)
                ->where('year', $year)
                ->get();

            $summaryJson     = [];
            $totalExpired    = 0;
            $totalEmployees  = 0;

            foreach ($balances as $bal) {
                $currentBalance = $bal->current_balance;
                $toExpire       = max(0, $currentBalance - $carryForward);

                if ($toExpire > 0) {
                    $this->balance->debit(
                        $bal->employee_id,
                        $annualType->id,
                        $toExpire,
                        'expiry',
                        [
                            'year'         => $year,
                            'notes'        => "Saldo hangus akhir tahun {$year}",
                            'processed_by' => $userId,
                        ]
                    );
                    $totalExpired += $toExpire;
                    $totalEmployees++;
                }

                $summaryJson[] = [
                    'employee_id'     => $bal->employee_id,
                    'balance_before'  => $currentBalance,
                    'expired'         => $toExpire,
                    'carry_forward'   => min($currentBalance, $carryForward),
                ];
            }

            return LeaveAnnualReset::create([
                'reset_year'        => $year,
                'processed_at'      => now(),
                'processed_by'      => $userId,
                'total_employees'   => $totalEmployees,
                'total_days_expired' => $totalExpired,
                'summary_json'      => $summaryJson,
            ]);
        });
    }
}
