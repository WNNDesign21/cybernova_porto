<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveHkConversion;
use App\Models\LeaveTransaction;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HkConversionService
{
    /**
     * Menghitung kelebihan HK karyawan secara real-time dari data absensi pada periode bulan & tahun terpilih.
     */
    public static function detectExcessHk(Employee $employee, int $month, int $year): array
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate   = Carbon::create($year, $month, 1)->endOfMonth();

        // 1. Ambil absensi efektif (Single Source of Truth)
        $attendances = AttendanceService::getEffectiveAttendances($employee->id, $startDate, $endDate);
        ['approved' => $approved] = AttendanceService::splitApprovedPending($attendances);

        // 2. Hitung HK Dikerjakan (Approved) yang valid: Exclude shift 'dayoff' & libur nasional tanpa kerja
        $actualWorkedDays = $approved->filter(function ($a) {
            $stL = strtolower(trim($a->status ?? ''));
            $shL = strtolower(trim($a->shift_name ?? ''));

            // Exclude dayoff murni yang bukan sakit/cuti/izin resmi
            $isExplicitLeave = in_array($stL, ['sick', 'leave', 'permit'], true);
            if ($shL === 'dayoff' && !$isExplicitLeave) {
                return false;
            }

            return in_array($stL, ['present', 'forgot', 'sick', 'leave', 'permit'], true);
        })->count();

        // 3. HK Standar (working_days, default 26/22)
        $allocatedHk = (int) ($employee->working_days ?: 26);
        $excessHk    = max(0, $actualWorkedDays - $allocatedHk);

        // 4. Cek record konversi yang sudah ada di database
        $existingConversion = LeaveHkConversion::where('employee_id', $employee->id)
            ->where('reference_month', $month)
            ->where('reference_year', $year)
            ->first();

        return [
            'employee_id'       => $employee->id,
            'reference_month'   => $month,
            'reference_year'    => $year,
            'allocated_hk'      => $allocatedHk,
            'actual_hk_worked'  => $actualWorkedDays,
            'excess_hk'         => $excessHk,
            'has_excess'        => $excessHk > 0,
            'conversion_status' => $existingConversion?->status ?? 'none',
            'conversion'        => $existingConversion,
        ];
    }

    /**
     * Memproses alokasi kelebihan HK (Split Cuti vs Cash).
     */
    public static function processConversion(
        Employee $employee,
        int $month,
        int $year,
        float $daysToLeave,
        float $daysToCash,
        ?string $reviewNotes = null,
        ?int $reviewedBy = null
    ): LeaveHkConversion {
        return DB::transaction(function () use ($employee, $month, $year, $daysToLeave, $daysToCash, $reviewNotes, $reviewedBy) {
            $detection = self::detectExcessHk($employee, $month, $year);
            $excessHk = $detection['excess_hk'];

            if (($daysToLeave + $daysToCash) > $excessHk) {
                throw new \InvalidArgumentException("Total alokasi cuti ({$daysToLeave}) dan cash ({$daysToCash}) melebihi kelebihan HK ({$excessHk} hari).");
            }

            // Hitung nominal cash jika ada alokasi cash
            $cashAmount = 0;
            if ($daysToCash > 0) {
                $baseSalary  = (float) ($employee->custom_salary ?: ($employee->position->base_salary ?? 0));
                $allocatedHk = $detection['allocated_hk'] > 0 ? $detection['allocated_hk'] : 26;
                $dailyBase   = $baseSalary / $allocatedHk;
                $cashAmount  = round($dailyBase * $daysToCash);
            }

            $expiryDate = Carbon::create($year, 12, 31)->toDateString();

            // 1. Buat atau update record konversi HK
            $conversion = LeaveHkConversion::updateOrCreate(
                [
                    'employee_id'     => $employee->id,
                    'reference_month' => $month,
                    'reference_year'  => $year,
                ],
                [
                    'allocated_hk'     => $detection['allocated_hk'],
                    'actual_hk_worked' => $detection['actual_hk_worked'],
                    'excess_hk'        => $excessHk,
                    'converted_days'   => $daysToLeave + $daysToCash,
                    'days_to_leave'    => $daysToLeave,
                    'days_to_cash'     => $daysToCash,
                    'cash_amount'      => $cashAmount,
                    'expiry_date'      => $expiryDate,
                    'status'           => 'approved',
                    'reviewed_by'      => $reviewedBy,
                    'reviewed_at'      => now(),
                    'review_notes'     => $reviewNotes ?? 'Konversi Kelebihan HK',
                ]
            );

            // 2. Jika ada alokasi Cuti Pengganti -> update leave_balances & transaksi
            if ($daysToLeave > 0) {
                $compLeaveType = LeaveType::where('code', 'compensation')->first();
                if ($compLeaveType) {
                    $balance = LeaveBalance::firstOrCreate(
                        [
                            'employee_id'   => $employee->id,
                            'leave_type_id' => $compLeaveType->id,
                            'year'          => $year,
                        ],
                        [
                            'opening_balance'  => 0,
                            'earned_balance'   => 0,
                            'used_balance'     => 0,
                            'adjusted_balance' => 0,
                            'expired_balance'  => 0,
                        ]
                    );

                    $balance->increment('earned_balance', $daysToLeave);

                    $balanceBefore = ($balance->earned_balance + $balance->adjusted_balance) - $balance->used_balance - $daysToLeave;
                    $balanceAfter  = ($balance->earned_balance + $balance->adjusted_balance) - $balance->used_balance;

                    $tx = LeaveTransaction::create([
                        'employee_id'      => $employee->id,
                        'leave_type_id'    => $compLeaveType->id,
                        'leave_balance_id' => $balance->id,
                        'transaction_type' => 'credit',
                        'source_type'      => 'hk_conversion',
                        'amount'           => $daysToLeave,
                        'balance_before'   => $balanceBefore,
                        'balance_after'    => $balanceAfter,
                        'reference_month'  => $month,
                        'reference_year'   => $year,
                        'notes'            => "Kompensasi kelebihan HK {$daysToLeave} hari (Periode " . Carbon::create($year, $month, 1)->translatedFormat('F Y') . ")",
                        'processed_by'     => $reviewedBy,
                    ]);

                    $conversion->update(['leave_transaction_id' => $tx->id]);
                }
            }

            // Catatan: Payroll tidak di-auto-update secara realtime untuk menjaga integritas snapshot.
            // Management wajib menekan tombol Generate Ulang Payroll jika ingin merefleksikan pencairan cash ke payroll.

            return $conversion;
        });
    }

    /**
     * Membatalkan (revert) konversi HK yang pernah dilakukan.
     */
    public static function cancelConversion(LeaveHkConversion $conversion): bool
    {
        return DB::transaction(function () use ($conversion) {
            if ($conversion->days_to_leave > 0) {
                $compLeaveType = LeaveType::where('code', 'compensation')->first();
                if ($compLeaveType) {
                    $balance = LeaveBalance::where('employee_id', $conversion->employee_id)
                        ->where('leave_type_id', $compLeaveType->id)
                        ->where('year', $conversion->reference_year)
                        ->first();

                    if ($balance) {
                        $balance->decrement('earned_balance', min($balance->earned_balance, $conversion->days_to_leave));
                    }
                }

                if ($conversion->leave_transaction_id) {
                    LeaveTransaction::destroy($conversion->leave_transaction_id);
                }
            }

            $conversion->delete();
            return true;
        });
    }

    /**
     * Refleksi komponen cash kebase_snap payroll bulan berjalan secara atomic.
     */

    public static function syncCashToPayroll(int $employeeId, int $month, int $year, float $cashAmount): void
    {
        $payroll = Payroll::where('employee_id', $employeeId)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        if (!$payroll) {
            return;
        }

        $snap = $payroll->base_snap ?? [];
        $snap['extra_days_pay'] = $cashAmount;

        // Recalculate total incentive & net pay
        $base            = (float) ($snap['base'] ?? 0);
        $gajiDikerjakan  = (float) ($snap['gaji_dikerjakan'] ?? $base);
        $meal            = (float) ($snap['meal'] ?? 0);
        $transport       = (float) ($snap['transport'] ?? 0);
        $positionAllw    = (float) ($snap['tunjangan_jabatan'] ?? 0);
        $overtimePay     = (float) ($snap['overtime_pay'] ?? 0);
        $insentifHadir   = (float) ($snap['insentif_kehadiran'] ?? 0);
        $nationalHolPay  = (float) ($snap['national_holiday_pay'] ?? 0);
        $bonus           = (float) ($snap['bonus'] ?? 0);
        $selisihGaji     = (float) ($snap['selisih_gaji'] ?? 0);
        $lainAllowance   = (float) ($snap['lain_lain_allowance'] ?? 0);

        $totalIncentives = $meal + $transport + $positionAllw + $overtimePay + $insentifHadir + $nationalHolPay + $bonus + $selisihGaji + $lainAllowance + $cashAmount;
        $totalDeductions = (float) $payroll->deduction;

        $netPay = $gajiDikerjakan + $totalIncentives - $totalDeductions;

        $payroll->base_snap = $snap;
        $payroll->incentive = $totalIncentives;
        $payroll->net_pay   = $netPay;
        $payroll->save();
    }
}
