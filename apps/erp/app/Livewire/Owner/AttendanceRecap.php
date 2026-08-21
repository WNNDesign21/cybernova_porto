<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AttendanceRecapExport;

use Livewire\WithFileUploads;

class AttendanceRecap extends Component
{
    use WithFileUploads;

    public $month;
    public $year;
    public $search = '';
    public $selectedOutletId = '';
    public $filterType = 'month'; // 'month' or 'range'
    public $startDate;
    public $endDate;

    // Detail Modal States
    public $showDetailModal = false;
    public $selectedEmployee = null;
    public $daysInMonth = [];
    public $employeeAttendances = []; // keyed by 'Y-m-d'
    public $trashedAttendanceDates = []; // keyed by 'Y-m-d'

    // Edit Modal States
    public $showEditModal = false;
    public $editingAttendanceId = null;
    public $editDate = null;
    public $editStatus = 'present';
    public $editShiftName = '';
    public $editClockIn = '';
    public $editClockOut = '';
    public $editOvertimeHours = 0;
    public $editOvertimeNotes = '';
    public $editOutletId = null;

    // National Holiday States
    public $editNhScheduleIn = '';
    public $editNhScheduleOut = '';
    public $editNhHourlyRate = '';
    public $editNhRestMinutes = 0;

    // Attachment fields
    public $editPhotoPath = null;
    public $editClockOutPhotoPath = null;
    public $editProofImg = [];
    public $newPhotoFile;
    public $newClockOutPhotoFile;
    public $newProofFiles = [];

    // History Modal States
    public $showHistoryModal = false;
    public $historyAttendanceId = null;
    public $attendanceHistories = [];

    // Recalculate Modal States
    public $showRecalculateModal = false;
    public $recalculatedItems = [];
    public $recalculatedTotalCount = 0;
    public $recalculatedPeriodLabel = '';

    // Import Shift Excel States
    public $showImportShiftModal = false;
    public $importShiftFile;
    public $importShiftPreview = [];
    public $importShiftErrors = [];
    public $importShiftSuccessCount = 0;
    public $importShiftFailCount = 0;

    public function closeRecalculateModal()
    {
        $this->showRecalculateModal = false;
        $this->recalculatedItems = [];
    }

    public function mount()
    {
        $this->month = Carbon::now()->month;
        $this->year = Carbon::now()->year;
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
    }

    public function showEmployeeDetails($employeeId)
    {
        $this->selectedEmployee = Employee::with(['user', 'outlet'])->findOrFail($employeeId);
        
        if ($this->filterType === 'range') {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();
        } else {
            $start = Carbon::create($this->year, $this->month, 1)->startOfMonth();
            $end = Carbon::create($this->year, $this->month, 1)->endOfMonth();
        }
        $this->daysInMonth = [];
        $current = $start->copy();
        while ($current->lte($end)) {
            $this->daysInMonth[] = $current->format('Y-m-d');
            $current->addDay();
        }

        $effective = \App\Services\AttendanceService::getEffectiveAttendances($employeeId, $start, $end);
        
        $this->employeeAttendances = [];
        foreach ($effective as $key => $att) {
            $this->employeeAttendances[$key] = $att->toArray();
        }

        // Ambil data absensi yang di-soft-delete (di-clear) untuk tanggal yang sama
        $trashed = Attendance::onlyTrashed()
            ->where('employee_id', $employeeId)
            ->where(function($q) use ($start, $end) {
                $q->whereBetween('clock_in', [$start, $end])
                  ->orWhere(function($sub) use ($start, $end) {
                      $sub->whereNull('clock_in')
                          ->whereBetween('created_at', [$start, $end]);
                  });
            })
            ->get();

        $this->trashedAttendanceDates = [];
        foreach ($trashed as $tAtt) {
            $key = $tAtt->clock_in ? Carbon::parse($tAtt->clock_in)->format('Y-m-d') : Carbon::parse($tAtt->created_at)->format('Y-m-d');
            $this->trashedAttendanceDates[$key] = true;
        }

        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedEmployee = null;
        $this->employeeAttendances = [];
        $this->trashedAttendanceDates = [];
        $this->daysInMonth = [];
    }

    /**
     * Hitung Ulang Lembur Otomatis untuk 1 Karyawan pada periode aktif.
     */
    public function recalculateEmployeeOvertime($employeeId)
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        if ($this->filterType === 'range') {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();
        } else {
            $start = Carbon::create($this->year, $this->month, 1)->startOfMonth();
            $end = Carbon::create($this->year, $this->month, 1)->endOfMonth();
        }

        $attendances = Attendance::where('employee_id', $employeeId)
            ->where(function($q) use ($start, $end) {
                $q->whereBetween('clock_in', [$start, $end])
                  ->orWhere(function($sub) use ($start, $end) {
                      $sub->whereNull('clock_in')
                          ->whereBetween('created_at', [$start, $end]);
                  });
            })
            ->whereIn('status', ['present', 'forgot'])
            ->whereNotNull('clock_in')
            ->whereNotNull('clock_out')
            ->get();

        $employee = $this->selectedEmployee ?: \App\Models\Employee::with('outlet')->find($employeeId);
        $updatedCount = 0;
        $diffList = [];

        foreach ($attendances as $att) {
            if (!$att->shift_name || !$att->clock_in || !$att->clock_out) {
                continue;
            }

            // Ambil definisi shift dinamis dari database (Case-Insensitive Cascade)
            $dbShift = \App\Helpers\ShiftHelper::resolveShift($att->shift_name);
            $isNh = \App\Helpers\ShiftHelper::isNationalHolidayShift($att->shift_name);
            $calcOvt = 0.0;
            $nhData = [];

            if ($isNh) {
                // 1. Shift Libur Nasional: Hitung jam kerja efektif libnas berdasarkan jadwal shift di DB
                $sIn = $att->nh_schedule_in ?: ($dbShift?->schedule_in ? substr($dbShift->schedule_in, 0, 5) : '08:00');
                $sOut = $att->nh_schedule_out ?: ($dbShift?->schedule_out ? substr($dbShift->schedule_out, 0, 5) : '17:00');
                $restMins = $att->nh_rest_minutes > 0 ? (int)$att->nh_rest_minutes : (int)($dbShift?->default_rest_minutes ?? 0);
                $hourlyRate = $att->nh_hourly_rate ?: (int)($dbShift?->default_overtime_rate ?: $this->getDefaultNhHourlyRate());

                $in = Carbon::parse($att->clock_in);
                $out = Carbon::parse($att->clock_out);
                $dateStr = $in->toDateString();

                $schedIn = Carbon::parse($dateStr . ' ' . $sIn);
                $schedOut = Carbon::parse($dateStr . ' ' . $sOut);
                if ($schedOut->lt($schedIn)) {
                    $schedOut->addDay();
                }

                $calcStart = $in->gt($schedIn) ? $in : $schedIn;
                $calcEnd = $out->lt($schedOut) ? $out : $schedOut;

                if ($calcEnd->gt($calcStart)) {
                    $actualMinutes = (int) $calcStart->diffInMinutes($calcEnd);
                    $calcOvt = round(max(0, $actualMinutes - $restMins) / 60, 2);
                }

                $nhData = [
                    'nh_schedule_in'   => $sIn,
                    'nh_schedule_out'  => $sOut,
                    'nh_rest_minutes'  => $restMins,
                    'nh_hourly_rate'   => $hourlyRate,
                ];
            } elseif ($dbShift && (int)$dbShift->max_overtime > 0) {
                // 2. Shift Biasa yang MEMILIKI jatah lembur (max_overtime > 0 di database): Hitung lembur dinamis
                $calcOvt = (float) \App\Helpers\ShiftHelper::getQualifiedOvertime($att->shift_name, $att->clock_in, $att->clock_out);
            } else {
                // 3. Shift Biasa TANPA jatah lembur (max_overtime == 0 di database): Lembur WAJIB 0
                $calcOvt = 0.0;
            }

            // Cek apakah ada perubahan data
            $needUpdate = false;
            $oldOvt = (float)($att->overtime_hours ?? 0);
            if ($oldOvt !== (float)$calcOvt) {
                $needUpdate = true;
            }
            if ($isNh && (empty($att->nh_schedule_in) || empty($att->nh_schedule_out))) {
                $needUpdate = true;
            }

            if ($needUpdate) {
                $att->snapshotToHistory('Auto Recalculate Overtime', auth()->id());
                $updatePayload = array_merge($nhData, [
                    'overtime_hours' => $calcOvt,
                    'overtime_notes' => $isNh ? ($att->overtime_notes ?: 'Lembur Libur Nasional (' . $att->shift_name . ')') : ($calcOvt > 0 ? ('Lembur Otomatis Sesuai Jadwal Shift (' . $att->shift_name . ')') : null),
                ]);
                $att->update($updatePayload);

                $diffList[] = [
                    'employee_name' => $employee?->user?->name ?? 'Karyawan',
                    'employee_code' => $employee?->employee_code ?? '-',
                    'outlet_name'   => $employee?->outlet?->name ?? ($att->outlet?->name ?? '-'),
                    'date'          => Carbon::parse($att->clock_in)->translatedFormat('d M Y (D)'),
                    'shift_name'    => $att->shift_name,
                    'is_nh'         => $isNh,
                    'clock_in_out'  => Carbon::parse($att->clock_in)->format('H:i') . ' - ' . Carbon::parse($att->clock_out)->format('H:i'),
                    'old_ovt'       => $oldOvt,
                    'new_ovt'       => $calcOvt,
                ];
                $updatedCount++;
            }
        }

        if ($this->selectedEmployee && $this->selectedEmployee->id == $employeeId) {
            $this->showEmployeeDetails($employeeId);
        }

        if ($updatedCount > 0) {
            $this->recalculatedItems = $diffList;
            $this->recalculatedTotalCount = $updatedCount;
            $this->recalculatedPeriodLabel = ($employee?->user?->name ?? 'Karyawan') . ' (' . ($this->filterType === 'range' 
                ? Carbon::parse($start)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($end)->translatedFormat('d M Y')
                : Carbon::create($this->year, $this->month, 1)->translatedFormat('F Y')) . ')';
            $this->showRecalculateModal = true;
        }

        session()->flash('success', "⚡ Berhasil menghitung ulang lembur dinamis untuk {$updatedCount} data absensi karyawan ini.");
    }

    /**
     * Preview Rekalkulasi Lembur Otomatis Massal (Hanya memindai perbedaan, TIDAK LANGSUNG MENULIS KE DB).
     */
    public function recalculateBatchOvertime()
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        if ($this->filterType === 'range') {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();
        } else {
            $start = Carbon::create($this->year, $this->month, 1)->startOfMonth();
            $end = Carbon::create($this->year, $this->month, 1)->endOfMonth();
        }

        $query = Attendance::with(['employee.user', 'employee.outlet', 'outlet'])
            ->where(function($q) use ($start, $end) {
                $q->whereBetween('clock_in', [$start, $end])
                  ->orWhere(function($sub) use ($start, $end) {
                      $sub->whereNull('clock_in')
                          ->whereBetween('created_at', [$start, $end]);
                  });
            })
            ->whereIn('status', ['present', 'forgot'])
            ->whereNotNull('clock_in')
            ->whereNotNull('clock_out');

        if (!empty($this->selectedOutletId)) {
            $query->where('outlet_id', $this->selectedOutletId);
        }

        $attendances = $query->get();
        $diffList = [];

        foreach ($attendances as $att) {
            if (!$att->shift_name || !$att->clock_in || !$att->clock_out) {
                continue;
            }

            // Gunakan Smart Cascade Resolver (Case-Insensitive) dari ShiftHelper
            $dbShift = \App\Helpers\ShiftHelper::resolveShift($att->shift_name);
            $isNh = \App\Helpers\ShiftHelper::isNationalHolidayShift($att->shift_name);
            $calcOvt = 0.0;
            $nhData = [];

            if ($isNh) {
                // 1. Shift Libur Nasional: Ambil aturan jam masuk/keluar dari database
                $sIn = $att->nh_schedule_in ?: ($dbShift?->schedule_in ? substr($dbShift->schedule_in, 0, 5) : '08:00');
                $sOut = $att->nh_schedule_out ?: ($dbShift?->schedule_out ? substr($dbShift->schedule_out, 0, 5) : '17:00');
                $restMins = $att->nh_rest_minutes > 0 ? (int)$att->nh_rest_minutes : (int)($dbShift?->default_rest_minutes ?? 0);
                
                $emp = $att->employee;
                $hourlyRate = $att->nh_hourly_rate ?: (int)($dbShift?->default_overtime_rate ?: 5000);
                if (!$att->nh_hourly_rate && $emp && $emp->outlet) {
                    $otCode = strtoupper(trim($emp->outlet->code ?? ''));
                    $isOff = ($otCode === 'OFFICE' || str_starts_with($otCode, 'TKOFFICE'));
                    $hourlyRate = $isOff ? 12500 : 5000;
                }

                $in = Carbon::parse($att->clock_in);
                $out = Carbon::parse($att->clock_out);
                $dateStr = $in->toDateString();

                $schedIn = Carbon::parse($dateStr . ' ' . $sIn);
                $schedOut = Carbon::parse($dateStr . ' ' . $sOut);
                if ($schedOut->lt($schedIn)) {
                    $schedOut->addDay();
                }

                $calcStart = $in->gt($schedIn) ? $in : $schedIn;
                $calcEnd = $out->lt($schedOut) ? $out : $schedOut;

                if ($calcEnd->gt($calcStart)) {
                    $actualMinutes = (int) $calcStart->diffInMinutes($calcEnd);
                    $calcOvt = round(max(0, $actualMinutes - $restMins) / 60, 2);
                }

                $nhData = [
                    'nh_schedule_in'   => $sIn,
                    'nh_schedule_out'  => $sOut,
                    'nh_rest_minutes'  => $restMins,
                    'nh_hourly_rate'   => $hourlyRate,
                ];
            } elseif ($dbShift && (int)$dbShift->max_overtime > 0) {
                // 2. Shift Biasa dengan jatah lembur (max_overtime > 0): Hitung lembur dinamis
                $calcOvt = (float) \App\Helpers\ShiftHelper::getQualifiedOvertime($att->shift_name, $att->clock_in, $att->clock_out);
            } else {
                // 3. Shift Biasa TANPA jatah lembur (max_overtime == 0): Lembur WAJIB 0
                $calcOvt = 0.0;
            }

            // Cek apakah ada perubahan data
            $needUpdate = false;
            $oldOvt = (float)($att->overtime_hours ?? 0);
            if ($oldOvt !== (float)$calcOvt) {
                $needUpdate = true;
            }
            if ($isNh && (empty($att->nh_schedule_in) || empty($att->nh_schedule_out))) {
                $needUpdate = true;
            }

            if ($needUpdate) {
                $diffList[] = [
                    'attendance_id' => $att->id,
                    'employee_name' => $att->employee?->user?->name ?? 'Karyawan',
                    'employee_code' => $att->employee?->employee_code ?? '-',
                    'outlet_name'   => $att->employee?->outlet?->name ?? ($att->outlet?->name ?? '-'),
                    'date'          => Carbon::parse($att->clock_in)->translatedFormat('d M Y (D)'),
                    'shift_name'    => $att->shift_name,
                    'is_nh'         => $isNh,
                    'clock_in_out'  => Carbon::parse($att->clock_in)->format('H:i') . ' - ' . Carbon::parse($att->clock_out)->format('H:i'),
                    'old_ovt'       => $oldOvt,
                    'new_ovt'       => $calcOvt,
                    'nh_data'       => $nhData,
                ];
            }
        }

        $this->recalculatedItems = $diffList;
        $this->recalculatedTotalCount = count($diffList);
        $this->recalculatedPeriodLabel = $this->filterType === 'range' 
            ? Carbon::parse($start)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($end)->translatedFormat('d M Y')
            : Carbon::create($this->year, $this->month, 1)->translatedFormat('F Y');
        $this->showRecalculateModal = true;
    }

    /**
     * Konfirmasi Eksekusi Terapkan Perubahan Rekalkulasi ke Database.
     */
    public function applyRecalculation()
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $appliedCount = 0;
        foreach ($this->recalculatedItems as $item) {
            $att = Attendance::find($item['attendance_id']);
            if ($att) {
                $att->snapshotToHistory('Batch Recalculate Applied', auth()->id());
                $payload = array_merge($item['nh_data'] ?? [], [
                    'overtime_hours' => $item['new_ovt'],
                    'overtime_notes' => $item['is_nh'] 
                        ? ($att->overtime_notes ?: 'Lembur Libur Nasional (' . $att->shift_name . ')') 
                        : ($item['new_ovt'] > 0 ? ('Lembur Otomatis Sesuai Jadwal Shift (' . $att->shift_name . ')') : null),
                ]);
                $att->update($payload);
                $appliedCount++;
            }
        }

        $this->showRecalculateModal = false;
        $this->recalculatedItems = [];

        session()->flash('success', "⚡ Berhasil menerapkan rekalkulasi lembur untuk {$appliedCount} data absensi.");
    }

    public function getDefaultNhHourlyRate()
    {
        if (!$this->selectedEmployee) return 5000;

        $employee = $this->selectedEmployee;
        $isOffice = false;
        if ($employee->outlet) {
            $outletCodeUpper = strtoupper(trim($employee->outlet->code ?? ''));
            if ($outletCodeUpper === 'OFFICE' || str_starts_with($outletCodeUpper, 'TKOFFICE')) {
                $isOffice = true;
            }
        }
        
        $exceptions = ['MS238', 'MS239', 'MS295', 'MS337'];
        if ($isOffice && !in_array($employee->employee_code, $exceptions)) {
            return 12500;
        }
        return 5000;
    }

    public function calculateNhOvertime()
    {
        if (!\App\Helpers\ShiftHelper::isNationalHolidayShift($this->editShiftName)) {
            return;
        }

        if (empty($this->editNhScheduleIn) || empty($this->editNhScheduleOut) || empty($this->editClockIn) || empty($this->editClockOut)) {
            $this->editOvertimeHours = 0;
            return;
        }

        $in = Carbon::parse($this->editClockIn);
        $out = Carbon::parse($this->editClockOut);
        $dateStr = $in->toDateString();

        $schedIn = Carbon::parse($dateStr . ' ' . $this->editNhScheduleIn);
        $schedOut = Carbon::parse($dateStr . ' ' . $this->editNhScheduleOut);

        if ($schedOut->lt($schedIn)) {
            $schedOut->addDay();
        }

        $calcStart = $in->gt($schedIn) ? $in : $schedIn;
        $calcEnd = $out->lt($schedOut) ? $out : $schedOut;

        if ($calcEnd->lte($calcStart)) {
            $this->editOvertimeHours = 0;
            return;
        }

        $actualMinutes = (int) $calcStart->diffInMinutes($calcEnd);
        $this->editOvertimeHours = round(max(0, $actualMinutes - (int)$this->editNhRestMinutes) / 60, 2);
    }

    public function editAttendance($date, $attendanceId = null)
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $this->editDate = $date;
        $this->editingAttendanceId = $attendanceId;
        $this->reset(['newPhotoFile', 'newClockOutPhotoFile', 'newProofFiles', 'editPhotoPath', 'editClockOutPhotoPath', 'editProofImg']);

        if ($attendanceId) {
            $att = Attendance::findOrFail($attendanceId);
            $this->editStatus = $att->status;
            $this->editShiftName = $att->shift_name ?? '';
            $this->editOutletId = $att->outlet_id ?? $this->selectedEmployee->outlet_id;
            $this->editClockIn = $att->clock_in ? Carbon::parse($att->clock_in)->format('Y-m-d\TH:i') : '';
            $this->editClockOut = $att->clock_out ? Carbon::parse($att->clock_out)->format('Y-m-d\TH:i') : '';
            $this->editOvertimeHours = $att->overtime_hours ?? 0;
            $this->editOvertimeNotes = $att->overtime_notes ?? '';

            // Load National Holiday fields
            $this->editNhScheduleIn = $att->nh_schedule_in ? substr($att->nh_schedule_in, 0, 5) : '';
            $this->editNhScheduleOut = $att->nh_schedule_out ? substr($att->nh_schedule_out, 0, 5) : '';
            $this->editNhHourlyRate = $att->nh_hourly_rate !== null ? (int)$att->nh_hourly_rate : $this->getDefaultNhHourlyRate();
            $this->editNhRestMinutes = $att->nh_rest_minutes ?? 0;

            // Load existing attachments
            $this->editPhotoPath = $att->photo_path;
            $this->editClockOutPhotoPath = $att->clock_out_photo_path;
            $this->editProofImg = self::parseProofFiles($att->proof_img);
        } else {
            $this->editStatus = 'present';
            // Set default shift to first available shift to assist the owner
            $firstShift = \App\Models\Shift::first();
            $this->editShiftName = $firstShift ? $firstShift->shift_name : '';
            
            $inTime = $firstShift ? $firstShift->schedule_in : '08:00';
            $outTime = $firstShift ? $firstShift->schedule_out : '17:00';

            $this->editClockIn = Carbon::parse($date . ' ' . $inTime)->format('Y-m-d\TH:i');
            $this->editClockOut = Carbon::parse($date . ' ' . $outTime)->format('Y-m-d\TH:i');
            $this->editOvertimeHours = 0;
            $this->editOvertimeNotes = '';
            $this->editOutletId = $this->selectedEmployee->outlet_id;

            $this->editNhScheduleIn = '';
            $this->editNhScheduleOut = '';
            $this->editNhHourlyRate = $this->getDefaultNhHourlyRate();
            $this->editNhRestMinutes = 0;
        }

        $this->showEditModal = true;
    }

    public function updatedEditShiftName($value)
    {
        if ($value) {
            $shift = \App\Models\Shift::where('shift_name', $value)->first();
            if ($shift) {
                $dateStr = $this->editDate ?: Carbon::today()->format('Y-m-d');
                // Hanya set default jam masuk & keluar jika sebelumnya kosong / tidak ada nilai
                if (empty($this->editClockIn)) {
                    $this->editClockIn = Carbon::parse($dateStr . ' ' . $shift->schedule_in)->format('Y-m-d\TH:i');
                } else {
                    // Update tanggalnya saja, pertahankan jam aslinya
                    $timePart = Carbon::parse($this->editClockIn)->format('H:i');
                    $this->editClockIn = Carbon::parse($dateStr . ' ' . $timePart)->format('Y-m-d\TH:i');
                }
                
                if (empty($this->editClockOut)) {
                    $this->editClockOut = Carbon::parse($dateStr . ' ' . $shift->schedule_out)->format('Y-m-d\TH:i');
                } else {
                    // Update tanggalnya saja, pertahankan jam aslinya
                    $timePart = Carbon::parse($this->editClockOut)->format('H:i');
                    $this->editClockOut = Carbon::parse($dateStr . ' ' . $timePart)->format('Y-m-d\TH:i');
                }
                
                // Jika shift yang dipilih adalah Shift Libur Nasional, otomatis isi Schedule Masuk & Keluar Nasional
                if (\App\Helpers\ShiftHelper::isNationalHolidayShift($value)) {
                    if (empty($this->editNhScheduleIn) || $this->editNhScheduleIn === '00:00') {
                        $this->editNhScheduleIn = $shift->schedule_in ? substr($shift->schedule_in, 0, 5) : '';
                    }
                    if (empty($this->editNhScheduleOut) || $this->editNhScheduleOut === '00:00') {
                        $this->editNhScheduleOut = $shift->schedule_out ? substr($shift->schedule_out, 0, 5) : '';
                    }
                    if (empty($this->editNhRestMinutes)) {
                        $this->editNhRestMinutes = $shift->default_rest_minutes ?? 0;
                    }
                    if (empty($this->editNhHourlyRate)) {
                        $this->editNhHourlyRate = (int)($shift->default_overtime_rate ?: $this->getDefaultNhHourlyRate());
                    }
                }

                $this->editNhRestMinutes = $shift->default_rest_minutes ?? $this->editNhRestMinutes;
                $this->recalculateOvertimeHours();
            }
        } else {
            $this->editNhRestMinutes = 0;
            $this->recalculateOvertimeHours();
        }
    }

    public function updatedEditClockOut()
    {
        $this->recalculateOvertimeHours();
    }

    public function updatedEditClockIn()
    {
        $this->recalculateOvertimeHours();
    }

    public function updatedEditNhScheduleIn()
    {
        $this->recalculateOvertimeHours();
    }

    public function updatedEditNhScheduleOut()
    {
        $this->recalculateOvertimeHours();
    }

    public function updatedEditNhHourlyRate()
    {
        $this->recalculateOvertimeHours();
    }

    private function recalculateOvertimeHours(): void
    {
        if (!$this->editShiftName || !$this->editClockIn) {
            $this->editOvertimeHours = 0;
            return;
        }

        $shiftKey = strtolower(trim($this->editShiftName));

        // National Holiday
        if (\App\Helpers\ShiftHelper::isNationalHolidayShift($this->editShiftName)) {
            $this->calculateNhOvertime();
            return;
        }

        // Shift biasa: proporsional dikap max_overtime
        if (!$this->editClockOut) {
            $this->editOvertimeHours = 0;
            return;
        }
        
        $raw = \App\Helpers\ShiftHelper::calculateAllowedOvertime(
            $this->editShiftName,
            Carbon::parse($this->editClockIn),
            Carbon::parse($this->editClockOut)
        );
        $allShifts = \App\Helpers\ShiftHelper::getShifts();
        $cap = isset($allShifts[$shiftKey]) ? (float)$allShifts[$shiftKey]['max_overtime'] : 0;
        $this->editOvertimeHours = $cap > 0 ? round(min($raw, $cap), 2) : 0;
    }

    public function removeExistingPhoto()
    {
        $this->editPhotoPath = null;
    }

    public function removeExistingClockOutPhoto()
    {
        $this->editClockOutPhotoPath = null;
    }

    public function removeExistingProofFile($index)
    {
        if (isset($this->editProofImg[$index])) {
            unset($this->editProofImg[$index]);
            $this->editProofImg = array_values($this->editProofImg);
        }
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->editingAttendanceId = null;
        $this->editDate = null;
    }

    public function saveAttendance()
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        if ($this->editClockIn === '') $this->editClockIn = null;
        if ($this->editClockOut === '') $this->editClockOut = null;
        if ($this->editShiftName === '') $this->editShiftName = null;

        $this->validate([
            'editStatus' => 'required|string|in:present,sick,leave,forgot,dayoff',
            'editShiftName' => 'nullable|string',
            'editClockIn' => 'nullable|date',
            'editClockOut' => 'nullable|date',
            'editOvertimeHours' => 'nullable|numeric|min:0|max:24',
            'editOvertimeNotes' => 'nullable|string',
            'newPhotoFile' => 'nullable|image|max:10240',
            'newClockOutPhotoFile' => 'nullable|image|max:10240',
            'newProofFiles.*' => 'nullable|file|max:10240',
        ]);

        // Upload files
        $photoPath = $this->editPhotoPath;
        if ($this->newPhotoFile) {
            $photoPath = $this->newPhotoFile->store('attendance_photos', 'public');
        }

        $clockOutPhotoPath = $this->editClockOutPhotoPath;
        if ($this->newClockOutPhotoFile) {
            $clockOutPhotoPath = $this->newClockOutPhotoFile->store('attendance_photos', 'public');
        }

        $proofImgArr = self::parseProofFiles($this->editProofImg);
        if (!empty($this->newProofFiles)) {
            foreach ($this->newProofFiles as $file) {
                $proofImgArr[] = $file->store('attendance_proofs', 'public');
            }
        }
        $proofImgArr = array_values(array_filter($proofImgArr));
        $proofImgJson = !empty($proofImgArr) ? json_encode($proofImgArr) : null;

        $isNh = \App\Helpers\ShiftHelper::isNationalHolidayShift($this->editShiftName);
        $nhIn = ($isNh && $this->editNhScheduleIn) ? $this->editNhScheduleIn : null;
        $nhOut = ($isNh && $this->editNhScheduleOut) ? $this->editNhScheduleOut : null;
        $nhRate = ($isNh && $this->editNhHourlyRate !== '') ? (float)$this->editNhHourlyRate : null;
        $nhRest = ($isNh && $this->editNhRestMinutes !== '') ? (int)$this->editNhRestMinutes : 0;

        $this->validate([
            'editStatus' => 'required|string|in:present,sick,leave,forgot,dayoff',
            'editShiftName' => 'nullable|string',
            'editClockIn' => 'nullable|date',
            'editClockOut' => 'nullable|date',
            'editOvertimeHours' => 'nullable|numeric|min:0|max:24',
            'editOvertimeNotes' => 'nullable|string',
            'newPhotoFile' => 'nullable|image|max:10240',
            'newClockOutPhotoFile' => 'nullable|image|max:10240',
            'newProofFiles.*' => 'nullable|file|max:10240',
            'editNhRestMinutes' => 'nullable|integer|min:0',
        ]);

        if ($this->editingAttendanceId) {
            $att = Attendance::findOrFail($this->editingAttendanceId);
            
            // Record revision history
            \App\Models\AttendanceRevision::create([
                'attendance_id' => $att->id,
                'clock_in' => $att->clock_in,
                'clock_out' => $att->clock_out,
                'shift_name' => $att->shift_name,
                'outlet_id' => $att->outlet_id,
                'status' => $att->status,
                'notes' => $att->notes,
                'edited_by' => auth()->user()->id,
            ]);

            $att->snapshotToHistory('Edit Owner', auth()->id());
            $att->update([
                'status' => $this->editStatus,
                'outlet_id' => $this->editOutletId ?: $this->selectedEmployee->outlet_id,
                'shift_name' => $this->editShiftName ?: null,
                'clock_in' => $this->editClockIn ? Carbon::parse($this->editClockIn) : null,
                'clock_out' => $this->editClockOut ? Carbon::parse($this->editClockOut) : null,
                'overtime_hours' => $this->editOvertimeHours,
                'overtime_notes' => $this->editOvertimeNotes ?: null,
                'photo_path' => $photoPath,
                'clock_out_photo_path' => $clockOutPhotoPath,
                'proof_img' => $proofImgJson,
                'nh_schedule_in' => $nhIn,
                'nh_schedule_out' => $nhOut,
                'nh_hourly_rate' => $nhRate,
                'nh_rest_minutes' => $nhRest,
            ]);
        } else {
            Attendance::create([
                'employee_id' => $this->selectedEmployee->id,
                'outlet_id' => $this->editOutletId ?: $this->selectedEmployee->outlet_id,
                'shift_name' => $this->editShiftName ?: null,
                'clock_in' => $this->editClockIn ? Carbon::parse($this->editClockIn) : null,
                'clock_out' => $this->editClockOut ? Carbon::parse($this->editClockOut) : null,
                'status' => $this->editStatus,
                'approval_status' => 'tier2_approved', // Owner input is auto approved
                'overtime_hours' => $this->editOvertimeHours,
                'overtime_notes' => $this->editOvertimeNotes ?: null,
                'photo_path' => $photoPath,
                'clock_out_photo_path' => $clockOutPhotoPath,
                'proof_img' => $proofImgJson,
                'created_at' => Carbon::parse($this->editDate)->setTime(12, 0),
                'nh_schedule_in' => $nhIn,
                'nh_schedule_out' => $nhOut,
                'nh_hourly_rate' => $nhRate,
                'nh_rest_minutes' => $nhRest,
            ]);
        }

        $this->showEditModal = false;
        $this->showEmployeeDetails($this->selectedEmployee->id); // Refresh data
        session()->flash('success', 'Data absensi berhasil disimpan.');
    }

    public function rollbackRevision($revisionId)
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $rev = \App\Models\AttendanceRevision::findOrFail($revisionId);
        $att = Attendance::findOrFail($rev->attendance_id);

        // Before rolling back, record the current state as a revision
        \App\Models\AttendanceRevision::create([
            'attendance_id' => $att->id,
            'clock_in' => $att->clock_in,
            'clock_out' => $att->clock_out,
            'shift_name' => $att->shift_name,
            'outlet_id' => $att->outlet_id,
            'status' => $att->status,
            'notes' => $att->notes,
            'edited_by' => auth()->user()->id,
        ]);

        $att->update([
            'clock_in' => $rev->clock_in,
            'clock_out' => $rev->clock_out,
            'shift_name' => $rev->shift_name,
            'outlet_id' => $rev->outlet_id,
            'status' => $rev->status,
            'notes' => $rev->notes,
        ]);

        $rev->delete();

        $this->showEditModal = false;
        if ($this->selectedEmployee) {
            $this->showEmployeeDetails($this->selectedEmployee->id); // Refresh data
        }
        $this->dispatch('notify', message: 'Absensi berhasil di-rollback ke versi sebelumnya.', type: 'success');
    }

    public function clearAttendance($dateString)
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $startDate = Carbon::parse($dateString)->startOfDay();
        $endDate = Carbon::parse($dateString)->endOfDay();
        
        $attendances = Attendance::where('employee_id', $this->selectedEmployee->id)
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('clock_in', [$startDate, $endDate])
                  ->orWhere(function($inner) use ($startDate, $endDate) {
                      $inner->whereNull('clock_in')
                            ->whereBetween('created_at', [$startDate, $endDate]);
                  });
            })
            ->get();

        if ($attendances->isNotEmpty()) {
            foreach ($attendances as $att) {
                $att->delete();
            }
            session()->flash('success', "Data absensi tanggal " . Carbon::parse($dateString)->translatedFormat('d F Y') . " berhasil dibersihkan (Soft Delete). Seluruh riwayat tetap aman.");
        }

        $this->showEmployeeDetails($this->selectedEmployee->id); // Refresh data
    }

    public function restoreAttendance($dateString)
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $startDate = Carbon::parse($dateString)->startOfDay();
        $endDate = Carbon::parse($dateString)->endOfDay();
        
        $trashedAttendances = Attendance::onlyTrashed()
            ->where('employee_id', $this->selectedEmployee->id)
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('clock_in', [$startDate, $endDate])
                  ->orWhere(function($inner) use ($startDate, $endDate) {
                      $inner->whereNull('clock_in')
                            ->whereBetween('created_at', [$startDate, $endDate]);
                  });
            })
            ->get();

        if ($trashedAttendances->isNotEmpty()) {
            foreach ($trashedAttendances as $att) {
                $att->restore();
            }
            session()->flash('success', "Data absensi & riwayat tanggal " . Carbon::parse($dateString)->translatedFormat('d F Y') . " berhasil dipulihkan.");
        }

        $this->showEmployeeDetails($this->selectedEmployee->id); // Refresh data
    }

    public function getRecapDataProperty()
    {
        // Auto-cleanup: Hapus data absensi di masa depan (testing / invalid data), kecuali status dayoff/cuti/sakit yang bisa diajukan di masa depan
        Attendance::whereNotIn('status', ['dayoff', 'leave', 'sick'])
            ->where(function($q) {
                $q->whereDate('clock_in', '>', Carbon::today())
                  ->orWhere(function($sub) {
                      $sub->whereNull('clock_in')
                          ->whereDate('created_at', '>', Carbon::today());
                  });
            })
            ->delete();

        $query = Employee::where('is_active', true)
            ->with(['user', 'position.department', 'outlet']);

        // RESTRICTION: Non-owner/non-HRD can only see themselves
        $isHrd = false;
        $user = auth()->user();
        if ($user) {
            if ($user->role === 'DEP HRD') {
                $isHrd = true;
            } elseif ($user->employee && $user->employee->position && $user->employee->position->department) {
                if ($user->employee->position->department->name === 'DEP HRD') {
                    $isHrd = true;
                }
            }
        }

        $hasRecapAccess = auth()->user()->hasAccess('mgmt_attendance_recap', 'view');
        if (!auth()->user()->isOwner() && !$isHrd && !$hasRecapAccess) {
            $query->where('user_id', auth()->id());
        }

        if (!empty($this->selectedOutletId)) {
            $query->where('outlet_id', $this->selectedOutletId);
        }

        if (!empty($this->search)) {
            $searchVal = trim($this->search);
            $query->where(function($q) use ($searchVal) {
                if (is_numeric($searchVal)) {
                    $q->where('id', $searchVal);
                }
                $q->orWhereHas('user', function($uq) use ($searchVal) {
                    $uq->where('name', 'like', '%' . $searchVal . '%');
                });
            });
        }

        $employees = $query->get()->filter(function($emp) {
            return \App\Helpers\EmployeeLifecycleHelper::isEmployeeActiveInMonth($emp, (int)$this->month, (int)$this->year);
        });

        $employeeIds = $employees->pluck('id')->toArray();

        if ($this->filterType === 'range') {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();
        } else {
            $start = Carbon::create($this->year, $this->month, 1)->startOfMonth();
            $end = Carbon::create($this->year, $this->month, 1)->endOfMonth();
        }

        $allAttendances = Attendance::whereIn('employee_id', $employeeIds)
            ->where(function($q) use ($start, $end) {
                if ($this->filterType === 'range') {
                    $q->where(function($sub) use ($start, $end) {
                        $sub->whereNotNull('clock_in')
                            ->whereDate('clock_in', '>=', $start->toDateString())
                            ->whereDate('clock_in', '<=', $end->toDateString());
                    })->orWhere(function($sub) use ($start, $end) {
                        $sub->whereNull('clock_in')
                            ->whereNotNull('clock_out')
                            ->whereDate('clock_out', '>=', $start->toDateString())
                            ->whereDate('clock_out', '<=', $end->toDateString());
                    })->orWhere(function($sub) use ($start, $end) {
                        $sub->whereNull('clock_in')
                            ->whereNull('clock_out')
                            ->whereDate('created_at', '>=', $start->toDateString())
                            ->whereDate('created_at', '<=', $end->toDateString());
                    });
                } else {
                    $mStart = Carbon::create((int)$this->year, (int)$this->month, 1)->startOfMonth();
                    $mEnd = Carbon::create((int)$this->year, (int)$this->month, 1)->endOfMonth();

                    $q->where(function($sub) use ($mStart, $mEnd) {
                        $sub->whereNotNull('clock_in')
                            ->whereDate('clock_in', '>=', $mStart->toDateString())
                            ->whereDate('clock_in', '<=', $mEnd->toDateString());
                    })->orWhere(function($sub) use ($mStart, $mEnd) {
                        $sub->whereNull('clock_in')
                            ->whereNotNull('clock_out')
                            ->whereDate('clock_out', '>=', $mStart->toDateString())
                            ->whereDate('clock_out', '<=', $mEnd->toDateString());
                    })->orWhere(function($sub) use ($mStart, $mEnd) {
                        $sub->whereNull('clock_in')
                            ->whereNull('clock_out')
                            ->whereDate('created_at', '>=', $mStart->toDateString())
                            ->whereDate('created_at', '<=', $mEnd->toDateString());
                    });
                }
            })
            ->get()
            ->groupBy('employee_id');

        $recap = [];

        foreach ($employees as $employee) {
            // Gunakan single source of truth untuk mendapatkan data absensi yang valid per tanggal unik
            $effective = \App\Services\AttendanceService::getEffectiveAttendances($employee->id, $start, $end);

            $totalHadir = 0;
            $totalSakit = 0;
            $totalIzin = 0;
            $totalDayoff = 0;
            $totalRejected = 0;
            $totalPending = 0;
            $occupiedDates = [];

            foreach ($effective as $dateKey => $att) {
                $status = $att->status;
                $approval = $att->approval_status;

                $occupiedDates[] = $dateKey;

                if ($approval === 'tier2_approved' || $approval === 'approved' || $status === 'leave') {
                    $isOnDayoffShift = (strtolower(trim($att->shift_name ?? '')) === 'dayoff');
                    if ($status === 'sick') {
                        $totalSakit++;
                    } elseif ($status === 'leave' || $status === 'permit') {
                        $totalIzin++;
                    } elseif ($status === 'present' || $status === 'forgot') {
                        $totalHadir++;
                    } elseif ($status === 'dayoff' || $isOnDayoffShift) {
                        $totalDayoff++;
                    }
                } elseif ($approval === 'rejected') {
                    $totalRejected++;
                } else {
                    $totalPending++;
                }

            }

            $workingDays = $employee->working_days ?: 26;
            $validDays = $totalHadir + $totalSakit + $totalIzin;

            $alfa = 0;
            $notStartedCount = 0;
            $contractEndedCount = 0;
            $current = $start->copy();
            while ($current->lte($end)) {
                $dateStr = $current->format('Y-m-d');
                $lifecycleStatus = \App\Helpers\EmployeeLifecycleHelper::getDayLifecycleStatus($employee, $dateStr);
                
                if ($lifecycleStatus === \App\Helpers\EmployeeLifecycleHelper::NOT_STARTED) {
                    $notStartedCount++;
                } elseif ($lifecycleStatus === \App\Helpers\EmployeeLifecycleHelper::CONTRACT_ENDED) {
                    $contractEndedCount++;
                } elseif ($current->lte(Carbon::today()) && !in_array($dateStr, $occupiedDates)) {
                    $alfa++;
                }
                $current->addDay();
            }

            // Membungkus kembali ke collection agar data pendukung view tidak error
            $attendances = $allAttendances->get($employee->id, collect());

            $recap[] = [
                'employee' => $employee,
                'hadir' => $totalHadir,
                'sakit' => $totalSakit,
                'izin' => $totalIzin,
                'dayoff' => $totalDayoff,
                'rejected' => $totalRejected,
                'pending' => $totalPending,
                'alfa' => $alfa, // Tidak absen sama sekali
                'total_valid' => $validDays,
                'attendances' => $attendances,
            ];
        }

        return $recap;
    }

    // Download Excel Modal States
    public $showDownloadModal = false;
    public $downloadOutletOption = 'all'; // 'all' or 'specific'
    public $downloadOutletIds = [];

    public function openDownloadModal()
    {
        $this->downloadOutletOption = 'all';
        $this->downloadOutletIds = [];
        $this->showDownloadModal = true;
    }

    public function downloadExcel()
    {
        $recapData = $this->getRecapDataProperty();

        // Filter recapData berdasarkan pilihan cabang di modal
        if ($this->downloadOutletOption === 'specific' && !empty($this->downloadOutletIds)) {
            $targetOutletIds = array_map('intval', $this->downloadOutletIds);
            $recapData = array_filter($recapData, function($item) use ($targetOutletIds) {
                $empOutletId = (int) ($item['employee']->outlet_id ?? 0);
                return in_array($empOutletId, $targetOutletIds, true);
            });
        }

        $this->showDownloadModal = false;
        $monthName = date('F', mktime(0, 0, 0, (int)$this->month, 1));
        $fileName = 'Rekap_Absensi_' . $monthName . '_' . $this->year . '.xlsx';

        return Excel::download(new AttendanceRecapExport(array_values($recapData), $this->month, $this->year), $fileName);
    }

    public function render()
    {
        $shiftsList = [];
        if ($this->showEditModal && $this->selectedEmployee) {
            $outletCode = 'OFFICE';
            if ($this->editOutletId) {
                $customOutlet = \App\Models\Outlet::find($this->editOutletId);
                if ($customOutlet) {
                    $outletCode = $customOutlet->code;
                }
            } else {
                $outletCode = $this->selectedEmployee->outlet->code ?? 'OFFICE';
            }
            $shiftsData = \App\Helpers\ShiftHelper::getShiftsForOutlet($outletCode, $this->editDate, $this->selectedEmployee->position_id ?? null);
            foreach ($shiftsData as $name => $details) {
                $shiftsList[] = (object) [
                    'shift_name' => $name,
                    'schedule_in' => $details['schedule_in'] ?? $details['in'] ?? '08:00',
                    'schedule_out' => $details['schedule_out'] ?? $details['out'] ?? '17:00'
                ];
            }
        } else {
            $shiftsList = \App\Models\Shift::all();
        }

        return view('livewire.owner.attendance-recap', [
            'shifts' => $shiftsList,
            'outlets' => \App\Models\Outlet::orderBy('name')->get()
        ]);
    }

    public function viewHistory($attendanceId)
    {
        $this->historyAttendanceId = $attendanceId;
        $this->attendanceHistories = \App\Models\AttendanceHistory::where('attendance_id', $attendanceId)
            ->with('changer')
            ->orderBy('version_number', 'desc')
            ->get()
            ->toArray();
        $this->showHistoryModal = true;
    }

    public function closeHistoryModal()
    {
        $this->showHistoryModal = false;
        $this->historyAttendanceId = null;
        $this->attendanceHistories = [];
    }

    public function restoreVersion($historyId)
    {
        if (!auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit')) {
            abort(403, 'Unauthorized');
        }

        $history = \App\Models\AttendanceHistory::findOrFail($historyId);
        $attendance = Attendance::findOrFail($history->attendance_id);

        // Snapshot state aktif sekarang sebelum ditimpa, agar owner bisa rollback lagi jika salah
        $attendance->snapshotToHistory('Rollback ke Versi ' . $history->version_number, auth()->id());

        // Timpa data absensi aktif dengan data dari history
        $attendance->update([
            'clock_in'             => $history->clock_in,
            'clock_out'            => $history->clock_out,
            'shift_name'           => $history->shift_name,
            'status'               => $history->status,
            'overtime_hours'       => $history->overtime_hours,
            'overtime_notes'       => $history->overtime_notes,
            'photo_path'           => $history->photo_path,
            'clock_out_photo_path' => $history->clock_out_photo_path,
            'proof_img'            => $history->proof_img,
            'notes'                => $history->notes,
            'outlet_id'            => $history->outlet_id,
            'approval_status'      => $history->approval_status,
            'nh_schedule_in'       => $history->nh_schedule_in,
            'nh_schedule_out'      => $history->nh_schedule_out,
            'nh_hourly_rate'       => $history->nh_hourly_rate,
            'nh_rest_minutes'      => $history->nh_rest_minutes,
        ]);

        // Refresh details modal jika sedang terbuka
        if ($this->selectedEmployee) {
            $this->showEmployeeDetails($this->selectedEmployee->id);
        }

        $this->closeHistoryModal();
        session()->flash('success', 'Berhasil memulihkan absensi ke versi ' . $history->version_number);
    }

    public function downloadShiftTemplate()
    {
        $fileName = 'Template_Ubah_Shift_Massal.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx(new \PhpOffice\PhpSpreadsheet\Spreadsheet());
        $spreadsheet = $writer->getSpreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template');

        // Header (A: Kode Karyawan, B: Nama Karyawan, C: Tanggal, D: Nama Shift Baru)
        $sheet->setCellValue('A1', 'Kode Karyawan');
        $sheet->setCellValue('B1', 'Nama Karyawan');
        $sheet->setCellValue('C1', 'Tanggal (YYYY-MM-DD)');
        $sheet->setCellValue('D1', 'Nama Shift Baru');

        // Dapatkan range tanggal berdasarkan periode filter saat ini
        $dates = [];
        if ($this->filterType === 'month') {
            $startDate = Carbon::create($this->year, $this->month, 1)->startOfMonth();
            $endDate = Carbon::create($this->year, $this->month, 1)->endOfMonth();
        } else {
            $startDate = Carbon::parse($this->startDate);
            $endDate = Carbon::parse($this->endDate);
        }

        $current = $startDate->copy();
        $today = Carbon::today();
        while ($current->lte($endDate)) {
            // Batasi agar tanggal di masa depan tidak masuk ke dalam template
            if ($current->gt($today)) {
                break;
            }
            $dates[] = $current->format('Y-m-d');
            $current->addDay();
        }

        // Ambil keseluruhan karyawan aktif
        $employees = Employee::where('is_active', true)->with('user')->get();

        // Tulis data ke baris Excel
        $rowIdx = 2;
        foreach ($employees as $emp) {
            foreach ($dates as $dateStr) {
                // Cari shift lama sebagai default input di cell
                $attendance = Attendance::where('employee_id', $emp->id)
                    ->where(function($q) use ($dateStr) {
                        $q->whereDate('clock_in', $dateStr)
                          ->orWhere(function($sub) use ($dateStr) {
                              $sub->whereNull('clock_in')
                                  ->whereDate('created_at', $dateStr);
                          });
                    })->first();

                $sheet->setCellValue('A' . $rowIdx, $emp->employee_code);
                $sheet->setCellValue('B' . $rowIdx, $emp->user->name ?? '-');
                $sheet->setCellValue('C' . $rowIdx, $dateStr);
                $sheet->setCellValue('D' . $rowIdx, $attendance->shift_name ?? 'Shift Pagi');
                $rowIdx++;
            }
        }

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function openImportShiftModal()
    {
        $this->reset(['importShiftFile', 'importShiftPreview', 'importShiftErrors', 'importShiftSuccessCount', 'importShiftFailCount']);
        $this->showImportShiftModal = true;
    }

    public function closeImportShiftModal()
    {
        $this->reset(['importShiftFile', 'importShiftPreview', 'importShiftErrors', 'importShiftSuccessCount', 'importShiftFailCount']);
        $this->showImportShiftModal = false;
    }

    public function updatedImportShiftFile()
    {
        $this->uploadShiftExcel();
    }

    public function uploadShiftExcel()
    {
        $this->validate([
            'importShiftFile' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $filePath = $this->importShiftFile->getRealPath();

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $this->importShiftPreview = [];
            $this->importShiftErrors = [];
            $this->importShiftSuccessCount = 0;
            $this->importShiftFailCount = 0;

            $employeesByCode = Employee::where('is_active', true)->with('user')->get()->keyBy('employee_code');
            
            // Map key lowercase ke string nama shift asli dari DB agar case-insensitive tapi tetap menyimpan case yang benar
            // Ambil SEMUA shift (termasuk yang tidak aktif) agar shift lama yang sudah dihapus tetap dikenali
            $allShiftsDb = \App\Models\Shift::all();
            $shiftMap = [];
            foreach ($allShiftsDb as $s) {
                $shiftMap[strtolower(trim($s->shift_name))] = $s->shift_name;
            }
            // Tambahkan "dayoff" dan "holiday" opsional
            $shiftMap['dayoff'] = 'dayoff';
            $shiftMap['holiday'] = 'holiday';

            for ($row = 2; $row <= $highestRow; $row++) {
                $rawValA = trim($sheet->getCell('A' . $row)->getValue() ?? '');
                $rawValB = trim($sheet->getCell('B' . $row)->getValue() ?? '');

                // Deteksi otomatis format Excel lama vs format Excel vertikal baru
                // Jika Kolom A berupa Tanggal (misal 2026-07-01), gunakan format vertikal baru (A=Tanggal, B=Kode, G=Shift)
                // Jika Kolom A berupa Kode (misal MS176), gunakan format lama (A=Kode, C=Tanggal, D=Shift)
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawValA) || preg_match('/^\d{1,2}\s+[A-Za-z]+\s+\d{4}$/', $rawValA)) {
                    $dateVal = $rawValA;
                    $code = $rawValB;
                    $newShift = trim($sheet->getCell('G' . $row)->getValue() ?? '');
                } else {
                    $code = $rawValA;
                    $dateVal = trim($sheet->getCell('C' . $row)->getValue() ?? '');
                    $newShift = trim($sheet->getCell('D' . $row)->getValue() ?? '');
                }

                if (empty($code) && empty($dateVal) && empty($newShift)) continue;

                $isValid = true;
                $errorMsg = '';
                $employee = $employeesByCode->get($code);

                if (!$employee) {
                    $isValid = false;
                    $errorMsg = 'Karyawan tidak terdaftar / tidak aktif.';
                }

                // Cek format tanggal
                if ($isValid) {
                    try {
                        $parsedDate = Carbon::parse($dateVal);
                        $dateStr = $parsedDate->toDateString();
                    } catch (\Exception $e) {
                        $isValid = false;
                        $errorMsg = 'Format tanggal tidak valid (gunakan YYYY-MM-DD).';
                    }
                }

                // Cek apakah shift terdaftar (case-insensitive).
                // Jika tidak terdaftar di DB, kita TETAP izinkan sebagai custom text agar tidak memblokir import shift lama yang sudah dihapus.
                $normalizedNewShift = strtolower(trim($newShift));
                $newShiftRealCase = $shiftMap[$normalizedNewShift] ?? $newShift;

                // Cari data absensi di hari tersebut
                $attendance = null;
                if ($isValid) {
                    $startDate = Carbon::parse($dateStr)->startOfDay();
                    $endDate = Carbon::parse($dateStr)->endOfDay();
                    $attendance = Attendance::where('employee_id', $employee->id)
                        ->where(function($q) use ($startDate, $endDate) {
                            $q->whereDate('clock_in', '>=', $startDate->toDateString())
                              ->whereDate('clock_in', '<=', $endDate->toDateString())
                              ->orWhere(function($sub) use ($startDate, $endDate) {
                                  $sub->whereNull('clock_in')
                                      ->whereDate('created_at', '>=', $startDate->toDateString())
                                      ->whereDate('created_at', '<=', $endDate->toDateString());
                              });
                        })
                        ->first();

                    if (!$attendance) {
                        $isValid = false;
                        $errorMsg = 'Tidak ditemukan data absensi pada tanggal tersebut.';
                    }
                }

                if ($isValid) {
                    $this->importShiftSuccessCount++;
                    $this->importShiftPreview[] = [
                        'row' => $row,
                        'employee_code' => $code,
                        'employee_name' => $employee->user->name ?? '-',
                        'employee_id' => $employee->id,
                        'date' => $dateStr,
                        'old_shift' => $attendance->shift_name ?? '-',
                        'new_shift' => $newShiftRealCase,
                        'attendance_id' => $attendance->id,
                        'clock_in' => $attendance->clock_in ? (is_string($attendance->clock_in) ? $attendance->clock_in : $attendance->clock_in->toDateTimeString()) : null,
                        'clock_out' => $attendance->clock_out ? (is_string($attendance->clock_out) ? $attendance->clock_out : $attendance->clock_out->toDateTimeString()) : null,
                    ];
                } else {
                    $this->importShiftFailCount++;
                    $this->importShiftErrors[] = [
                        'row' => $row,
                        'employee_code' => $code ?: 'KOSONG',
                        'date' => $dateVal ?: 'KOSONG',
                        'new_shift' => $newShift ?: 'KOSONG',
                        'error' => $errorMsg,
                    ];
                }
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }
    }

    public function processImportShift()
    {
        if (empty($this->importShiftPreview)) {
            session()->flash('error', 'Tidak ada data valid yang bisa diimpor.');
            return;
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function() {
                foreach ($this->importShiftPreview as $row) {
                    $attendance = Attendance::find($row['attendance_id']);
                    if ($attendance) {
                        // Snapshot state lama untuk audit trail rollback
                        $attendance->snapshotToHistory('Import Excel Ubah Shift Massal', auth()->id());

                        // Hitung otomatis lembur (overtime_hours) berdasarkan shift baru dan jam check-in/out aktif
                        $overtimeHours = 0;
                        if ($row['clock_in'] && $row['clock_out']) {
                            $overtimeHours = \App\Helpers\ShiftHelper::getQualifiedOvertime($row['new_shift'], $row['clock_in'], $row['clock_out']);
                        }

                        $attendance->update([
                            'shift_name' => $row['new_shift'],
                            'overtime_hours' => $overtimeHours,
                            'notes' => '[Import Shift] ' . ($attendance->notes ?: ''),
                        ]);
                    }
                }
            });

            $count = count($this->importShiftPreview);
            $this->showImportShiftModal = false;
            $this->reset(['importShiftFile', 'importShiftPreview', 'importShiftErrors', 'importShiftSuccessCount', 'importShiftFailCount']);

            session()->flash('success', "Berhasil mengubah shift & menghitung lembur otomatis untuk {$count} data absensi.");

        } catch (\Throwable $e) {
            // Log detail lengkap agar bisa diidentifikasi di server produksi
            \Illuminate\Support\Facades\Log::error('[processImportShift] GAGAL: ' . $e->getMessage(), [
                'exception_class' => get_class($e),
                'file'            => $e->getFile(),
                'line'            => $e->getLine(),
                'trace'           => $e->getTraceAsString(),
                'preview_count'   => count($this->importShiftPreview),
                'first_row'       => $this->importShiftPreview[0] ?? null,
            ]);

            session()->flash('error', 'Gagal menyimpan: ' . $e->getMessage() . ' (Lihat log server untuk detail lengkap)');
        }
    }

    public static function parseProofFiles($proofVal): array
    {
        if (empty($proofVal)) return [];
        if (is_array($proofVal)) {
            $result = [];
            foreach ($proofVal as $item) {
                if (!empty($item)) {
                    $result = array_merge($result, self::parseProofFiles($item));
                }
            }
            return array_values(array_unique(array_filter($result)));
        }

        $trimmed = trim((string)$proofVal);
        if (empty($trimmed)) return [];

        // Jika diawali dengan { atau [
        if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $files = [];
                if (isset($decoded['in'])) {
                    $files = array_merge($files, is_array($decoded['in']) ? $decoded['in'] : [$decoded['in']]);
                }
                if (isset($decoded['out'])) {
                    $files = array_merge($files, is_array($decoded['out']) ? $decoded['out'] : [$decoded['out']]);
                }
                if (empty($files)) {
                    foreach ($decoded as $item) {
                        if (!empty($item)) {
                            $files = array_merge($files, self::parseProofFiles($item));
                        }
                    }
                }
                return array_values(array_unique(array_filter($files)));
            }
        }

        // Sanitasi path string tunggal (hilangkan double slash // dan ltrim /)
        $clean = str_replace(['//', '\\'], '/', $trimmed);
        $clean = ltrim($clean, '/');

        return !empty($clean) ? [$clean] : [];
    }
}
