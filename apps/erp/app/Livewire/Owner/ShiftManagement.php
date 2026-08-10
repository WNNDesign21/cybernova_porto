<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Shift;
use Illuminate\Support\Facades\Cache;

class ShiftManagement extends Component
{
    use WithPagination;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }
    public $search = '';
    public $isModalOpen = false;
    public $shiftId;

    // Form fields
    public $shift_name;
    public $description;
    public $schedule_in;
    public $schedule_out;
    public $max_overtime = 0;
    public $default_overtime_rate = '';
    public $default_rest_minutes = 0;
    public $is_office = false;
    public $is_global_store = true;
    public $allowed_outlets = '';
    public $allowed_positions = []; // Array of allowed position IDs
    public $shift_type = 'global_store'; // 'office', 'global_store', or ''

    // Custom overtime rates configuration
    public $custom_overtime_rates = [
        'positions' => [],
        'departments' => [],
        'employees' => [],
        'outlets' => [],
    ];
    public $search_employee_query = '';
    public $employee_search_results = [];
    public $selected_position_id = '';
    public $selected_position_rate = '';
    public $selected_department_id = '';
    public $selected_department_rate = '';
    public $selected_employee_id = '';
    public $selected_employee_rate = '';
    public $selected_outlet_id = '';
    public $selected_outlet_rate = '';

    protected function rules()
    {
        return [
            'shift_name' => 'required|min:3|unique:shifts,shift_name,' . $this->shiftId,
            'description' => 'nullable|min:3',
            'schedule_in' => 'required|regex:/^[0-2][0-9]:[0-5][0-9]$/',
            'schedule_out' => 'required|regex:/^[0-2][0-9]:[0-5][0-9]$/',
            'max_overtime' => 'required|integer|min:0|max:24',
            'default_overtime_rate' => 'nullable|numeric|min:0',
            'default_rest_minutes' => 'required|integer|min:0',
            'is_office' => 'required|boolean',
            'is_global_store' => 'required|boolean',
            'allowed_outlets' => 'nullable|string',
            'allowed_positions' => 'nullable|array',
            'shift_type' => 'nullable|string',
            'custom_overtime_rates' => 'nullable|array',
        ];
    }
    protected $messages = [
        'shift_name.required' => 'Nama Shift wajib diisi.',
        'shift_name.unique' => 'Nama Shift sudah digunakan.',
        'schedule_in.required' => 'Jam Masuk wajib diisi.',
        'schedule_in.regex' => 'Format Jam Masuk harus HH:MM (contoh: 07:00).',
        'schedule_out.required' => 'Jam Pulang wajib diisi.',
        'schedule_out.regex' => 'Format Jam Pulang harus HH:MM (contoh: 16:00).',
        'max_overtime.required' => 'Batas Maksimal Lembur wajib diisi.',
        'max_overtime.integer' => 'Batas Maksimal Lembur harus berupa angka.',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedAllowedOutlets($value)
    {
        if (!empty(trim($value ?? ''))) {
            $this->shift_type = '';
        } else {
            $this->shift_type = 'global_store';
        }
    }

    public function updatedSearchEmployeeQuery()
    {
        $q = trim($this->search_employee_query);
        if (strlen($q) < 2) {
            $this->employee_search_results = [];
            return;
        }

        $this->employee_search_results = \App\Models\Employee::whereHas('user', function($query) use ($q) {
            $query->where('name', 'like', "%{$q}%");
        })->limit(5)->get();
    }

    public function addPositionRate()
    {
        if (empty($this->selected_position_id) || empty($this->selected_position_rate)) return;
        $this->custom_overtime_rates['positions'][$this->selected_position_id] = (float)$this->selected_position_rate;
        $this->reset(['selected_position_id', 'selected_position_rate']);
    }

    public function addDepartmentRate()
    {
        if (empty($this->selected_department_id) || empty($this->selected_department_rate)) return;
        $this->custom_overtime_rates['departments'][$this->selected_department_id] = (float)$this->selected_department_rate;
        $this->reset(['selected_department_id', 'selected_department_rate']);
    }

    public function selectEmployeeForRate($id, $name)
    {
        $this->selected_employee_id = $id;
        $this->search_employee_query = $name;
        $this->employee_search_results = [];
    }

    public function addEmployeeRate()
    {
        if (empty($this->selected_employee_id) || empty($this->selected_employee_rate)) return;
        $this->custom_overtime_rates['employees'][$this->selected_employee_id] = (float)$this->selected_employee_rate;
        $this->reset(['selected_employee_id', 'selected_employee_rate', 'search_employee_query']);
    }

    public function addOutletRate()
    {
        if (empty($this->selected_outlet_id) || empty($this->selected_outlet_rate)) return;
        $this->custom_overtime_rates['outlets'][$this->selected_outlet_id] = (float)$this->selected_outlet_rate;
        $this->reset(['selected_outlet_id', 'selected_outlet_rate']);
    }

    public function removeCustomRate($type, $key)
    {
        unset($this->custom_overtime_rates[$type][$key]);
    }

    public function openModal()
    {
        $this->resetFields();
        $this->resetValidation();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
    }

    public function resetFields()
    {
        $this->shiftId = null;
        $this->shift_name = '';
        $this->description = '';
        $this->schedule_in = '';
        $this->schedule_out = '';
        $this->max_overtime = 0;
        $this->default_overtime_rate = '';
        $this->default_rest_minutes = 0;
        $this->is_office = false;
        $this->is_global_store = true;
        $this->allowed_outlets = '';
        $this->allowed_positions = [];
        $this->shift_type = 'global_store';
        $this->custom_overtime_rates = [
            'positions' => [],
            'departments' => [],
            'employees' => [],
            'outlets' => [],
        ];
        $this->reset(['search_employee_query', 'employee_search_results', 'selected_position_id', 'selected_position_rate', 'selected_department_id', 'selected_department_rate', 'selected_employee_id', 'selected_employee_rate', 'selected_outlet_id', 'selected_outlet_rate']);
    }

    public function save()
    {
        $allowedOutletsTrimmed = !empty($this->allowed_outlets) ? trim($this->allowed_outlets) : null;

        if (!empty($allowedOutletsTrimmed)) {
            $this->is_office = false;
            $this->is_global_store = false;
        } else {
            $this->is_office = ($this->shift_type === 'office' || $this->shift_type === 'global_all');
            $this->is_global_store = ($this->shift_type === 'global_store' || $this->shift_type === 'global_all');
        }

        $this->validate();

        $data = [
            'shift_name' => trim($this->shift_name),
            'description' => trim($this->description),
            'schedule_in' => trim($this->schedule_in),
            'schedule_out' => trim($this->schedule_out),
            'max_overtime' => (int)$this->max_overtime,
            'default_overtime_rate' => !empty($this->default_overtime_rate) ? (float)$this->default_overtime_rate : null,
            'default_rest_minutes' => (int)$this->default_rest_minutes,
            'is_office' => (bool)$this->is_office,
            'is_global_store' => (bool)$this->is_global_store,
            'allowed_outlets' => $allowedOutletsTrimmed,
            'allowed_positions' => !empty($this->allowed_positions) ? implode(',', array_filter($this->allowed_positions)) : null,
            'custom_overtime_rates' => $this->custom_overtime_rates,
        ];

        if ($this->shiftId) {
            $shift = Shift::findOrFail($this->shiftId);
            $shift->update($data);
            session()->flash('success', 'Shift "' . $this->shift_name . '" berhasil diperbarui.');
        } else {
            Shift::create($data);
            session()->flash('success', 'Shift "' . $this->shift_name . '" berhasil ditambahkan.');
        }

        // Clear shifts cache
        Cache::forget('all_shifts');

        $this->closeModal();
    }

    public function edit($id)
    {
        $this->resetValidation();
        $shift = Shift::findOrFail($id);
        $this->shiftId = $id;
        $this->shift_name = $shift->shift_name;
        $this->description = $shift->description;
        $this->schedule_in = $shift->schedule_in;
        $this->schedule_out = $shift->schedule_out;
        $this->max_overtime = $shift->max_overtime;
        $this->default_overtime_rate = $shift->default_overtime_rate ? (float)$shift->default_overtime_rate : '';
        $this->default_rest_minutes = $shift->default_rest_minutes ?? 0;
        $this->is_office = (bool)$shift->is_office;
        $this->is_global_store = (bool)$shift->is_global_store;
        $this->allowed_outlets = $shift->allowed_outlets ?? '';
        $this->allowed_positions = $shift->allowed_positions ? explode(',', $shift->allowed_positions) : [];
        
        $rates = $shift->custom_overtime_rates;
        $this->custom_overtime_rates = [
            'positions' => isset($rates['positions']) ? $rates['positions'] : [],
            'departments' => isset($rates['departments']) ? $rates['departments'] : [],
            'employees' => isset($rates['employees']) ? $rates['employees'] : [],
            'outlets' => isset($rates['outlets']) ? $rates['outlets'] : [],
        ];
        
        if ($this->is_office && $this->is_global_store) {
            $this->shift_type = 'global_all';
        } elseif ($this->is_office) {
            $this->shift_type = 'office';
        } elseif ($this->is_global_store) {
            $this->shift_type = 'global_store';
        } else {
            $this->shift_type = '';
        }
        
        $this->isModalOpen = true;
    }

    public function delete($id)
    {
        $shift = Shift::findOrFail($id);
        $shift->delete();

        // Clear shifts cache
        Cache::forget('all_shifts');

        session()->flash('success', 'Shift berhasil dihapus.');
    }

    public function toggleActive($id)
    {
        $shift = Shift::findOrFail($id);
        $shift->update([
            'is_active' => !$shift->is_active
        ]);

        // Clear shifts cache
        Cache::forget('all_shifts');

        session()->flash('success', 'Status keaktifan shift "' . $shift->shift_name . '" berhasil diperbarui.');
    }

    public function render()
    {
        $query = Shift::query();

        if (!empty($this->search)) {
            $val = trim($this->search);
            $query->where('shift_name', 'like', '%' . $val . '%')
                  ->orWhere('description', 'like', '%' . $val . '%');
        }

        $shifts = $query->orderBy('shift_name')->paginate(10);
        
        $positions = \App\Models\Position::orderBy('title')->get();
        $departments = \App\Models\Department::orderBy('name')->get();
        $outlets = \App\Models\Outlet::orderBy('name')->get();

        return view('livewire.owner.shift-management', [
            'shifts' => $shifts,
            'positions' => $positions,
            'departments' => $departments,
            'outlets' => $outlets,
        ]);
    }
}
