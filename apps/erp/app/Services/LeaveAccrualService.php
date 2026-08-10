<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveHkConversion;
use App\Models\LeaveType;
use App\Models\Payroll;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * LeaveAccrualService
 * Perolehan saldo cuti: konversi kelebihan HK dan input manual.
 */
class LeaveAccrualService
{
    public function __construct(
        protected LeaveSettingService $settings,
        protected LeaveBalanceService $balance,
    ) {}

    /**
     * Deteksi kelebihan HK dari data payroll bulan & tahun tertentu.
     * Membuat record LeaveHkConversion untuk setiap karyawan yang kelebihan HK.
     */
    public function detectHkOverage(int $month, int $year): Collection
    {
        $payrolls = Payroll::with('employee')
            ->where('month', $month)
            ->where('year', $year)
            ->whereNotNull('snap')
            ->get();

        $created = collect();

        foreach ($payrolls as $payroll) {
            if (!$payroll->employee) continue;

            $snap        = is_array($payroll->snap) ? $payroll->snap : json_decode($payroll->snap, true);
            $allocatedHk = (int)($snap['working_days'] ?? $payroll->employee->working_days ?? 26);
            $approvedDays = (int)($snap['approved_days'] ?? 0);

            if ($approvedDays <= $allocatedHk) continue; // Tidak ada kelebihan

            $excessHk      = $approvedDays - $allocatedHk;
            $convertedDays = $excessHk * $this->settings->hkConversionRatio();

            // Hindari duplikat
            $existing = LeaveHkConversion::where('employee_id', $payroll->employee_id)
                ->where('reference_month', $month)
                ->where('reference_year', $year)
                ->first();

            if ($existing) continue;

            $conversion = LeaveHkConversion::create([
                'employee_id'      => $payroll->employee_id,
                'reference_month'  => $month,
                'reference_year'   => $year,
                'allocated_hk'     => $allocatedHk,
                'actual_hk_worked' => $approvedDays,
                'excess_hk'        => $excessHk,
                'converted_days'   => $convertedDays,
                'status'           => $this->settings->hkConversionMode() === 'auto'
                    ? 'auto_applied'
                    : 'pending',
            ]);

            // Jika mode auto, langsung apply ke saldo
            if ($this->settings->hkConversionMode() === 'auto') {
                $this->applyConversion($conversion);
            }

            $created->push($conversion);
        }

        return $created;
    }

    /**
     * Approve konversi HK oleh Owner (mode semi_auto).
     */
    public function approveHkConversion(int $conversionId, int $userId): LeaveHkConversion
    {
        return DB::transaction(function () use ($conversionId, $userId) {
            $conversion = LeaveHkConversion::findOrFail($conversionId);
            $conversion->update([
                'status'      => 'approved',
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
            ]);
            $transaction = $this->applyConversion($conversion, $userId);
            $conversion->update(['leave_transaction_id' => $transaction->id]);
            return $conversion->fresh();
        });
    }

    /**
     * Reject konversi HK.
     */
    public function rejectHkConversion(int $conversionId, int $userId, string $reason): LeaveHkConversion
    {
        $conversion = LeaveHkConversion::findOrFail($conversionId);
        $conversion->update([
            'status'       => 'rejected',
            'reviewed_by'  => $userId,
            'reviewed_at'  => now(),
            'review_notes' => $reason,
        ]);
        return $conversion->fresh();
    }

    /**
     * Input manual saldo cuti oleh HRD/Owner.
     */
    public function manualCredit(int $employeeId, int $leaveTypeId, float $days, string $notes, int $userId, ?int $month = null, ?int $year = null): void
    {
        $refMonth = $month ?: now()->month;
        $refYear  = $year ?: now()->year;

        $this->balance->credit(
            $employeeId,
            $leaveTypeId,
            $days,
            'manual_hrd',
            [
                'notes'           => $notes,
                'reference_month' => $refMonth,
                'reference_year'  => $refYear,
                'processed_by'    => $userId,
            ]
        );
    }

    /**
     * Pengurangan / Koreksi manual saldo cuti oleh HRD/Owner (Debit).
     */
    public function manualDebit(int $employeeId, int $leaveTypeId, float $days, string $notes, int $userId, ?int $month = null, ?int $year = null): void
    {
        $refMonth = $month ?: now()->month;
        $refYear  = $year ?: now()->year;

        $this->balance->debit(
            $employeeId,
            $leaveTypeId,
            $days,
            'adjustment',
            [
                'notes'           => $notes,
                'reference_month' => $refMonth,
                'reference_year'  => $refYear,
                'processed_by'    => $userId,
            ]
        );
    }

    /**
     * Ambil semua konversi pending untuk ditampilkan ke Owner.
     */
    public function getPendingConversions(): Collection
    {
        return LeaveHkConversion::with(['employee.user', 'employee.outlet'])
            ->pending()
            ->orderBy('reference_year')
            ->orderBy('reference_month')
            ->get();
    }

    /**
     * Terapkan konversi ke saldo cuti (kredit ke Pool 1 / annual).
     */
    protected function applyConversion(LeaveHkConversion $conversion, ?int $userId = null)
    {
        $annualType = LeaveType::where('code', 'annual')->first();
        if (!$annualType) return null;

        return $this->balance->credit(
            $conversion->employee_id,
            $annualType->id,
            $conversion->converted_days,
            'hk_conversion',
            [
                'reference_month' => $conversion->reference_month,
                'reference_year'  => $conversion->reference_year,
                'notes'           => "Konversi kelebihan HK {$conversion->reference_month}/{$conversion->reference_year}: {$conversion->excess_hk} hari → {$conversion->converted_days} hari cuti",
                'processed_by'    => $userId,
            ]
        );
    }
}
