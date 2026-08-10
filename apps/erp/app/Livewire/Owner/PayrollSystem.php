<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Position;
use App\Models\Attendance;
use App\Models\CashAdvance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PayrollSystem extends Component
{
    use WithFileUploads;

    public $month;
    public $year;
    public $search = '';
    public $selectedOutletId = '';
    public $sortField = 'name';
    public $sortDirection = 'asc';
    public $allowanceFile;
    public $deductionFile;
    
    // Summary Metrics
    public $totalNetPay = 0;
    public $totalIncentives = 0;
    public $totalDeductions = 0;
    public $totalLatePenalties = 0;

    // Detail View
    public $selectedPayroll = null;
    public $showDetail = false;
    public $adjustmentAmount = 0;
    public $adjustmentNote = '';
    public $adjustmentType = 'incentive';

    // Edit Form properties
    public $tunjangan_jabatan = 0;
    public $insentif_kehadiran = 0;
    public $bonus = 0;
    public $bonus_kpi_bulan = 0;
    public $bonus_kpi_q1 = 0;
    public $bonus_kpi_semester = 0;
    public $bonus_lain_1 = 0;
    public $bonus_lain_2 = 0;
    public $bonus_lain_3 = 0;
    public $selisih_gaji = 0;
    public $lain_lain_allowance = 0;
    
    public $potongan_audit = 0;
    public $potongan_audit_gudang = 0;
    public $potongan_audit_mandiri = 0;
    public $potongan_audit_sales_area = 0;
    public $potongan_koprasi = 0;
    public $potongan_koperasi_pph21 = 0;
    public $claim_sp_axis = 0;
    public $claim_sp_xl = 0;
    public $claim_sp_indosat = 0;
    public $claim_sp_smartfren = 0;
    public $claim_sp_telkomsel = 0;
    public $potongan_keterlambatan = 0;
    public $bpjs_ketenagakerjaan = 0;
    public $lain_lain_deduction = 0;

    public $selectedPayrollIds = [];

    // Setting states
    public $isSettingModalOpen = false;
    public $allowedRoles = []; // array map role (departemen) => ['view', 'create', 'edit', 'delete']
    public $allRoles = [];
    public $allowedPositions = []; // array map position ID => ['view', 'create', 'edit', 'delete']
    public $allPositions = [];

    // Import Preview Properties
    public $showPreviewModal = false;
    public $previewType = 'allowance';
    
    // Digital Payslip Slip View Modal (Preview)
    public $showPayrollModal = false;
    public $payrollDetail = [];
    public $previewData = [];
    public $previewSummary = [];

    // Detail Audit Tab State
    public $activeDetailTab = 'ringkasan';

    // Detail Audit Data (populated saat viewDetail dipanggil)
    public $detailOvertimeRows     = [];
    public $detailNHRows           = [];
    public $detailLateRows         = [];
    public $detailAbsentDates      = [];
    public $detailPendingRows      = [];
    public $detailHadirRows        = [];
    public $detailLeaveRows        = [];
    public $detailAttendanceSummary = [];


    protected $queryString = ['month', 'year'];

    public function mount()
    {
        $month = request('month');
        $year = request('year');

        $this->month = (!empty($month) && is_numeric($month)) ? (int)$month : (int)Carbon::now()->month;
        $this->year = (!empty($year) && is_numeric($year)) ? (int)$year : (int)Carbon::now()->year;

        $this->calculateSummaries();
    }

    /**
     * Memeriksa apakah data snapshot payroll tidak sesuai (discrepancy) dengan data real-time terkini.
     */
    public function checkDiscrepancy($payroll): array
    {
        $snap = is_array($payroll->base_snap) ? $payroll->base_snap : [];
        $employeeId = $payroll->employee_id;
        $month = (int) $payroll->month;
        $year = (int) $payroll->year;

        $reasons = [];

        // 1. Cek Discrepancy Konversi HK (Cash Pay)
        $hkConversion = \App\Models\LeaveHkConversion::where('employee_id', $employeeId)
            ->where('reference_month', $month)
            ->where('reference_year', $year)
            ->first();
        $realExtraCash = (float) ($hkConversion?->cash_amount ?? 0);
        $snapExtraCash = (float) ($snap['extra_days_pay'] ?? 0);

        if ($realExtraCash !== $snapExtraCash) {
            $reasons[] = 'Konversi Kelebihan HK';
        }

        // 2. Cek Discrepancy Absensi / Approved HK
        $startDate = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();
        $attendances = \App\Services\AttendanceService::getEffectiveAttendances($employeeId, $startDate, $endDate);
        ['approved' => $approved] = \App\Services\AttendanceService::splitApprovedPending($attendances);
        
        $employee = \App\Models\Employee::find($employeeId);
        $workingDays = ($employee && $employee->working_days) ? $employee->working_days : 26;

        $monthAttendances = $approved->filter(function($a) {
            $statusLower = strtolower(trim($a->status ?? ''));
            $shiftLower  = strtolower(trim($a->shift_name ?? ''));

            $isPaidStatus = in_array($statusLower, ['present', 'forgot', 'sick', 'leave', 'permit'], true);
            $isExplicitSickLeavePermit = in_array($statusLower, ['sick', 'leave', 'permit'], true);

            $isDayoff = ($statusLower === 'dayoff') || (!$isExplicitSickLeavePermit && $shiftLower === 'dayoff');
            $isLibNas = \App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name);

            return $isPaidStatus && !$isDayoff && !$isLibNas;
        });

        $realApprovedCount = min($monthAttendances->count(), $workingDays);
        $snapApprovedCount = isset($snap['approved_days']) ? (int) $snap['approved_days'] : (isset($snap['normal_hk_dikerjakan']) ? (int) $snap['normal_hk_dikerjakan'] : $realApprovedCount);

        if ($realApprovedCount !== $snapApprovedCount) {
            $reasons[] = 'Absensi/Hari Kerja';
        }

        return [
            'has_discrepancy' => !empty($reasons),
            'reasons'         => $reasons,
            'reason_str'      => implode(', ', $reasons),
        ];
    }

    public function exportExcel()
    {
        $monthName = date('F', mktime(0, 0, 0, (int)$this->month, 1));
        $filename = 'laporan_payroll_' . $monthName . '_' . $this->year . '.xlsx';
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\PayrollExport((int)$this->month, (int)$this->year), $filename);
    }

    public function downloadAllowanceTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\AllowanceTemplateExport(), 'template_penambahan_gaji.xlsx');
    }

    public function downloadDeductionTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\DeductionTemplateExport(), 'template_pengurangan_gaji.xlsx');
    }

    public function downloadSinglePayslip(int $payrollId)
    {
        $token = \Illuminate\Support\Facades\Crypt::encrypt($payrollId);
        $url = route('owner.payroll.print', ['token' => $token]);
        $this->dispatch('open-print-tab', url: $url);
    }

    public function downloadSelectedPayslips()
    {
        if (empty($this->selectedPayrollIds)) {
            session()->flash('error', 'Pilih minimal 1 karyawan untuk mendownload slip gaji.');
            return;
        }

        $token = \Illuminate\Support\Facades\Crypt::encrypt($this->selectedPayrollIds);
        $url = route('owner.payroll.print', ['token' => $token]);
        $this->dispatch('open-print-tab', url: $url);
    }

    public function downloadAllPayslips()
    {
        $url = route('owner.payroll.print', ['month' => $this->month, 'year' => $this->year]);
        $this->dispatch('open-print-tab', url: $url);
    }

    public function calculateSummaries()
    {
        // Auto-Cleanup: Hapus record payroll cacat di database yang terbuat untuk bulan sebelum karyawan bergabung
        $invalidPayrolls = Payroll::where('month', $this->month)
            ->where('year', $this->year)
            ->with('employee')
            ->get()
            ->filter(function($p) {
                return $p->employee && !\App\Helpers\EmployeeLifecycleHelper::isEmployeeActiveInMonth($p->employee, (int)$this->month, (int)$this->year);
            });

        foreach ($invalidPayrolls as $invP) {
            $invP->delete();
        }

        $payrolls = Payroll::where('month', $this->month)
            ->where('year', $this->year)
            ->get();

        $this->totalNetPay = $payrolls->sum('net_pay');
        $this->totalIncentives = $payrolls->sum('incentive');
        $this->totalDeductions = $payrolls->sum('deduction');
        
        $this->totalLatePenalties = 0;
        foreach ($payrolls as $p) {
            $snap = $p->base_snap;
            $this->totalLatePenalties += (float) ($snap['potongan_keterlambatan'] ?? 0);
        }
    }

    public function generatePayroll()
    {
        $activeEmployees = Employee::where('is_active', true)
            ->whereHas('user', function($q) {
                $q->where('email', '!=', 'tariktunai@mitrasubur.com')
                  ->where('email', '!=', 'system@mitrasubur.com');
            })
            ->with('position')->get();
        $generatedCount = 0;

        $startDate = Carbon::create((int)$this->year, (int)$this->month, 1)->startOfMonth();
        $monthEnd = Carbon::create((int)$this->year, (int)$this->month, 1)->endOfMonth();
        $isCurrentMonthPeriod = ((int)$this->year === (int)Carbon::now()->year && (int)$this->month === (int)Carbon::now()->month);
        $endDate = $isCurrentMonthPeriod ? Carbon::today() : $monthEnd;

        foreach ($activeEmployees as $employee) {
            // JAMINAN MUTLAK: Jangan pernah generate payroll jika karyawan belum bergabung atau sudah habis kontrak pada bulan ini
            if (!\App\Helpers\EmployeeLifecycleHelper::isEmployeeActiveInMonth($employee, (int)$this->month, (int)$this->year)) {
                continue;
            }

            // Check if payroll already exists for this period
            $existing = Payroll::where('employee_id', $employee->id)
                ->where('month', $this->month)
                ->where('year', $this->year)
                ->first();

            if ($existing) continue;

            $base = (float) ($employee->custom_salary ?? $employee->position?->base_salary ?? 0);
            $meal = (float) ($employee->position?->meal_allw ?? 0);
            $transport = (float) ($employee->custom_transport_allw ?? $employee->position?->transport_allw ?? 0);
            $positionAllw = (float) ($employee->custom_position_allw ?? $employee->position?->position_allw ?? 0);

            // Single Source of Truth from AttendanceService
            $effective = \App\Services\AttendanceService::getEffectiveAttendances($employee->id, $startDate, $endDate);
            ['approved' => $approved, 'pending' => $pending] = \App\Services\AttendanceService::splitApprovedPending($effective);

            $approvedDates = $approved->keys()->toArray();

            $unpaidDays = 0; // Potongan Alfa
            $notStartedDays = 0; // Potongan Belum Kerja
            $notStartedDates = [];
            $current = $startDate->copy();
            $joinDate = $employee->join_date ? \Carbon\Carbon::parse($employee->join_date) : null;
            while ($current->lte($endDate)) {
                $dateStr = $current->format('Y-m-d');
                $lifecycleStatus = \App\Helpers\EmployeeLifecycleHelper::getDayLifecycleStatus($employee, $dateStr);

                if ($current->lte(Carbon::today()) && !in_array($dateStr, $approvedDates) && !$pending->has($dateStr)) {
                    if ($lifecycleStatus === \App\Helpers\EmployeeLifecycleHelper::NOT_STARTED) {
                        $notStartedDays++;
                        $notStartedDates[] = [
                            'tanggal' => Carbon::parse($dateStr)->translatedFormat('D, d M Y'),
                            'hari'    => Carbon::parse($dateStr)->translatedFormat('l'),
                        ];
                    } elseif ($lifecycleStatus === \App\Helpers\EmployeeLifecycleHelper::ACTIVE_WORK) {
                        $unpaidDays++;
                    }
                }
                $current->addDay();
            }

            // HK Normal (Dikerjakan): Menyertakan status 'present', 'forgot', 'sick', 'leave', dan 'permit' yang disetujui
            // Jika status adalah sick/leave/permit, TETAP dihitung sebagai Hari Kerja Dibayar meskipun shift_name berisi 'dayoff'
            $monthAttendances = $approved->filter(function($a) {
                $statusLower = strtolower(trim($a->status ?? ''));
                $shiftLower  = strtolower(trim($a->shift_name ?? ''));

                $isPaidStatus = in_array($statusLower, ['present', 'forgot', 'sick', 'leave', 'permit'], true);
                $isExplicitSickLeavePermit = in_array($statusLower, ['sick', 'leave', 'permit'], true);

                $isDayoff = ($statusLower === 'dayoff') || (!$isExplicitSickLeavePermit && $shiftLower === 'dayoff');
                $isLibNas = \App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name);

                return $isPaidStatus && !$isDayoff && !$isLibNas;
            });

            // HK Normal Dikerjakan MURNI dari jumlah absensi yang disetujui, maksimal sesuai HK yang ditentukan
            $workingDays = $employee->working_days ?: 26;
            $approvedDaysCount = min($monthAttendances->count(), $workingDays);

            $dailyBase = $workingDays > 0 ? $base / $workingDays : 0;
            $absentDeduction = round($dailyBase * $unpaidDays);
            $pendingDeduction = 0;

            $totalLatePenalty = 0;
            $hasLate = false;

            foreach ($monthAttendances as $attn) {
                // Denda telat hanya dihitung untuk status 'present' atau 'forgot' yang memiliki jam masuk (clock_in)
                if (in_array(strtolower(trim($attn->status ?? '')), ['present', 'forgot']) && !empty($attn->clock_in)) {
                    $lateMins = \App\Helpers\ShiftHelper::getLateMinutes($attn->shift_name, $attn->clock_in, $attn->status);
                    if ($lateMins > 0) {
                        $hasLate = true;
                    }
                    $totalLatePenalty += \App\Helpers\ShiftHelper::calculateLatePenalty($lateMins);
                }
            }

            // Insentif kehadiran HANYA diberikan jika:
            // 1. Tidak pernah telat ($hasLate == false)
            // 2. Tidak pernah Alfa ($unpaidDays == 0)
            // 3. Tidak memiliki status Hadir (Lupa Absen / 'forgot')
            $hasForgot = $approved->contains(fn($a) => strtolower(trim($a->status ?? '')) === 'forgot');
            $purePresentCount = $monthAttendances->filter(fn($a) => strtolower(trim($a->status ?? '')) === 'present')->count();
            
            $insentifKehadiran = (!$hasLate && $unpaidDays === 0 && !$hasForgot && $purePresentCount > 0) ? 20000 : 0;

            // Deductions: Attendance old penalties for compatibility
            $penalties = $approved->sum('penalty_points');

            // Overtime: Attendance (excluding National Holiday shifts and sick/leave status)
            $overtimeAttendances = $monthAttendances->filter(fn($a) => in_array(strtolower(trim($a->status ?? '')), ['present', 'forgot']) && $a->overtime_hours > 0 && !\App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name));
            
            $overtimePay = 0.0;
            $overtimeHours = 0.0;
            foreach ($overtimeAttendances as $oa) {
                $overtimeHours += (float) $oa->overtime_hours;
                $overtimePay += \App\Helpers\ShiftHelper::calculateOvertimePay($oa->shift_name, $oa->clock_in, $oa->clock_out, null, $employee);
            }

            // National Holiday Pay
            $nhAttendances = $approved->filter(fn($a) => \App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name) && !empty($a->clock_out));

            $nationalHolidayPay = 0.0;
            foreach ($nhAttendances as $nha) {
                $sIn = $nha->nh_schedule_in;
                $sOut = $nha->nh_schedule_out;

                $dbShift = null;
                if (empty($sIn) || empty($sOut)) {
                    $dbShift = \App\Models\Shift::where('shift_name', $nha->shift_name)->first();
                    if ($dbShift) {
                        $sIn = $sIn ?: substr($dbShift->schedule_in, 0, 5);
                        $sOut = $sOut ?: substr($dbShift->schedule_out, 0, 5);
                    }
                }

                $restMins = $nha->nh_rest_minutes ?? 0;
                if ($restMins === 0) {
                    if (!$dbShift) {
                        $dbShift = \App\Models\Shift::where('shift_name', $nha->shift_name)->first();
                    }
                    if ($dbShift) {
                        $restMins = (int)($dbShift->default_rest_minutes ?? 0);
                    }
                }

                $nationalHolidayPay += \App\Helpers\ShiftHelper::calculateNationalHolidayPay(
                    $nha->clock_in,
                    $nha->clock_out,
                    $employee,
                    $sIn,
                    $sOut,
                    $nha->nh_hourly_rate,
                    $nha->shift_name,
                    $restMins
                );
            }

            // Deductions: Cash Advance
            $cashAdvance = CashAdvance::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->where('remaining_balance', '>', 0)
                ->first();
            
            $caDeduction = 0;
            if ($cashAdvance && (int)$cashAdvance->tenor > 0) {
                $installment = $cashAdvance->amount / (int)$cashAdvance->tenor;
                $caDeduction = min($installment, $cashAdvance->remaining_balance);
            }

            // BARU: NH tidak dipotong dari gaji pokok — HK Nasional dihitung sebagai HK tambahan, dibayar via NH Pay
            $nhCount = $nhAttendances->count();
            $normalHkDikerjakan = $monthAttendances->count(); // HK Normal (bukan nasional)
            // BPJS Ketenagakerjaan: Dinonaktifkan/Diaktifkan dinamis berdasarkan status has_bpjs & nominal potongan bpjs_deduction dari data karyawan
            $bpjs = $employee->has_bpjs ? (float)($employee->bpjs_deduction ?? 0) : 0.0;

            // Construct Snaps for historical data integrity
            $detailOvertimeRows = [];
            foreach ($overtimeAttendances as $oa) {
                $pay = \App\Helpers\ShiftHelper::calculateOvertimePay($oa->shift_name, $oa->clock_in, $oa->clock_out, null, $employee, null, $oa->overtime_hours);
                $detailOvertimeRows[] = [
                    'tanggal'        => Carbon::parse($oa->clock_in)->translatedFormat('D, d M Y'),
                    'shift_name'     => $oa->shift_name,
                    'clock_in'       => Carbon::parse($oa->clock_in)->format('H:i'),
                    'clock_out'      => $oa->clock_out ? Carbon::parse($oa->clock_out)->format('H:i') : '-',
                    'overtime_hours' => round((float)$oa->overtime_hours, 2),
                    'overtime_pay'   => $pay,
                    'notes'          => $oa->overtime_notes ?? '-',
                ];
            }

            $detailNHRows = [];
            foreach ($nhAttendances as $nha) {
                $sIn = $nha->nh_schedule_in;
                $sOut = $nha->nh_schedule_out;
                $dbShift = null;
                if (empty($sIn) || empty($sOut)) {
                    $dbShift = \App\Models\Shift::where('shift_name', $nha->shift_name)->first();
                    if ($dbShift) {
                        $sIn = $sIn ?: substr($dbShift->schedule_in, 0, 5);
                        $sOut = $sOut ?: substr($dbShift->schedule_out, 0, 5);
                    }
                }
                $restMins = $nha->nh_rest_minutes ?? 0;
                if ($restMins === 0) {
                    if (!$dbShift) {
                        $dbShift = \App\Models\Shift::where('shift_name', $nha->shift_name)->first();
                    }
                    if ($dbShift) {
                        $restMins = (int)($dbShift->default_rest_minutes ?? 0);
                    }
                }
                $nhPay = \App\Helpers\ShiftHelper::calculateNationalHolidayPay(
                    $nha->clock_in, $nha->clock_out, $employee, $sIn, $sOut, $nha->nh_hourly_rate, $nha->shift_name, $restMins
                );
                $durasiMenit = 0;
                if (!empty($sIn) && !empty($sOut)) {
                    $clockInObj = Carbon::parse($nha->clock_in);
                    $clockOutObj = Carbon::parse($nha->clock_out);
                    $dateStr = $clockInObj->toDateString();
                    
                    $schedIn = Carbon::parse($dateStr . ' ' . $sIn);
                    $schedOut = Carbon::parse($dateStr . ' ' . $sOut);
                    if ($schedOut->lt($schedIn)) {
                        $schedOut->addDay();
                    }
                    $overlapStart = $clockInObj->gt($schedIn) ? $clockInObj : $schedIn;
                    $overlapEnd = $clockOutObj->lt($schedOut) ? $clockOutObj : $schedOut;
                    if ($overlapEnd->gt($overlapStart)) {
                        $durasiMenit = (int)$overlapStart->diffInMinutes($overlapEnd);
                    }
                } else {
                    $durasiMenit = (int)Carbon::parse($nha->clock_in)->diffInMinutes(Carbon::parse($nha->clock_out));
                }
                $effectiveMinutes = max(0, $durasiMenit - $restMins);
                $detailNHRows[] = [
                    'tanggal'      => Carbon::parse($nha->clock_in)->translatedFormat('D, d M Y'),
                    'shift_name'   => $nha->shift_name,
                    'clock_in'     => Carbon::parse($nha->clock_in)->format('H:i'),
                    'clock_out'    => Carbon::parse($nha->clock_out)->format('H:i'),
                    'durasi_jam'   => round($effectiveMinutes / 60, 1),
                    'rest_minutes' => $restMins,
                    'nh_pay'       => $nhPay,
                ];
            }


            $detailLateRows = [];
            foreach ($monthAttendances as $a) {
                if (!$a->clock_in) {
                    continue;
                }
                $lateMins = \App\Helpers\ShiftHelper::getLateMinutes($a->shift_name, $a->clock_in, $a->status);
                $penalty  = \App\Helpers\ShiftHelper::calculateLatePenalty($lateMins);
                if ($lateMins > 0) {
                    $detailLateRows[] = [
                        'tanggal'     => Carbon::parse($a->clock_in)->translatedFormat('D, d M Y'),
                        'shift_name'  => $a->shift_name,
                        'clock_in'    => Carbon::parse($a->clock_in)->format('H:i'),
                        'late_minutes'=> $lateMins,
                        'penalty'     => $penalty,
                    ];
                }
            }

            $detailAbsentDates = [];
            $cur = $startDate->copy();
            while ($cur->lte($endDate) && $cur->lte(Carbon::today())) {
                $dateStr = $cur->format('Y-m-d');
                if (!in_array($dateStr, $approvedDates) && !$pending->has($dateStr)) {
                    $detailAbsentDates[] = [
                        'tanggal' => Carbon::parse($dateStr)->translatedFormat('D, d M Y'),
                        'hari'    => Carbon::parse($dateStr)->translatedFormat('l'),
                    ];
                }
                $cur->addDay();
            }

            $dailyMeal = $workingDays > 0 ? $meal / $workingDays : 0;
            $dailyTransport = $workingDays > 0 ? $transport / $workingDays : 0;

            $detailPendingRows = [];
            foreach ($pending as $a) {
                $dateObj = Carbon::parse($a->clock_in ?? $a->created_at);
                $detailPendingRows[] = [
                    'tanggal'    => $dateObj->translatedFormat('D, d M Y'),
                    'hari'       => $dateObj->translatedFormat('l'),
                    'shift_name' => $a->shift_name ?? '-',
                    'status'     => $a->approval_status,
                    'potongan'   => round($dailyBase + $dailyMeal + $dailyTransport),
                ];
            }
            $detailHadirRows = [];
            foreach ($monthAttendances as $a) {
                $stL = strtolower(trim($a->status ?? ''));
                // Exclude sakit (sick), cuti (leave), dan izin (permit) dari tab hadir
                if (in_array($stL, ['leave', 'permit', 'sick'], true)) continue;
                $tglStr = $a->date ?? ($a->clock_in ? Carbon::parse($a->clock_in)->toDateString() : Carbon::parse($a->created_at)->toDateString());
                $detailHadirRows[] = [
                    'tanggal'    => Carbon::parse($tglStr)->translatedFormat('D, d M Y'),
                    'shift_name' => $a->shift_name ?? '-',
                    'clock_in'   => $a->clock_in ? Carbon::parse($a->clock_in)->format('H:i') : '-',
                    'clock_out'  => $a->clock_out ? Carbon::parse($a->clock_out)->format('H:i') : '-',
                    'status'     => $a->status,
                ];
            }

            $detailSickRows  = [];
            $detailLeaveRows = []; // Berisi kombinasi leave (cuti) dan permit (izin)

            // Bulk-load LeaveRequest untuk menghindari N+1
            $leaveIds = $approved->filter(fn($a) => strtolower($a->status ?? '') === 'leave')
                ->pluck('leave_request_id')->filter()->unique()->values();
            $leaveRequests = $leaveIds->isNotEmpty()
                ? \App\Models\LeaveRequest::with('leaveType')->whereIn('id', $leaveIds)->get()->keyBy('id')
                : collect();

            foreach ($approved as $a) {
                $statusLower = strtolower(trim($a->status ?? ''));
                if ($statusLower === 'sick') {
                    $detailSickRows[] = [
                        'tanggal' => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'notes'   => $a->notes ?? '-',
                    ];
                } elseif ($statusLower === 'leave') {
                    $lr = $a->leave_request_id ? ($leaveRequests[$a->leave_request_id] ?? null) : null;
                    $detailLeaveRows[] = [
                        'type'      => 'leave',
                        'type_name' => $lr?->leaveType?->name ?? 'Cuti',
                        'tanggal'   => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'notes'     => $a->notes ?? '-',
                    ];
                } elseif ($statusLower === 'permit') {
                    $detailLeaveRows[] = [
                        'type'      => 'permit',
                        'type_name' => 'Izin',
                        'tanggal'   => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'notes'     => $a->notes ?? '-',
                    ];
                }
            }

            // PERHITUNGAN GAJI SAH: Gaji murni dibayar berdasarkan HK Normal Dikerjakan (Approved Days Count)
            $workingDays = $employee->working_days ?: 26;
            $dailyBase = $workingDays > 0 ? $base / $workingDays : 0;
            // Load konversi kelebihan HK jika ada pencairan uang (cash)
            $hkConversion = \App\Models\LeaveHkConversion::where('employee_id', $employee->id)
                ->where('reference_month', $this->month)
                ->where('reference_year', $this->year)
                ->first();
            $extraDaysPay = (float)($hkConversion?->cash_amount ?? 0);

            // Load transaksi UPMK jika ada pencairan sisa cuti untuk periode ini (HANYA YANG SUDAH APPROVED / BUKAN PENDING/VOID/DITOLAK)
            $upmkTrxs = \App\Models\LeaveTransaction::where('employee_id', $employee->id)
                ->whereIn('source_type', ['upmk', 'upmk_payout'])
                ->where('reference_month', (int)$this->month)
                ->where('reference_year', (int)$this->year)
                ->where(function($q) {
                    $q->whereNull('notes')
                      ->orWhere(function($sub) {
                          $sub->where('notes', 'not like', '%[DIBATALKAN]%')
                              ->where('notes', 'not like', '%[PENDING_APPROVAL_OWNER]%')
                              ->where('notes', 'not like', '%[DITOLAK_OWNER]%');
                      });
                })
                ->get();
            
            $upmkTotal = 0;
            $upmkSnapData = [];
            foreach ($upmkTrxs as $trx) {
                $subTot = 0;
                if (preg_match('/Total UPMK:\s*Rp\s*([\d\.]+)/i', $trx->notes ?? '', $nm)) {
                    $subTot = (float) str_replace('.', '', $nm[1]);
                } elseif (preg_match('/([\d\.]+)\s*Hari\s*×\s*Rp\s*([\d\.]+)/i', $trx->notes ?? '', $mm)) {
                    $subTot = round(((float)$mm[1]) * ((float)str_replace('.', '', $mm[2])));
                } elseif (preg_match_all('/Rp\s*([\d\.]+)/i', $trx->notes ?? '', $am)) {
                    $rate = (float) str_replace('.', '', end($am[1]));
                    $subTot = round(abs($trx->amount) * $rate);
                }
                $upmkTotal += $subTot;
                $upmkSnapData[] = [
                    'days'  => abs($trx->amount),
                    'total' => $subTot,
                    'notes' => $trx->notes,
                ];
            }

            $notStartedDeduction = round($dailyBase * $notStartedDays);
            $absentDeduction = round($dailyBase * $unpaidDays);

            $gajiDikerjakan = round($dailyBase * $approvedDaysCount);
            $totalDeductions = $totalLatePenalty + $caDeduction + $absentDeduction + $pendingDeduction + $bpjs;
            $totalIncentives = $meal + $transport + $positionAllw + $overtimePay + $insentifKehadiran + $nationalHolidayPay + $extraDaysPay + $upmkTotal;
            $netPay = $gajiDikerjakan + $totalIncentives - $totalDeductions;

            $pendingDaysCount = $pending->count();

            Payroll::create([
                'employee_id' => $employee->id,
                'month'       => $this->month,
                'year'        => $this->year,
                'base_snap'   => [
                    'base' => $base,
                    'gaji_dikerjakan' => $gajiDikerjakan,
                    'normal_hk_dikerjakan' => $normalHkDikerjakan,
                    'nh_hk_dikerjakan' => $nhCount,
                    'meal' => $meal,
                    'transport' => $transport,
                    'tunjangan_jabatan' => $positionAllw,
                    'penalty_points' => $penalties,
                    'overtime_hours' => $overtimeHours,
                    'overtime_pay' => $overtimePay,
                    'national_holiday_pay' => $nationalHolidayPay,
                    'upmk_leave_payout' => [
                        'total' => $upmkTotal,
                        'items' => $upmkSnapData,
                    ],
                    'approved_days' => $approvedDaysCount,
                    'unpaid_days' => $unpaidDays,
                    'absent_deduction' => $absentDeduction,
                    'days_in_month' => $workingDays,
                    'nh_count' => $nhCount,
                    'pending_count' => $pendingDaysCount,
                    'pending_deduction' => $pendingDeduction,
                    'not_started_days' => $notStartedDays,
                    'not_started_deduction' => $notStartedDeduction,
                    'detail_overtime_snap' => $detailOvertimeRows,
                    'detail_nh_snap' => $detailNHRows,
                    'detail_late_snap' => $detailLateRows,
                    'detail_absent_snap' => $detailAbsentDates,
                    'detail_pending_snap' => $detailPendingRows,
                    'detail_not_started_snap' => $notStartedDates,
                    'detail_hadir_snap' => $detailHadirRows,
                    'detail_sick_snap' => $detailSickRows,
                    'detail_leave_snap' => $detailLeaveRows,
                    'sick_count' => count($detailSickRows),
                    'leave_count' => count($detailLeaveRows),
                    'insentif_kehadiran' => $insentifKehadiran,
                    'extra_days_pay' => $extraDaysPay,
                    'bonus' => 0,
                    'selisih_gaji' => 0,
                    'lain_lain_allowance' => 0,
                    
                    'potongan_audit' => 0,
                    'potongan_audit_gudang' => 0,
                    'potongan_audit_mandiri' => 0,
                    'potongan_audit_sales_area' => 0,
                    'potongan_koprasi' => 0,
                    'potongan_koperasi_pph21' => 0,
                    'claim_sp_axis' => 0,
                    'claim_sp_xl' => 0,
                    'claim_sp_indosat' => 0,
                    'claim_sp_smartfren' => 0,
                    'claim_sp_telkomsel' => 0,
                    'potongan_keterlambatan' => $totalLatePenalty,
                    'bpjs_ketenagakerjaan' => $bpjs,
                    'lain_lain_deduction' => 0,
                    
                    'ca_deduction' => $caDeduction,
                ],
                'incentive'   => $totalIncentives,
                'deduction'   => $totalDeductions,
                'net_pay'     => $netPay
            ]);

            // Update Cash Advance if applicable
            if ($caDeduction > 0) {
                $cashAdvance->decrement('remaining_balance', $caDeduction);
                if ($cashAdvance->remaining_balance <= 0) {
                    $cashAdvance->update(['status' => 'paid']);
                }
            }

            $generatedCount++;
        }

        $this->calculateSummaries();
        session()->flash('success', "Berhasil generate $generatedCount payroll baru.");
    }

    public function viewDetail($id)
    {
        $this->selectedPayroll = Payroll::with(['employee.user', 'employee.position'])->findOrFail($id);

        $snap = $this->selectedPayroll->base_snap;
        if (!is_array($snap)) {
            $snap = [];
        }

        $hasChanges = false;

        if (!isset($snap['absent_deduction'])) {
            $base = (float) ($snap['base'] ?? 0);
            $meal = (float) ($snap['meal'] ?? 0);
            $transport = (float) ($snap['transport'] ?? 0);

            $startDate = Carbon::create((int)$this->selectedPayroll->year, (int)$this->selectedPayroll->month, 1)->startOfMonth();
            $endDate = Carbon::create((int)$this->selectedPayroll->year, (int)$this->selectedPayroll->month, 1)->endOfMonth();

            $approvedDates = Attendance::where('employee_id', $this->selectedPayroll->employee_id)
                ->where(function($q) use ($startDate, $endDate) {
                    $q->whereBetween('clock_in', [$startDate, $endDate])
                      ->orWhere(function($sub) use ($startDate, $endDate) {
                          $sub->whereNull('clock_in')
                              ->whereBetween('created_at', [$startDate, $endDate]);
                      });
                })
                ->where('approval_status', 'tier2_approved')
                ->get()
                ->map(fn($a) => Carbon::parse($a->clock_in ?? $a->created_at)->format('Y-m-d'))
                ->unique()
                ->toArray();

            $pendingDates = Attendance::where('employee_id', $this->selectedPayroll->employee_id)
                ->where(function($q) use ($startDate, $endDate) {
                    $q->whereBetween('clock_in', [$startDate, $endDate])
                      ->orWhere(function($sub) use ($startDate, $endDate) {
                          $sub->whereNull('clock_in')
                              ->whereBetween('created_at', [$startDate, $endDate]);
                      });
                })
                ->where(function($q) {
                    $q->whereNull('approval_status')
                      ->orWhere('approval_status', '!=', 'tier2_approved');
                })
                ->get()
                ->map(fn($a) => Carbon::parse($a->clock_in ?? $a->created_at)->format('Y-m-d'))
                ->unique()
                ->toArray();

            $unpaidDays = 0;
            $notStartedDays = 0;
            $current = $startDate->copy();
            $joinDate = $this->selectedPayroll->employee->join_date ? \Carbon\Carbon::parse($this->selectedPayroll->employee->join_date) : null;
            while ($current->lte($endDate)) {
                $dateStr = $current->format('Y-m-d');
                $isBeforeJoin = $joinDate && $current->lt($joinDate->startOfDay());
                if ($current->lte(Carbon::today()) && !in_array($dateStr, $approvedDates) && !in_array($dateStr, $pendingDates)) {
                    if ($isBeforeJoin) {
                        $notStartedDays++;
                    } else {
                        $unpaidDays++;
                    }
                }
                $current->addDay();
            }

            $workingDays = $this->selectedPayroll->employee->working_days ?: 26;
            $approvedDaysCount = max(0, $workingDays - $unpaidDays - $notStartedDays);
            
            $dailyBase = $workingDays > 0 ? $base / $workingDays : 0;
            $dailyMeal = $workingDays > 0 ? $meal / $workingDays : 0;
            $dailyTransport = $workingDays > 0 ? $transport / $workingDays : 0;

            $absentDeduction = round($dailyBase * $unpaidDays);
            $notStartedDeduction = round($dailyBase * $notStartedDays);

            $snap['approved_days'] = $approvedDaysCount;
            $snap['unpaid_days'] = $unpaidDays;
            $snap['absent_deduction'] = $absentDeduction;
            $snap['not_started_days'] = $notStartedDays;
            $snap['not_started_deduction'] = $notStartedDeduction;
            $snap['days_in_month'] = $workingDays;

            $hasChanges = true;
        }

        // Initialize new components for backward compatibility
        $newComponentDefaults = [
            'tunjangan_jabatan' => 0,
            'insentif_kehadiran' => null,
            'bonus' => 0,
            'selisih_gaji' => 0,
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
                    $startDate = Carbon::create((int)$this->selectedPayroll->year, (int)$this->selectedPayroll->month, 1)->startOfMonth();
                    $endDate = Carbon::create((int)$this->selectedPayroll->year, (int)$this->selectedPayroll->month, 1)->endOfMonth();

                    $monthAttendances = Attendance::where('employee_id', $this->selectedPayroll->employee_id)
                        ->whereBetween('clock_in', [$startDate, $endDate])
                        ->where('approval_status', 'tier2_approved')
                        ->whereIn('status', ['present', 'forgot'])
                        ->get()
                        ->sortBy('updated_at')
                        ->keyBy(function ($item) {
                            return $item->date ?? ($item->clock_in ? \Carbon\Carbon::parse($item->clock_in)->toDateString() : ($item->clock_out ? \Carbon\Carbon::parse($item->clock_out)->toDateString() : \Carbon\Carbon::parse($item->created_at)->toDateString()));
                        });

                    $totalLatePenalty = 0;
                    $hasLate = false;

                    foreach ($monthAttendances as $attn) {
                        if (empty($attn->clock_in)) continue;
                        $lateMins = \App\Helpers\ShiftHelper::getLateMinutes($attn->shift_name, $attn->clock_in, $attn->status);
                        if ($lateMins > 0) {
                            $hasLate = true;
                        }
                        $totalLatePenalty += \App\Helpers\ShiftHelper::calculateLatePenalty($lateMins);
                    }

                    $hasForgotInMonth = $monthAttendances->contains(fn($a) => strtolower(trim($a->status ?? '')) === 'forgot');
                    $purePresentCountInMonth = $monthAttendances->filter(fn($a) => strtolower(trim($a->status ?? '')) === 'present')->count();
                    $snap['potongan_keterlambatan'] = $totalLatePenalty;
                    $snap['insentif_kehadiran'] = (!$hasLate && !$hasForgotInMonth && $purePresentCountInMonth > 0) ? 20000 : 0;
                } elseif ($key === 'ca_deduction') {
                    $oldPenalties = (float) ($snap['penalty_points'] ?? 0) * 50000;
                    $absDeduct = (float) ($snap['absent_deduction'] ?? 0);
                    $snap['ca_deduction'] = max(0, $this->selectedPayroll->deduction - $oldPenalties - $absDeduct);
                } else {
                    $snap[$key] = $defaultVal;
                }
                $hasChanges = true;
            }
        }

        if ($hasChanges) {
            $base = (float) ($snap['base'] ?? 0);
            $meal = (float) ($snap['meal'] ?? 0);
            $transport = (float) ($snap['transport'] ?? 0);
            $overtimePay = (float) ($snap['overtime_pay'] ?? 0);

            $incentive = $meal + $transport + $overtimePay + 
                         $snap['tunjangan_jabatan'] + 
                         $snap['insentif_kehadiran'] + 
                         $snap['bonus'] + 
                         $snap['selisih_gaji'] + 
                         $snap['lain_lain_allowance'];

            $absentDeduction = (float) ($snap['absent_deduction'] ?? 0);
            $caDeduction = (float) ($snap['ca_deduction'] ?? 0);

            $deduction = $absentDeduction + $caDeduction + 
                        $snap['potongan_keterlambatan'] + 
                        $snap['potongan_audit'] + 
                        $snap['potongan_koprasi'] + 
                        $snap['claim_sp_axis'] + 
                        $snap['claim_sp_xl'] + 
                        $snap['claim_sp_indosat'] + 
                        ($snap['claim_sp_smartfren'] ?? 0) + 
                        $snap['bpjs_ketenagakerjaan'] + 
                        $snap['lain_lain_deduction'];

            // Gunakan gajiDikerjakan (approved_days × dailyBase), BUKAN base utuh
            $approvedDays = isset($snap['approved_days']) ? (int)$snap['approved_days'] : (isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : 26);
            $wDays = (int)(($this->selectedPayroll->employee->working_days) ?: 26);
            $dailyBase = $wDays > 0 ? $base / $wDays : 0;
            $this->selectedPayroll->base_snap = $snap;
        }

        $this->tunjangan_jabatan      = (float) ($snap['tunjangan_jabatan'] ?? 0);
        $this->insentif_kehadiran     = (float) ($snap['insentif_kehadiran'] ?? 0);
        $this->bonus                  = (float) ($snap['bonus'] ?? 0);
        $this->bonus_kpi_bulan        = (float) ($snap['bonus_kpi_bulan'] ?? 0);
        $this->bonus_kpi_q1           = (float) ($snap['bonus_kpi_q1'] ?? 0);
        $this->bonus_kpi_semester     = (float) ($snap['bonus_kpi_semester'] ?? 0);
        $this->bonus_lain_1           = (float) ($snap['bonus_lain_1'] ?? 0);
        $this->bonus_lain_2           = (float) ($snap['bonus_lain_2'] ?? 0);
        $this->bonus_lain_3           = (float) ($snap['bonus_lain_3'] ?? 0);
        $this->selisih_gaji           = (float) ($snap['selisih_gaji'] ?? 0);
        $this->lain_lain_allowance    = (float) ($snap['lain_lain_allowance'] ?? 0);
        
        $this->potongan_audit         = (float) ($snap['potongan_audit'] ?? 0);
        $this->potongan_audit_gudang  = (float) ($snap['potongan_audit_gudang'] ?? 0);
        $this->potongan_audit_mandiri = (float) ($snap['potongan_audit_mandiri'] ?? 0);
        $this->potongan_audit_sales_area = (float) ($snap['potongan_audit_sales_area'] ?? 0);
        $this->potongan_koprasi       = (float) ($snap['potongan_koprasi'] ?? 0);
        $this->potongan_koperasi_pph21= (float) ($snap['potongan_koperasi_pph21'] ?? 0);
        $this->claim_sp_axis          = (float) ($snap['claim_sp_axis'] ?? 0);
        $this->claim_sp_xl            = (float) ($snap['claim_sp_xl'] ?? 0);
        $this->claim_sp_indosat       = (float) ($snap['claim_sp_indosat'] ?? 0);
        $this->claim_sp_smartfren     = (float) ($snap['claim_sp_smartfren'] ?? 0);
        $this->claim_sp_telkomsel     = (float) ($snap['claim_sp_telkomsel'] ?? 0);
        $this->bpjs_ketenagakerjaan   = (float) ($snap['bpjs_ketenagakerjaan'] ?? 0);
        $this->lain_lain_deduction    = (float) ($snap['lain_lain_deduction'] ?? 0);

        // Reset detail tab to summary
        $this->activeDetailTab = 'ringkasan';

        $startDate = Carbon::create((int)$this->selectedPayroll->year, (int)$this->selectedPayroll->month, 1)->startOfMonth();
        $monthEnd = Carbon::create((int)$this->selectedPayroll->year, (int)$this->selectedPayroll->month, 1)->endOfMonth();
        $isCurrentMonthPeriod = ((int)$this->selectedPayroll->year === (int)Carbon::now()->year && (int)$this->selectedPayroll->month === (int)Carbon::now()->month);
        $endDate = $isCurrentMonthPeriod ? Carbon::today() : $monthEnd;
        $employeeId = $this->selectedPayroll->employee_id;
        $employee = $this->selectedPayroll->employee;

        if (isset($snap['detail_overtime_snap'])) {
            $this->detailOvertimeRows = $snap['detail_overtime_snap'];
            $this->detailNHRows       = $snap['detail_nh_snap'] ?? [];
            $rawLateRows              = $snap['detail_late_snap'] ?? [];
            $this->detailLateRows     = array_values(array_filter($rawLateRows, function($r) {
                // Hapus data siluman akibat Carbon::parse(null) yang masuk ke bulan lain
                if (empty($r['clock_in']) || $r['clock_in'] === '-') return false;
                if (!empty($r['tanggal'])) {
                    try {
                        $cDate = Carbon::createFromFormat('D, d M Y', $r['tanggal']);
                        if ($cDate && (int)$cDate->month !== (int)$this->selectedPayroll->month) {
                            return false;
                        }
                    } catch (\Exception $e) {}
                }
                return true;
            }));

            // Sync nominal potongan_keterlambatan dari detailLateRows yang sah agar tidak ada mismatch angka
            $correctLatePenalty = (float) array_sum(array_column($this->detailLateRows, 'penalty'));
            if ((float)($snap['potongan_keterlambatan'] ?? 0) !== $correctLatePenalty) {
                $snap['potongan_keterlambatan'] = $correctLatePenalty;
                $snap['detail_late_snap'] = $this->detailLateRows;
                $this->potongan_keterlambatan = $correctLatePenalty;
                
                $approvedDays = isset($snap['approved_days']) ? (int)$snap['approved_days'] : (isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : 26);
                $workingDays = (int)($employee->working_days ?: 26);
                $this->selectedPayroll->base_snap = $snap;
            }

            $rawAbsentDates = $snap['detail_absent_snap'] ?? [];
            $this->detailAbsentDates = array_values(array_filter($rawAbsentDates, function($r) use ($employee) {
                if (empty($r['tanggal'])) return true;
                try {
                    $cDate = Carbon::createFromFormat('D, d M Y', $r['tanggal']);
                    if ($cDate) {
                        $lStatus = \App\Helpers\EmployeeLifecycleHelper::getDayLifecycleStatus($employee, $cDate->toDateString());
                        if ($lStatus !== \App\Helpers\EmployeeLifecycleHelper::ACTIVE_WORK) {
                            return false;
                        }
                    }
                } catch (\Exception $e) {}
                return true;
            }));

            // Sync nominal absent_deduction dari detailAbsentDates yang sah
            $workingDays = (int)($employee->working_days ?: 26);
            $dailyBase = $workingDays > 0 ? (float)($snap['base'] ?? 0) / $workingDays : 0;
            $correctAbsentDeduction = round(count($this->detailAbsentDates) * $dailyBase);

            // Filter sick/leave/permit/dayoff dari snap lama yang mungkin masih menyertakannya
            $rawHadirSnap = $snap['detail_hadir_snap'] ?? [];
            $this->detailHadirRows = array_values(array_filter(
                $rawHadirSnap,
                function($r) {
                    $st = strtolower(trim($r['status'] ?? ''));
                    $sh = strtolower(trim($r['shift_name'] ?? ''));
                    $cin = trim($r['clock_in'] ?? '-');
                    if (in_array($st, ['leave', 'permit', 'sick', 'dayoff'], true)) return false;
                    if (($sh === 'dayoff' || str_contains($sh, 'off')) && ($cin === '-' || $cin === '00:00' || empty($cin))) return false;
                    return true;
                }
            ));
            $approvedDatesCount       = (int)($snap['approved_days'] ?? 0);

            if (empty($this->detailHadirRows)) {
                $effHadir = \App\Services\AttendanceService::getEffectiveAttendances($employeeId, $startDate, $endDate);
                ['approved' => $approvedHadir] = \App\Services\AttendanceService::splitApprovedPending($effHadir);
                $this->detailHadirRows = $approvedHadir
                    ->filter(function($a) {
                        $st = strtolower(trim($a->status ?? ''));
                        $sh = strtolower(trim($a->shift_name ?? ''));
                        return in_array($st, ['present', 'forgot'], true) && $sh !== 'dayoff' && !\App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name);
                    })
                    ->sortBy(fn($a) => $a->date ?? ($a->clock_in ? Carbon::parse($a->clock_in)->toDateString() : Carbon::parse($a->created_at)->toDateString()))
                    ->map(function($a) {
                        $tglStr = $a->date ?? ($a->clock_in ? Carbon::parse($a->clock_in)->toDateString() : Carbon::parse($a->created_at)->toDateString());
                        return [
                            'tanggal'    => Carbon::parse($tglStr)->translatedFormat('D, d M Y'),
                            'shift_name' => $a->shift_name ?? '-',
                            'clock_in'   => $a->clock_in ? Carbon::parse($a->clock_in)->format('H:i') : '-',
                            'clock_out'  => $a->clock_out ? Carbon::parse($a->clock_out)->format('H:i') : '-',
                            'status'     => $a->status,
                        ];
                    })->values()->toArray();
                $snap['detail_hadir_snap'] = $this->detailHadirRows;
                $this->selectedPayroll->base_snap = $snap;
                $this->selectedPayroll->save();
            }

            // === LOAD detailLeaveRows (missing di if-branch) ===
            // Cek apakah snap sudah format baru (ada field 'type')
            $snapLeave    = $snap['detail_leave_snap'] ?? [];
            $isNewFormat  = !empty($snapLeave) && isset($snapLeave[0]['type']);
            if ($isNewFormat) {
                $this->detailLeaveRows = $snapLeave;
            } else {
                // Snap lama (tanpa 'type') atau belum ada → rebuild fresh dari attendance
                $effLeave = \App\Services\AttendanceService::getEffectiveAttendances($employeeId, $startDate, $endDate);
                ['approved' => $appvLeave] = \App\Services\AttendanceService::splitApprovedPending($effLeave);

                $leaveIds2 = $appvLeave->filter(fn($a) => strtolower($a->status ?? '') === 'leave')
                    ->pluck('leave_request_id')->filter()->unique()->values();
                $leaveReqs2 = $leaveIds2->isNotEmpty()
                    ? \App\Models\LeaveRequest::with('leaveType')->whereIn('id', $leaveIds2)->get()->keyBy('id')
                    : collect();

                $newLeaveRows = [];
                foreach ($appvLeave as $a) {
                    $st = strtolower(trim($a->status ?? ''));
                    if ($st === 'leave') {
                        $lr = $a->leave_request_id ? ($leaveReqs2[$a->leave_request_id] ?? null) : null;
                        $newLeaveRows[] = [
                            'type'      => 'leave',
                            'type_name' => $lr?->leaveType?->name ?? 'Cuti',
                            'tanggal'   => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                            'notes'     => $a->notes ?? '-',
                        ];
                    } elseif ($st === 'permit') {
                        $newLeaveRows[] = [
                            'type'      => 'permit',
                            'type_name' => 'Izin',
                            'tanggal'   => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                            'notes'     => $a->notes ?? '-',
                        ];
                    }
                }
                $this->detailLeaveRows    = $newLeaveRows;
                $snap['detail_leave_snap'] = $newLeaveRows;
                $snap['leave_count']       = count($newLeaveRows);
                $this->selectedPayroll->base_snap = $snap;
                $this->selectedPayroll->save();
            }

            $approvedDatesCount = (int)($snap['approved_days'] ?? 0);
        } else {
            // Single Source of Truth from AttendanceService
            $effective = \App\Services\AttendanceService::getEffectiveAttendances($employeeId, $startDate, $endDate);
            ['approved' => $approved, 'pending' => $pending] = \App\Services\AttendanceService::splitApprovedPending($effective);

            // 1. DETAIL LEMBUR
            $this->detailOvertimeRows = $approved
                ->filter(fn($a) => in_array($a->status, ['present', 'forgot'], true) && $a->overtime_hours > 0)
                ->sortBy(fn($a) => $a->clock_in)
                ->map(function ($a) use ($employee) {
                    $pay = \App\Helpers\ShiftHelper::calculateOvertimePay($a->shift_name, $a->clock_in, $a->clock_out, null, $employee, null, $a->overtime_hours);
                    return [
                        'tanggal'        => Carbon::parse($a->clock_in)->translatedFormat('D, d M Y'),
                        'shift_name'     => $a->shift_name,
                        'clock_in'       => Carbon::parse($a->clock_in)->format('H:i'),
                        'clock_out'      => $a->clock_out ? Carbon::parse($a->clock_out)->format('H:i') : '-',
                        'overtime_hours' => round((float)$a->overtime_hours, 2),
                        'overtime_pay'   => $pay,
                        'notes'          => $a->overtime_notes ?? '-',
                    ];
                })->values()->toArray();

            // 2. DETAIL LIBUR NASIONAL
            $this->detailNHRows = $approved
                ->filter(fn($a) => \App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name) && !empty($a->clock_out))
                ->sortBy(fn($a) => $a->clock_in)
                ->map(function ($a) use ($employee) {
                    $sIn  = $a->nh_schedule_in;
                    $sOut = $a->nh_schedule_out;
                    $dbShift = null;
                    if (empty($sIn) || empty($sOut)) {
                        $dbShift = \App\Models\Shift::where('shift_name', $a->shift_name)->first();
                        if ($dbShift) {
                            $sIn  = $sIn  ?: substr($dbShift->schedule_in, 0, 5);
                            $sOut = $sOut ?: substr($dbShift->schedule_out, 0, 5);
                        }
                    }
                    $nhRestMinsDetail = (int)($a->nh_rest_minutes ?? 0);
                    if ($nhRestMinsDetail === 0) {
                        if (!$dbShift) {
                            $dbShift = \App\Models\Shift::where('shift_name', $a->shift_name)->first();
                        }
                        if ($dbShift) {
                            $nhRestMinsDetail = (int)($dbShift->default_rest_minutes ?? 0);
                        }
                    }
                    $nhPay = \App\Helpers\ShiftHelper::calculateNationalHolidayPay(
                        $a->clock_in, $a->clock_out, $employee, $sIn, $sOut, $a->nh_hourly_rate, $a->shift_name, $nhRestMinsDetail
                    );
                    $durasiMenit = 0;
                    if (!empty($sIn) && !empty($sOut)) {
                        $clockInObj = Carbon::parse($a->clock_in);
                        $clockOutObj = Carbon::parse($a->clock_out);
                        $dateStr = $clockInObj->toDateString();
                        
                        $schedIn = Carbon::parse($dateStr . ' ' . $sIn);
                        $schedOut = Carbon::parse($dateStr . ' ' . $sOut);
                        if ($schedOut->lt($schedIn)) {
                            $schedOut->addDay();
                        }
                        $overlapStart = $clockInObj->gt($schedIn) ? $clockInObj : $schedIn;
                        $overlapEnd = $clockOutObj->lt($schedOut) ? $clockOutObj : $schedOut;
                        if ($overlapEnd->gt($overlapStart)) {
                            $durasiMenit = (int)$overlapStart->diffInMinutes($overlapEnd);
                        }
                    } else {
                        $durasiMenit = (int)Carbon::parse($a->clock_in)->diffInMinutes(Carbon::parse($a->clock_out));
                    }
                    $effectiveMinutes = max(0, $durasiMenit - $nhRestMinsDetail);
                    return [
                        'tanggal'      => Carbon::parse($a->clock_in)->translatedFormat('D, d M Y'),
                        'shift_name'   => $a->shift_name,
                        'clock_in'     => Carbon::parse($a->clock_in)->format('H:i'),
                        'clock_out'    => Carbon::parse($a->clock_out)->format('H:i'),
                        'durasi_jam'   => round($effectiveMinutes / 60, 1),
                        'rest_minutes' => $nhRestMinsDetail,
                        'nh_pay'       => $nhPay,
                    ];
                })->values()->toArray();

            // 3. DETAIL KETERLAMBATAN
            $monthAttendances = $approved->filter(fn($a) => in_array($a->status, ['present', 'forgot']))
                ->sortBy('updated_at')
                ->keyBy(function ($item) {
                    return $item->date ?? ($item->clock_in
                        ? \Carbon\Carbon::parse($item->clock_in)->toDateString()
                        : ($item->clock_out
                            ? \Carbon\Carbon::parse($item->clock_out)->toDateString()
                            : \Carbon\Carbon::parse($item->created_at)->toDateString()));
                });

            $this->detailLateRows = collect($monthAttendances)
                ->map(function ($a) {
                    $lateMins = $a->clock_in
                        ? \App\Helpers\ShiftHelper::getLateMinutes($a->shift_name, $a->clock_in, $a->status)
                        : 0;
                    $penalty  = \App\Helpers\ShiftHelper::calculateLatePenalty($lateMins);
                    $tglStr   = $a->date ?? ($a->clock_in
                        ? Carbon::parse($a->clock_in)->toDateString()
                        : ($a->clock_out
                            ? Carbon::parse($a->clock_out)->toDateString()
                            : Carbon::parse($a->created_at)->toDateString()));
                    return [
                        'tanggal'     => Carbon::parse($tglStr)->translatedFormat('D, d M Y'),
                        'shift_name'  => $a->shift_name,
                        'clock_in'    => $a->clock_in ? Carbon::parse($a->clock_in)->format('H:i') : '-',
                        'late_minutes'=> $lateMins,
                        'penalty'     => $penalty,
                    ];
                })
                ->filter(fn($r) => $r['late_minutes'] > 0)
                ->values()->toArray();

            // 4. DETAIL ALFA (hanya setelah join_date)
            $approvedDates = $approved->keys()->toArray();
            $this->detailAbsentDates = [];
            $cur = $startDate->copy();
            $joinDate = $employee->join_date ? \Carbon\Carbon::parse($employee->join_date) : null;
            $notStartedDates = [];
            while ($cur->lte($endDate) && $cur->lte(Carbon::today())) {
                $dateStr = $cur->format('Y-m-d');
                $isBeforeJoin = $joinDate && $cur->lt($joinDate->startOfDay());
                if (!in_array($dateStr, $approvedDates) && !$pending->has($dateStr)) {
                    if ($isBeforeJoin) {
                        $notStartedDates[] = [
                            'tanggal' => Carbon::parse($dateStr)->translatedFormat('D, d M Y'),
                            'hari'    => Carbon::parse($dateStr)->translatedFormat('l'),
                        ];
                    } else {
                        $this->detailAbsentDates[] = [
                            'tanggal' => Carbon::parse($dateStr)->translatedFormat('D, d M Y'),
                            'hari'    => Carbon::parse($dateStr)->translatedFormat('l'),
                        ];
                    }
                }
                $cur->addDay();
            }

            // 5. DETAIL PENDING APPROVAL
            $baseVal = (float)($snap['base'] ?? 0);
            $mealVal = (float)($snap['meal'] ?? 0);
            $transportVal = (float)($snap['transport'] ?? 0);
            $workingDays = $employee->working_days ?: 26;
            $dailyRate = $workingDays > 0 ? ($baseVal + $mealVal + $transportVal) / $workingDays : 0;

            $this->detailPendingRows = $pending->map(function ($a) use ($dailyRate) {
                $dateObj = Carbon::parse($a->clock_in ?? $a->created_at);
                return [
                    'tanggal'    => $dateObj->translatedFormat('D, d M Y'),
                    'hari'       => $dateObj->translatedFormat('l'),
                    'shift_name' => $a->shift_name ?? '-',
                    'status'     => $a->approval_status,
                    'potongan'   => round($dailyRate),
                ];
            })->values()->toArray();

            // 5a. DETAIL SAKIT, CUTI & IZIN
            $detailSickRows  = [];
            $detailLeaveRows = []; // Kombinasi leave (cuti) dan permit (izin)

            $leaveIds = $approved->filter(fn($a) => strtolower($a->status ?? '') === 'leave')
                ->pluck('leave_request_id')->filter()->unique()->values();
            $leaveRequests = $leaveIds->isNotEmpty()
                ? \App\Models\LeaveRequest::with('leaveType')->whereIn('id', $leaveIds)->get()->keyBy('id')
                : collect();

            foreach ($approved as $a) {
                $statusLower = strtolower(trim($a->status ?? ''));
                if ($statusLower === 'sick') {
                    $detailSickRows[] = [
                        'tanggal' => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'notes'   => $a->notes ?? '-',
                    ];
                } elseif ($statusLower === 'leave') {
                    $lr = $a->leave_request_id ? ($leaveRequests[$a->leave_request_id] ?? null) : null;
                    $detailLeaveRows[] = [
                        'type'      => 'leave',
                        'type_name' => $lr?->leaveType?->name ?? 'Cuti',
                        'tanggal'   => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'notes'     => $a->notes ?? '-',
                    ];
                } elseif ($statusLower === 'permit') {
                    $detailLeaveRows[] = [
                        'type'      => 'permit',
                        'type_name' => 'Izin',
                        'tanggal'   => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'notes'     => $a->notes ?? '-',
                    ];
                }
            }

            // 5b. DETAIL HADIR KERJA
            $this->detailHadirRows = $approved
                ->filter(function($a) {
                    $st = strtolower(trim($a->status ?? ''));
                    $sh = strtolower(trim($a->shift_name ?? ''));
                    return in_array($st, ['present', 'forgot'], true) && $sh !== 'dayoff' && !\App\Helpers\ShiftHelper::isNationalHolidayShift($a->shift_name);
                })
                ->sortBy(fn($a) => $a->clock_in ?? $a->created_at)
                ->map(function($a) {
                    return [
                        'tanggal'    => Carbon::parse($a->clock_in ?? $a->created_at)->translatedFormat('D, d M Y'),
                        'shift_name' => $a->shift_name ?? '-',
                        'clock_in'   => $a->clock_in ? Carbon::parse($a->clock_in)->format('H:i') : '-',
                        'clock_out'  => $a->clock_out ? Carbon::parse($a->clock_out)->format('H:i') : '-',
                        'status'     => $a->status,
                    ];
                })->values()->toArray();

            $approvedDatesCount = count($approvedDates);

            // Set property dari detailLeaveRows yang fresh (sudah termasuk type/type_name)
            $this->detailLeaveRows = $detailLeaveRows;

            // Save details to base_snap
            $snap['detail_overtime_snap']    = $this->detailOvertimeRows;
            $snap['detail_nh_snap']          = $this->detailNHRows;
            $snap['detail_late_snap']        = $this->detailLateRows;
            $snap['detail_absent_snap']      = $this->detailAbsentDates;
            $snap['detail_pending_snap']     = $this->detailPendingRows;
            $snap['detail_hadir_snap']       = $this->detailHadirRows;
            $snap['detail_not_started_snap'] = $notStartedDates;
            $snap['detail_sick_snap']        = $detailSickRows;
            $snap['detail_leave_snap']       = $detailLeaveRows;
            $snap['sick_count']              = count($detailSickRows);
            $snap['leave_count']             = count($detailLeaveRows);

            $this->selectedPayroll->base_snap = $snap;
            $this->selectedPayroll->save();
        }

        // 6. RINGKASAN
        $workingDays = $employee->working_days ?: 26;
        $this->detailAttendanceSummary = [
            'hadir'       => $approvedDatesCount,
            'lembur'      => count($this->detailOvertimeRows),
            'terlambat'   => count($this->detailLateRows),
            'alfa'        => count($this->detailAbsentDates),
            'hari_kerja'  => $workingDays,
            'libnas'      => count($this->detailNHRows),
            'pending'     => count($this->detailPendingRows),
            'total_ot_pay'=> array_sum(array_column($this->detailOvertimeRows, 'overtime_pay')),
            'total_late_penalty' => array_sum(array_column($this->detailLateRows, 'penalty')),
            'total_nh_pay' => array_sum(array_column($this->detailNHRows, 'nh_pay')),
            'total_pending_deduction' => array_sum(array_column($this->detailPendingRows, 'potongan')),
        ];

        $this->showDetail = true;
    }

    public function viewPayroll($id)
    {
        $payroll = Payroll::findOrFail($id);
        $this->selectedPayroll = Payroll::with(['employee.user', 'employee.position', 'employee.outlet'])->findOrFail($id);
        $this->showPayrollModal = true;

        $empId = $this->selectedPayroll->employee_id;
        $month = $this->selectedPayroll->month;
        $year  = $this->selectedPayroll->year;

        $attendances = \App\Models\Attendance::where('employee_id', $empId)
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
            ->where('approval_status', 'tier2_approved')
            ->get();

        $absentDates   = [];
        $lateDates     = [];
        $overtimeDates = [];

        $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
        
        $dayoffDates = $attendances
            ->filter(fn($a) => $a->status === 'dayoff' || strtolower(trim($a->shift_name)) === 'dayoff')
            ->map(fn($a) => \Carbon\Carbon::parse($a->clock_in ?? $a->created_at)->format('Y-m-d'))
            ->toArray();

        $approvedDates = $attendances
            ->filter(fn($a) => in_array($a->status, ['present', 'forgot', 'sick', 'leave']) && strtolower(trim($a->shift_name)) !== 'dayoff')
            ->map(fn($a) => \Carbon\Carbon::parse($a->clock_in ?? $a->created_at)->format('Y-m-d'))
            ->toArray();

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date    = \Carbon\Carbon::create($year, $month, $d);
            $dateStr = $date->format('Y-m-d');
            if ($date->gt(\Carbon\Carbon::today())) continue;
            if (in_array($dateStr, $dayoffDates)) continue;
            if (!in_array($dateStr, $approvedDates)) {
                $absentDates[] = $date->translatedFormat('d M');
            }
        }

        foreach ($attendances as $attn) {
            $dateLabel = \Carbon\Carbon::parse($attn->clock_in)->translatedFormat('d M');

            $lateMin = \App\Helpers\ShiftHelper::getLateMinutes($attn->shift_name, $attn->clock_in, $attn->status);
            if ($lateMin > 0) {
                $penalty = \App\Helpers\ShiftHelper::calculateLatePenalty($lateMin);
                $lateDates[] = [
                    'date'    => $dateLabel,
                    'minutes' => $lateMin,
                    'penalty' => $penalty,
                ];
            }

            if (($attn->overtime_hours ?? 0) > 0) {
                $overtimeDates[] = [
                    'date'  => $dateLabel,
                    'hours' => $attn->overtime_hours,
                    'pay'   => \App\Helpers\ShiftHelper::calculateOvertimePay($attn->shift_name, $attn->clock_in, $attn->clock_out, $attn->overtime_hours),
                ];
            }
        }

        $this->payrollDetail = [
            'absent_dates'   => $absentDates,
            'late_dates'     => $lateDates,
            'overtime_dates' => $overtimeDates,
        ];
    }

    public function closePayrollModal()
    {
        $this->showPayrollModal = false;
        $this->selectedPayroll = null;
    }

    public function addAdjustment()
    {
        $this->validate([
            'adjustmentAmount' => 'required|numeric|min:1',
            'adjustmentType'   => 'required|in:incentive,deduction'
        ]);

        $payroll = Payroll::findOrFail($this->selectedPayroll->id);
        
        if ($this->adjustmentType === 'incentive') {
            $payroll->increment('incentive', $this->adjustmentAmount);
            $payroll->increment('net_pay', $this->adjustmentAmount);
        } else {
            $payroll->increment('deduction', $this->adjustmentAmount);
            $payroll->decrement('net_pay', $this->adjustmentAmount);
        }

        $this->adjustmentAmount = 0;
        $this->adjustmentNote = '';
        $this->viewDetail($payroll->id); // Refresh detail
        $this->calculateSummaries();
    }

    public function updatePayrollComponents()
    {
        $this->validate([
            'tunjangan_jabatan'     => 'required|numeric|min:0',
            'insentif_kehadiran'    => 'required|numeric|min:0',
            'bonus'                 => 'required|numeric|min:0',
            'selisih_gaji'          => 'required|numeric|min:0',
            'lain_lain_allowance'   => 'required|numeric|min:0',
            'potongan_audit'        => 'required|numeric|min:0',
            'potongan_koprasi'      => 'required|numeric|min:0',
            'claim_sp_axis'         => 'required|numeric|min:0',
            'claim_sp_xl'           => 'required|numeric|min:0',
            'claim_sp_indosat'      => 'required|numeric|min:0',
            'claim_sp_smartfren'    => 'required|numeric|min:0',
            'potongan_keterlambatan'=> 'required|numeric|min:0',
            'bpjs_ketenagakerjaan'  => 'required|numeric|min:0',
            'lain_lain_deduction'   => 'required|numeric|min:0',
        ]);

        $payroll = Payroll::findOrFail($this->selectedPayroll->id);
        $snap = $payroll->base_snap;
        if (!is_array($snap)) {
            $snap = [];
        }

        // Update snap values
        $snap['tunjangan_jabatan']      = (float) $this->tunjangan_jabatan;
        $snap['insentif_kehadiran']     = (float) $this->insentif_kehadiran;
        $snap['bonus']                  = (float) $this->bonus;
        $snap['bonus_kpi_bulan']        = (float) $this->bonus_kpi_bulan;
        $snap['bonus_kpi_q1']           = (float) $this->bonus_kpi_q1;
        $snap['bonus_kpi_semester']     = (float) $this->bonus_kpi_semester;
        $snap['bonus_lain_1']           = (float) $this->bonus_lain_1;
        $snap['bonus_lain_2']           = (float) $this->bonus_lain_2;
        $snap['bonus_lain_3']           = (float) $this->bonus_lain_3;
        $snap['selisih_gaji']           = (float) $this->selisih_gaji;
        $snap['lain_lain_allowance']    = (float) $this->lain_lain_allowance;
        
        $snap['potongan_audit']         = (float) $this->potongan_audit;
        $snap['potongan_audit_gudang']  = (float) $this->potongan_audit_gudang;
        $snap['potongan_audit_mandiri'] = (float) $this->potongan_audit_mandiri;
        $snap['potongan_audit_sales_area'] = (float) $this->potongan_audit_sales_area;
        $snap['potongan_koprasi']       = (float) $this->potongan_koprasi;
        $snap['potongan_koperasi_pph21']= (float) $this->potongan_koperasi_pph21;
        $snap['claim_sp_axis']          = (float) $this->claim_sp_axis;
        $snap['claim_sp_xl']            = (float) $this->claim_sp_xl;
        $snap['claim_sp_indosat']       = (float) $this->claim_sp_indosat;
        $snap['claim_sp_smartfren']     = (float) $this->claim_sp_smartfren;
        $snap['claim_sp_telkomsel']     = (float) $this->claim_sp_telkomsel;
        $snap['potongan_keterlambatan'] = (float) $this->potongan_keterlambatan;
        $snap['bpjs_ketenagakerjaan']   = (float) $this->bpjs_ketenagakerjaan;
        $snap['lain_lain_deduction']    = (float) $this->lain_lain_deduction;

        // Recalculate sums
        $base = (float) ($snap['base'] ?? 0);
        $meal = (float) ($snap['meal'] ?? 0);
        $transport = (float) ($snap['transport'] ?? 0);
        $overtimePay = (float) ($snap['overtime_pay'] ?? 0);

        $incentive = $meal + $transport + $overtimePay + 
                     $snap['tunjangan_jabatan'] + 
                     $snap['insentif_kehadiran'] + 
                     $snap['bonus'] + 
                     $snap['bonus_kpi_bulan'] + 
                     $snap['bonus_kpi_q1'] + 
                     $snap['bonus_kpi_semester'] + 
                     $snap['bonus_lain_1'] + 
                     $snap['bonus_lain_2'] + 
                     $snap['bonus_lain_3'] + 
                     $snap['selisih_gaji'] + 
                     $snap['lain_lain_allowance'];

        $absentDeduction = (float) ($snap['absent_deduction'] ?? 0);
        $caDeduction = (float) ($snap['ca_deduction'] ?? 0);

        $deduction = $absentDeduction + $caDeduction + 
                    $snap['potongan_keterlambatan'] + 
                    $snap['potongan_audit'] + 
                    $snap['potongan_audit_gudang'] + 
                    $snap['potongan_audit_mandiri'] + 
                    $snap['potongan_audit_sales_area'] + 
                    $snap['potongan_koprasi'] + 
                    $snap['potongan_koperasi_pph21'] + 
                    $snap['claim_sp_axis'] + 
                    $snap['claim_sp_xl'] + 
                    $snap['claim_sp_indosat'] + 
                    $snap['claim_sp_smartfren'] + 
                    $snap['claim_sp_telkomsel'] + 
                    $snap['bpjs_ketenagakerjaan'] + 
                    $snap['lain_lain_deduction'];

        $payroll->base_snap = $snap;
        $payroll->incentive = $incentive;
        $payroll->deduction = $deduction;
        $payroll->net_pay = $base + $incentive - $deduction;
        $payroll->save();

        session()->flash('success_adjustment', 'Penyesuaian komponen gaji berhasil disimpan.');
        $this->viewDetail($payroll->id);
        $this->calculateSummaries();
    }

    public function updatedMonth()
    {
        if (empty($this->month) || !is_numeric($this->month)) {
            $this->month = (int)Carbon::now()->month;
        } else {
            $this->month = (int)$this->month;
        }
        $this->selectedPayrollIds = [];
        $this->calculateSummaries();
    }

    public function updatedYear()
    {
        if (empty($this->year) || !is_numeric($this->year)) {
            $this->year = (int)Carbon::now()->year;
        } else {
            $this->year = (int)$this->year;
        }
        $this->selectedPayrollIds = [];
        $this->calculateSummaries();
    }

    public function updatedSearch()
    {
        $this->selectedPayrollIds = [];
    }

    public function updatedSelectedOutletId()
    {
        $this->selectedPayrollIds = [];
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->selectedPayrollIds = [];
    }

    public function toggleSelectAllPage($visibleIds)
    {
        $visibleIds = array_map('intval', $visibleIds);
        $alreadySelected = array_intersect($this->selectedPayrollIds, $visibleIds);

        if (count($alreadySelected) === count($visibleIds)) {
            $this->selectedPayrollIds = array_diff($this->selectedPayrollIds, $visibleIds);
        } else {
            $this->selectedPayrollIds = array_unique(array_merge($this->selectedPayrollIds, $visibleIds));
        }
    }

    public function switchDetailTab($tab)
    {
        $this->activeDetailTab = $tab;
    }

    public function deletePayroll($id)
    {
        Payroll::destroy($id);
        $this->selectedPayrollIds = array_diff($this->selectedPayrollIds, [$id]);
        if ($this->selectedPayroll && $this->selectedPayroll->id == $id) {
            $this->selectedPayroll = null;
            $this->showDetail = false;
        }
        $this->calculateSummaries();
        session()->flash('success', 'Berhasil menghapus payroll.');
    }

    public function deleteSelectedPayrolls()
    {
        if (empty($this->selectedPayrollIds)) {
            return;
        }

        Payroll::whereIn('id', $this->selectedPayrollIds)->delete();
        if ($this->selectedPayroll && in_array($this->selectedPayroll->id, $this->selectedPayrollIds)) {
            $this->selectedPayroll = null;
            $this->showDetail = false;
        }
        $this->selectedPayrollIds = [];
        $this->calculateSummaries();
        session()->flash('success', 'Berhasil menghapus payroll yang dipilih.');
    }

    public function deleteAllPayrolls()
    {
        Payroll::where('month', $this->month)
            ->where('year', $this->year)
            ->delete();
        $this->selectedPayroll = null;
        $this->showDetail = false;
        $this->selectedPayrollIds = [];
        $this->calculateSummaries();
        session()->flash('success', 'Berhasil menghapus seluruh payroll periode ini.');
    }

    public function render()
    {
        $payrolls = Payroll::with(['employee.user', 'employee.position'])
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->whereHas('employee.user', function($q) {
                $q->where('email', '!=', 'tariktunai@mitrasubur.com')
                  ->where('email', '!=', 'system@mitrasubur.com');
            })
            ->when($this->search, function($q) {
                $q->whereHas('employee.user', function($u) {
                    $u->where('name', 'like', '%' . $this->search . '%');
                });
            })
            ->get();

        $needsRecalc = false;
        foreach ($payrolls as $payroll) {
            $snap = $payroll->base_snap;
            if (!is_array($snap)) {
                $snap = [];
            }
            if (!isset($snap['absent_deduction'])) {
                $base = (float) ($snap['base'] ?? 0);
                $meal = (float) ($snap['meal'] ?? 0);
                $transport = (float) ($snap['transport'] ?? 0);

                $startDate = Carbon::create((int)$payroll->year, (int)$payroll->month, 1)->startOfMonth();
                $endDate = Carbon::create((int)$payroll->year, (int)$payroll->month, 1)->endOfMonth();

                $approvedDates = Attendance::where('employee_id', $payroll->employee_id)
                    ->where(function($q) use ($startDate, $endDate) {
                        $q->whereBetween('clock_in', [$startDate, $endDate])
                          ->orWhere(function($sub) use ($startDate, $endDate) {
                              $sub->whereNull('clock_in')
                                  ->whereBetween('created_at', [$startDate, $endDate]);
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
                    if ($current->lte(Carbon::today()) && !in_array($dateStr, $approvedDates)) {
                        $unpaidDays++;
                    }
                    $current->addDay();
                }

                $workingDays = $payroll->employee->working_days ?: 26;
                $approvedDaysCount = max(0, $workingDays - $unpaidDays);
                
                $dailyBase = $workingDays > 0 ? $base / $workingDays : 0;
                $dailyMeal = $workingDays > 0 ? $meal / $workingDays : 0;
                $dailyTransport = $workingDays > 0 ? $transport / $workingDays : 0;

                $absentDeduction = round(($dailyBase + $dailyMeal + $dailyTransport) * $unpaidDays);

                $snap['approved_days'] = $approvedDaysCount;
                $snap['unpaid_days'] = $unpaidDays;
                $snap['absent_deduction'] = $absentDeduction;
                $snap['days_in_month'] = $workingDays;

                $oldDeduction = $payroll->deduction;
                $newDeduction = $oldDeduction + $absentDeduction;

                $payroll->deduction = $newDeduction;
                $payroll->net_pay = ($base + $meal + $transport + ($snap['overtime_pay'] ?? 0)) - $newDeduction;
                $payroll->base_snap = $snap;
                $payroll->save();

                $needsRecalc = true;
            }
        }

        if ($needsRecalc) {
            $this->calculateSummaries();
        }

        // Filter by outlet (using historical outlet dynamic resolution)
        if ($this->selectedOutletId) {
            $payrolls = $payrolls->filter(function($p) {
                $outlet = $p->outlet;
                return $outlet && $outlet->id == $this->selectedOutletId;
            });
        }

        // Sort payrolls collection
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';
        if ($this->sortField === 'name') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => strtolower($p->employee->user->name ?? '')) 
                : $payrolls->sortByDesc(fn($p) => strtolower($p->employee->user->name ?? ''));
        } elseif ($this->sortField === 'position') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => strtolower($p->employee->position->title ?? '')) 
                : $payrolls->sortByDesc(fn($p) => strtolower($p->employee->position->title ?? ''));
        } elseif ($this->sortField === 'outlet') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => strtolower($p->outlet->name ?? '')) 
                : $payrolls->sortByDesc(fn($p) => strtolower($p->outlet->name ?? ''));
        } elseif ($this->sortField === 'gross') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => (float)(($p->base_snap['base'] ?? 0) + ($p->base_snap['meal'] ?? 0) + ($p->base_snap['transport'] ?? 0))) 
                : $payrolls->sortByDesc(fn($p) => (float)(($p->base_snap['base'] ?? 0) + ($p->base_snap['meal'] ?? 0) + ($p->base_snap['transport'] ?? 0)));
        } elseif ($this->sortField === 'incentive') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => (float)$p->incentive) 
                : $payrolls->sortByDesc(fn($p) => (float)$p->incentive);
        } elseif ($this->sortField === 'deduction') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => (float)$p->deduction) 
                : $payrolls->sortByDesc(fn($p) => (float)$p->deduction);
        } elseif ($this->sortField === 'net') {
            $payrolls = $direction === 'asc' 
                ? $payrolls->sortBy(fn($p) => (float)$p->net_pay) 
                : $payrolls->sortByDesc(fn($p) => (float)$p->net_pay);
        }

        $outlets = \App\Models\Outlet::orderBy('name')->get();

        return view('livewire.owner.payroll-system', [
            'payrolls' => $payrolls,
            'outlets' => $outlets
        ]);
    }

    public function updatedAllowanceFile()
    {
        $this->processPreview('allowance');
    }

    public function updatedDeductionFile()
    {
        $this->processPreview('deduction');
    }

    private function processPreview($type)
    {
        $file = $type === 'allowance' ? $this->allowanceFile : $this->deductionFile;
        if (!$file) return;

        $this->validate([
            $type === 'allowance' ? 'allowanceFile' : 'deductionFile' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            ($type === 'allowance' ? 'allowanceFile' : 'deductionFile') . '.required' => 'File Excel wajib diunggah.',
            ($type === 'allowance' ? 'allowanceFile' : 'deductionFile') . '.mimes' => 'Format file harus berupa Excel (.xlsx atau .xls).',
            ($type === 'allowance' ? 'allowanceFile' : 'deductionFile') . '.max' => 'Ukuran file tidak boleh lebih dari 10MB.',
        ]);

        try {
            $filePath = $file->getRealPath();
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            $previewRows = [];
            $validCount = 0;
            $invalidCount = 0;

            // Row 1 is header, data starts at Row 2
            for ($i = 2; $i <= count($rows); $i++) {
                $row = $rows[$i];
                $employeeCode = trim($row['A'] ?? '');
                $excelName = trim($row['B'] ?? '');
                
                if (empty($employeeCode)) continue;

                $employee = Employee::where('employee_code', $employeeCode)->with('user')->first();
                
                $status = 'valid';
                $reason = 'Sesuai';
                $matchedName = '-';

                if (!$employee) {
                    $status = 'invalid';
                    $reason = 'Kode Karyawan tidak ditemukan';
                    $invalidCount++;
                } elseif ($employee->user && $employee->user->email === 'tariktunai@mitrasubur.com') {
                    $status = 'invalid';
                    $reason = 'Akun Tarik Tunai Outlet tidak dimasukkan ke payroll';
                    $invalidCount++;
                    $matchedName = $employee->user->name;
                } else {
                    $matchedName = $employee->user->name;
                    $validCount++;
                }

                if ($type === 'allowance') {
                    $details = [
                        'Bonus Program KPI Bulan'    => (float)str_replace(',', '', trim($row['C'] ?? 0)),
                        'Bonus Program KPI Q1'       => (float)str_replace(',', '', trim($row['D'] ?? 0)),
                        'Bonus Program KPI SEMESTER' => (float)str_replace(',', '', trim($row['E'] ?? 0)),
                        'Bonus Program Lain-Lain (1)'=> (float)str_replace(',', '', trim($row['F'] ?? 0)),
                        'Bonus Program Lain-Lain (2)'=> (float)str_replace(',', '', trim($row['G'] ?? 0)),
                        'Bonus Program Lain-Lain (3)'=> (float)str_replace(',', '', trim($row['H'] ?? 0)),
                        'Selisih Gaji'               => (float)str_replace(',', '', trim($row['I'] ?? 0)),
                        'Lain-Lain'                  => (float)str_replace(',', '', trim($row['J'] ?? 0)),
                    ];
                } else {
                    $details = [
                        'Claim SP Axis'             => (float)str_replace(',', '', trim($row['C'] ?? 0)),
                        'Claim SP XL'               => (float)str_replace(',', '', trim($row['D'] ?? 0)),
                        'Claim SP Indosat'          => (float)str_replace(',', '', trim($row['E'] ?? 0)),
                        'Claim SP Smartfren'        => (float)str_replace(',', '', trim($row['F'] ?? 0)),
                        'Claim SP Telkomsel'        => (float)str_replace(',', '', trim($row['G'] ?? 0)),
                        'Potongan Audit Gudang'     => (float)str_replace(',', '', trim($row['H'] ?? 0)),
                        'Potongan Audit Mandiri'    => (float)str_replace(',', '', trim($row['I'] ?? 0)),
                        'Potongan Audit Sales Area' => (float)str_replace(',', '', trim($row['J'] ?? 0)),
                        'Potongan Koperasi (Kasbon)'=> (float)str_replace(',', '', trim($row['K'] ?? 0)),
                        'Potongan Koperasi PPH21'   => (float)str_replace(',', '', trim($row['L'] ?? 0)),
                        'Lain-Lain (Deduction)'     => (float)str_replace(',', '', trim($row['M'] ?? 0)),
                    ];
                }

                $previewRows[] = [
                    'employee_code' => $employeeCode,
                    'excel_name' => $excelName,
                    'matched_name' => $matchedName,
                    'status' => $status,
                    'reason' => $reason,
                    'details' => $details
                ];
            }

            $this->previewType = $type;
            $this->previewData = $previewRows;
            $this->previewSummary = [
                'total_rows' => count($previewRows),
                'valid_rows' => $validCount,
                'invalid_rows' => $invalidCount,
            ];
            $this->showPreviewModal = true;
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
            $this->reset($type === 'allowance' ? 'allowanceFile' : 'deductionFile');
        }
    }

    public function confirmImport()
    {
        if (empty($this->previewData)) {
            $this->showPreviewModal = false;
            return;
        }

        $imported = 0;
        foreach ($this->previewData as $row) {
            if ($row['status'] === 'invalid') continue;

            $employee = Employee::where('employee_code', $row['employee_code'])->with('user')->first();
            if (!$employee) continue;
            if ($employee->user && $employee->user->email === 'tariktunai@mitrasubur.com') continue;

            // Find or create payroll record
            $payroll = Payroll::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'month' => (int)$this->month,
                    'year' => (int)$this->year,
                ],
                [
                    'incentive' => 0.0,
                    'deduction' => 0.0,
                    'net_pay' => 0.0,
                    'base_snap' => [
                        'base' => (float)($employee->custom_salary ?? $employee->position?->base_salary ?? 0),
                        'meal' => (float)($employee->position?->meal_allw ?? 0),
                        'transport' => (float)($employee->position?->transport_allw ?? 0),
                        'penalty_points' => 0,
                        'overtime_hours' => 0,
                        'overtime_pay' => 0,
                        'national_holiday_pay' => 0,
                        'approved_days' => 0,
                        'unpaid_days' => 0,
                        'absent_deduction' => 0,
                        'days_in_month' => $employee->working_days ?: 26,
                        'tunjangan_jabatan' => 0,
                        'insentif_kehadiran' => 0,
                        'bonus' => 0,
                        'selisih_gaji' => 0,
                        'lain_lain_allowance' => 0,
                        'potongan_audit' => 0,
                        'potongan_koprasi' => 0,
                        'claim_sp_axis' => 0,
                        'claim_sp_xl' => 0,
                        'claim_sp_indosat' => 0,
                        'potongan_keterlambatan' => 0,
                        'bpjs_ketenagakerjaan' => 0,
                        'lain_lain_deduction' => 0,
                        'ca_deduction' => 0,
                    ]
                ]
            );

            $snap = $payroll->base_snap;
            if (!is_array($snap)) $snap = [];

            if ($this->previewType === 'allowance') {
                $snap['bonus_kpi_bulan']     = (float)($row['details']['Bonus Program KPI Bulan'] ?? 0);
                $snap['bonus_kpi_q1']        = (float)($row['details']['Bonus Program KPI Q1'] ?? 0);
                $snap['bonus_kpi_semester']  = (float)($row['details']['Bonus Program KPI SEMESTER'] ?? 0);
                $snap['bonus_lain_1']        = (float)($row['details']['Bonus Program Lain-Lain (1)'] ?? 0);
                $snap['bonus_lain_2']        = (float)($row['details']['Bonus Program Lain-Lain (2)'] ?? 0);
                $snap['bonus_lain_3']        = (float)($row['details']['Bonus Program Lain-Lain (3)'] ?? 0);
                $snap['selisih_gaji']        = (float)($row['details']['Selisih Gaji'] ?? 0);
                $snap['lain_lain_allowance'] = (float)($row['details']['Lain-Lain'] ?? 0);
            } else {
                $snap['claim_sp_axis']             = (float)($row['details']['Claim SP Axis'] ?? 0);
                $snap['claim_sp_xl']               = (float)($row['details']['Claim SP XL'] ?? 0);
                $snap['claim_sp_indosat']          = (float)($row['details']['Claim SP Indosat'] ?? 0);
                $snap['claim_sp_smartfren']        = (float)($row['details']['Claim SP Smartfren'] ?? 0);
                $snap['claim_sp_telkomsel']        = (float)($row['details']['Claim SP Telkomsel'] ?? 0);
                $snap['potongan_audit_gudang']     = (float)($row['details']['Potongan Audit Gudang'] ?? 0);
                $snap['potongan_audit_mandiri']    = (float)($row['details']['Potongan Audit Mandiri'] ?? 0);
                $snap['potongan_audit_sales_area'] = (float)($row['details']['Potongan Audit Sales Area'] ?? 0);
                $snap['potongan_koprasi']          = (float)($row['details']['Potongan Koperasi (Kasbon)'] ?? 0);
                $snap['potongan_koperasi_pph21']   = (float)($row['details']['Potongan Koperasi PPH21'] ?? 0);
                $snap['lain_lain_deduction']       = (float)($row['details']['Lain-Lain (Deduction)'] ?? 0);
                
                // Mempertahankan potongan BPJS Ketenagakerjaan otomatis karyawan
                if (!isset($snap['bpjs_ketenagakerjaan'])) {
                    $snap['bpjs_ketenagakerjaan'] = $employee->has_bpjs ? (float)($employee->bpjs_deduction ?? 0) : 0.0;
                }
            }

            // Hitung ulang secara menyeluruh dan akurat (konsisten dengan formula generatePayroll)
            $base = (float)($snap['base'] ?? 0);
            $workingDays = (int)($snap['days_in_month'] ?? 26);
            $dailyBase = $workingDays > 0 ? $base / $workingDays : 0;
            
            $normalHk = isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : (int)($snap['approved_days'] ?? 0);
            $gajiDikerjakan = isset($snap['gaji_dikerjakan']) ? (float)$snap['gaji_dikerjakan'] : ($dailyBase * $normalHk);

            $meal = (float)($snap['meal'] ?? 0);
            $transport = (float)($snap['transport'] ?? 0);
            $overtimePay = (float)($snap['overtime_pay'] ?? 0);
            $nationalHolidayPay = (float)($snap['national_holiday_pay'] ?? 0);
            $insentifKehadiran = (float)($snap['insentif_kehadiran'] ?? 0);

            $totalIncentives = $meal + $transport + $overtimePay + $insentifKehadiran + $nationalHolidayPay +
                ($snap['tunjangan_jabatan'] ?? 0) + ($snap['bonus'] ?? 0) + 
                ($snap['bonus_kpi_bulan'] ?? 0) + ($snap['bonus_kpi_q1'] ?? 0) + ($snap['bonus_kpi_semester'] ?? 0) +
                ($snap['bonus_lain_1'] ?? 0) + ($snap['bonus_lain_2'] ?? 0) + ($snap['bonus_lain_3'] ?? 0) +
                ($snap['selisih_gaji'] ?? 0) + ($snap['lain_lain_allowance'] ?? 0);

            $absentDeduction = (float)($snap['absent_deduction'] ?? 0);
            $caDeduction = (float)($snap['ca_deduction'] ?? 0);
            $potonganKeterlambatan = (float)($snap['potongan_keterlambatan'] ?? 0);
            $pendingDeduction = (float)($snap['pending_deduction'] ?? 0);
            $notStartedDeduction = (float)($snap['not_started_deduction'] ?? 0);

            $totalDeductions = $absentDeduction + $caDeduction + $potonganKeterlambatan + $pendingDeduction + $notStartedDeduction +
                ($snap['claim_sp_axis'] ?? 0) + ($snap['claim_sp_xl'] ?? 0) + ($snap['claim_sp_indosat'] ?? 0) + ($snap['claim_sp_smartfren'] ?? 0) + ($snap['claim_sp_telkomsel'] ?? 0) +
                ($snap['potongan_audit_gudang'] ?? 0) + ($snap['potongan_audit_mandiri'] ?? 0) + ($snap['potongan_audit_sales_area'] ?? 0) + ($snap['potongan_audit'] ?? 0) +
                ($snap['potongan_koprasi'] ?? 0) + ($snap['potongan_koperasi_pph21'] ?? 0) + ($snap['bpjs_ketenagakerjaan'] ?? 0) + ($snap['lain_lain_deduction'] ?? 0);

            $payroll->base_snap = $snap;
            $payroll->incentive = $totalIncentives;
            $payroll->deduction = $totalDeductions;
            $payroll->net_pay = $gajiDikerjakan + $totalIncentives - $totalDeductions;
            $payroll->save();
            $imported++;
        }

        $this->calculateSummaries();
        $this->reset(['allowanceFile', 'deductionFile', 'previewData', 'previewSummary', 'showPreviewModal']);
        session()->flash('success', "Berhasil mengimpor data untuk {$imported} karyawan.");
    }

    public function cancelImport()
    {
        $this->reset(['allowanceFile', 'deductionFile', 'previewData', 'previewSummary', 'showPreviewModal']);
    }

    public function openSettingModal()
    {
        $this->allowedRoles = [];
        $this->allowedPositions = [];
        
        $this->allRoles = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', '')
            ->where('role', '!=', 'owner')
            ->distinct()
            ->pluck('role')
            ->toArray();

        $this->allPositions = \App\Models\Position::with('department')->orderBy('title')->get()->toArray();

        $permission = \App\Models\Permission::where('menu_key', 'payroll')->first();
        $dbRoles = $permission ? ($permission->allowed_roles ?: []) : [];
        $dbPositions = $permission ? ($permission->allowed_positions ?: []) : [];

        foreach ($this->allRoles as $role) {
            $this->allowedRoles[$role] = $dbRoles[$role] ?? 'none';
        }

        foreach ($this->allPositions as $pos) {
            $posId = $pos['id'];
            $this->allowedPositions[$posId] = $dbPositions[$posId] ?? 'none';
        }

        $this->isSettingModalOpen = true;
    }

    public function saveSettings()
    {
        $permission = \App\Models\Permission::where('menu_key', 'payroll')->first();
        if ($permission) {
            $rolesToSave = array_filter($this->allowedRoles, function($val) {
                return $val !== 'none';
            });
            $positionsToSave = array_filter($this->allowedPositions, function($val) {
                return $val !== 'none';
            });

            $permission->update([
                'allowed_roles' => $rolesToSave,
                'allowed_positions' => $positionsToSave
            ]);
        }

        $this->isSettingModalOpen = false;
        session()->flash('success', 'Konfigurasi hak akses payroll berhasil diperbarui.');
    }
}
