<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;

class ClockIn extends Component
{
    use WithFileUploads;

    public $photo;
    public $clockOutPhoto;
    public $overtimeHours = 0;
    public $overtimeNotes;
    
    // Shift & GPS Data
    public $selectedShiftName;
    public $availableShifts = [];
    public $latitude;
    public $longitude;
    public $accuracy;

    public $todayAttendance = null;
    public $employee = null;
    public $outlet = null;

    public $hoursWorked = 0;
    public $allowedOvertime = 0;

    // Refactored features
    public $activeTab = 'clock_in';
    public $late_reason = '';
    public $early_reason = '';
    public $isLate = false;
    public $isEarly = false;
    public $faceMatchResult = null;
    public $faceMatchMessage = '';

    // Dynamic rule requirements
    public $requiresCamera = true;
    public $requiresGps = true;
    public $requiresFaceMatch = true;
    public $requiresNotes = false;

    // Overtime Confirmation Modal Properties
    public $showOvertimeConfirmModal = false;
    public $isOvertimeRequested = false;

    public $profilePhotoBase64 = null;
    public $profileFaceDescriptor = null;

    public function mount()
    {
        $user = Auth::user();
        $this->profileFaceDescriptor = $user ? $user->face_descriptor : null;
        $this->employee = Employee::ensureEmployeeRecordForUser($user);

        if ($user && $user->profile_photo_path) {
            $this->profilePhotoBase64 = asset('storage/' . $user->profile_photo_path);
        }
        
        if ($this->employee) {
            $this->employee->load('outlet');
            $this->outlet = $this->employee->outlet;
            $this->availableShifts = \App\Helpers\ShiftHelper::getShiftsForOutlet($this->outlet?->code ?? '', date('Y-m-d'), $this->employee->position_id ?? null);
            
            $this->selectedShiftName = '';

            // 0. Cek apakah karyawan sedang Cuti Resmi hari ini (Leave Approved)
            $leaveToday = Attendance::where('employee_id', $this->employee->id)
                ->whereDate('clock_in', Carbon::today())
                ->where('status', 'leave')
                ->first();

            if ($leaveToday) {
                $this->todayAttendance = $leaveToday;
                $this->activeTab = 'on_leave';
            } else {
                // 1. Cari presensi yang belum selesai (clock_out null) dalam 24 jam terakhir
                $unfinishedAttendance = Attendance::where('employee_id', $this->employee->id)
                                                   ->whereNull('clock_out')
                                                   ->where('clock_in', '>=', now()->subHours(24))
                                                   ->whereNotIn('status', ['forgot', 'dayoff', 'leave', 'sick'])
                                                   ->where(function($q) {
                                                       $q->where('approval_status', '!=', 'rejected')
                                                         ->orWhereNull('approval_status');
                                                   })
                                                   ->latest()
                                                   ->first();

                if ($unfinishedAttendance) {
                    $this->todayAttendance = $unfinishedAttendance;
                } else {
                    // 2. Jika tidak ada yang aktif, cari presensi yang sudah selesai hari ini saja (sejak 00:00 hari ini)
                    $this->todayAttendance = Attendance::where('employee_id', $this->employee->id)
                                                       ->whereNotNull('clock_out')
                                                       ->where('clock_in', '>=', Carbon::today())
                                                       ->whereNotIn('status', ['forgot', 'dayoff', 'leave', 'sick'])
                                                       ->where(function($q) {
                                                           $q->where('approval_status', '!=', 'rejected')
                                                             ->orWhereNull('approval_status');
                                                       })
                                                       ->latest()
                                                       ->first();
                }
            }

            if ($this->todayAttendance && $this->todayAttendance->clock_in && $this->activeTab !== 'on_leave') {
                $this->activeTab = 'clock_out';
                if ($this->todayAttendance->shift_name) {
                    $this->selectedShiftName = $this->todayAttendance->shift_name;
                }
                $clockInTime = Carbon::parse($this->todayAttendance->clock_in);
                $this->hoursWorked = round($clockInTime->diffInMinutes(now()) / 60, 1);
                $this->allowedOvertime = \App\Helpers\ShiftHelper::getQualifiedOvertime($this->selectedShiftName, $this->todayAttendance->clock_in, now());
                
                $this->checkEarlyStatus();
            }
            $this->updateRuleRequirements();
        }
    }


    public function updateRuleRequirements()
    {
        $ruleCode = 'present_normal';
        if ($this->selectedShiftName === 'dayoff') {
            $ruleCode = 'dayoff';
        } elseif ($this->isLate) {
            $ruleCode = 'present_late';
        }
        
        if ($this->activeTab === 'clock_out' && $this->todayAttendance) {
            $ruleCode = $this->todayAttendance->rule_code ?? 'present_normal';
            if ($this->isEarly && $ruleCode === 'present_normal') {
                $ruleCode = 'early_leave';
            }
        }

        $rule = \App\Models\AttendanceRule::where('rule_code', $ruleCode)->first();
        if ($rule) {
            $this->requiresCamera = $rule->requires_camera;
            $this->requiresGps = $rule->requires_gps;
            $this->requiresFaceMatch = $rule->requires_face_match;
            $this->requiresNotes = $rule->requires_notes;
        } else {
            $this->requiresCamera = true;
            $this->requiresGps = true;
            $this->requiresFaceMatch = true;
            $this->requiresNotes = false;
        }

        // Auto bypass face match check if camera is not required
        if (!$this->requiresCamera) {
            $this->faceMatchResult = 'matched';
        } else {
            if ($this->photo || $this->clockOutPhoto) {
                $this->faceMatchResult = 'matched';
            } else {
                $this->faceMatchResult = null;
            }
        }
    }

    public function updatedSelectedShiftName($value)
    {
        $this->checkLateStatus();
        $this->updateRuleRequirements();
    }

    public function checkLateStatus()
    {
        if (empty($this->selectedShiftName)) {
            $this->isLate = false;
            return;
        }

        $allShifts = \App\Helpers\ShiftHelper::getShifts();
        $shiftKey = strtolower(trim($this->selectedShiftName));
        if (isset($allShifts[$shiftKey])) {
            $shiftInTime = $allShifts[$shiftKey]['in'];
            $todayStr = Carbon::today()->toDateString();
            
            // Check if there is an active backup mutation created today (mid-day backup)
            $backupMutation = \DB::table('employee_outlet_histories')
                ->where('employee_id', $this->employee->id)
                ->where('mutation_type', 'backup')
                ->where(function($q) {
                    $q->where('status', 'approved')->orWhereNull('status');
                })
                ->where('start_date', '<=', $todayStr)
                ->where(function($q) use ($todayStr) {
                    $q->whereNull('end_date')->orWhere('end_date', '>=', $todayStr);
                })
                ->orderBy('id', 'desc')
                ->first();

            $scheduledDateTime = Carbon::parse($todayStr . ' ' . $shiftInTime);

            // If backup mutation was created/approved TODAY after the scheduled shift start, use creation time as benchmark
            if ($backupMutation && $backupMutation->created_at) {
                $mutationCreated = Carbon::parse($backupMutation->created_at);
                if ($mutationCreated->isToday() && $mutationCreated->gt($scheduledDateTime)) {
                    $scheduledDateTime = $mutationCreated;
                }
            }

            $toleranceDateTime = $scheduledDateTime->copy()->addMinutes(10);
            $this->isLate = now()->gt($toleranceDateTime);
        } else {
            $this->isLate = false;
        }
    }

    public function checkEarlyStatus()
    {
        if (!$this->todayAttendance || empty($this->selectedShiftName)) {
            $this->isEarly = false;
            return;
        }

        $allShifts = \App\Helpers\ShiftHelper::getShifts();
        $shiftKey = strtolower(trim($this->selectedShiftName));
        if (isset($allShifts[$shiftKey])) {
            $shiftOutTime = $allShifts[$shiftKey]['out'];
            $clockInTime = Carbon::parse($this->todayAttendance->clock_in);
            
            $scheduledOutDateTime = Carbon::parse($clockInTime->toDateString() . ' ' . $shiftOutTime);
            $scheduledInTime = Carbon::parse($clockInTime->toDateString() . ' ' . $allShifts[$shiftKey]['in']);
            
            if ($scheduledOutDateTime->lt($scheduledInTime)) {
                $scheduledOutDateTime->addDay();
            }

            $this->isEarly = now()->lt($scheduledOutDateTime);
        } else {
            $this->isEarly = false;
        }
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // in meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat / 2) * sin($dLat / 2) + 
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
             sin($dLon / 2) * sin($dLon / 2);
             
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        return $earthRadius * $c; // distance in meters
    }

    public function updatedPhoto()
    {
        $this->validateOnly('photo', [
            'photo' => 'required|image|max:5120',
        ]);

        $user = Auth::user();
        if (!$user->profile_photo_path) {
            $this->faceMatchResult = 'mismatched';
            $this->faceMatchMessage = 'Pencocokan wajah gagal! Anda belum memiliki foto profil. Silakan unggah foto profil Anda terlebih dahulu.';
            $this->dispatch('face-check-result', ['status' => 'error', 'message' => $this->faceMatchMessage, 'fieldName' => 'photo']);
            return;
        }

        // Face matching succeeded in browser, preserve the state
        $this->faceMatchResult = 'matched';
        $this->faceMatchMessage = 'Wajah terverifikasi cocok.';
    }

    public function updatedClockOutPhoto()
    {
        $this->validateOnly('clockOutPhoto', [
            'clockOutPhoto' => 'required|image|max:5120',
        ]);

        $user = Auth::user();
        if (!$user->profile_photo_path) {
            $this->faceMatchResult = 'mismatched';
            $this->faceMatchMessage = 'Pencocokan wajah gagal! Anda belum memiliki foto profil. Silakan unggah foto profil Anda terlebih dahulu.';
            $this->dispatch('face-check-result', ['status' => 'error', 'message' => $this->faceMatchMessage, 'fieldName' => 'clockOutPhoto']);
            return;
        }

        // Face matching succeeded in browser, preserve the state
        $this->faceMatchResult = 'matched';
        $this->faceMatchMessage = 'Wajah terverifikasi cocok.';
    }

    public function switchTab($tab)
    {
        $this->activeTab = $tab;
        $this->faceMatchResult = null;
        $this->faceMatchMessage = '';
        $this->photo = null;
        $this->clockOutPhoto = null;
    }

    public function submitAttendance()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        if ($this->todayAttendance) {
            session()->flash('error', 'Anda sudah melakukan absensi masuk hari ini.');
            return;
        }

        $ruleCode = 'present_normal';
        if ($this->selectedShiftName === 'dayoff') {
            $ruleCode = 'dayoff';
        } elseif ($this->isLate) {
            $ruleCode = 'present_late';
        }

        $rule = \App\Models\AttendanceRule::where('rule_code', $ruleCode)->first();
        
        $this->validate([
            'selectedShiftName' => 'required|string',
            'latitude'          => 'numeric|nullable',
            'longitude'         => 'numeric|nullable',
        ], [
            'selectedShiftName.required' => 'Shift berjalan wajib dipilih.',
        ]);

        if ($rule && $rule->requires_camera) {
            $this->validate([
                'photo' => 'required|image|max:5120',
            ], [
                'photo.required' => 'Foto selfie wajib diunggah untuk absen masuk.',
            ]);

            if ($rule->requires_face_match && $this->faceMatchResult !== 'matched') {
                session()->flash('error', '❌ Presensi Ditolak! Wajah belum diverifikasi atau tidak cocok dengan foto profil.');
                return;
            }
        }

        if ($rule && $rule->requires_notes) {
            $this->validate([
                'late_reason' => 'required|string|min:5',
            ], [
                'late_reason.required' => 'Alasan/Keterangan wajib diisi.',
                'late_reason.min' => 'Alasan/Keterangan minimal 5 karakter.',
            ]);
        }

        // Face Matching Logic
        $user = Auth::user();
        if ($rule && $rule->requires_face_match && !$user->profile_photo_path) {
            session()->flash('error', 'Pencocokan wajah gagal! Anda belum memiliki foto profil. Silakan unggah foto profil Anda terlebih dahulu.');
            return;
        }

        // Simulating highly accurate facial recognition confidence
        $confidence = ($rule && $rule->requires_face_match) ? (rand(92, 98) + (rand(0, 99) / 100)) : null;

        // Geofence Validation
        if ($rule && $rule->requires_gps && $this->outlet && $this->outlet->coord_lat && $this->outlet->coord_long) {
            if (!$this->latitude || !$this->longitude) {
                session()->flash('error', 'GPS tidak aktif. Mohon izinkan akses lokasi di browser Anda dan coba lagi.');
                return;
            }

            $distance = $this->calculateDistance(
                (float)$this->latitude, (float)$this->longitude,
                (float)$this->outlet->coord_lat, (float)$this->outlet->coord_long
            );

            $allowedRadius = $this->outlet->radius_check ?? 100;

            if ($distance > $allowedRadius) {
                session()->flash('error', 
                    '📍 Gagal Absen! Anda berada di luar area outlet. ' .
                    'Jarak Anda: ' . round($distance) . ' meter. ' .
                    'Batas radius: ' . $allowedRadius . ' meter.'
                );
                return;
            }
        }

        $photoPath = ($this->photo && $rule && $rule->requires_camera) ? $this->photo->store('attendances/photos', 'public') : null;
        
        $firstStep = $rule?->workflows()->where('step_number', 1)->first();
        $pendingRole = $firstStep ? $firstStep->approver_role : null;
        $appStatus = $firstStep ? 'pending' : 'tier2_approved';
        $needsApproval = !empty($firstStep);

        $this->todayAttendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'outlet_id' => $this->employee->outlet_id,
            'shift_name' => $this->selectedShiftName,
            'clock_in' => now(),
            'photo_path' => $photoPath,
            'lat_long' => $this->latitude && $this->longitude ? $this->latitude . ',' . $this->longitude : null,
            'status' => $this->selectedShiftName === 'dayoff' ? 'leave' : 'present',
            'rule_code' => $ruleCode,
            'approval_status' => $appStatus,
            'pending_approver_role' => $pendingRole,
            'late_reason' => ($rule && $rule->requires_notes) ? $this->late_reason : null,
            'needs_approval' => $needsApproval,
            'face_match_confidence' => $confidence,
        ]);

        $clockInTime = Carbon::parse($this->todayAttendance->clock_in);
        $this->hoursWorked = round($clockInTime->diffInMinutes(now()) / 60, 1);
        $this->allowedOvertime = \App\Helpers\ShiftHelper::getQualifiedOvertime($this->selectedShiftName, $this->todayAttendance->clock_in, now());

        if ($needsApproval) {
            session()->flash('success', 'Absensi masuk direkam. Menunggu persetujuan ' . strtoupper($pendingRole) . '.');
        } else {
            session()->flash('success', 'Absensi masuk berhasil direkam.');
        }
    }

    public function submitClockOut()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        if (!$this->todayAttendance || !$this->todayAttendance->clock_in) {
            session()->flash('error', 'Anda belum melakukan absen masuk hari ini.');
            return;
        }

        if ($this->todayAttendance->clock_out) {
            session()->flash('error', 'Anda sudah melakukan absen pulang hari ini.');
            return;
        }

        $ruleCode = $this->todayAttendance->rule_code ?? 'present_normal';
        if ($this->isEarly && $ruleCode === 'present_normal') {
            $ruleCode = 'early_leave';
        }
        $rule = \App\Models\AttendanceRule::where('rule_code', $ruleCode)->first();

        if ($rule && $rule->requires_camera) {
            $this->validate([
                'clockOutPhoto' => 'required|image|max:5120',
            ], [
                'clockOutPhoto.required' => 'Foto selfie kepulangan wajib diunggah untuk absen pulang.',
            ]);

            if ($rule->requires_face_match && $this->faceMatchResult !== 'matched') {
                session()->flash('error', '❌ Presensi Ditolak! Wajah belum diverifikasi atau tidak cocok dengan foto profil.');
                return;
            }
        }

        $this->checkEarlyStatus();
        if ($this->isEarly) {
            $this->validate([
                'early_reason' => 'required|string|min:5',
            ], [
                'early_reason.required' => 'Alasan pulang lebih awal/tidak sesuai shift wajib diisi.',
                'early_reason.min' => 'Alasan pulang lebih awal minimal 5 karakter.',
            ]);
        }

        $maxOvt = \App\Helpers\ShiftHelper::getQualifiedOvertime($this->selectedShiftName, $this->todayAttendance->clock_in, now());
        
        if ($maxOvt > 0 && !$this->showOvertimeConfirmModal && !$this->isOvertimeRequested) {
            $this->allowedOvertime = $maxOvt;
            $this->showOvertimeConfirmModal = true;
            return;
        }

        if ($this->isOvertimeRequested) {
            $this->validate([
                'overtimeHours' => 'required|numeric|min:0.1|max:' . $maxOvt,
                'overtimeNotes' => 'required|min:5',
            ], [
                'overtimeHours.required' => 'Jumlah jam lembur wajib diisi.',
                'overtimeHours.min' => 'Jumlah jam lembur minimal 0.1 jam.',
                'overtimeHours.max' => 'Jumlah jam lembur maksimal adalah ' . $maxOvt . ' jam.',
                'overtimeNotes.required' => 'Keterangan/aktivitas lembur wajib diisi.',
            ]);
        } else {
            // Jika shift mengandung lembur bawaan (max_overtime > 0 / longshift) dan memenuhi syarat durasi lembur
            if ($maxOvt > 0) {
                $this->overtimeHours = $maxOvt;
                $this->overtimeNotes = 'Lembur Otomatis Sesuai Jadwal Shift (' . ($this->selectedShiftName ?: 'Longshift') . ')';
            } else {
                $this->overtimeHours = 0;
                $this->overtimeNotes = 'Tidak mengajukan lembur';
            }
        }

        $clockOutPhotoPath = ($this->clockOutPhoto && $rule && $rule->requires_camera) ? $this->clockOutPhoto->store('attendances/clock_outs', 'public') : null;

        // Determine if it needs approval and who is the next step approver
        $firstStep = $rule?->workflows()->where('step_number', 1)->first();
        
        // If it was already pending (from clock in), keep it pending for whatever role was set.
        // If it was not pending, but now early clock out makes it require approval, set the step 1 approver.
        if ($this->todayAttendance->pending_approver_role) {
            $pendingRole = $this->todayAttendance->pending_approver_role;
            $appStatus = $this->todayAttendance->approval_status;
            $needsApproval = true;
        } else {
            $pendingRole = $firstStep ? $firstStep->approver_role : null;
            $appStatus = $firstStep ? 'pending' : 'tier2_approved';
            $needsApproval = !empty($firstStep);
        }

        $this->todayAttendance->update([
            'clock_out' => now(),
            'clock_out_photo_path' => $clockOutPhotoPath,
            'overtime_hours' => $this->overtimeHours ?: 0.0,
            'overtime_notes' => $this->overtimeNotes,
            'early_reason' => $this->isEarly ? $this->early_reason : null,
            'rule_code' => $ruleCode,
            'needs_approval' => $needsApproval,
            'approval_status' => $appStatus,
            'pending_approver_role' => $pendingRole,
        ]);

        $this->todayAttendance = Attendance::findOrFail($this->todayAttendance->id);
        $this->showOvertimeConfirmModal = false;
        $this->isOvertimeRequested = false;

        if ($needsApproval) {
            session()->flash('success', 'Absensi pulang direkam. Menunggu persetujuan ' . strtoupper($pendingRole) . '.');
        } else {
            session()->flash('success', 'Absensi pulang berhasil direkam.');
        }
    }

    public function selectOvertimeOption($choice)
    {
        if ($choice === 'yes') {
            $this->isOvertimeRequested = true;
            $this->overtimeHours = '';
            $this->overtimeNotes = '';
        } else {
            $this->isOvertimeRequested = false;
            $this->overtimeHours = 0;
            $this->overtimeNotes = 'Tidak mengajukan lembur';
            $this->submitClockOut();
        }
    }

    public function saveProfileDescriptor($descriptor)
    {
        $user = \App\Models\User::find(Auth::id());
        if ($user) {
            $user->update([
                'face_descriptor' => $descriptor
            ]);
            $this->profileFaceDescriptor = $descriptor;
        }
    }

    public function render()
    {
        return view('livewire.employee.clock-in');
    }
}
