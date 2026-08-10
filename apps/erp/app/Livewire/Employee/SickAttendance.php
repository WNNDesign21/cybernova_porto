<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;

class SickAttendance extends Component
{
    use WithFileUploads;

    public $employee;
    public $date;
    public $proofImgs = [];
    public $notes;

    public function mount()
    {
        $user = Auth::user();
        $this->employee = Employee::ensureEmployeeRecordForUser($user);
        $this->date = Carbon::today()->toDateString();
    }

    public function submitSickRequest()
    {
        if (!$this->employee) {
            session()->flash('error', 'Data Karyawan tidak ditemukan.');
            return;
        }

        $rule = \App\Models\AttendanceRule::where('rule_code', 'sick')->first();
        
        $validationRules = [
            'date' => 'required|date',
        ];
        
        $validationMessages = [
            'date.required' => 'Tanggal sakit wajib diisi.',
        ];

        if ($rule && $rule->requires_attachment) {
            $validationRules['proofImgs'] = 'required|array|min:1';
            $validationRules['proofImgs.*'] = 'file|max:10240';
            $validationMessages['proofImgs.required'] = 'Foto surat sakit dokter / bukti wajib diunggah.';
            $validationMessages['proofImgs.min'] = 'Foto surat sakit dokter / bukti wajib diunggah.';
            $validationMessages['proofImgs.*.max'] = 'Ukuran file bukti tidak boleh lebih dari 10MB.';
        } else {
            $validationRules['proofImgs'] = 'nullable|array';
            $validationRules['proofImgs.*'] = 'file|max:10240';
        }

        if ($rule && $rule->requires_notes) {
            $validationRules['notes'] = 'required|min:5';
            $validationMessages['notes.required'] = 'Keterangan/detail alasan sakit wajib diisi.';
            $validationMessages['notes.min'] = 'Keterangan minimal 5 karakter.';
        } else {
            $validationRules['notes'] = 'nullable|min:5';
        }

        $this->validate($validationRules, $validationMessages);

        $existing = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('clock_in', $this->date)
            ->first();

        if ($existing) {
            session()->flash('error', 'Anda sudah memiliki catatan absensi pada tanggal tersebut.');
            return;
        }

        $proofPath = null;
        if (!empty($this->proofImgs)) {
            $proofPaths = [];
            foreach ($this->proofImgs as $img) {
                $proofPaths[] = $img->store('attendances/proofs', 'public');
            }
            $proofPath = json_encode($proofPaths);
        }

        $firstStep = $rule?->workflows()->where('step_number', 1)->first();
        $pendingRole = $firstStep ? $firstStep->approver_role : null;
        $appStatus = $firstStep ? 'pending' : 'tier2_approved';

        Attendance::create([
            'employee_id' => $this->employee->id,
            'outlet_id' => $this->employee->outlet_id,
            'clock_in' => Carbon::parse($this->date . ' ' . now()->format('H:i:s')),
            'status' => 'sick',
            'rule_code' => 'sick',
            'approval_status' => $appStatus,
            'pending_approver_role' => $pendingRole,
            'proof_img' => $proofPath,
            'notes' => $this->notes,
        ]);

        $this->reset(['proofImgs', 'notes']);
        session()->flash('success', 'Pengajuan izin sakit berhasil dikirim dan sedang menunggu approval.');
    }

    public function render()
    {
        return view('livewire.employee.sick-attendance');
    }
}
