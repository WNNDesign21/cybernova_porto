<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Department;

class DepartmentManagement extends Component
{
    use WithPagination;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    public function mount()
    {
        // Cegah akses jika user tidak memiliki izin membuka halaman (action 'view')
        if (!auth()->user()->hasPageAction('mgmt_departments', 'view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman Manajemen Departemen.');
        }
    }

    public $search = '';
    public $isModalOpen = false;
    public $isDetailModalOpen = false;
    public $departmentId;
    public $selectedDepartment = null;

    // Form fields
    public $name;

    // Setting states
    public $isSettingModalOpen = false;
    public $allowedRoles = [];     // map role (departemen) => level (none, view, edit, full)
    public $allowedPositions = []; // map position_id => level (none, view, edit, full)
    public $allRoles = [];
    public $allPositions = [];

    protected $rules = [
        'name' => 'required|min:3|unique:departments,name',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetFields();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
    }

    public function resetFields()
    {
        $this->departmentId = null;
        $this->name = '';
    }

    public function save()
    {
        if ($this->departmentId) {
            $this->validate([
                'name' => 'required|min:3|unique:departments,name,' . $this->departmentId,
            ]);
            
            $dept = Department::find($this->departmentId);
            $dept->update([
                'name' => $this->name,
            ]);
            session()->flash('success', 'Departemen "' . $this->name . '" berhasil diperbarui.');
        } else {
            $this->validate();
            
            Department::create([
                'name' => $this->name,
            ]);
            session()->flash('success', 'Departemen "' . $this->name . '" berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function edit($id)
    {
        $dept = Department::findOrFail($id);
        $this->departmentId = $id;
        $this->name = $dept->name;
        $this->isModalOpen = true;
    }

    public function delete($id)
    {
        $dept = Department::findOrFail($id);
        
        if ($dept->positions()->count() > 0) {
            session()->flash('error', 'Tidak dapat menghapus departemen ini karena masih memiliki jabatan terkait.');
            return;
        }

        $dept->delete();
        session()->flash('success', 'Departemen berhasil dihapus.');
    }

    public function showDetail($id)
    {
        $this->selectedDepartment = Department::with('positions.employees.user', 'positions.employees.outlet')->findOrFail($id);
        $this->isDetailModalOpen = true;
    }

    public function openSettingModal()
    {
        $this->allowedRoles = [];
        $this->allowedPositions = [];
        
        // 1. Tarik list role dinamis langsung dari data User (selain owner)
        $this->allRoles = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', '')
            ->where('role', '!=', 'owner')
            ->distinct()
            ->pluck('role')
            ->toArray();

        // 2. Tarik seluruh list Jabatan (Positions) dinamis dari database
        $this->allPositions = \App\Models\Position::with('department')->orderBy('title')->get()->toArray();

        // 3. Tarik data dari database permissions utama
        $permission = \App\Models\Permission::where('menu_key', 'mgmt_departments')->first();
        $dbRoles = $permission ? ($permission->allowed_roles ?: []) : [];
        $dbPositions = $permission ? ($permission->allowed_positions ?: []) : [];

        // 4. Bind value level (none, view, edit, full) ke property view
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
        $permission = \App\Models\Permission::where('menu_key', 'mgmt_departments')->first();
        if ($permission) {
            // Filter nilai 'none' agar tidak mengotori database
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
        session()->flash('success', 'Konfigurasi hak akses departemen & jabatan berhasil diperbarui.');
    }

    public function closeDetailModal()
    {
        $this->isDetailModalOpen = false;
        $this->selectedDepartment = null;
    }

    public function render()
    {
        return view('livewire.owner.department-management', [
            'departments' => Department::where('name', 'like', '%' . $this->search . '%')
                ->latest()
                ->paginate(10)
        ]);
    }
}
