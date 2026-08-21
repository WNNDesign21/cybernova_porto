<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PayslipArchive extends Component
{
    public $selectedMonth;
    public $selectedYear;
    
    // Past Payslips
    public $pastPayrolls = [];
    
    // Selected Past Payroll for Modal Detail View
    public $selectedPayroll = null;
    public $showPayrollModal = false;

    public function mount()
    {
        $this->selectedMonth = Carbon::now()->month;
        $this->selectedYear = Carbon::now()->year;

        $this->loadPastPayrolls();
    }

    private function normalizePayrollSnap($payroll)
    {
        $snap = $payroll->base_snap;
        if (!is_array($snap)) {
            $snap = [];
        }

        $hasChanges = false;

        if (!isset($snap['absent_deduction'])) {
            $base = (float) ($snap['base'] ?? 0);
            $meal = (float) ($snap['meal'] ?? 0);
            $transport = (float) ($snap['transport'] ?? 0);

            $startDate = Carbon::create($payroll->year, $payroll->month, 1)->startOfMonth();
            $endDate = Carbon::create($payroll->year, $payroll->month, 1)->endOfMonth();

            $approvedDates = Attendance::where('employee_id', $payroll->employee_id)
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
                ->where('approval_status', 'tier2_approved')
                ->get()
                ->map(fn($a) => Carbon::parse($a->clock_in ?? $a->created_at)->format('Y-m-d'))
                ->unique()
                ->toArray();

            $unpaidDays = 0;
            $current = $startDate->copy();
            while ($current->lte($endDate)) {
                $dateStr = $current->format('Y-m-d');
                if (!in_array($dateStr, $approvedDates)) {
                    $unpaidDays++;
                }
                $current->addDay();
            }

            $snap['absent_days'] = $unpaidDays;
            $snap['days_in_month'] = $startDate->daysInMonth;
            $dailyBase = $snap['days_in_month'] > 0 ? $base / $snap['days_in_month'] : 0;
            $snap['absent_deduction'] = round($unpaidDays * $dailyBase, 0);
            $hasChanges = true;
        }

        // Initialize new components for backward compatibility
        $newComponentDefaults = [
            'tunjangan_jabatan' => 0,
            'insentif_kehadiran' => null,
            'bonus' => 0,
            'selisih_gaji' => 0,
            'extra_days' => 0,
            'extra_days_pay' => 0,
            'lain_lain_allowance' => 0,
            'potongan_audit' => 0,
            'potongan_koprasi' => 0,
            'claim_sp_axis' => 0,
            'claim_sp_xl' => 0,
            'claim_sp_indosat' => 0,
            'claim_sp_smartfren' => 0,
            'potongan_keterlambatan' => null,
            'bpjs_ketenagakerjaan' => 0,
            'lain_lain_deduction' => 0,
            'ca_deduction' => null,
        ];

        foreach ($newComponentDefaults as $key => $defaultVal) {
            if (!array_key_exists($key, $snap)) {
                if ($key === 'insentif_kehadiran' || $key === 'potongan_keterlambatan') {
                    $monthAttendances = Attendance::where('employee_id', $payroll->employee_id)
                        ->whereMonth('clock_in', $payroll->month)
                        ->whereYear('clock_in', $payroll->year)
                        ->where('approval_status', 'tier2_approved')
                        ->whereIn('status', ['present', 'forgot'])
                        ->get()
                        ->sortBy('updated_at')
                        ->keyBy(function ($item) {
                            return \Carbon\Carbon::parse($item->clock_in)->toDateString();
                        });

                    $totalLatePenalty = 0;
                    $hasLate = false;

                    foreach ($monthAttendances as $attn) {
                        $lateMins = \App\Helpers\ShiftHelper::getLateMinutes($attn->shift_name, $attn->clock_in, $attn->status);
                        if ($lateMins > 0) {
                            $hasLate = true;
                        }
                        $totalLatePenalty += \App\Helpers\ShiftHelper::calculateLatePenalty($lateMins);
                    }

                    $snap['potongan_keterlambatan'] = $totalLatePenalty;
                    $snap['insentif_kehadiran'] = (!$hasLate && $monthAttendances->count() > 0) ? 20000 : 0;
                } elseif ($key === 'ca_deduction') {
                    $oldPenalties = (float) ($snap['penalty_points'] ?? 0) * 50000;
                    $absDeduct = (float) ($snap['absent_deduction'] ?? 0);
                    $snap['ca_deduction'] = max(0, $payroll->deduction - $oldPenalties - $absDeduct);
                } else {
                    $snap[$key] = $defaultVal;
                }
                $hasChanges = true;
            }
        }

        // Fallback: Jika extra_days_pay > 0 tetapi extra_days belum tercatat/masih 0
        if (!empty($snap['extra_days_pay']) && empty($snap['extra_days'])) {
            $base = (float) ($snap['base'] ?? 0);
            $workingDays = (int) ($snap['days_in_month'] ?? 26);
            $dailyBase = $workingDays > 0 ? $base / $workingDays : 0;
            if ($dailyBase > 0) {
                $snap['extra_days'] = round((float)$snap['extra_days_pay'] / $dailyBase, 1);
                $hasChanges = true;
            }
        }

        // ─── DYNAMIC PAYLOAD SNAPSHOT MAPPING ───
        $allowancesDynamic = [];
        $deductionsDynamic = [];

        // Definisi Kamus Label Komponen Standar
        $allowanceLabels = [
            'meal'                => 'Uang Makan',
            'transport'           => 'Uang Transport',
            'overtime_pay'        => 'Uang Lembur',
            'tunjangan_jabatan'   => 'Tunjangan Jabatan',
            'insentif_kehadiran'  => 'Insentif Kehadiran (Disiplin)',
            'bonus'               => 'Bonus / Komisi Kinerja',
            'selisih_gaji'        => 'Penyesuaian / Selisih Gaji',
            'extra_days_pay'      => 'Kelebihan Hari Kerja (HK)',
            'lain_lain_allowance' => 'Tunjangan Lain-Lain',
        ];

        $deductionLabels = [
            'absent_deduction'          => 'Potongan Absen / Alpha',
            'ca_deduction'              => 'Kasbon / Kasbon Gaji (CA)',
            'potongan_keterlambatan'    => 'Potongan Keterlambatan',
            'potongan_audit_gudang'     => 'Potongan Audit Gudang',
            'potongan_audit_mandiri'    => 'Potongan Audit Mandiri',
            'potongan_audit_sales_area' => 'Potongan Audit Sales Area',
            'potongan_koprasi'          => 'Potongan Koperasi (Kasbon)',
            'potongan_koperasi_pph21'   => 'Potongan Koperasi PPH21',
            'claim_sp_axis'             => 'Claim SP Axis',
            'claim_sp_xl'               => 'Claim SP XL',
            'claim_sp_indosat'          => 'Claim SP Indosat',
            'claim_sp_smartfren'        => 'Claim SP Smartfren',
            'claim_sp_telkomsel'        => 'Claim SP Telkomsel',
            'bpjs_ketenagakerjaan'      => 'BPJS Ketenagakerjaan',
            'lain_lain_deduction'       => 'Lain-Lain (Deduction)',
        ];

        // 1. Ekstrak Pendapatan (Allowances)
        if (isset($snap['allowances']) && is_array($snap['allowances'])) {
            foreach ($snap['allowances'] as $item) {
                if (is_array($item) && ($item['amount'] ?? 0) > 0) {
                    $allowancesDynamic[] = [
                        'key'    => $item['key'] ?? 'custom_allowance',
                        'label'  => $item['label'] ?? 'Tunjangan Tambahan',
                        'amount' => (float)$item['amount']
                    ];
                }
            }
        }
        
        // Fallback dari Flat Key jika belum berbentuk array allowances
        if (empty($allowancesDynamic)) {
            foreach ($allowanceLabels as $key => $label) {
                $val = (float)($snap[$key] ?? 0);
                if ($val > 0) {
                    if ($key === 'extra_days_pay' && !empty($snap['extra_days'])) {
                        $label .= " ({$snap['extra_days']} Hari)";
                    }
                    $allowancesDynamic[] = [
                        'key'    => $key,
                        'label'  => $label,
                        'amount' => $val
                    ];
                }
            }
            // Tangkap komponen custom tambahan apapun yang di-inject di snap
            foreach ($snap as $key => $val) {
                if (is_numeric($val) && (float)$val > 0 && str_ends_with($key, '_allowance') && !isset($allowanceLabels[$key])) {
                    $cleanLabel = ucwords(str_replace('_', ' ', str_replace('_allowance', '', $key)));
                    $allowancesDynamic[] = [
                        'key'    => $key,
                        'label'  => $cleanLabel,
                        'amount' => (float)$val
                    ];
                }
            }
        }

        // 2. Ekstrak Potongan (Deductions)
        if (isset($snap['deductions']) && is_array($snap['deductions'])) {
            foreach ($snap['deductions'] as $item) {
                if (is_array($item) && ($item['amount'] ?? 0) > 0) {
                    $deductionsDynamic[] = [
                        'key'    => $item['key'] ?? 'custom_deduction',
                        'label'  => $item['label'] ?? 'Potongan Lain',
                        'amount' => (float)$item['amount']
                    ];
                }
            }
        }

        // Fallback dari Flat Key jika belum berbentuk array deductions
        if (empty($deductionsDynamic)) {
            foreach ($deductionLabels as $key => $label) {
                $val = (float)($snap[$key] ?? 0);
                if ($val > 0) {
                    if ($key === 'absent_deduction' && !empty($snap['absent_days'])) {
                        $label .= " ({$snap['absent_days']} Hari)";
                    }
                    $deductionsDynamic[] = [
                        'key'    => $key,
                        'label'  => $label,
                        'amount' => $val
                    ];
                }
            }
            // Tangkap komponen custom potongan apapun yang di-inject di snap
            foreach ($snap as $key => $val) {
                if (is_numeric($val) && (float)$val > 0 && (str_ends_with($key, '_deduction') || str_starts_with($key, 'potongan_')) && !isset($deductionLabels[$key])) {
                    $cleanLabel = ucwords(str_replace('_', ' ', str_replace(['_deduction', 'potongan_'], '', $key)));
                    $deductionsDynamic[] = [
                        'key'    => $key,
                        'label'  => $cleanLabel,
                        'amount' => (float)$val
                    ];
                }
            }
        }

        $snap['allowances_dynamic'] = $allowancesDynamic;
        $snap['deductions_dynamic'] = $deductionsDynamic;

        if ($hasChanges) {
            $base = (float) ($snap['base'] ?? 0);
            $meal = (float) ($snap['meal'] ?? 0);
            $transport = (float) ($snap['transport'] ?? 0);
            $overtimePay = (float) ($snap['overtime_pay'] ?? 0);

            $incentive = $meal + $transport + $overtimePay + 
                         ($snap['tunjangan_jabatan'] ?? 0) + 
                         ($snap['insentif_kehadiran'] ?? 0) + 
                         ($snap['bonus'] ?? 0) + 
                         ($snap['selisih_gaji'] ?? 0) + 
                         ($snap['extra_days_pay'] ?? 0) + 
                         ($snap['lain_lain_allowance'] ?? 0);

            $absentDeduction = (float) ($snap['absent_deduction'] ?? 0);
            $caDeduction = (float) ($snap['ca_deduction'] ?? 0);

            $deduction = $absentDeduction + $caDeduction + 
                        ($snap['potongan_keterlambatan'] ?? 0) + 
                        ($snap['potongan_audit'] ?? 0) + 
                        ($snap['potongan_koprasi'] ?? 0) + 
                        ($snap['claim_sp_axis'] ?? 0) + 
                        ($snap['claim_sp_xl'] ?? 0) + 
                        ($snap['claim_sp_indosat'] ?? 0) + 
                        ($snap['bpjs_ketenagakerjaan'] ?? 0) + 
                        ($snap['lain_lain_deduction'] ?? 0);

            $payroll->base_snap = $snap;
            $payroll->incentive = $incentive;
            $payroll->deduction = $deduction;
            $payroll->net_pay = $base + $incentive - $deduction;
            $payroll->save();
        } else {
            // Simpan snapshot dynamic jika baru dibuat
            $payroll->base_snap = $snap;
            $payroll->save();
        }
    }

    public function loadPastPayrolls()
    {
        $user = Auth::user();
        $employee = Employee::where('user_id', $user->id)->first();

        if ($employee) {
            $payrolls = Payroll::where('employee_id', $employee->id)
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->get();

            foreach ($payrolls as $payroll) {
                $this->normalizePayrollSnap($payroll);
            }

            // Reload to get normalized data
            $this->pastPayrolls = Payroll::where('employee_id', $employee->id)
                ->orderBy('year', 'desc')
                ->orderBy('month', 'desc')
                ->get();
        }
    }

    public $payrollDetail = [];

    public function viewPayroll($id)
    {
        $payroll = Payroll::with(['employee.user', 'employee.position', 'employee.outlet'])->findOrFail($id);
        $this->normalizePayrollSnap($payroll);

        $this->selectedPayroll  = $payroll;
        $this->showPayrollModal = true;
        $this->payrollDetail    = app(\App\Services\PayslipDetailService::class)->buildFullDetail($payroll);
    }

    public function closePayrollModal()
    {
        $this->showPayrollModal = false;
        $this->selectedPayroll = null;
    }

    public function getHolidays($year)
    {
        return [];
    }

    public function getRealtimeSalaryProperty()
    {
        $user = Auth::user();
        $employee = Employee::where('user_id', $user->id)
            ->with(['position', 'outlet'])
            ->first();

        if (!$employee) {
            return null;
        }

        $pos = $employee->position;
        $baseSalary = (float) ($employee->custom_salary ?? $pos->base_salary ?? 0);
        $mealAllw = (float) ($pos?->meal_allw ?? 0);
        $transportAllw = (float) ($pos?->transport_allw ?? 0);

        $month = (int) $this->selectedMonth;
        $year = (int) $this->selectedYear;

        // 1. Calculate working days in the selected month
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();
        $totalDays = $startDate->daysInMonth;
        
        $holidays = $this->getHolidays($year);
        
        $workingDaysCount = 0;
        $calendarDays = [];

        // Pre-fetch all attendances for the selected month to avoid N+1 query
        $attendances = Attendance::where('employee_id', $employee->id)
            ->where(function($q) use ($month, $year) {
                $q->where(function($sub) use ($month, $year) {
                    $sub->whereNotNull('clock_in')
                        ->whereMonth('clock_in', $month)
                        ->whereYear('clock_in', $year);
                })->orWhere(function($sub) use ($month, $year) {
                    $sub->whereNull('clock_in')
                        ->whereMonth('created_at', $month)
                        ->whereYear('created_at', $year);
                });
            })
            ->get()
            ->sortBy('updated_at')
            ->keyBy(function ($item) {
                $date = $item->clock_in ?? $item->created_at;
                return Carbon::parse($date)->toDateString();
            });

        $currentDate = $startDate->copy();
        $today = Carbon::today();

        while ($currentDate->lte($endDate)) {
            $dateStr = $currentDate->toDateString();
            $dayOfWeek = $currentDate->dayOfWeek;
            
            $isSunday = false;
            $isHoliday = false;
            $holidayName = null;

            $isWorkday = true;
            if ($isWorkday) {
                $workingDaysCount++;
            }

            // Determine status for this day
            $status = 'future'; // default
            $label = 'Belum Berjalan';
            $paid = false;
            $attn = $attendances->get($dateStr);

            if ($currentDate->lt($today) || $currentDate->equalTo($today)) {
                if ($isSunday) {
                    $status = 'sunday';
                    $label = 'Libur Mingguan';
                } elseif ($isHoliday) {
                    $status = 'holiday';
                    $label = 'Libur Nasional: ' . $holidayName;
                } else {
                    if ($attn) {
                        if ($attn->approval_status === 'tier2_approved') {
                            // Dayoff (by shift name or status)
                            if ($attn->shift_name === 'dayoff' || $attn->status === 'dayoff') {
                                $status = 'dayoff';
                                $label = 'Dayoff (Upah Rp 0)';
                                $paid = false;
                            } elseif ($attn->status === 'present') {
                                $status = 'present';
                                $label = 'Hadir (Disetujui)';
                                $paid = true;
                            } elseif ($attn->status === 'forgot') {
                                $status = 'forgot_approved';
                                $label = 'Lupa Absen (Disetujui)';
                                $paid = true;
                            } elseif ($attn->status === 'sick') {
                                $status = 'sick_approved';
                                $label = 'Sakit (Disetujui)';
                                $paid = true;
                            } elseif ($attn->status === 'leave') {
                                $status = 'leave_approved';
                                $label = 'Izin (Disetujui)';
                                $paid = true;
                            } else {
                                // Fallback: any other tier2_approved attendance is still approved/paid
                                $status = 'present';
                                $label = 'Hadir (Disetujui)';
                                $paid = true;
                            }
                        } elseif ($attn->approval_status === 'rejected') {
                            $status = 'rejected';
                            $label = match($attn->status) {
                                'present' => 'Hadir (Ditolak)',
                                'forgot'  => 'Lupa Absen (Ditolak)',
                                'sick'    => 'Sakit (Ditolak)',
                                'leave'   => 'Izin (Ditolak)',
                                'dayoff'  => 'Dayoff (Ditolak)',
                                default   => 'Absensi (Ditolak)',
                            };
                        } elseif ($attn->approval_status === 'tier1_approved') {
                            $status = 'tier1_pending';
                            $label = 'Disetujui Manager (Menunggu Owner)';
                        } else {
                            // pending or null
                            $status = 'pending';
                            $label = 'Menunggu Persetujuan';
                        }
                    } else {
                        if ($currentDate->equalTo($today)) {
                            $status = 'today_absent';
                            $label = 'Belum Absen Hari Ini';
                        } else {
                            $status = 'absent';
                            $label = 'Alfa / Tanpa Keterangan';
                        }
                    }
                }
            }

            $calendarDays[] = [
                'date' => $currentDate->copy(),
                'status' => $status,
                'label' => $label,
                'paid' => $paid,
                'is_workday' => $isWorkday,
                'attendance' => $attn
            ];

            $currentDate->addDay();
        }

        // Daily Rate Formula
        $workingDaysLimit = $employee->working_days ?: 26;
        $dailyRate = $workingDaysLimit > 0 ? $baseSalary / $workingDaysLimit : 0;
        
        // Paid workdays count: Hari Libnas tidak dihitung ke HK reguler (karena dibayar via NH Pay)
        $paidDaysCount = collect($calendarDays)->filter(function($d) {
            if (!$d['paid']) return false;
            $attn = $d['attendance'];
            if ($attn && \App\Helpers\ShiftHelper::isNationalHolidayShift($attn->shift_name)) {
                return false;
            }
            return true;
        })->count();
        
        // Accumulated Base Salary
        $accumulatedBase = $dailyRate * $paidDaysCount;
        
        // Pro-rated Allowances
        $accumulatedMeal = $workingDaysLimit > 0 ? ($mealAllw / $workingDaysLimit) * $paidDaysCount : 0;
        $accumulatedTransport = $workingDaysLimit > 0 ? ($transportAllw / $workingDaysLimit) * $paidDaysCount : 0;
        
        // Overtime & National Holiday Pay Calculation
        $totalOvertimeHours = 0;
        $totalOvertimePay = 0.0;
        $totalNhPay = 0.0;
        $totalNhCount = 0;

        foreach ($calendarDays as &$day) {
            $attn = $day['attendance'];
            $dayOvertimePay = 0.0;
            $dayNhPay = 0.0;
            $isNh = false;

            if ($attn && $attn->approval_status === 'tier2_approved' && ($attn->status === 'present' || $attn->status === 'forgot')) {
                if (\App\Helpers\ShiftHelper::isNationalHolidayShift($attn->shift_name)) {
                    $isNh = true;
                    $sIn = $attn->nh_schedule_in;
                    $sOut = $attn->nh_schedule_out;
                    $dbShift = null;
                    if (empty($sIn) || empty($sOut)) {
                        $dbShift = \App\Models\Shift::where('shift_name', $attn->shift_name)->first();
                        if ($dbShift) {
                            $sIn = $sIn ?: substr($dbShift->schedule_in, 0, 5);
                            $sOut = $sOut ?: substr($dbShift->schedule_out, 0, 5);
                        }
                    }
                    $restMins = $attn->nh_rest_minutes ?? 0;
                    if ($restMins === 0) {
                        if (!$dbShift) {
                            $dbShift = \App\Models\Shift::where('shift_name', $attn->shift_name)->first();
                        }
                        if ($dbShift) {
                            $restMins = (int)($dbShift->default_rest_minutes ?? 0);
                        }
                    }
                    $dayNhPay = \App\Helpers\ShiftHelper::calculateNationalHolidayPay(
                        $attn->clock_in,
                        $attn->clock_out,
                        $employee,
                        $sIn,
                        $sOut,
                        $attn->nh_hourly_rate,
                        $attn->shift_name,
                        $restMins
                    );
                    $totalNhPay += $dayNhPay;
                    $totalNhCount++;
                } else {
                    $totalOvertimeHours += (float) ($attn->overtime_hours ?? 0);
                    $dayOvertimePay = \App\Helpers\ShiftHelper::calculateOvertimePay(
                        $attn->shift_name,
                        $attn->clock_in,
                        $attn->clock_out,
                        null,
                        $employee,
                        null,
                        $attn->overtime_hours
                    );
                    $totalOvertimePay += $dayOvertimePay;
                }
            }

            $day['is_nh'] = $isNh;
            $day['nh_pay'] = $dayNhPay;
            $day['overtime_pay'] = $dayOvertimePay;
        }
        unset($day);

        $totalEarned = $accumulatedBase + $accumulatedMeal + $accumulatedTransport + $totalOvertimePay + $totalNhPay;

        return [
            'employee' => $employee,
            'baseSalary' => $baseSalary,
            'mealAllw' => $mealAllw,
            'transportAllw' => $transportAllw,
            'dailyRate' => $dailyRate,
            'workingDaysCount' => $workingDaysLimit,
            'paidDaysCount' => $paidDaysCount,
            'accumulatedBase' => $accumulatedBase,
            'accumulatedMeal' => $accumulatedMeal,
            'accumulatedTransport' => $accumulatedTransport,
            'totalOvertimeHours' => $totalOvertimeHours,
            'totalOvertimePay' => $totalOvertimePay,
            'totalNhPay' => $totalNhPay,
            'totalNhCount' => $totalNhCount,
            'totalEarned' => $totalEarned,
            'calendarDays' => $calendarDays
        ];
    }

    public function render()
    {
        return view('livewire.employee.payslip-archive');
    }
}
