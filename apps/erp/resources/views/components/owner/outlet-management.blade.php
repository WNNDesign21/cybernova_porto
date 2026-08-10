<?php

use Livewire\Component;
use App\Models\Outlet;

new class extends Component
{
    // Search & Filter States
    public $search = '';
    public $filterStatus = '';
    public $filterCategory = '';

    // Modal States
    public $showDetailModal = false;
    public $selectedOutlet = null;

    // Employees Modal States
    public $showEmployeesModal = false;
    public $employeesOutlet = null;

    // Form States
    public $showFormModal = false;
    public $isEditMode = false;
    public $formTitle = 'Tambah Outlet Baru';
    
    // Form Fields
    public $outlet_id;
    public $code;
    public $name;
    public $category;
    public $status = 'active';
    public $pic_name;
    public $phone_number;
    public $opening_time = '08:00';
    public $closing_time = '22:00';
    public $address;
    public $target_monthly = 500000000;
    public $coord_lat;
    public $coord_long;
    public $radius_check = 50;

    public function viewOutlet($id)
    {
        $this->selectedOutlet = Outlet::findOrFail($id);
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedOutlet = null;
    }

    public function viewEmployees($outletId)
    {
        $this->employeesOutlet = Outlet::with('employees.user', 'employees.position')->findOrFail($outletId);
        $this->showEmployeesModal = true;
    }

    public function closeEmployeesModal()
    {
        $this->showEmployeesModal = false;
        $this->employeesOutlet = null;
    }

    public function openCreateForm()
    {
        $this->resetForm();
        $this->isEditMode = false;
        $this->formTitle = 'Tambah Outlet Baru';
        $this->showFormModal = true;
    }

    public function editOutlet($id)
    {
        $this->resetForm();
        $this->isEditMode = true;
        $this->formTitle = 'Edit Data Outlet';
        
        $outlet = Outlet::findOrFail($id);
        $this->outlet_id = $outlet->id;
        $this->code = $outlet->code;
        $this->name = $outlet->name;
        $this->category = $outlet->category;
        $this->status = $outlet->status;
        $this->pic_name = $outlet->pic_name;
        $this->phone_number = $outlet->phone_number;
        $this->opening_time = \Carbon\Carbon::parse($outlet->opening_time)->format('H:i');
        $this->closing_time = \Carbon\Carbon::parse($outlet->closing_time)->format('H:i');
        $this->address = $outlet->address;
        $this->target_monthly = $outlet->target_monthly;
        $this->coord_lat = $outlet->coord_lat;
        $this->coord_long = $outlet->coord_long;
        $this->radius_check = $outlet->radius_check;

        $this->showFormModal = true;
    }

    public function saveOutlet()
    {
        $rules = [
            'code' => 'required|string|max:50|unique:outlets,code,' . $this->outlet_id,
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:50',
            'status' => 'required|string',
            'pic_name' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'opening_time' => 'required',
            'closing_time' => 'required',
            'address' => 'nullable|string',
            'target_monthly' => 'required|numeric',
            'coord_lat' => 'nullable|numeric',
            'coord_long' => 'nullable|numeric',
            'radius_check' => 'required|integer',
        ];

        $this->validate($rules);

        $data = [
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category,
            'status' => $this->status,
            'pic_name' => $this->pic_name,
            'phone_number' => $this->phone_number,
            'opening_time' => $this->opening_time,
            'closing_time' => $this->closing_time,
            'address' => $this->address,
            'target_monthly' => $this->target_monthly,
            'coord_lat' => $this->coord_lat,
            'coord_long' => $this->coord_long,
            'radius_check' => $this->radius_check,
        ];

        if ($this->isEditMode) {
            Outlet::where('id', $this->outlet_id)->update($data);
        } else {
            Outlet::create($data);
        }

        $this->closeFormModal();
    }

    public function deleteOutlet($id)
    {
        $outlet = Outlet::withCount('employees')->findOrFail($id);
        
        if ($outlet->employees_count > 0) {
            session()->flash('error', 'Tidak dapat menghapus outlet ini karena masih ada karyawan yang terdaftar di dalamnya.');
            return;
        }

        $outlet->delete();
    }

    public function closeFormModal()
    {
        $this->showFormModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->reset([
            'outlet_id', 'code', 'name', 'category', 'pic_name', 'phone_number', 
            'address', 'coord_lat', 'coord_long'
        ]);
        $this->status = 'active';
        $this->opening_time = '08:00';
        $this->closing_time = '22:00';
        $this->target_monthly = 500000000;
        $this->radius_check = 50;
        $this->resetValidation();
    }

    public function with()
    {
        $query = Outlet::query();

        // Fitur Pencarian (Search)
        if (!empty($this->search)) {
            $query->where(function($q) {
                $q->where('code', 'like', '%' . $this->search . '%')
                  ->orWhere('name', 'like', '%' . $this->search . '%')
                  ->orWhere('address', 'like', '%' . $this->search . '%');
            });
        }

        // Fitur Filter Status
        if (!empty($this->filterStatus)) {
            $query->where('status', $this->filterStatus);
        }

        // Fitur Filter Kategori
        if (!empty($this->filterCategory)) {
            $query->where('category', $this->filterCategory);
        }

        // Pastikan urut berdasarkan kode (ASC)
        return [
            'outlets' => $query->orderBy('code', 'asc')->get()
        ];
    }
};
?>

<div class="space-y-6">
    
    <!-- Flash Messages -->
    @if (session()->has('error'))
        <div class="px-5 py-3.5 rounded-2xl font-bold text-xs border flex justify-between items-center bg-red-50 text-red-700 border-red-200">
            <span>{{ session('error') }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif

    <!-- Main List Card -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <!-- Header -->
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-base font-black text-slate-900 tracking-tight">Direktori Outlet & Cabang</h2>
                <p class="text-[10px] font-bold text-slate-400 uppercase mt-0.5 tracking-wider">Total: {{ count($outlets) }} Cabang Terdaftar</p>
            </div>
            
            <button wire:click="openCreateForm" class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-slate-950/10 cursor-pointer flex items-center gap-1.5 justify-center self-start sm:self-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Outlet</span>
            </button>
        </div>

        @include('components.owner.outlet.filter-bar')
        
        @include('components.owner.outlet.table')
    </div>

    @include('components.owner.outlet.form-modal')

    @include('components.owner.outlet.detail-modal')

    @include('components.owner.outlet.employees-modal')
</div>
