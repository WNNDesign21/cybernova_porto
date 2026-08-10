<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\LeaveTransaction;
use App\Models\Payroll;
use Illuminate\Support\Facades\DB;

/**
 * LeavePayoutService
 * Kalkulasi dan eksekusi pencairan cuti saat resign/UPMK.
 * Nilai per hari = Gaji Pokok ÷ HK Kerja (sesuai policy 'payout_basis').
 */
class LeavePayoutService
{
    public function __construct(
        protected LeaveSettingService $settings,
        protected LeaveBalanceService $balance,
    ) {}

    /**
     * Kalkulasi nilai UPMK cuti untuk seorang karyawan (Resign atau Aktif).
     */
    public function calculatePayout(int $employeeId, int $leaveTypeId = 0, float $daysToPayout = 0): array
    {
        $employee   = Employee::with(['position', 'user'])->findOrFail($employeeId);
        $leaveType  = $leaveTypeId > 0 ? LeaveType::findOrFail($leaveTypeId) : LeaveType::where('code', 'annual')->firstOrFail();
        $year       = now()->year;
        $saldoCuti  = $this->balance->currentBalance($employeeId, $leaveType->id, $year);

        if ($saldoCuti <= 0) {
            return [
                'employee_id'      => $employeeId,
                'employee_name'    => $employee->user->name ?? '-',
                'leave_type_id'    => $leaveType->id,
                'leave_type_name'  => $leaveType->name,
                'leave_balance'    => 0,
                'days_to_payout'   => 0,
                'daily_rate'       => 0,
                'total_payout'     => 0,
                'payout_basis'     => $this->settings->payoutBasis(),
                'can_process'      => false,
                'message'          => 'Saldo cuti kosong, tidak ada yang dapat dicairkan.',
            ];
        }

        $effectiveDays = ($daysToPayout > 0 && $daysToPayout <= $saldoCuti) ? $daysToPayout : $saldoCuti;
        $dailyRate     = $this->getDailyRate($employee);

        return [
            'employee_id'     => $employeeId,
            'employee_name'   => $employee->user->name ?? '-',
            'leave_type_id'   => $leaveType->id,
            'leave_type_name' => $leaveType->name,
            'leave_balance'   => $saldoCuti,
            'days_to_payout'  => $effectiveDays,
            'daily_rate'      => $dailyRate,
            'total_payout'    => round($effectiveDays * $dailyRate),
            'payout_basis'    => $this->settings->payoutBasis(),
            'can_process'     => true,
            'message'         => null,
        ];
    }

    /**
     * Eksekusi pencairan UPMK:
     * 1. Debit saldo cuti karyawan
     * 2. Catat di LeaveTransaction dengan audit trail & status kategori (resign / active)
     * 3. Inject ke snap payroll jika payroll ditemukan untuk periode tersebut
     */
    public function processPayoutAdvanced(
        int $employeeId,
        int $leaveTypeId,
        float $days,
        string $category, // 'resign' atau 'active'
        int $month,
        int $year,
        string $notes,
        int $userId
    ): array {
        return DB::transaction(function () use ($employeeId, $leaveTypeId, $days, $category, $month, $year, $notes, $userId) {
            $calc = $this->calculatePayout($employeeId, $leaveTypeId, $days);

            if (!$calc['can_process']) {
                return $calc;
            }

            $categoryLabel  = $category === 'resign' ? 'Pencairan Cuti (Karyawan Resign)' : 'Pencairan Cuti (Karyawan Aktif)';
            $formattedNotes = "[{$categoryLabel}] {$notes} ({$calc['days_to_payout']} Hari × Rp " . number_format($calc['daily_rate'], 0, ',', '.') . " = Total UPMK: Rp " . number_format($calc['total_payout'], 0, ',', '.') . ")";

            // 1. Debit saldo cuti
            $this->balance->debit(
                $employeeId,
                $leaveTypeId,
                $calc['days_to_payout'],
                'upmk_payout',
                [
                    'notes'           => $formattedNotes,
                    'processed_by'    => $userId,
                    'reference_month' => $month,
                    'reference_year'  => $year,
                ]
            );

            return array_merge($calc, [
                'success' => true,
                'message' => "UPMK {$calc['days_to_payout']} hari senilai Rp " . number_format($calc['total_payout'], 0, ',', '.') . " berhasil diproses & dicatat dalam transaksi cuti.",
            ]);
        });
    }

    /**
     * Membatalkan transaksi pencairan UPMK yang telah diproses.
     * 1. Mengembalikan saldo cuti (credit reversal)
     * 2. Mencabut UPMK dari record Payroll jika ada
     * 3. Menandai catatan transaksi dengan info pembatalan oleh Owner
     */
    public function cancelPayout(int $transactionId, string $cancelReason, int $cancelledByUserId): array
    {
        return DB::transaction(function () use ($transactionId, $cancelReason, $cancelledByUserId) {
            $trx = LeaveTransaction::findOrFail($transactionId);

            if ($trx->transaction_type !== 'debit' || !in_array($trx->source_type, ['upmk', 'upmk_payout'], true)) {
                return ['success' => false, 'message' => 'Transaksi ini bukan pencairan UPMK yang dapat dibatalkan.'];
            }

            if (str_contains($trx->notes ?? '', '[DIBATALKAN]')) {
                return ['success' => false, 'message' => 'Transaksi UPMK ini sudah dibatalkan sebelumnya.'];
            }

            $user = \App\Models\User::find($cancelledByUserId);
            $cancellerName = $user ? $user->name : 'Owner';
            $cancelTime    = now()->format('d M Y H:i');

            // Hitung nominal UPMK yang dibatalkan
            $subTot = 0;
            if (preg_match('/Total UPMK:\s*Rp\s*([\d\.]+)/i', $trx->notes ?? '', $nm)) {
                $subTot = (float) str_replace('.', '', $nm[1]);
            } elseif (preg_match('/([\d\.]+)\s*Hari\s*×\s*Rp\s*([\d\.]+)/i', $trx->notes ?? '', $mm)) {
                $subTot = round(((float)$mm[1]) * ((float)str_replace('.', '', $mm[2])));
            } elseif (preg_match_all('/Rp\s*([\d\.]+)/i', $trx->notes ?? '', $am)) {
                $rate = (float) str_replace('.', '', end($am[1]));
                $subTot = round(abs($trx->amount) * $rate);
            }

            // 1. Re-credit saldo cuti karyawan
            $reversalNotes = "[PEMBATALAN UPMK oleh {$cancellerName}] {$cancelReason} (Pembalikan +{$trx->amount} Hari)";
            $this->balance->credit(
                $trx->employee_id,
                $trx->leave_type_id,
                (float) abs($trx->amount),
                'manual_hrd',
                [
                    'notes'           => $reversalNotes,
                    'processed_by'    => $cancelledByUserId,
                    'reference_month' => $trx->reference_month,
                    'reference_year'  => $trx->reference_year,
                ]
            );

            // 2. Tandai transaksi asli sebagai DIBATALKAN (Void)
            $trx->update([
                'notes' => "[DIBATALKAN] (Oleh {$cancellerName} pd {$cancelTime} - Alasan: {$cancelReason}) " . $trx->notes,
            ]);

            return [
                'success' => true,
                'message' => "Pencairan UPMK sebesar {$trx->amount} hari (Rp " . number_format($subTot, 0, ',', '.') . ") berhasil dibatalkan. Saldo cuti telah dikembalikan.",
            ];
        });
    }

    /**
     * Hitung nilai gaji harian berdasarkan policy (basic_salary / total_salary).
     */
    protected function getDailyRate(Employee $employee): float
    {
        $workingDays = $employee->working_days > 0 ? $employee->working_days : 26;

        if ($this->settings->payoutBasis() === 'basic_salary') {
            $baseSalary = $employee->custom_salary
                ?? ($employee->position->base_salary ?? 0);
            return $baseSalary > 0 ? round($baseSalary / $workingDays) : 0;
        }

        // total_salary: gaji pokok + tunjangan tetap
        $baseSalary       = $employee->custom_salary ?? ($employee->position->base_salary ?? 0);
        $positionAllw     = $employee->custom_position_allw ?? ($employee->position->position_allowance ?? 0);
        $transportAllw    = $employee->custom_transport_allw ?? ($employee->position->transport_allowance ?? 0);
        $totalSalary      = $baseSalary + $positionAllw + $transportAllw;
        return $totalSalary > 0 ? round($totalSalary / $workingDays) : 0;
    }
}
