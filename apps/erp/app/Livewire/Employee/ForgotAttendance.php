<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;

class ForgotAttendance extends Component
{
    use WithFileUploads;

    public $employee;
    public $outlet;
    public $availableShifts = [];
    public $selectedOutletId;
    public $outletsList = [];

    // Form fields
    public $forgotDate;
    public $forgotClockIn = '08:00';
    public $forgotClockOut = '17:00';
    public $forgotClockInHour = '08';
    public $forgotClockInMinute = '00';
    public $forgotClockOutHour = '17';
    public $forgotClockOutMinute = '00';
    public $forgotNotes;
    public $forgotPhotos = [];
    public $forgotShiftName = '';
    public $confirmRevision = false;

    // Dayoff properties
    public $activeTab = 'forgot'; // 'forgot' or 'dayoff'
    public $dayoffDate;
    public $dayoffNotes;
    public $dayoffStatusMessage = '';

    // Smart attributes
    public $forgotType = 'in'; // 'in', 'out'
    public $existingAttendance = null;
    public $statusMessage = '';
    public $canSubmit = true;
    public $isTypeLocked = false;
    public $isShiftLocked = false;

    public function mount()
    {
        $user = Auth::user();
        $this->employee = Employee::ensureEmployeeRecordForUser($user);
        $this->outletsList = \App\Models\Outlet::orderBy('code')->get();
        $this->forgotDate = Carbon::yesterday()->toDateString();
        $this->dayoffDate = Carbon::today()->toDateString();
        if ($this->employee) {
            $this->employee->load('outlet');
            $this->outlet = $this->employee->outlet;
            $this->selectedOutletId = $this->employee->outlet_id;
            $this->availableShifts = \App\Helpers\ShiftHelper::getShiftsForOutlet($this->outlet?->code ?? '', $this->forgotDate, $this->employee->position_id ?? null);
            $this->updatedForgotDate($this->forgotDate);
            $this->updatedDayoffDate($this->dayoffDate);
        }
    }

    public function updatedDayoffDate($value)
    {
        if (empty($value) || !$this->employee) {
            $this->dayoffStatusMessage = '';
            return;
        }

        $startDate = Carbon::parse($value)->startOfDay();
        $endDate = Carbon::parse($value)->endOfDay();

        $rejected = Attendance::where('employee_id', $this->employee->id)
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('clock_in', [$startDate, $endDate])
                  ->orWhere(function($sub) use ($startDate, $endDate) {
                      $sub->whereNull('clock_in')
                          ->whereBetween('created_at', [$startDate, $endDate]);
                  });
            })
            ->where('approval_status', 'rejected')
            ->first();

        if ($rejected) {
            $this->dayoffStatusMessage = 'ℹ️ Pengajuan libur sebelumnya untuk tanggal ini telah ditolak. Silakan ajukan kembali.';
        } else {
            $this->dayoffStatusMessage = '';
        }
    }

    public function updatedForgotDate($value)
    {
        if (empty($value)) {
            $this->existingAttendance = null;
            $this->statusMessage = '';
            $this->canSubmit = false;
            $this->isTypeLocked = false;
            $this->isShiftLocked = false;
            $this->confirmRevision = false;
            return;
        }

        $this->confirmRevision = false;

        // Re-initialize available shifts to clear any dynamic additions from previous date selections
        if ($this->selectedOutletId) {
            $selOutlet = \App\Models\Outlet::find($this->selectedOutletId);
            $this->availableShifts = \App\Helpers\ShiftHelper::getShiftsForOutlet($selOutlet?->code ?? '', $value, $this->employee->position_id ?? null);
        }

        $startDate = Carbon::parse($value)->startOfDay();
        $endDate = Carbon::parse($value)->endOfDay();

        $targetDateStr = Carbon::parse($value)->toDateString();
        $hasDateCol = \Illuminate\Support\Facades\Schema::hasColumn('attendances', 'date');

        // Check if employee has attendance on the selected date (prioritize date column if exists, clock_in, clock_out - NEVER created_at)
        $this->existingAttendance = Attendance::where('employee_id', $this->employee->id)
            ->where(function($q) use ($startDate, $endDate, $targetDateStr, $hasDateCol) {
                if ($hasDateCol) {
                    $q->where('date', $targetDateStr)
                      ->orWhereBetween('clock_in', [$startDate, $endDate])
                      ->orWhereBetween('clock_out', [$startDate, $endDate]);
                } else {
                    $q->whereBetween('clock_in', [$startDate, $endDate])
                      ->orWhereBetween('clock_out', [$startDate, $endDate]);
                }
            })
            ->first();

        if ($this->activeTab === 'change_shift') {
            if (!$this->existingAttendance) {
                $this->statusMessage = "⚠️ Anda tidak memiliki data absensi pada tanggal ini. Perubahan shift hanya berlaku untuk data absensi yang sudah ada.";
                $this->canSubmit = false;
            } else {
                $appStatus = $this->existingAttendance->approval_status;
                if ($appStatus === 'pending' || $appStatus === 'tier1_approved') {
                    $this->statusMessage = "ℹ️ Pengajuan untuk tanggal ini sedang dalam proses menunggu persetujuan.";
                    $this->canSubmit = false;
                } else {
                    $this->statusMessage = "✅ Data absensi ditemukan (Shift: {$this->existingAttendance->shift_name}). Anda dapat mengajukan perubahan shift.";
                    $this->canSubmit = true;
                }
            }
            return;
        }

        if ($this->existingAttendance) {
            $hasIn = !empty($this->existingAttendance->clock_in);
            $hasOut = !empty($this->existingAttendance->clock_out);
            $appStatus = $this->existingAttendance->approval_status;

            $shiftName = $this->existingAttendance->shift_name;
            if (!empty($shiftName) && trim($shiftName) !== '' && strtolower(trim($shiftName)) !== 'null') {
                $this->forgotShiftName = trim($shiftName);

                // Ensure the shift name is in availableShifts so it displays in the dropdown
                if (!isset($this->availableShifts[$this->forgotShiftName])) {
                    $dbShift = \App\Models\Shift::where('shift_name', $this->forgotShiftName)->first();
                    if ($dbShift) {
                        $this->availableShifts[$this->forgotShiftName] = [
                            'in' => substr($dbShift->schedule_in, 0, 5),
                            'out' => substr($dbShift->schedule_out, 0, 5),
                        ];
                    } else {
                        // Fallback times
                        $this->availableShifts[$this->forgotShiftName] = [
                            'in' => '08:00',
                            'out' => '17:00'
                        ];
                    }
                }
            } else {
                $this->forgotShiftName = '';
            }

            $this->isShiftLocked = false;
            $this->isTypeLocked = false;

            if ($appStatus === 'pending' || $appStatus === 'tier1_approved') {
                if ($hasIn && !$hasOut) {
                    $this->statusMessage = "ℹ️ Pengajuan Lupa Absen Masuk sedang menunggu persetujuan. Anda dapat melanjutkan mengajukan Lupa Absen Pulang.";
                    $this->forgotType = 'out';
                    $this->canSubmit = true;
                } elseif (!$hasIn && $hasOut) {
                    $this->statusMessage = "ℹ️ Pengajuan Lupa Absen Pulang sedang menunggu persetujuan. Anda dapat melanjutkan mengajukan Lupa Absen Masuk.";
                    $this->forgotType = 'in';
                    $this->canSubmit = true;
                } else {
                    $this->statusMessage = "ℹ️ Pengajuan lupa absen untuk tanggal ini sedang dalam proses menunggu persetujuan.";
                    $this->canSubmit = true;
                }
            } elseif ($appStatus === 'rejected') {
                $this->statusMessage = "ℹ️ Pengajuan lupa absen sebelumnya untuk tanggal ini telah ditolak. Silakan ajukan ulang jika diperlukan.";
                $this->canSubmit = true;
            } else {
                $clockIn = $hasIn ? Carbon::parse($this->existingAttendance->clock_in)->format('H:i') : '-';
                $clockOut = $hasOut ? Carbon::parse($this->existingAttendance->clock_out)->format('H:i') : '-';
                $this->statusMessage = "⚠️ Anda sudah memiliki data absensi lengkap dan disetujui pada tanggal ini (Masuk: {$clockIn}, Pulang: {$clockOut}). Mengajukan lupa absen akan merevisi data absensi ini.";
                $this->canSubmit = true;
            }
        } else {
            $this->statusMessage = "✅ Tidak ada data absensi pada tanggal ini. Silakan ajukan Lupa Absen Masuk, Keluar, atau Keduanya.";
            $this->forgotType = 'in';
            $this->isTypeLocked = false;
            $this->isShiftLocked = false;
            $this->forgotShiftName = '';
            $this->canSubmit = true;
        }
    }

    public function updatedForgotShiftName($value)
    {
        if ($value && isset($this->availableShifts[$value])) {
            $shiftTimes = $this->availableShifts[$value];
            $this->forgotClockIn = $shiftTimes['in'];
            $this->forgotClockOut = $shiftTimes['out'];

            $inParts = explode(':', $shiftTimes['in']);
            $this->forgotClockInHour = $inParts[0] ?? '08';
            $this->forgotClockInMinute = $inParts[1] ?? '00';

            $outParts = explode(':', $shiftTimes['out']);
            $this->forgotClockOutHour = $outParts[0] ?? '17';
            $this->forgotClockOutMinute = $outParts[1] ?? '00';
        }
    }

    public function updatedForgotClockIn($value)
    {
        if ($value) {
            $parts = explode(':', $value);
            $this->forgotClockInHour = $parts[0] ?? '08';
            $this->forgotClockInMinute = $parts[1] ?? '00';
        }
    }

    public function updatedForgotClockOut($value)
    {
        if ($value) {
            $parts = explode(':', $value);
            $this->forgotClockOutHour = $parts[0] ?? '17';
            $this->forgotClockOutMinute = $parts[1] ?? '00';
        }
    }

    public function removePhoto($index)
    {
        if (isset($this->forgotPhotos[$index])) {
            unset($this->forgotPhotos[$index]);
            // Re-index array so we don't end up with holes that mess up Livewire iteration
            $this->forgotPhotos = array_values($this->forgotPhotos);
        }
    }

    public function updatedSelectedOutletId($value)
    {
        if ($value) {
            $selOutlet = \App\Models\Outlet::find($value);
            $this->availableShifts = \App\Helpers\ShiftHelper::getShiftsForOutlet($selOutlet?->code ?? '', $this->forgotDate, $this->employee->position_id ?? null);
        } else {
            $this->availableShifts = [];
        }
        $this->forgotShiftName = '';
    }

    public function submitForgotRequest()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        if (!$this->canSubmit) {
            session()->flash('error', 'Pengajuan dinonaktifkan untuk tanggal ini.');
            return;
        }

        $ruleCode = $this->forgotType === 'out' ? 'forgot_out' : 'forgot';
        $rule = \App\Models\AttendanceRule::where('rule_code', $ruleCode)->first();

        // Dynamic validation rules
        $rules = [
            'forgotDate' => 'required|date|before:today',
            'forgotShiftName' => 'required|string',
        ];

        $validationMessages = [
            'forgotDate.required' => 'Tanggal lupa absen wajib dipilih.',
            'forgotDate.before' => 'Tanggal pengajuan lupa absen harus sebelum hari ini.',
            'forgotShiftName.required' => 'Shift wajib dipilih.',
            'confirmRevision.accepted' => 'Anda harus menyetujui konfirmasi revisi absensi untuk melanjutkan.',
        ];

        if ($this->existingAttendance && !in_array($this->existingAttendance->approval_status, ['pending', 'tier1_approved', 'rejected'])) {
            $rules['confirmRevision'] = 'accepted';
        }

        if ($rule && $rule->requires_attachment) {
            $rules['forgotPhotos'] = 'required|array|min:1';
            $rules['forgotPhotos.*'] = 'file|mimes:jpeg,png,jpg,pdf|max:5120';
            $validationMessages['forgotPhotos.required'] = 'Bukti kehadiran wajib diunggah.';
            $validationMessages['forgotPhotos.min'] = 'Bukti kehadiran wajib diunggah.';
            $validationMessages['forgotPhotos.*.max'] = 'Ukuran file bukti tidak boleh lebih dari 5MB.';
            $validationMessages['forgotPhotos.*.mimes'] = 'File bukti harus berupa gambar (JPG, PNG) atau PDF.';
        } else {
            $rules['forgotPhotos'] = 'nullable|array';
            $rules['forgotPhotos.*'] = 'file|mimes:jpeg,png,jpg,pdf|max:5120';
            $validationMessages['forgotPhotos.*.max'] = 'Ukuran file bukti tidak boleh lebih dari 5MB.';
            $validationMessages['forgotPhotos.*.mimes'] = 'File bukti harus berupa gambar (JPG, PNG) atau PDF.';
        }

        if ($rule && $rule->requires_notes) {
            $rules['forgotNotes'] = 'required|min:10';
            $validationMessages['forgotNotes.required'] = 'Alasan wajib diisi.';
            $validationMessages['forgotNotes.min'] = 'Alasan harus diisi minimal 10 karakter.';
        } else {
            $rules['forgotNotes'] = 'nullable|min:10';
        }

        if ($this->forgotType === 'both' || $this->forgotType === 'in') {
            $rules['forgotClockIn'] = 'required';
        }
        if ($this->forgotType === 'both' || $this->forgotType === 'out') {
            $rules['forgotClockOut'] = 'required';
        }

        $this->validate($rules, $validationMessages);

        try {
            $in = ($this->forgotType === 'both' || $this->forgotType === 'in') 
            ? Carbon::parse($this->forgotDate . ' ' . $this->forgotClockIn) 
            : null;
            $out = ($this->forgotType === 'both' || $this->forgotType === 'out') 
            ? Carbon::parse($this->forgotDate . ' ' . $this->forgotClockOut) 
            : null;
        } catch (\Exception $e) {
            session()->flash('error', 'Format waktu jam masuk/pulang tidak valid.');
            return;
        }

        $remark = '';
        if ($this->forgotType === 'both') {
            if ($out->lt($in)) {
                $out->addDay();
            }
            $hours = $in->diffInMinutes($out) / 60;
            if ($hours < 8) {
                $remarks = [];
                $shiftTimes = $this->availableShifts[$this->forgotShiftName] ?? null;
                if ($shiftTimes) {
                    $scheduledIn = $shiftTimes['in'];
                    $scheduledOut = $shiftTimes['out'];
                    
                    $toleranceInTime = Carbon::parse($in->toDateString() . ' ' . $scheduledIn)->addMinutes(10)->format('H:i');
                    if ($this->forgotClockIn > $toleranceInTime) {
                        $remarks[] = 'Telat';
                    }
                    if ($this->forgotClockOut < $scheduledOut) {
                        $remarks[] = 'Pulang Lebih Awal';
                    }
                }
                
                if (empty($remarks)) {
                    $remarks[] = 'Kurang dari 8 Jam';
                }
                
                $remark = '[' . implode(' & ', $remarks) . ']';
            }
        }

        // Calculate overtime hours based on complete/combined clock_in and clock_out
        $targetClockIn = null;
        $targetClockOut = null;

        if ($this->existingAttendance) {
            $targetClockIn = $this->existingAttendance->clock_in ? Carbon::parse($this->existingAttendance->clock_in) : null;
            $targetClockOut = $this->existingAttendance->clock_out ? Carbon::parse($this->existingAttendance->clock_out) : null;
        }

        if ($this->forgotType === 'both' || $this->forgotType === 'in') {
            $targetClockIn = $in;
        }
        if ($this->forgotType === 'both' || $this->forgotType === 'out') {
            $targetClockOut = $out;
        }

        $overtimeHours = 0;
        if ($targetClockIn && $targetClockOut) {
            $overtimeHours = \App\Helpers\ShiftHelper::getQualifiedOvertime($this->forgotShiftName, $targetClockIn, $targetClockOut);
        }

        $newPaths = [];
        if (!empty($this->forgotPhotos)) {
            foreach ($this->forgotPhotos as $photo) {
                $newPaths[] = $photo->store('attendances/proofs', 'public');
            }
        }

        $firstStep = $rule?->workflows()->where('step_number', 1)->first();
        $pendingRole = $firstStep ? $firstStep->approver_role : null;
        $appStatus = $firstStep ? 'pending' : 'tier2_approved';

        $finalNotes = $remark ? $remark . ' ' . $this->forgotNotes : $this->forgotNotes;

        // Ensure we operate on existing attendance record for the target date if it exists
        $attendanceRecord = $this->existingAttendance;

        if (!$attendanceRecord) {
            $startDate = Carbon::parse($this->forgotDate)->startOfDay();
            $endDate = Carbon::parse($this->forgotDate)->endOfDay();
            $targetDateStr = Carbon::parse($this->forgotDate)->toDateString();
            $hasDateCol = \Illuminate\Support\Facades\Schema::hasColumn('attendances', 'date');

            $attendanceRecord = Attendance::where('employee_id', $this->employee->id)
                ->where(function($q) use ($startDate, $endDate, $targetDateStr, $hasDateCol) {
                    if ($hasDateCol) {
                        $q->where('date', $targetDateStr)
                          ->orWhereBetween('clock_in', [$startDate, $endDate])
                          ->orWhereBetween('clock_out', [$startDate, $endDate]);
                    } else {
                        $q->whereBetween('clock_in', [$startDate, $endDate])
                          ->orWhereBetween('clock_out', [$startDate, $endDate]);
                    }
                })
                ->first();
        }

        $hasDateCol = \Illuminate\Support\Facades\Schema::hasColumn('attendances', 'date');

        if ($attendanceRecord) {
            // Update existing attendance record safely without overwriting non-target fields
            $updateData = [
                'rule_code' => $ruleCode,
                'outlet_id' => $this->selectedOutletId ?: $this->employee->outlet_id,
                'approval_status' => $appStatus,
                'pending_approver_role' => $pendingRole,
                'notes' => $finalNotes,
                'overtime_hours' => $overtimeHours,
                'shift_name' => $this->forgotShiftName,
                'tier1_approved_by' => null,
                'tier1_approved_at' => null,
                'tier2_approved_by' => null,
                'tier2_approved_at' => null,
            ];

            if ($this->forgotType === 'both') {
                $updateData['clock_in'] = $in;
                $updateData['clock_out'] = $out;
                $updateData['request_type'] = 'both';
                $updateData['overtime_notes'] = 'Pengajuan Lupa Absen Masuk & Pulang';
            } elseif ($this->forgotType === 'in') {
                $updateData['clock_in'] = $in;
                $updateData['request_type'] = 'in';
                $updateData['overtime_notes'] = 'Pengajuan Lupa Absen Masuk';
            } else {
                $updateData['clock_out'] = $out;
                $updateData['request_type'] = 'out';
                $updateData['overtime_notes'] = 'Pengajuan Lupa Absen Pulang';
            }

            if (!empty($newPaths)) {
                $existingProofs = [];
                if ($attendanceRecord->proof_img) {
                    $decoded = json_decode($attendanceRecord->proof_img, true);
                    if (is_array($decoded)) {
                        $existingProofs = $decoded;
                    }
                }
                $existingProofs[$this->forgotType] = $newPaths;
                $updateData['proof_img'] = json_encode($existingProofs);
            }

            $attendanceRecord->snapshotToHistory('Smart Revision Lupa Absen', Auth::id());
            $attendanceRecord->update($updateData);
        } else {
            // Create new record bound strictly to target date (ensuring clock_in is set or date is explicit)
            $newProof = [
                'in' => ($this->forgotType === 'in' || $this->forgotType === 'both') ? $newPaths : [],
                'out' => $this->forgotType === 'out' ? $newPaths : [],
            ];

            $initialClockIn = ($this->forgotType === 'both' || $this->forgotType === 'in') 
                ? $in 
                : null;

            $createData = [
                'employee_id' => $this->employee->id,
                'outlet_id' => $this->selectedOutletId ?: $this->employee->outlet_id,
                'shift_name' => $this->forgotShiftName,
                'clock_in' => $initialClockIn,
                'clock_out' => ($this->forgotType === 'both' || $this->forgotType === 'out') ? $out : null,
                'status' => 'forgot',
                'request_type' => $this->forgotType,
                'rule_code' => $ruleCode,
                'approval_status' => $appStatus,
                'pending_approver_role' => $pendingRole,
                'notes' => $finalNotes,
                'proof_img' => json_encode($newProof),
                'overtime_hours' => $overtimeHours,
                'overtime_notes' => 'Pengajuan Lupa Absen ' . ($this->forgotType === 'in' ? 'Masuk' : ($this->forgotType === 'out' ? 'Pulang' : 'Masuk & Pulang')),
            ];

            if ($hasDateCol) {
                $createData['date'] = Carbon::parse($this->forgotDate)->toDateString();
            }

            Attendance::create($createData);
        }

        $this->reset(['forgotNotes', 'forgotPhotos', 'confirmRevision']);
        $this->updatedForgotDate($this->forgotDate);
        session()->flash('success', 'Pengajuan lupa absen berhasil dikirim.');
    }

    public function updatedActiveTab($value)
    {
        $this->statusMessage = '';
        $this->forgotNotes = '';
        $this->confirmRevision = false;
        if ($value === 'forgot' || $value === 'change_shift') {
            $this->updatedForgotDate($this->forgotDate);
        } else {
            $this->updatedDayoffDate($this->dayoffDate);
        }
    }

    public function submitChangeShiftRequest()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        if (!$this->existingAttendance) {
            session()->flash('error', 'Tidak ada data absensi untuk tanggal yang dipilih.');
            return;
        }

        $this->validate([
            'forgotDate' => 'required|date|before:today',
            'forgotShiftName' => 'required|string',
            'forgotNotes' => 'required|min:10',
        ], [
            'forgotDate.required' => 'Tanggal wajib dipilih.',
            'forgotShiftName.required' => 'Shift baru wajib dipilih.',
            'forgotNotes.required' => 'Alasan wajib diisi.',
            'forgotNotes.min' => 'Alasan harus diisi minimal 10 karakter.',
        ]);

        $finalNotes = '[Ubah Shift Mandiri] ' . $this->forgotNotes;

        // Record revision history
        \App\Models\AttendanceRevision::create([
            'attendance_id' => $this->existingAttendance->id,
            'clock_in' => $this->existingAttendance->clock_in,
            'clock_out' => $this->existingAttendance->clock_out,
            'shift_name' => $this->existingAttendance->shift_name,
            'outlet_id' => $this->existingAttendance->outlet_id,
            'status' => $this->existingAttendance->status,
            'notes' => $this->existingAttendance->notes,
            'edited_by' => Auth::user()->id,
        ]);

        // Hitung ulang lembur (overtime) berdasarkan shift baru dan jam check-in/out yang sudah ada
        $overtimeHours = 0;
        if ($this->existingAttendance->clock_in && $this->existingAttendance->clock_out) {
            $overtimeHours = \App\Helpers\ShiftHelper::getQualifiedOvertime($this->forgotShiftName, $this->existingAttendance->clock_in, $this->existingAttendance->clock_out);
        }

        $this->existingAttendance->update([
            'outlet_id' => $this->selectedOutletId ?: $this->employee->outlet_id,
            'shift_name' => $this->forgotShiftName,
            'approval_status' => 'tier2_approved',
            'pending_approver_role' => null,
            'notes' => $finalNotes,
            'overtime_hours' => $overtimeHours,
            'tier1_approved_by' => null,
            'tier1_approved_at' => null,
            'tier2_approved_by' => Auth::user()->id,
            'tier2_approved_at' => now(),
        ]);

        $this->reset(['forgotNotes', 'forgotPhotos', 'confirmRevision']);
        $this->updatedForgotDate($this->forgotDate);
        session()->flash('success', 'Perubahan shift berhasil disimpan secara langsung.');
    }

    public function submitDayoffRequest()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        $this->validate([
            'dayoffDate' => 'required|date|after_or_equal:today',
            'dayoffNotes' => 'required|min:5',
        ], [
            'dayoffDate.required' => 'Tanggal libur (Dayoff) wajib dipilih.',
            'dayoffDate.after_or_equal' => 'Tanggal libur (Dayoff) tidak boleh di masa lalu.',
            'dayoffNotes.required' => 'Alasan/Keterangan libur wajib diisi.',
            'dayoffNotes.min' => 'Alasan/Keterangan harus minimal 5 karakter.',
        ]);

        $startDate = Carbon::parse($this->dayoffDate)->startOfDay();
        $endDate = Carbon::parse($this->dayoffDate)->endOfDay();

        $existing = Attendance::where('employee_id', $this->employee->id)
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('clock_in', [$startDate, $endDate])
                  ->orWhere(function($sub) use ($startDate, $endDate) {
                      $sub->whereNull('clock_in')
                          ->whereBetween('created_at', [$startDate, $endDate]);
                  });
            })
            ->where('approval_status', '!=', 'rejected')
            ->first();

        if ($existing) {
            session()->flash('error', 'Anda sudah memiliki catatan absensi pada tanggal tersebut.');
            return;
        }

        $rule = \App\Models\AttendanceRule::where('rule_code', 'dayoff')->first();
        $firstStep = $rule?->workflows()->where('step_number', 1)->first();
        $pendingRole = $firstStep ? $firstStep->approver_role : null;
        $appStatus = $firstStep ? 'pending' : 'tier2_approved';

        Attendance::create([
            'employee_id' => $this->employee->id,
            'outlet_id' => $this->employee->outlet_id,
            'clock_in' => Carbon::parse($this->dayoffDate . ' 00:00:00'),
            'status' => 'dayoff',
            'rule_code' => 'dayoff',
            'approval_status' => $appStatus,
            'pending_approver_role' => $pendingRole,
            'notes' => $this->dayoffNotes,
        ]);

        $this->reset(['dayoffNotes']);
        session()->flash('success', 'Pengajuan libur (Dayoff) berhasil dikirim dan sedang menunggu approval.');
    }

    public function render()
    {
        return view('livewire.employee.forgot-attendance');
    }
}
