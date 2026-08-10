<?php

namespace App\Services;

use App\Models\Payroll;
use App\Models\Attendance;
use Carbon\Carbon;

class PayslipDetailService
{
    /**
     * Build 100% complete normalized payslip detail dataset (Single Source of Truth).
     */
    public function buildFullDetail(Payroll $payroll): array
    {
        $employee = $payroll->employee;
        if (!$employee) return [];

        $snap = is_array($payroll->base_snap) ? $payroll->base_snap : [];
        $workingDays = (int)($snap['days_in_month'] ?? 26);
        $baseGaji    = (float)($snap['base'] ?? 0);
        $dailyBase   = $workingDays > 0 ? $baseGaji / $workingDays : 0;

        $rawNormalHk    = isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : ($snap['approved_days'] ?? 0);
        $normalHk       = min($rawNormalHk, $workingDays);
        $gajiDikerjakan = round($dailyBase * $normalHk);

        $startDate = Carbon::create($payroll->year, $payroll->month, 1)->startOfMonth();
        $endDate   = Carbon::create($payroll->year, $payroll->month, 1)->endOfMonth();

        $attendances = Attendance::with('outlet')
            ->where('employee_id', $employee->id)
            ->where(function($q) use ($payroll) {
                $q->where(function($sub) use ($payroll) {
                    $sub->whereNotNull('clock_in')
                        ->whereMonth('clock_in', $payroll->month)
                        ->whereYear('clock_in', $payroll->year);
                })->orWhere(function($sub) use ($payroll) {
                    $sub->whereNull('clock_in')
                        ->whereMonth('created_at', $payroll->month)
                        ->whereYear('created_at', $payroll->year);
                });
            })
            ->get()
            ->keyBy(fn($item) => $item->clock_in ? Carbon::parse($item->clock_in)->format('Y-m-d') : Carbon::parse($item->created_at)->format('Y-m-d'));

        // Preload Leave Requests (Cuti / Izin / Sakit) yang disetujui untuk karyawan di bulan ini
        $leaveRequests = \App\Models\LeaveRequest::with('leaveType')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->toDateString(), $endDate->toDateString()])
                  ->orWhereBetween('end_date', [$startDate->toDateString(), $endDate->toDateString()]);
            })->get();

        $shift = $employee->shift;
        $lateThresholdMin = $shift ? (int) $shift->late_threshold_minutes : 0;
        $defaultPenaltyRate = 1000;

        $dailyBreakdown = [];
        $lateDates      = [];
        $absentDates    = [];

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dateStr = $date->format('Y-m-d');
            $att     = $attendances->get($dateStr);

            $dayName       = $date->translatedFormat('l');
            $dateFormatted = $date->translatedFormat('d M Y');

            $status         = 'absent';
            $shiftName      = $shift ? $shift->shift_name : 'Reguler';
            $outletName     = '-';
            $clockIn        = '-';
            $clockOut       = '-';
            $dailyPay       = 0.0;
            $overtimeHours  = 0.0;
            $overtimePay    = 0.0;
            $lateMinutes    = 0;
            $latePenalty    = 0.0;
            $isDayoff       = false;

            // Check Dayoff resmi / Lifecycle status Karyawan
            $lifecycleStatus = \App\Helpers\EmployeeLifecycleHelper::getDayLifecycleStatus($employee, $dateStr);
            if ($lifecycleStatus !== \App\Helpers\EmployeeLifecycleHelper::ACTIVE_WORK) {
                $isDayoff = true;
                $status   = 'dayoff';
                $shiftName = 'OFF / Libur';
            }

            // Check Cuti / Izin / Sakit dari Leave Requests
            $leaveTypeName  = null;
            $leaveReq = $leaveRequests->first(function($lr) use ($dateStr) {
                return $dateStr >= $lr->start_date && $dateStr <= $lr->end_date;
            });

            if ($leaveReq) {
                $leaveTypeName = $leaveReq->leaveType->name ?? 'Cuti / Izin';
                $typeName = strtolower(trim($leaveTypeName));
                if (str_contains($typeName, 'sakit') || str_contains($typeName, 'sick')) {
                    $status = 'sick';
                } elseif (str_contains($typeName, 'izin') || str_contains($typeName, 'permit')) {
                    $status = 'permit';
                } else {
                    $status = 'leave';
                }
                $shiftName = $leaveTypeName;
            }

            if ($att) {
                $status     = $att->status ?: $status;
                $shiftName  = $att->shift_name ?: $shiftName;
                $outletName = $att->outlet ? $att->outlet->name : ($employee->outlet->name ?? '-');
                $clockIn    = $att->clock_in ? Carbon::parse($att->clock_in)->format('H:i') : '-';
                $clockOut   = $att->clock_out ? Carbon::parse($att->clock_out)->format('H:i') : '-';

                $cleanShiftName = strtolower(trim($shiftName));
                $isOffShiftName = $cleanShiftName === 'dayoff' || str_contains($cleanShiftName, 'off');

                // KUNCI PRESISI: Jika shift dayoff dan clock_in 00:00 / kosong -> WAJIB DAYOFF, BUKAN HADIR!
                if ($isOffShiftName && ($clockIn === '00:00' || $clockIn === '-' || empty($att->clock_in))) {
                    $status   = 'dayoff';
                    $isDayoff = true;
                    $dailyPay = 0.0;
                } elseif (in_array($status, ['present', 'forgot'], true)) {
                    $dailyPay = round($dailyBase);

                    if ($shift && $att->clock_in) {
                        $scheduledIn = Carbon::parse($dateStr . ' ' . $shift->start_time);
                        $actualIn    = Carbon::parse($att->clock_in);

                        if ($actualIn->gt($scheduledIn)) {
                            $diffMin = (int) $scheduledIn->diffInMinutes($actualIn);
                            if ($diffMin > $lateThresholdMin) {
                                $lateMinutes = $diffMin;
                                $rate = $shift->late_penalty_per_minute > 0 ? (float)$shift->late_penalty_per_minute : $defaultPenaltyRate;
                                $latePenalty = round($lateMinutes * $rate);
                                $lateDates[] = $dateStr;
                            }
                        }
                    }

                    if ($att->is_overtime && $att->overtime_duration_minutes > 0) {
                        $overtimeHours = round($att->overtime_duration_minutes / 60, 1);
                        $overtimePay   = (float)$att->overtime_pay_amount;
                    }
                }
            } else {
                if ($status === 'absent' && !$isDayoff && !$leaveReq) {
                    $absentDates[] = $dateStr;
                }
            }

            // Kunci mati: Jika shift_name adalah dayoff / mengandung kata off (tanpa jam kerja sah), paksa status = dayoff & dailyPay = 0
            $cleanShift = strtolower(trim($shiftName));
            if ($cleanShift === 'dayoff' || str_contains($cleanShift, 'off')) {
                // Hanya jika tidak ada clock_in dan clock_out yang benar-benar melakukan lembur/kerja
                if ($clockIn === '-' || empty($att->clock_in)) {
                    $isDayoff = true;
                    $status   = 'dayoff';
                    $dailyPay = 0.0;
                }
            }

            $dailyBreakdown[] = [
                'date_str'        => $dateStr,
                'date_formatted'  => $dateFormatted,
                'day_name'        => $dayName,
                'status'          => $status,
                'shift_name'      => $shiftName,
                'leave_type_name' => $leaveTypeName,
                'outlet_name'     => $outletName,
                'clock_in'        => $clockIn,
                'clock_out'       => $clockOut,
                'daily_pay'       => $dailyPay,
                'overtime_hours'  => $overtimeHours,
                'overtime_pay'    => $overtimePay,
                'late_minutes'    => $lateMinutes,
                'late_penalty'    => $latePenalty,
                'is_dayoff'       => $isDayoff,
            ];
        }

        // Calculate Summary Counters
        $dayoffCount = count(array_filter($dailyBreakdown, fn($r) => $r['status'] === 'dayoff'));
        $leaveCount  = count(array_filter($dailyBreakdown, fn($r) => $r['status'] === 'leave'));
        $permitCount = count(array_filter($dailyBreakdown, fn($r) => $r['status'] === 'permit'));
        $sickCount   = count(array_filter($dailyBreakdown, fn($r) => $r['status'] === 'sick'));

        // Calculate Employee Tenure (Masa Kerja)
        $tenureStr = '-';
        if (!empty($employee->join_date)) {
            $joinDate = Carbon::parse($employee->join_date);
            $payDate  = Carbon::create($payroll->year, $payroll->month, 1);
            if ($joinDate->lte($payDate)) {
                $diff = $joinDate->diff($payDate);
                $tenureParts = [];
                if ($diff->y > 0) $tenureParts[] = $diff->y . ' Thn';
                if ($diff->m > 0) $tenureParts[] = $diff->m . ' Bln';
                $tenureStr = !empty($tenureParts) ? implode(' ', $tenureParts) : '< 1 Bln';
            }
        }

        // Bank Info
        $bankName    = $employee->bank_name ?? '-';
        $bankAccount = $employee->bank_acc ?? $employee->bank_account_number ?? $employee->bank_account ?? '-';
        $bankHolder  = $employee->bank_account_holder ?? $employee->user->name ?? '-';

        // Employment Status
        $employmentStatus = match($employee->employment_status ?? 'permanent') {
            'contract'  => 'Kontrak (PKWT)',
            'probation' => 'Probation / Percobaan',
            default     => 'Tetap (Permanent)',
        };

        // Tax & BPJS Info
        $npwp       = !empty($employee->npwp) ? $employee->npwp : '-';
        $bpjsNumber = !empty($employee->bpjs_number) ? $employee->bpjs_number : '-';

        return [
            'payroll'           => $payroll,
            'snap'              => $snap,
            'base'              => $baseGaji,
            'working_days'      => $workingDays,
            'daily_base'        => $dailyBase,
            'normal_hk'         => $normalHk,
            'gaji_dikerjakan'   => $gajiDikerjakan,
            'allowances_dynamic'=> $snap['allowances_dynamic'] ?? [],
            'deductions_dynamic'=> $snap['deductions_dynamic'] ?? [],
            'daily_breakdown'   => $dailyBreakdown,
            'late_dates'        => $lateDates,
            'absent_dates'      => $absentDates,
            'dayoff_count'      => $dayoffCount,
            'leave_count'       => $leaveCount,
            'permit_count'      => $permitCount,
            'sick_count'        => $sickCount,
            'overtime_hours'    => (float)($snap['overtime_hours'] ?? 0),
            'tenure'            => $tenureStr,
            'bank_name'         => $bankName,
            'bank_account'      => $bankAccount,
            'bank_holder'       => $bankHolder,
            'employment_status' => $employmentStatus,
            'npwp'              => $npwp,
            'bpjs_number'       => $bpjsNumber,
        ];
    }
}
