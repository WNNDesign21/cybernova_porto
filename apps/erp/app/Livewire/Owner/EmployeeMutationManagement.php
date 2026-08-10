<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Employee;
use App\Models\Outlet;
use App\Models\EmployeeOutletHistory;
use Carbon\Carbon;

use Livewire\WithFileUploads;

class EmployeeMutationManagement extends Component
{
    use WithPagination, WithFileUploads;

    // Search and Filters
    public $search = '';
    public $filterOutlet = '';
    public $filterStatus = '';
    public $filterType = '';
    public $activeTab = 'all';

    // Modal States
    public $showAddModal = false;
    public $showEditModal = false;

    // Add Form Fields
    public $employee_id;
    public $current_outlet_name = '';
    public $new_outlet_id;
    public $mutation_type = 'permanent';
    public $start_date;
    public $end_date;
    public $notes = '';
    public $doc_sk;

    // Edit Form Fields
    public $editingHistoryId;
    public $editingEmployeeName = '';
    public $edit_outlet_id;
    public $edit_mutation_type;
    public $edit_start_date;
    public $edit_end_date;
    public $edit_notes;
    public $edit_doc_sk;
    public $existing_doc_sk;

    // Approval Notes (Array to prevent overlapping models)
    public $approvalNotes = [];

    protected $rules = [
        'employee_id'   => 'required|exists:employees,id',
        'new_outlet_id' => 'required|exists:outlets,id',
        'start_date'    => 'required|date',
    ];

    public function mount()
    {
        $this->start_date = now()->format('Y-m-d');
    }

    public function isHrd()
    {
        $user = auth()->user();
        if ($user->isOwner()) {
            return true;
        }
        $employee = $user->employee;
        if (!$employee || !$employee->position || !$employee->position->department) {
            return false;
        }
        return $employee->position->department->name === 'DEP HRD' 
            && !in_array(strtolower($employee->position->title), ['direktur', 'owner', 'director']);
    }

    public function isSalesManager()
    {
        $user = auth()->user();
        if ($user->isOwner()) {
            return true;
        }
        $employee = $user->employee;
        if (!$employee || !$employee->position || !$employee->position->department) {
            return false;
        }
        return $employee->position->department->name === 'DEP SALES MANAGER AREA' 
            || str_contains(strtolower($employee->position->title), 'sales manager')
            || str_contains(strtolower($employee->position->title), 'manager sales');
    }

    public function isDirector()
    {
        $user = auth()->user();
        if ($user->isOwner()) {
            return true;
        }
        $employee = $user->employee;
        if (!$employee) {
            return false;
        }
        if ($employee->position) {
            $title = strtolower($employee->position->title);
            if (str_contains($title, 'direktur') || str_contains($title, 'director') || str_contains($title, 'owner')) {
                return true;
            }
        }
        return false;
    }

    public function canUserRecordAny()
    {
        $user = auth()->user();
        if ($user->isOwner()) {
            return true;
        }
        if ($this->isHrd()) {
            return true;
        }

        $userPositionId = $user->employee?->position_id;
        $isManager = ($user->role === 'manager');

        return \App\Models\MutationApprovalFlow::where('is_active', true)
            ->where(function($q) use ($userPositionId, $isManager) {
                $q->where('recorder_role', 'all')
                  ->orWhere(function($sub) use ($userPositionId) {
                      $sub->whereNotNull('recorder_position_id')
                          ->where('recorder_position_id', $userPositionId);
                  })
                  ->orWhere(function($sub) use ($isManager) {
                      $sub->where('recorder_role', 'manager')
                          ->whereRaw('? = 1', [$isManager ? 1 : 0]);
                  });
            })
            ->exists();
    }

    public function canRecordMutation()
    {
        $user = auth()->user();
        if ($user->isOwner()) {
            return true;
        }

        if (!$this->employee_id) {
            return $this->isHrd() || $this->canUserRecordAny();
        }

        $employee = Employee::find($this->employee_id);
        if (!$employee) {
            return $this->isHrd();
        }

        $draft = new EmployeeOutletHistory([
            'employee_id' => $employee->id,
            'mutation_type' => $this->mutation_type ?: 'permanent',
        ]);
        $draft->setRelation('employee', $employee);

        $flow = \App\Services\MutationApprovalService::findFlow($draft);
        if (!$flow) {
            return $this->isHrd();
        }

        if ($flow->recorder_role === 'all') {
            return true;
        }

        $userPositionId = $user->employee?->position_id;
        if ($flow->recorder_position_id && $userPositionId == $flow->recorder_position_id) {
            return true;
        }

        if ($flow->recorder_role === 'owner') {
            return $user->isOwner();
        }

        if ($flow->recorder_role === 'manager' && ($user->role === 'manager' || $user->isOwner())) {
            return true;
        }

        if ($flow->recorder_role === 'hrd') {
            return $this->isHrd();
        }

        return false;
    }

    public function updatedEmployeeId($value)
    {
        if ($value) {
            $employee = Employee::with('outlet')->find($value);
            $this->current_outlet_name = $employee?->outlet?->name ?? 'Tidak Ada Cabang';
        } else {
            $this->current_outlet_name = '';
        }
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingFilterOutlet() { $this->resetPage(); }
    public function updatingFilterStatus() { $this->resetPage(); }
    public function updatingFilterType() { $this->resetPage(); }

    public function openAddModal()
    {
        if (!$this->canRecordMutation()) {
            session()->flash('error', 'Anda tidak memiliki wewenang untuk mengajukan mutasi ini.');
            return;
        }
        $this->resetForm();
        $this->start_date = now()->format('Y-m-d');
        $this->showAddModal = true;
    }

    public function closeAddModal()
    {
        $this->showAddModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->employee_id = null;
        $this->current_outlet_name = '';
        $this->new_outlet_id = null;
        $this->mutation_type = 'permanent';
        $this->start_date = now()->format('Y-m-d');
        $this->end_date = null;
        $this->notes = '';
        $this->doc_sk = null;
        $this->approvalNotes = [];
        $this->resetValidation();
    }

    public function saveMutation()
    {
        if (!$this->canRecordMutation()) {
            session()->flash('error', 'Anda tidak memiliki wewenang untuk mengajukan mutasi ini.');
            return;
        }

        $employee = Employee::findOrFail($this->employee_id);
        $currentOutletId = $employee->outlet_id;

        $this->validate([
            'employee_id'   => 'required|exists:employees,id',
            'new_outlet_id' => 'required|exists:outlets,id',
            'mutation_type' => 'required|in:permanent,backup',
            'start_date'    => 'required|date',
            'end_date'      => $this->mutation_type === 'backup' ? 'required|date|after_or_equal:start_date' : 'nullable|date',
            'notes'         => 'nullable|string',
            'doc_sk'        => $this->mutation_type === 'permanent' ? 'required|file|mimes:jpg,jpeg,png,pdf|max:10240' : 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        if ($this->new_outlet_id == $currentOutletId) {
            $this->addError('new_outlet_id', 'Cabang baru harus berbeda dari cabang saat ini.');
            return;
        }

        $docSkPath = null;
        if ($this->doc_sk) {
            $docSkPath = $this->doc_sk->store('mutation-sk', 'public');
        }

        // Create the history record in pending state (does NOT update employees table)
        $mutation = EmployeeOutletHistory::create([
            'employee_id'   => $this->employee_id,
            'outlet_id'     => $this->new_outlet_id,
            'mutation_type' => $this->mutation_type,
            'start_date'    => $this->start_date,
            'end_date'      => $this->mutation_type === 'backup' ? $this->end_date : null,
            'notes'         => $this->notes ?: null,
            'status'        => 'pending',
            'doc_sk'        => $docSkPath,
        ]);

        \App\Services\MutationApprovalService::initApproval($mutation);

        $this->closeAddModal();
        session()->flash('success', "Mutasi untuk karyawan {$employee->user->name} berhasil diajukan!");
    }

    public function editMutation($id)
    {
        $history = EmployeeOutletHistory::with('employee.user')->findOrFail($id);
        
        $this->employee_id = $history->employee_id;
        $this->mutation_type = $history->mutation_type;

        if (!$this->canRecordMutation()) {
            $this->resetForm();
            session()->flash('error', 'Anda tidak memiliki wewenang untuk mengedit mutasi ini.');
            return;
        }
        $this->editingHistoryId = $id;
        $this->editingEmployeeName = $history->employee->user->name ?? $history->employee->employee_code;
        $this->edit_outlet_id = $history->outlet_id;
        $this->edit_mutation_type = $history->mutation_type;
        $this->edit_start_date = $history->start_date ? $history->start_date->format('Y-m-d') : null;
        $this->edit_end_date = $history->end_date ? $history->end_date->format('Y-m-d') : null;
        $this->edit_notes = $history->notes;
        $this->edit_doc_sk = null;
        $this->existing_doc_sk = $history->doc_sk;
        $this->showEditModal = true;
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->editingHistoryId = null;
        $this->editingEmployeeName = '';
        $this->edit_outlet_id = null;
        $this->edit_mutation_type = null;
        $this->edit_start_date = null;
        $this->edit_end_date = null;
        $this->edit_notes = null;
        $this->edit_doc_sk = null;
        $this->existing_doc_sk = null;
        $this->approvalNotes = [];
        $this->resetValidation();
    }

    public function updateMutation()
    {
        if (!$this->isHrd()) {
            session()->flash('error', 'Hanya Departemen HRD yang dapat mengedit mutasi.');
            return;
        }

        $this->validate([
            'edit_outlet_id'     => 'required|exists:outlets,id',
            'edit_mutation_type' => 'required|in:permanent,backup',
            'edit_start_date'    => 'required|date',
            'edit_end_date'      => $this->edit_mutation_type === 'backup' ? 'required|date|after_or_equal:edit_start_date' : 'nullable|date',
            'edit_notes'         => 'nullable|string',
            'edit_doc_sk'        => $this->edit_mutation_type === 'permanent' && !$this->existing_doc_sk ? 'required|file|mimes:jpg,jpeg,png,pdf|max:10240' : 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $history = EmployeeOutletHistory::findOrFail($this->editingHistoryId);
        
        $docSkPath = $history->doc_sk;
        if ($this->edit_doc_sk) {
            $docSkPath = $this->edit_doc_sk->store('mutation-sk', 'public');
        }

        // Reset status to pending approval and clear previous notes
        $history->update([
            'outlet_id' => $this->edit_outlet_id,
            'mutation_type' => $this->edit_mutation_type,
            'start_date' => $this->edit_start_date,
            'end_date' => $this->edit_mutation_type === 'backup' ? $this->edit_end_date : null,
            'notes' => $this->edit_notes ?: null,
            'status' => 'pending',
            'sales_manager_approval' => null,
            'sales_manager_notes' => null,
            'director_approval' => null,
            'director_notes' => null,
            'doc_sk' => $docSkPath,
        ]);

        $history->approvalLogs()->delete();
        \App\Services\MutationApprovalService::initApproval($history);

        $this->closeEditModal();
        session()->flash('success', "Riwayat mutasi berhasil diperbarui dan diajukan kembali!");
    }

    public function deleteMutation($id)
    {
        if (!$this->isHrd()) {
            session()->flash('error', 'Hanya Departemen HRD yang dapat menghapus mutasi.');
            return;
        }

        $history = EmployeeOutletHistory::findOrFail($id);
        $history->approvalLogs()->delete();
        $history->delete();
        session()->flash('success', "Riwayat mutasi berhasil dihapus.");
    }

    public function rollbackApproved($id)
    {
        if (!$this->isDirector()) {
            session()->flash('error', 'Hanya Direktur / Owner yang dapat melakukan rollback mutasi yang sudah disetujui.');
            return;
        }

        $history = EmployeeOutletHistory::findOrFail($id);
        if ($history->status !== 'approved') {
            return;
        }

        if ($history->mutation_type === 'permanent') {
            $prevHistory = EmployeeOutletHistory::where('employee_id', $history->employee_id)
                ->where('id', '!=', $history->id)
                ->where('mutation_type', 'permanent')
                ->where('start_date', '<', $history->start_date)
                ->orderByDesc('start_date')
                ->first();

            if ($prevHistory) {
                $prevHistory->update(['end_date' => null]);
            }
        }

        $history->update([
            'status' => 'rollback_hrd',
            'current_step_order' => null
        ]);

        $history->approvalLogs()->delete();

        \Illuminate\Support\Facades\Artisan::call('app:sync-employee-outlets');

        session()->flash('success', 'Mutasi disetujui berhasil dibatalkan dan dikembalikan ke HRD.');
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function render()
    {
        $pendingSalesManagerCount = EmployeeOutletHistory::where('status', 'pending_sales_manager')->count();
        $pendingDirectorCount = EmployeeOutletHistory::where('status', 'pending_director')->count();

        $query = EmployeeOutletHistory::with(['employee.user', 'outlet'])
            ->when($this->search, function($q) {
                $q->whereHas('employee.user', function($uq) {
                    $uq->where('name', 'like', '%' . $this->search . '%');
                })->orWhereHas('employee', function($eq) {
                    $eq->where('employee_code', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterOutlet, fn($q) => $q->where('outlet_id', $this->filterOutlet))
            ->when($this->activeTab !== 'all', fn($q) => $q->where('status', $this->activeTab))
            ->when($this->activeTab === 'all' && $this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterType, fn($q) => $q->where('mutation_type', $this->filterType))
            ->orderBy('start_date', 'desc')
            ->orderBy('id', 'desc');

        return view('livewire.owner.employee-mutation-management', [
            'mutations' => $query->paginate(15),
            'employees' => Employee::with('user')->where('is_active', true)->get()->sortBy('user.name'),
            'outlets'   => Outlet::orderBy('code')->get(),
            'pendingSalesManagerCount' => $pendingSalesManagerCount,
            'pendingDirectorCount' => $pendingDirectorCount,
        ]);
    }
}
