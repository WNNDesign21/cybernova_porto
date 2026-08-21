<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Employee;
use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use Illuminate\Support\Facades\Hash;

class EmployeeManagement extends Component
{
    use WithPagination, WithFileUploads;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    // Form fields (Add & Edit)
    public $name, $email, $password;
    public $employee_code;
    public $outlet_id, $position_id, $department_id;
    public $nik, $phone_number, $gender = 'male';
    public $employment_status = 'permanent';
    public $join_date;
    public $contract_end;
    // Additional personal data
    public $place_of_birth, $date_of_birth;
    public $marital_status = 'single', $religion = '', $blood_type = '';
    public $full_address, $npwp, $bpjs_number, $bank_name, $bank_acc;
    public $has_bpjs = false;
    public $bpjs_deduction;
    public $emergency_contact_name, $emergency_contact;
    public $custom_salary;
    public $custom_position_allw;
    public $custom_transport_allw;
    public $working_days = 26; // 22 | 26 | 28
    
    // Employee Code Availability Checker
    public $employeeCodeMessage = '';
    public $employeeCodeStatus = '';
    // Document uploads
    public $doc_ktp, $doc_kk, $doc_npwp_file, $doc_contract_file;
    public $photo;
    public $existingPhoto;

    // Warning Letter (SP)
    public $showSpModal = false;
    public $spEmployee = null;
    public $spType = 'SP1'; // SP1 | SP2 | SP3
    public $spFile;
    public $spIssuedAt;
    public $spExpiresAt;
    public $spNotes = '';

    // Auto-fill display fields
    public $outlet_address = '';
    public $base_salary_display = '';

    // Search & filter
    public $search = '';
    public $filterOutlet = '';
    public $filterStatus = '';
    public $filterPosition = '';
    public $filterContractStatus = ''; // 'expired', 'soon', 'active', 'none'
    public $filterEmploymentStatus = '';
    public $filterWorkingDays = '';
    public $perPage = 25;
    public $activeTab = 'active'; // 'active', 'inactive', 'deleted', 'hidden'
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    protected $queryString = [
        'search' => ['except' => ''],
        'filterOutlet' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterPosition' => ['except' => ''],
        'filterContractStatus' => ['except' => ''],
        'filterEmploymentStatus' => ['except' => ''],
        'filterWorkingDays' => ['except' => ''],
        'activeTab' => ['except' => 'active'],
        'sortField' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    // Modal states
    public $showModal   = false;
    public $showDetail  = false;
    public $showSuccess = false;
    public $showDocsModal = false;
    public $showConfirmModal = false;
    public $editMode    = false;
    public $editEmployeeId = null;
    public $successData = [];
    public $contactOwnerAlert = false; // true jika tambah Direktur oleh non-Owner
    public $docsEmployee = null;
    public $confirmingEmployeeId = null;
    public $confirmingEmployeeName = '';
    public $confirmingEmployeeStatus = false;

    // Detail view data
    public $detailEmployee = null;

    public function mount()
    {
        $this->join_date = now()->format('Y-m-d');
    }

    // Auto-generate password from NIK's last 4 digits
    public function updatedNik($value)
    {
        if (strlen($value) >= 4) {
            $last4 = substr($value, -4);
            $this->password = 'Mitra@' . $last4;
        }
    }

    // Auto-fill outlet address when outlet is selected
    public function updatedOutletId($value)
    {
        if ($value) {
            $outlet = Outlet::find($value);
            $this->outlet_address = $outlet?->address ?? '';
        } else {
            $this->outlet_address = '';
        }
    }

    public function updatedDepartmentId($value)
    {
        $this->position_id = null;
        $this->base_salary_display = '';
    }

    // Auto-fill base salary when position is selected
    public function updatedPositionId($value)
    {
        if ($value) {
            $position = Position::find($value);
            $this->base_salary_display = $position?->base_salary
                ? 'Rp ' . number_format((float)$position->base_salary, 0, ',', '.')
                : '';
        } else {
            $this->base_salary_display = '';
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterOutlet()
    {
        $this->resetPage();
    }

    public function updatingFilterStatus()
    {
        $this->resetPage();
    }

    public function updatingFilterPosition()
    {
        $this->resetPage();
    }

    public function updatingFilterContractStatus()
    {
        $this->resetPage();
    }

    public function updatingFilterEmploymentStatus()
    {
        $this->resetPage();
    }

    public function updatingFilterWorkingDays()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    /* ============ ADD ============ */
    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    /* ============ VIEW DETAIL ============ */
    public function viewEmployee(int $id)
    {
        $this->detailEmployee = Employee::with(['user', 'outlet', 'position'])->findOrFail($id);
        $this->showDetail = true;
    }

    public function closeDetail()
    {
        $this->showDetail = false;
        $this->detailEmployee = null;
    }

    /* ============ EDIT ============ */
    public function editEmployee(int $id)
    {
        $emp = Employee::with('user')->findOrFail($id);
        $this->editEmployeeId = $id;
        $this->editMode = true;

        $this->name              = $emp->user->name;
        $this->existingPhoto     = $emp->user->profile_photo_path;
        $this->email             = $emp->user->email;
        $this->password          = null;
        $this->employee_code     = $emp->employee_code;
        $this->outlet_id         = $emp->outlet_id;
        $this->position_id       = $emp->position_id;
        $this->department_id     = $emp->position?->department_id;
        $this->nik               = $emp->nik;
        $this->phone_number      = $emp->phone_number;
        $this->gender            = $emp->gender ?? 'male';
        $this->employment_status = $emp->employment_status ?? 'permanent';
        $this->join_date         = $emp->join_date ? $emp->join_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->contract_end      = $emp->contract_end ? $emp->contract_end->format('Y-m-d') : null;
        $this->place_of_birth    = $emp->place_of_birth;
        $this->date_of_birth     = $emp->date_of_birth ? $emp->date_of_birth->format('Y-m-d') : null;
        $this->marital_status    = $emp->marital_status ?? 'single';
        $this->religion          = $emp->religion ?? '';
        $this->blood_type        = $emp->blood_type ?? '';
        $this->full_address      = $emp->full_address;
        $this->npwp              = $emp->npwp;
        $this->bpjs_number       = $emp->bpjs_number;
        $this->has_bpjs          = (bool)$emp->has_bpjs;
        $this->bpjs_deduction    = $emp->bpjs_deduction;
        $this->bank_name         = $emp->bank_name;
        $this->bank_acc          = $emp->bank_acc;
        $this->emergency_contact_name = $emp->emergency_contact_name;
        $this->emergency_contact = $emp->emergency_contact;
        $this->custom_salary     = $emp->custom_salary;
        $this->custom_position_allw = $emp->custom_position_allw;
        $this->custom_transport_allw = $emp->custom_transport_allw;
        $this->working_days      = $emp->working_days ?? 26;

        // Auto-fill outlet address and base salary display on load
        if ($emp->outlet_id) {
            $outlet = Outlet::find($emp->outlet_id);
            $this->outlet_address = $outlet?->address ?? '';
        } else {
            $this->outlet_address = '';
        }

        if ($emp->position_id) {
            $position = Position::find($emp->position_id);
            $this->base_salary_display = $position?->base_salary
                ? 'Rp ' . number_format((float)$position->base_salary, 0, ',', '.')
                : '';
        } else {
            $this->base_salary_display = '';
        }

        $this->showDetail = false;
        $this->showModal  = true;
    }

    public function resetForm()
    {
        $this->name = $this->email = $this->password = null;
        $this->employee_code = null;
        $this->outlet_id = $this->position_id = $this->department_id = null;
        $this->nik = $this->phone_number = null;
        $this->gender = 'male';
        $this->employment_status = 'permanent';
        $this->join_date = now()->format('Y-m-d');
        $this->contract_end = null;
        $this->place_of_birth = $this->date_of_birth = null;
        $this->marital_status = 'single';
        $this->religion = $this->blood_type = '';
        $this->full_address = $this->npwp = $this->bpjs_number = $this->bank_name = $this->bank_acc = null;
        $this->has_bpjs = false;
        $this->bpjs_deduction = null;
        $this->emergency_contact_name = $this->emergency_contact = $this->custom_salary = null;
        $this->working_days = 26;
        $this->employeeCodeMessage = '';
        $this->employeeCodeStatus = '';
        $this->doc_ktp = $this->doc_kk = $this->doc_npwp_file = $this->doc_contract_file = null;
        $this->photo = $this->existingPhoto = null;
        $this->outlet_address = $this->base_salary_display = '';
        $this->editEmployeeId = null;
        $this->editMode = false;
        $this->resetValidation();
    }

    /* ============ SAVE (Add/Edit) ============ */
    public function saveEmployee()
    {
        $rules = [
            'name'              => 'required|string|max:100',
            'email'             => 'required|email|unique:users,email' . ($this->editMode ? ',' . Employee::findOrFail($this->editEmployeeId)->user_id : ''),
            'employee_code'     => 'required|string|max:50|unique:employees,employee_code' . ($this->editMode ? ',' . $this->editEmployeeId : ''),
            'outlet_id'         => 'required|exists:outlets,id',
            'department_id'     => 'required|exists:departments,id',
            'position_id'       => 'required|exists:positions,id',
            'gender'            => 'required|in:male,female',
            'employment_status' => 'required|in:permanent,contract,probation',
            'join_date'         => 'required|date',
            'custom_salary'     => 'nullable|numeric|min:0',
            'working_days'      => 'required|integer|min:1',
            'nik'               => 'required|min:4',
            'phone_number'      => 'required|string|max:20',
            'place_of_birth'    => 'required|string|max:100',
            'date_of_birth'     => 'required|date',
            'marital_status'    => 'required|in:single,married,divorced',
            'religion'          => 'required|string|max:50',
            'emergency_contact_name' => 'required|string|max:100',
            'emergency_contact' => 'required|string|max:50',
            'full_address'      => 'required|string|max:500',
            'has_bpjs'          => 'required|boolean',
            'bpjs_number'       => 'required_if:has_bpjs,true|nullable|string|max:50',
            'bpjs_deduction'    => 'required_if:has_bpjs,true|nullable|numeric|min:0',
            'photo'             => 'nullable|image|max:2048',
        ];

        $messages = [
            'name.required'              => 'Nama Lengkap wajib diisi.',
            'email.required'             => 'Email wajib diisi.',
            'email.unique'               => 'Email sudah digunakan.',
            'employee_code.required'     => 'ID Karyawan wajib diisi.',
            'employee_code.unique'       => 'ID Karyawan sudah digunakan.',
            'outlet_id.required'         => 'Outlet wajib diisi.',
            'department_id.required'     => 'Departemen wajib diisi.',
            'position_id.required'       => 'Jabatan wajib diisi.',
            'gender.required'            => 'Jenis Kelamin wajib diisi.',
            'employment_status.required' => 'Status Kepegawaian wajib diisi.',
            'join_date.required'         => 'Tanggal Bergabung wajib diisi.',
            'working_days.required'      => 'Hari Kerja Per Bulan wajib diisi.',
            'nik.required'               => 'NIK wajib diisi.',
            'phone_number.required'      => 'No. HP wajib diisi.',
            'place_of_birth.required'    => 'Tempat Lahir wajib diisi.',
            'date_of_birth.required'     => 'Tanggal Lahir wajib diisi.',
            'marital_status.required'    => 'Status Pernikahan wajib diisi.',
            'religion.required'          => 'Agama wajib diisi.',
            'emergency_contact_name.required' => 'Nama Kontak Darurat wajib diisi.',
            'emergency_contact.required' => 'No. HP Kontak Darurat wajib diisi.',
            'full_address.required'      => 'Alamat Lengkap wajib diisi.',
        ];

        $this->validate($rules, $messages);

        // Auto-generate password from last 4 digits of NIK
        $generatedPassword = 'Mitra@' . substr($this->nik ?? '0000', -4);

        if ($this->editMode) {
            $emp  = Employee::findOrFail($this->editEmployeeId);
            $user = $emp->user;
            
            $photoPath = $user->profile_photo_path;
            if ($this->photo) {
                $photoPath = $this->photo->store('profile-photos', 'public');
            }
            
            $user->update([
                'name' => $this->name,
                'email' => $this->email,
                'role' => \App\Models\Department::find($this->department_id)?->name ?? $user->role,
                'profile_photo_path' => $photoPath,
            ]);
            
            $emp->update([
                'outlet_id' => $this->outlet_id, 'position_id' => $this->position_id,
                'nik' => $this->nik, 'phone_number' => $this->phone_number,
                'gender' => $this->gender, 'employment_status' => $this->employment_status,
                'join_date' => $this->join_date, 'place_of_birth' => $this->place_of_birth,
                'contract_end' => $this->contract_end ?: null,
                'date_of_birth' => $this->date_of_birth, 'marital_status' => $this->marital_status,
                'religion' => $this->religion, 'blood_type' => $this->blood_type,
                'full_address' => $this->full_address, 'npwp' => $this->npwp,
                'bpjs_number' => $this->has_bpjs ? $this->bpjs_number : null,
                'has_bpjs' => $this->has_bpjs,
                'bpjs_deduction' => $this->has_bpjs ? $this->bpjs_deduction : null,
                'bank_name' => $this->bank_name,
                'bank_acc' => $this->bank_acc, 
                'emergency_contact_name' => $this->emergency_contact_name,
                'emergency_contact' => $this->emergency_contact,
                'employee_code' => $this->employee_code,
                'custom_salary' => $this->custom_salary ?: null,
                'custom_position_allw' => $this->custom_position_allw ?: null,
                'custom_transport_allw' => $this->custom_transport_allw ?: null,
                'working_days'  => $this->working_days ?: 26,
            ]);
            $this->closeModal();
            session()->flash('success', "Data karyawan {$this->name} berhasil diperbarui!");
        } else {
            $photoPath = null;
            if ($this->photo) {
                $photoPath = $this->photo->store('profile-photos', 'public');
            }
            
            $user = User::create([
                'name'     => $this->name,
                'email'    => $this->email,
                'password' => Hash::make($generatedPassword),
                'role'     => \App\Models\Department::find($this->department_id)?->name ?? 'employee',
                'profile_photo_path' => $photoPath,
            ]);
            Employee::create([
                'user_id' => $user->id, 'outlet_id' => $this->outlet_id,
                'position_id' => $this->position_id, 'nik' => $this->nik,
                'phone_number' => $this->phone_number, 'gender' => $this->gender,
                'employment_status' => $this->employment_status, 'join_date' => $this->join_date,
                'place_of_birth' => $this->place_of_birth, 'date_of_birth' => $this->date_of_birth,
                'full_address' => $this->full_address, 'npwp' => $this->npwp,
                'bpjs_number' => $this->has_bpjs ? $this->bpjs_number : null,
                'has_bpjs' => $this->has_bpjs,
                'bpjs_deduction' => $this->has_bpjs ? $this->bpjs_deduction : null,
                'bank_name' => $this->bank_name,
                'bank_acc' => $this->bank_acc,
                'emergency_contact_name' => $this->emergency_contact_name,
                'emergency_contact' => $this->emergency_contact,
                'contract_end' => $this->contract_end ?: null,
                'is_active' => true, 'leave_balance' => 12,
                'employee_code' => $this->employee_code,
                'custom_salary' => $this->custom_salary ?: null,
                'custom_position_allw' => $this->custom_position_allw ?: null,
                'custom_transport_allw' => $this->custom_transport_allw ?: null,
                'working_days'  => $this->working_days ?: 26,
            ]);
            // Cek apakah jabatan yang dipilih ada di DEP DIREKTUR
            $isDirectorPosition = false;
            $selectedPosition = Position::with('department')->find($this->position_id);
            if ($selectedPosition && $selectedPosition->department) {
                $isDirectorPosition = strtoupper($selectedPosition->department->name) === 'DEP DIREKTUR';
            }

            // Jika Direktur dan yang tambah bukan Owner → sembunyikan password
            $isAddedByOwner = auth()->user()->isOwner();
            $this->contactOwnerAlert = $isDirectorPosition && !$isAddedByOwner;

            $this->successData = [
                'name'     => $this->name,
                'email'    => $this->email,
                'password' => $this->contactOwnerAlert ? null : $generatedPassword,
            ];
            $this->closeModal();
            $this->showSuccess = true;
        }
    }

    /* ============ TOGGLE STATUS ============ */
    public function confirmToggleStatus(int $employeeId)
    {
        $employee = Employee::with('user')->findOrFail($employeeId);
        $this->confirmingEmployeeId = $employee->id;
        $this->confirmingEmployeeName = $employee->user->name ?? 'Karyawan';
        $this->confirmingEmployeeStatus = $employee->is_active;
        $this->showConfirmModal = true;
    }

    public function toggleStatus()
    {
        if ($this->confirmingEmployeeId) {
            $employee = Employee::with('user')->findOrFail($this->confirmingEmployeeId);
            $newStatus = !$employee->is_active;
            $employee->update(['is_active' => $newStatus]);
            
            $statusStr = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
            session()->flash('success', "Status karyawan {$employee->user->name} berhasil {$statusStr}.");
        }
        $this->showConfirmModal = false;
        $this->confirmingEmployeeId = null;
        $this->confirmingEmployeeName = '';
    }

    /* ============ DOCUMENTS ============ */
    public function openDocsModal(int $id)
    {
        $this->docsEmployee = Employee::with(['user'])->findOrFail($id);
        $this->doc_ktp = null;
        $this->doc_kk = null;
        $this->doc_npwp_file = null;
        $this->doc_contract_file = null;
        $this->showDocsModal = true;
        $this->showDetail = false;
    }

    public function saveDocuments()
    {
        $this->validate([
            'doc_ktp'           => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'doc_kk'            => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'doc_npwp_file'     => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'doc_contract_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $emp = Employee::findOrFail($this->docsEmployee->id);
        $updates = [];

        if ($this->doc_ktp)           $updates['doc_ktp']      = $this->doc_ktp->store('employee-docs', 'public');
        if ($this->doc_kk)            $updates['doc_kk']       = $this->doc_kk->store('employee-docs', 'public');
        if ($this->doc_npwp_file)     $updates['doc_npwp']     = $this->doc_npwp_file->store('employee-docs', 'public');
        if ($this->doc_contract_file) $updates['doc_contract'] = $this->doc_contract_file->store('employee-docs', 'public');

        if (!empty($updates)) {
            $emp->update($updates);
            $this->docsEmployee = $emp->fresh();
        }

        session()->flash('success', 'Dokumen karyawan berhasil diperbarui.');
    }

    public function closeDocsModal()
    {
        $this->showDocsModal = false;
        $this->docsEmployee = null;
    }

    /* ============ SURAT PERINGATAN (SP) ============ */
    public function openSpModal(int $id)
    {
        $this->spEmployee = Employee::with('user')->findOrFail($id);
        $this->spType      = 'SP1';
        $this->spFile      = null;
        $this->spIssuedAt  = now()->format('Y-m-d');
        $this->spExpiresAt = now()->addMonths(6)->format('Y-m-d');
        $this->spNotes     = '';
        $this->showSpModal = true;
        $this->showDetail  = false;
    }

    public function closeSpModal()
    {
        $id = $this->spEmployee?->id;
        $this->showSpModal = false;
        $this->spEmployee  = null;
        $this->spFile      = null;
        $this->resetValidation();

        if ($id) {
            $this->openDocsModal($id);
        }
    }

    public function saveSp()
    {
        $this->validate([
            'spType'      => 'required|in:SP1,SP2,SP3',
            'spFile'      => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'spIssuedAt'  => 'required|date',
            'spExpiresAt' => 'nullable|date|after_or_equal:spIssuedAt',
            'spNotes'     => 'nullable|string|max:500',
        ]);

        $emp = Employee::findOrFail($this->spEmployee->id);
        $existing = $emp->warning_letters ?? [];

        $filePath = null;
        if ($this->spFile) {
            $filePath = $this->spFile->store('employee-sp', 'public');
        }

        $existing[] = [
            'type'       => $this->spType,
            'file_path'  => $filePath,
            'issued_at'  => $this->spIssuedAt,
            'expires_at' => $this->spExpiresAt ?: null,
            'notes'      => $this->spNotes ?: null,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ];

        $emp->update(['warning_letters' => $existing]);

        $this->closeSpModal();
        session()->flash('success', "Surat Peringatan ({$this->spType}) berhasil ditambahkan untuk {$emp->user->name}.");
    }

    public function deleteSp(int $employeeId, int $index)
    {
        $emp = Employee::findOrFail($employeeId);
        $letters = $emp->warning_letters ?? [];
        array_splice($letters, $index, 1);
        $emp->update(['warning_letters' => $letters]);
        
        if ($this->docsEmployee && $this->docsEmployee->id == $employeeId) {
            $this->docsEmployee = $emp->fresh();
        }
        
        session()->flash('success', 'Surat Peringatan berhasil dihapus.');
    }

    public function deleteEmployee(int $id)
    {
        $emp = Employee::findOrFail($id);
        $name = $emp->user->name ?? 'Karyawan';
        
        if ($emp->user) {
            $emp->user->delete();
        }
        $emp->delete();
        
        session()->flash('success', "Karyawan {$name} berhasil dihapus.");
    }

    public function exportExcel()
    {
        $filters = [
            'search'                 => $this->search,
            'filterOutlet'           => $this->filterOutlet,
            'filterStatus'           => $this->filterStatus,
            'filterPosition'         => $this->filterPosition,
            'filterContractStatus'   => $this->filterContractStatus,
            'filterEmploymentStatus' => $this->filterEmploymentStatus,
            'filterWorkingDays'      => $this->filterWorkingDays,
            'activeTab'              => $this->activeTab,
            'sortField'              => $this->sortField,
            'sortDirection'          => $this->sortDirection,
        ];

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\EmployeeExport($filters),
            'Daftar_Karyawan_' . now()->format('Y-m-d') . '.xlsx'
        );
    }


    public function restoreEmployee(int $id)
    {
        $emp = Employee::withTrashed()->findOrFail($id);
        if ($emp->user) {
            $emp->user->restore();
        }
        $emp->restore();
        $emp->update(['is_active' => false]);

        session()->flash('success', "Karyawan {$emp->user->name} berhasil dipulihkan (status di-set Nonaktif).");
    }

    public function render()
    {
        $query = Employee::with(['user', 'outlet', 'position']);

        if ($this->activeTab === 'deleted') {
            $query->onlyTrashed();
        }

        $employees = $query
            // Filter Karyawan Sembunyikan (Hidden)
            ->when($this->activeTab === 'hidden', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('employee_code', 'like', 'TKCAB%')
                        ->orWhere('nik', 'like', 'TT-%');
                });
            })
            ->when($this->activeTab !== 'hidden', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('employee_code')
                        ->orWhere('employee_code', 'not like', 'TKCAB%');
                })
                ->where(function ($sub) {
                    $sub->whereNull('nik')
                        ->orWhere('nik', 'not like', 'TT-%');
                });
            })
            // Filter Status Aktif vs Non-Aktif
            ->when($this->activeTab === 'active', fn($q) => $q->where('is_active', true))
            ->when($this->activeTab === 'inactive', fn($q) => $q->where('is_active', false))

            // Filter Pencarian & Tambahan
            ->when($this->search, function($q) {
                $term = "%{$this->search}%";
                $q->where(function($query) use ($term) {
                    $query->where('employee_code', 'like', $term)
                          ->orWhere('phone_number', 'like', $term)
                          ->orWhere('religion', 'like', $term)
                          ->orWhere('employment_status', 'like', $term)
                          ->orWhereHas('user', function($u) use ($term) {
                              $u->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term)
                                ->orWhereRaw('LOWER(name) LIKE ?', [strtolower($term)])
                                ->orWhereRaw('UPPER(name) LIKE ?', [strtoupper($term)]);
                          })
                          ->orWhereHas('position', function($p) use ($term) {
                              $p->where('title', 'like', $term);
                          })
                          ->orWhereHas('outlet', function($o) use ($term) {
                              $o->where('name', 'like', $term);
                          });
                });
            })
            ->when($this->filterOutlet, fn($q) => $q->where('outlet_id', $this->filterOutlet))
            ->when($this->filterStatus !== '' && !in_array($this->activeTab, ['active', 'inactive']), fn($q) => $q->where('is_active', (bool) $this->filterStatus))
            ->when($this->filterPosition, fn($q) => $q->where('position_id', $this->filterPosition))
            ->when($this->filterContractStatus === 'expired', fn($q) => $q->where('contract_end', '<', now()))
            ->when($this->filterContractStatus === 'soon', fn($q) => $q->whereBetween('contract_end', [now(), now()->addDays(30)]))
            ->when($this->filterContractStatus === 'active', fn($q) => $q->where('contract_end', '>', now()->addDays(30)))
            ->when($this->filterContractStatus === 'none', fn($q) => $q->whereNull('contract_end'))
            ->when($this->filterEmploymentStatus, fn($q) => $q->where('employment_status', $this->filterEmploymentStatus))
            ->when($this->filterWorkingDays !== '', fn($q) => $q->where('working_days', (int) $this->filterWorkingDays));

        // Pengurutan Dinamis Berdasarkan Kolom yang Dipilih
        $direction = strtolower($this->sortDirection) === 'asc' ? 'asc' : 'desc';

        if ($this->sortField === 'name') {
            $query->orderBy(
                User::select('name')->whereColumn('users.id', 'employees.user_id'),
                $direction
            );
        } elseif ($this->sortField === 'outlet') {
            $query->orderBy(
                Outlet::select('name')->whereColumn('outlets.id', 'employees.outlet_id'),
                $direction
            );
        } elseif ($this->sortField === 'position') {
            $query->orderBy(
                Position::select('title')->whereColumn('positions.id', 'employees.position_id'),
                $direction
            );
        } elseif (in_array($this->sortField, ['employee_code', 'employment_status', 'working_days', 'join_date', 'contract_end', 'is_active', 'created_at'])) {
            $query->orderBy($this->sortField, $direction);
        } else {
            $query->latest();
        }

        $employees = $query->paginate($this->perPage);

        // Non-Owner tidak boleh melihat departemen Pemilik (Owner)
        $isOwner = auth()->user()->isOwner();
        $deptQuery = \App\Models\Department::orderBy('name');
        if (!$isOwner) {
            $deptQuery->whereRaw('UPPER(name) NOT LIKE ?', ['%PEMILIK%']);
        }

        return view('livewire.owner.employee-management', [
            'employees'     => $employees,
            'outlets'       => Outlet::orderBy('code')->get(),
            'positions'     => Position::orderBy('title')->get(),
            'departments'   => $deptQuery->get(),
            'formPositions' => $this->department_id ? Position::where('department_id', $this->department_id)->orderBy('title')->get() : collect(),
        ]);
    }

    public function updatedEmployeeCode()
    {
        $this->employeeCodeMessage = '';
        $this->employeeCodeStatus = '';
    }

    public function checkEmployeeCode()
    {
        if (empty($this->employee_code)) {
            $this->employeeCodeMessage = 'Masukkan ID Karyawan terlebih dahulu.';
            $this->employeeCodeStatus = 'error';
            return;
        }

        $query = Employee::where('employee_code', $this->employee_code);
        if ($this->editMode && $this->editEmployeeId) {
            $query->where('id', '!=', $this->editEmployeeId);
        }

        $exists = $query->exists();

        if ($exists) {
            $existingEmployee = $query->with('user')->first();
            $employeeName = $existingEmployee && $existingEmployee->user ? $existingEmployee->user->name : 'Tidak Diketahui';
            $this->employeeCodeMessage = "ID Karyawan sudah digunakan oleh {$employeeName}.";
            $this->employeeCodeStatus = 'taken';
            
            $this->dispatch('show-alert', message: "ID Karyawan sudah digunakan, dengan nama karyawan {$employeeName}. Silakan masukkan ID karyawan yang lain.");
        } else {
            $this->employeeCodeMessage = 'ID Karyawan tersedia.';
            $this->employeeCodeStatus = 'available';
        }
    }
}
