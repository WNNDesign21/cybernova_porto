<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveTransaction;
use App\Models\LeaveType;
use Illuminate\Support\Facades\DB;

/**
 * LeaveBalanceService
 * Manajemen saldo cuti: baca, kredit, debit, cek ketersediaan.
 * Setiap mutasi menghasilkan LeaveTransaction (immutable ledger).
 */
class LeaveBalanceService
{
    /**
     * Ambil atau buat record saldo untuk karyawan + tipe + tahun tertentu.
     */
    public function getOrCreate(int $employeeId, int $leaveTypeId, int $year): LeaveBalance
    {
        return LeaveBalance::firstOrCreate(
            ['employee_id' => $employeeId, 'leave_type_id' => $leaveTypeId, 'year' => $year],
            ['opening_balance' => 0, 'earned_balance' => 0, 'used_balance' => 0, 'adjusted_balance' => 0, 'expired_balance' => 0]
        );
    }

    /**
     * Saldo tersedia saat ini (computed dari kolom balance).
     */
    public function currentBalance(int $employeeId, int $leaveTypeId, ?int $year = null): float
    {
        $year    = $year ?? now()->year;
        $balance = LeaveBalance::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        if (!$balance) return 0.0;
        return $balance->current_balance;
    }

    /**
     * Apakah karyawan bisa mengambil cuti sejumlah $days?
     * Tipe 'special' tidak dibatasi saldo (jatah per-event).
     */
    public function canTakeLeave(int $employeeId, int $leaveTypeId, float $days): bool
    {
        $type = LeaveType::find($leaveTypeId);
        if (!$type) return false;
        if ($type->isSpecialPool()) return true; // Jatah khusus, tidak pakai saldo
        return $this->currentBalance($employeeId, $leaveTypeId) >= $days;
    }

    /**
     * Tambah saldo cuti (kredit).
     */
    public function credit(
        int $employeeId,
        int $leaveTypeId,
        float $amount,
        string $sourceType,
        array $meta = []
    ): LeaveTransaction {
        return DB::transaction(function () use ($employeeId, $leaveTypeId, $amount, $sourceType, $meta) {
            $year    = $meta['year'] ?? now()->year;
            $balance = $this->getOrCreate($employeeId, $leaveTypeId, $year);

            $balanceBefore = $balance->current_balance;

            // Tentukan kolom yang diupdate berdasarkan sourceType
            if ($sourceType === 'opening') {
                $balance->increment('opening_balance', $amount);
            } elseif ($sourceType === 'adjustment' || $sourceType === 'manual_hrd') {
                $balance->increment('adjusted_balance', $amount);
            } else {
                // hk_conversion, dll.
                $balance->increment('earned_balance', $amount);
            }
            $balance->refresh();
            $balanceAfter = $balance->current_balance;

            return LeaveTransaction::create([
                'employee_id'      => $employeeId,
                'leave_type_id'    => $leaveTypeId,
                'leave_balance_id' => $balance->id,
                'leave_request_id' => $meta['leave_request_id'] ?? null,
                'transaction_type' => 'credit',
                'source_type'      => $sourceType,
                'amount'           => $amount,
                'balance_before'   => $balanceBefore,
                'balance_after'    => $balanceAfter,
                'reference_month'  => $meta['reference_month'] ?? null,
                'reference_year'   => $meta['reference_year'] ?? null,
                'notes'            => $meta['notes'] ?? null,
                'processed_by'     => $meta['processed_by'] ?? null,
            ]);
        });
    }

    /**
     * Kurangi saldo cuti (debit).
     */
    public function debit(
        int $employeeId,
        int $leaveTypeId,
        float $amount,
        string $sourceType,
        array $meta = []
    ): LeaveTransaction {
        return DB::transaction(function () use ($employeeId, $leaveTypeId, $amount, $sourceType, $meta) {
            $year    = $meta['year'] ?? now()->year;
            $balance = $this->getOrCreate($employeeId, $leaveTypeId, $year);

            $balanceBefore = $balance->current_balance;

            if ($sourceType === 'expiry') {
                $balance->increment('expired_balance', $amount);
            } else {
                $balance->increment('used_balance', $amount);
            }
            $balance->refresh();
            $balanceAfter = $balance->current_balance;

            return LeaveTransaction::create([
                'employee_id'      => $employeeId,
                'leave_type_id'    => $leaveTypeId,
                'leave_balance_id' => $balance->id,
                'leave_request_id' => $meta['leave_request_id'] ?? null,
                'transaction_type' => 'debit',
                'source_type'      => $sourceType,
                'amount'           => $amount,
                'balance_before'   => $balanceBefore,
                'balance_after'    => $balanceAfter,
                'reference_month'  => $meta['reference_month'] ?? null,
                'reference_year'   => $meta['reference_year'] ?? null,
                'notes'            => $meta['notes'] ?? null,
                'processed_by'     => $meta['processed_by'] ?? null,
            ]);
        });
    }

    /**
     * Hitung total hari cuti yang sedang di-hold / pending persetujuan.
     */
    public function getPendingHoldDays(int $employeeId, int $leaveTypeId, int $year): float
    {
        return (float) \App\Models\LeaveRequest::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereYear('start_date', $year)
            ->where('status', 'like', 'pending_%')
            ->sum('total_days');
    }

    /**
     * Ringkasan saldo semua tipe cuti untuk satu karyawan di tahun tertentu.
     */
    public function getSummary(int $employeeId, int $year): array
    {
        $types    = LeaveType::active()->get();
        $balances = LeaveBalance::where('employee_id', $employeeId)
            ->where('year', $year)
            ->get()
            ->keyBy('leave_type_id');

        $pendingHolds = \App\Models\LeaveRequest::where('employee_id', $employeeId)
            ->whereYear('start_date', $year)
            ->where('status', 'like', 'pending_%')
            ->selectRaw('leave_type_id, SUM(total_days) as total_held')
            ->groupBy('leave_type_id')
            ->pluck('total_held', 'leave_type_id');

        $result = [];
        foreach ($types as $type) {
            $bal = $balances->get($type->id);
            $current = $bal ? (float)$bal->current_balance : 0.0;
            $held = (float)($pendingHolds->get($type->id) ?? 0.0);
            $available = max(0.0, $current - $held);

            $result[] = [
                'leave_type_id'     => $type->id,
                'code'              => $type->code,
                'name'              => $type->name,
                'pool_type'         => $type->pool_type,
                'current_balance'   => $current,
                'used_balance'      => $bal ? (float)$bal->used_balance : 0,
                'earned_balance'    => $bal ? (float)$bal->earned_balance : 0,
                'pending_held_days' => $held,
                'available_balance' => $available,
            ];
        }
        return $result;
    }
}
