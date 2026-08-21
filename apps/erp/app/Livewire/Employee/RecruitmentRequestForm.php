<?php

namespace App\Livewire\Employee;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\RecruitmentRequest;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class RecruitmentRequestForm extends Component
{
    use WithPagination, WithFileUploads;

    public bool $showModal       = false;
    public bool $showDetailModal = false;
    public ?RecruitmentRequest $selectedRequest = null;

    /* ============================
     * Form Fields — identik dengan EmployeeManagement
     * ============================ */
    // Akun Login
    public $candidate_name;
    public $candidate_email;
    public $candidate_password;

    // Identitas Karyawan
    public $employee_code;
    public $outlet_id;
    public $department_id;
    public $position_id;
    public $nik;
    public $phone_number;
    public $gender            = 'male';
    public $employment_status = 'contract';
    public $join_date;
    public $contract_end;

    // Data Pribadi
    public $place_of_birth;
    public $date_of_birth;
    public $marital_status = 'single';
    public $religion       = '';
    public $blood_type     = '';
    public $full_address;

    // Keuangan & BPJS
    public $npwp;
    public $bpjs_number;
    public $bank_name;
    public $bank_acc;
    public $has_bpjs        = false;
    public $bpjs_deduction;
    public $custom_salary;
    public $custom_position_allw;
    public $custom_transport_allw;
    public $working_days = 26;

    // Kontak Darurat
    public $emergency_contact_name;
    public $emergency_contact;

    // Upload Dokumen & Foto
    public $photo;
    public $doc_ktp;
    public $doc_kk;
    public $doc_npwp_file;
    public $doc_contract_file;

    // Auto-fill display fields (sama persis dengan EmployeeManagement)
    public string $outlet_address     = '';
    public string $base_salary_display = '';

    // Employee Code checker
    public string $employeeCodeMessage = '';
    public string $employeeCodeStatus  = '';

    // Search
    public string $search = '';

    /* ============================
     * Updated Hooks — identik dengan EmployeeManagement
     * ============================ */
    public function updatedOutletId($value): void
    {
        if ($value) {
            $outlet = Outlet::find($value);
            $this->outlet_address = $outlet?->address ?? '';
        } else {
            $this->outlet_address = '';
        }
    }

    public function updatedDepartmentId($value): void
    {
        $this->position_id        = null;
        $this->base_salary_display = '';
    }

    public function updatedPositionId($value): void
    {
        if ($value) {
            $position = Position::find($value);
            $this->base_salary_display = $position?->base_salary
                ? 'Rp ' . number_format((float) $position->base_salary, 0, ',', '.')
                : '';
        } else {
            $this->base_salary_display = '';
        }
    }

    public function checkEmployeeCode(): void
    {
        if (empty($this->employee_code)) {
            $this->employeeCodeMessage = 'Masukkan ID Karyawan terlebih dahulu.';
            $this->employeeCodeStatus  = 'error';
            return;
        }

        $exists = Employee::where('employee_code', $this->employee_code)->exists()
               || RecruitmentRequest::where('employee_code', $this->employee_code)->where('status', '!=', 'rejected')->exists();

        if ($exists) {
            $this->employeeCodeMessage = 'ID Karyawan sudah digunakan atau sedang dalam proses permohonan.';
            $this->employeeCodeStatus  = 'taken';
        } else {
            $this->employeeCodeMessage = 'ID Karyawan tersedia.';
            $this->employeeCodeStatus  = 'available';
        }
    }

    public function updatedEmployeeCode(): void
    {
        $this->employeeCodeMessage = '';
        $this->employeeCodeStatus  = '';
    }

    /* ============================
     * Validation Rules
     * ============================ */
    protected function rules(): array
    {
        return [
            'candidate_name'         => 'required|string|max:100',
            'candidate_email'        => 'required|email|unique:users,email',
            'employee_code'          => 'required|string|max:50|unique:employees,employee_code|unique:recruitment_requests,employee_code',
            'outlet_id'              => 'required|exists:outlets,id',
            'department_id'          => 'required|exists:departments,id',
            'position_id'            => 'required|exists:positions,id',
            'nik'                    => 'required|string|min:4',
            'phone_number'           => 'required|string|max:20',
            'gender'                 => 'required|in:male,female',
            'employment_status'      => 'required|in:permanent,contract,probation',
            'join_date'              => 'required|date',
            'working_days'           => 'required|integer|min:1',
            'place_of_birth'         => 'required|string|max:100',
            'date_of_birth'          => 'required|date',
            'marital_status'         => 'required|in:single,married,divorced,widowed',
            'religion'               => 'required|string|max:50',
            'emergency_contact_name' => 'required|string|max:100',
            'emergency_contact'      => 'required|string|max:50',
            'full_address'           => 'required|string|max:500',
            'has_bpjs'               => 'required|boolean',
            'bpjs_number'            => 'required_if:has_bpjs,true|nullable|string|max:50',
            'bpjs_deduction'         => 'required_if:has_bpjs,true|nullable|numeric|min:0',
            'photo'                  => 'nullable|image|max:2048',
            'doc_ktp'                => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'doc_kk'                 => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'doc_npwp_file'          => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'doc_contract_file'      => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ];
    }

    public function mount(): void
    {
        $this->join_date = now()->format('Y-m-d');
    }

    /* ============================
     * Modal Handlers
     * ============================ */
    public function openModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->candidate_name         = null;
        $this->candidate_email        = null;
        $this->candidate_password     = null;
        $this->employee_code          = null;
        $this->outlet_id              = null;
        $this->department_id          = null;
        $this->position_id            = null;
        $this->nik                    = null;
        $this->phone_number           = null;
        $this->gender                 = 'male';
        $this->employment_status      = 'contract';
        $this->join_date              = now()->format('Y-m-d');
        $this->contract_end           = null;
        $this->place_of_birth         = null;
        $this->date_of_birth          = null;
        $this->marital_status         = 'single';
        $this->religion               = '';
        $this->blood_type             = '';
        $this->full_address           = null;
        $this->npwp                   = null;
        $this->bpjs_number            = null;
        $this->bank_name              = null;
        $this->bank_acc               = null;
        $this->has_bpjs               = false;
        $this->bpjs_deduction         = null;
        $this->custom_salary          = null;
        $this->custom_position_allw   = null;
        $this->custom_transport_allw  = null;
        $this->working_days           = 26;
        $this->emergency_contact_name = null;
        $this->emergency_contact      = null;
        $this->photo                  = null;
        $this->doc_ktp                = null;
        $this->doc_kk                 = null;
        $this->doc_npwp_file          = null;
        $this->doc_contract_file      = null;
        $this->outlet_address         = '';
        $this->base_salary_display    = '';
        $this->employeeCodeMessage    = '';
        $this->employeeCodeStatus     = '';
        $this->resetValidation();
    }

    /* ============================
     * Submit
     * ============================ */
    public function submitRequest(): void
    {
        $this->validate();

        $user     = Auth::user();
        $employee = $user?->employee;
        if (!$employee) {
            session()->flash('error', 'Data karyawan pengaju tidak ditemukan.');
            return;
        }

        $photoPath    = $this->photo            ? $this->photo->store('employee_photos', 'public')        : null;
        $ktpPath      = $this->doc_ktp          ? $this->doc_ktp->store('recruitment_docs', 'public')     : null;
        $kkPath       = $this->doc_kk           ? $this->doc_kk->store('recruitment_docs', 'public')      : null;
        $npwpPath     = $this->doc_npwp_file    ? $this->doc_npwp_file->store('recruitment_docs', 'public') : null;
        $contractPath = $this->doc_contract_file ? $this->doc_contract_file->store('recruitment_docs', 'public') : null;

        $ticketNo = 'REC-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

        $rr = RecruitmentRequest::create([
            'ticket_number'          => $ticketNo,
            'employee_id'            => $employee->id,
            'candidate_name'         => $this->candidate_name,
            'candidate_email'        => $this->candidate_email,
            'candidate_password'     => $this->candidate_password ?: '12345678',
            'employee_code'          => $this->employee_code,
            'outlet_id'              => $this->outlet_id,
            'department_id'          => $this->department_id,
            'position_id'            => $this->position_id,
            'nik'                    => $this->nik,
            'phone_number'           => $this->phone_number,
            'gender'                 => $this->gender,
            'employment_status'      => $this->employment_status,
            'join_date'              => $this->join_date,
            'contract_end'           => $this->contract_end ?: null,
            'place_of_birth'         => $this->place_of_birth,
            'date_of_birth'          => $this->date_of_birth,
            'marital_status'         => $this->marital_status,
            'religion'               => $this->religion,
            'blood_type'             => $this->blood_type ?: null,
            'full_address'           => $this->full_address,
            'npwp'                   => $this->npwp ?: null,
            'bpjs_number'            => $this->bpjs_number ?: null,
            'bank_name'              => $this->bank_name ?: null,
            'bank_acc'               => $this->bank_acc ?: null,
            'has_bpjs'               => (bool) $this->has_bpjs,
            'bpjs_deduction'         => $this->bpjs_deduction ?: null,
            'custom_salary'          => $this->custom_salary ?: null,
            'working_days'           => $this->working_days ?: 26,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact'      => $this->emergency_contact,
            'photo_path'             => $photoPath,
            'doc_ktp'                => $ktpPath,
            'doc_kk'                 => $kkPath,
            'doc_npwp_file'          => $npwpPath,
            'doc_contract_file'      => $contractPath,
            'notes'                  => null,
            'status'                 => 'pending',
            'current_step_order'     => 1,
            'created_user_id'        => null,
            'created_employee_id'    => null,
        ]);

        UniversalApprovalService::initApproval($rr, 'recruitment');

        session()->flash('success', "Permohonan Karyawan Baru {$ticketNo} ({$this->candidate_name}) berhasil dikirim ke alur approval!");
        $this->closeModal();
    }

    public function openDetailModal(int $id): void
    {
        $this->selectedRequest = RecruitmentRequest::with([
            'employee.user',
            'outlet',
            'department',
            'position',
            'createdUser',
            'createdEmployee',
            'approvalLogs.position',
            'approvalLogs.approverUser',
            'approvalLogs.actionUser',
        ])->findOrFail($id);
        $this->showDetailModal = true;
    }

    /* ============================
     * Render
     * ============================ */
    public function render()
    {
        $employee    = Auth::user()?->employee;
        $outlets     = Outlet::orderBy('code')->get();
        $departments = Department::orderBy('name')->get();

        $requests = RecruitmentRequest::with(['outlet', 'department', 'position', 'approvalLogs'])
            ->where('employee_id', $employee?->id)
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('candidate_name', 'like', '%' . $this->search . '%')
                        ->orWhere('ticket_number', 'like', '%' . $this->search . '%')
                        ->orWhere('employee_code', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $formPositions = $this->department_id
            ? Position::where('department_id', $this->department_id)->orderBy('title')->get()
            : collect();

        return view('livewire.employee.recruitment-request-form', compact('requests', 'outlets', 'departments', 'formPositions'));
    }
}
