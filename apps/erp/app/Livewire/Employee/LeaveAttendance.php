<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;

class LeaveAttendance extends Component
{
    use WithFileUploads;

    public $employee;
    public $startDate;
    public $endDate;
    public $proofFiles = [];
    public $notes;
    
    public $leaveType = 'cuti_tahunan';
    
    public $leaveTypes = [
        'cuti_sakit' => 'Cuti Sakit',
        'cuti_menikah' => 'Cuti Menikah',
        'cuti_keluarga_meninggal' => 'Cuti Keluarga Meninggal',
        'cuti_tahunan' => 'Cuti Tahunan',
        'cuti_pembaruan' => 'Cuti Pembaruan',
    ];

    public function mount()
    {
        $user = Auth::user();
        $this->employee = Employee::ensureEmployeeRecordForUser($user);
        $this->startDate = Carbon::today()->toDateString();
        $this->endDate = Carbon::today()->toDateString();
    }

    public function submitLeaveRequest()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        $rule = \App\Models\AttendanceRule::where('rule_code', 'leave')->first();
        
        $validationRules = [
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
            'leaveType' => 'required|in:' . implode(',', array_keys($this->leaveTypes)),
        ];
        
        $validationMessages = [
            'startDate.required' => 'Tanggal mulai cuti wajib diisi.',
            'endDate.required' => 'Tanggal selesai cuti wajib diisi.',
            'endDate.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'leaveType.required' => 'Jenis cuti wajib dipilih.',
            'leaveType.in' => 'Jenis cuti tidak valid.',
        ];

        if ($rule && $rule->requires_attachment) {
            $validationRules['proofFiles'] = 'required|array|min:1';
            $validationRules['proofFiles.*'] = 'file|max:10240';
            $validationMessages['proofFiles.required'] = 'Bukti lampiran wajib diunggah.';
            $validationMessages['proofFiles.min'] = 'Wajib mengunggah minimal 1 bukti lampiran.';
            $validationMessages['proofFiles.*.max'] = 'Ukuran masing-masing file lampiran maksimal 10MB.';
        } else {
            $validationRules['proofFiles'] = 'nullable|array';
            $validationRules['proofFiles.*'] = 'file|max:10240';
        }

        if ($rule && $rule->requires_notes) {
            $validationRules['notes'] = 'required|min:5';
            $validationMessages['notes.required'] = 'Catatan/alasan cuti wajib diisi.';
            $validationMessages['notes.min'] = 'Catatan minimal 5 karakter.';
        } else {
            $validationRules['notes'] = 'nullable|min:5';
        }

        $this->validate($validationRules, $validationMessages);

        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);

        // Check if any date in the range already has attendance
        $existing = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('clock_in', '>=', $start->toDateString())
            ->whereDate('clock_in', '<=', $end->toDateString())
            ->first();

        if ($existing) {
            session()->flash('error', 'Anda sudah memiliki catatan absensi pada salah satu tanggal dalam rentang tersebut.');
            return;
        }

        // Store multiple files
        $storedPaths = [];
        if ($this->proofFiles) {
            foreach ($this->proofFiles as $file) {
                $storedPaths[] = $file->store('attendances/proofs', 'public');
            }
        }
        $proofPath = count($storedPaths) > 0 ? json_encode($storedPaths) : null;

        $formattedNotes = '[' . $this->leaveTypes[$this->leaveType] . '] ' . $this->notes;

        $firstStep = $rule?->workflows()->where('step_number', 1)->first();
        $pendingRole = $firstStep ? $firstStep->approver_role : null;
        $appStatus = $firstStep ? 'pending' : 'tier2_approved';

        // Loop through dates and create an attendance record for each day
        $current = $start->copy();
        while ($current->lte($end)) {
            Attendance::create([
                'employee_id' => $this->employee->id,
                'outlet_id' => $this->employee->outlet_id,
                'clock_in' => $current->copy()->setTimeFrom(now()),
                'status' => 'leave',
                'rule_code' => 'leave',
                'approval_status' => $appStatus,
                'pending_approver_role' => $pendingRole,
                'proof_img' => $proofPath,
                'notes' => $formattedNotes,
            ]);
            $current->addDay();
        }

        $this->reset(['proofFiles', 'notes']);
        session()->flash('success', 'Pengajuan izin/cuti berhasil dikirim dan sedang menunggu approval.');
    }

    public function render()
    {
        return view('livewire.employee.leave-attendance');
    }
}
