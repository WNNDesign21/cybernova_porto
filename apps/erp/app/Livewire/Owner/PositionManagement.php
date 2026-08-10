<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Position;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;

class PositionManagement extends Component
{
    use WithPagination;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    public $search = '';
    public $isModalOpen = false;
    public $isDetailModalOpen = false;
    public $isEmployeesModalOpen = false;
    public $positionId;
    public $employeesPosition = null;

    // Form fields
    public $title;
    public $base_salary;
    public $meal_allw;
    public $transport_allw;
    public $position_allw;
    public $department_id;
    public $kpi_config = [];

    // Temporary storage for KPI entry
    public $tempKpiLabel = '';
    public $tempKpiWeight = 20;

    protected $rules = [
        'title' => 'required|min:3',
        'base_salary' => 'required|numeric',
        'meal_allw' => 'nullable|numeric',
        'transport_allw' => 'nullable|numeric',
        'position_allw' => 'nullable|numeric',
        'department_id' => 'nullable|exists:departments,id',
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
        $this->positionId = null;
        $this->title = '';
        $this->base_salary = '';
        $this->meal_allw = '';
        $this->transport_allw = '';
        $this->position_allw = '';
        $this->department_id = '';
        $this->kpi_config = [
            ['label' => 'Kedisiplinan', 'weight' => 20],
            ['label' => 'Kualitas Kerja', 'weight' => 30],
            ['label' => 'Target Penjualan', 'weight' => 50],
        ];
    }

    public function addKpi()
    {
        if ($this->tempKpiLabel) {
            $this->kpi_config[] = [
                'label' => $this->tempKpiLabel,
                'weight' => $this->tempKpiWeight
            ];
            $this->tempKpiLabel = '';
            $this->tempKpiWeight = 20;
        }
    }

    public function removeKpi($index)
    {
        unset($this->kpi_config[$index]);
        $this->kpi_config = array_values($this->kpi_config);
    }

    public function save()
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'base_salary' => $this->base_salary,
            'meal_allw' => $this->meal_allw ?: 0,
            'transport_allw' => $this->transport_allw ?: 0,
            'position_allw' => $this->position_allw ?: 0,
            'kpi_config_json' => $this->kpi_config,
            'department_id' => $this->department_id ?: null,
        ];

        if ($this->positionId) {
            // Gunakan DB::table langsung untuk menghindari Eloquent decrypt data lama
            DB::table('positions')->where('id', $this->positionId)->update([
                'title'          => $data['title'],
                'base_salary'    => $data['base_salary'] !== null ? Crypt::encryptString($data['base_salary']) : null,
                'meal_allw'      => Crypt::encryptString($data['meal_allw']),
                'transport_allw' => Crypt::encryptString($data['transport_allw']),
                'position_allw'  => Crypt::encryptString($data['position_allw']),
                'kpi_config_json'=> json_encode($data['kpi_config_json']),
                'department_id'  => $data['department_id'],
                'updated_at'     => now(),
            ]);
            session()->flash('success', 'Jabatan "' . $this->title . '" berhasil diperbarui.');
        } else {
            Position::create($data);
            session()->flash('success', 'Jabatan "' . $this->title . '" berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function edit($id)
    {
        // Baca raw dari DB untuk bypass Eloquent casting (data lama mungkin serialize PHP atau plaintext)
        $raw = DB::table('positions')->where('id', $id)->first();
        if (!$raw) return;

        $position = Position::findOrFail($id);
        $this->positionId = $id;
        $this->title = $position->title;
        $this->department_id = $position->department_id;

        // Helper: parse nilai mentah field salary (handle: Laravel encrypted, PHP serialize, plaintext/angka)
        $parseSalaryField = function($raw_val) {
            if ($raw_val === null) return null;
            // Coba Laravel decrypt
            try { $decrypted = Crypt::decrypt($raw_val); return is_numeric($decrypted) ? (int)$decrypted : null; } catch (\Throwable $e) {}
            // Coba PHP unserialize (format lama "i:0;" dsb)
            $unserialized = @unserialize($raw_val);
            if ($unserialized !== false) return is_numeric($unserialized) ? (int)$unserialized : null;
            // Plaintext angka langsung
            if (is_numeric($raw_val)) return (int)$raw_val;
            return null;
        };

        $this->base_salary    = $parseSalaryField($raw->base_salary);
        $this->meal_allw      = $parseSalaryField($raw->meal_allw) ?? 0;
        $this->transport_allw = $parseSalaryField($raw->transport_allw) ?? 0;
        $this->position_allw  = $parseSalaryField($raw->position_allw) ?? 0;

        // Normalize KPI Config
        $rawKpi = $position->kpi_config_json ?: [];
        $normalized = [];
        foreach ($rawKpi as $key => $val) {
            if (is_array($val) && isset($val['label'])) {
                $normalized[] = $val;
            } else {
                $normalized[] = ['label' => ucfirst($key), 'weight' => $val];
            }
        }
        $this->kpi_config = $normalized;
        
        $this->isModalOpen = true;
    }

    public function delete($id)
    {
        $position = Position::findOrFail($id);
        
        if ($position->employees()->count() > 0) {
            session()->flash('error', 'Tidak dapat menghapus jabatan ini karena masih digunakan oleh karyawan.');
            return;
        }

        $position->delete();
        session()->flash('success', 'Jabatan berhasil dihapus.');
    }

    public function showDetail($id)
    {
        $position = Position::with('department')->findOrFail($id);
        $this->positionId = $id;
        $this->title = $position->title;
        $this->base_salary = $position->base_salary;
        $this->meal_allw = $position->meal_allw;
        $this->transport_allw = $position->transport_allw;
        $this->department_id = $position->department_id;
        $this->kpi_config = $position->kpi_config_json ?: [];
        
        $this->isDetailModalOpen = true;
    }

    public function closeDetailModal()
    {
        $this->isDetailModalOpen = false;
    }

    public function viewEmployees($positionId)
    {
        $this->employeesPosition = Position::with('employees.user', 'employees.outlet')->findOrFail($positionId);
        $this->isEmployeesModalOpen = true;
        $this->isDetailModalOpen = false;
    }

    public function closeEmployeesModal()
    {
        $this->isEmployeesModalOpen = false;
        $this->employeesPosition = null;
    }

    public function render()
    {
        return view('livewire.owner.position-management', [
            'positions' => Position::with('department')->where('title', 'like', '%' . $this->search . '%')
                ->latest()
                ->paginate(10),
            'departments' => \App\Models\Department::orderBy('name')->get()
        ]);
    }
}
