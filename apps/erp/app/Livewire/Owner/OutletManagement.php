<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Outlet;

class OutletManagement extends Component
{
    use WithPagination;

    public $search = '';
    public $filterStatus = '';

    // Modal state
    public $showModal = false;
    public $editMode  = false;
    public $editingId = null;

    // View Detail Modal state
    public $showDetailModal = false;
    public $detailOutlet = null;

    // Delete Confirmation Modal state
    public $showDeleteModal = false;
    public $deletingId = null;
    public $deletingName = '';

    // Form fields
    public $code;
    public $name;
    public $category;
    public $address;
    public $phone_number;
    public $pic_name;
    public $opening_time  = '08:00';
    public $closing_time  = '22:00';
    public $target_monthly = 0;
    public $coord_lat;
    public $coord_long;
    public $radius_check  = 100;
    public $status        = 'active';
    public $area;

    protected function rules(): array
    {
        return [
            'code'          => 'required|string|max:20|unique:outlets,code,' . ($this->editingId ?? 'NULL'),
            'name'          => 'required|string|max:100',
            'category'      => 'nullable|string|max:10',
            'address'       => 'nullable|string',
            'phone_number'  => 'nullable|string|max:20',
            'pic_name'      => 'nullable|string|max:100',
            'opening_time'  => 'nullable',
            'closing_time'  => 'nullable',
            'target_monthly'=> 'nullable|numeric|min:0',
            'coord_lat'     => 'nullable|numeric|between:-90,90',
            'coord_long'    => 'nullable|numeric|between:-180,180',
            'radius_check'  => 'nullable|integer|min:10|max:2000',
            'status'        => 'required|in:active,inactive,under_construction',
            'area'          => 'nullable|string|max:100',
        ];
    }

    protected $messages = [
        'code.required'         => 'Kode outlet wajib diisi.',
        'code.unique'           => 'Kode outlet sudah digunakan outlet lain.',
        'name.required'         => 'Nama outlet wajib diisi.',
        'coord_lat.between'     => 'Latitude harus antara -90 dan 90.',
        'coord_long.between'    => 'Longitude harus antara -180 dan 180.',
        'radius_check.min'      => 'Radius minimal 10 meter.',
        'radius_check.max'      => 'Radius maksimal 2000 meter.',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetFields();
        $this->editMode  = false;
        $this->editingId = null;
        $this->showModal = true;
        $this->resetErrorBag();
    }

    public function openEdit(int $id): void
    {
        $outlet = Outlet::findOrFail($id);
        $this->editingId      = $id;
        $this->code           = $outlet->code;
        $this->name           = $outlet->name;
        $this->category       = $outlet->category;
        $this->address        = $outlet->address;
        $this->phone_number   = $outlet->phone_number;
        $this->pic_name       = $outlet->pic_name;
        $this->opening_time   = $outlet->opening_time;
        $this->closing_time   = $outlet->closing_time;
        $this->target_monthly = $outlet->target_monthly;
        $this->coord_lat      = $outlet->coord_lat;
        $this->coord_long     = $outlet->coord_long;
        $this->radius_check   = $outlet->radius_check ?? 100;
        $this->status         = $outlet->status;
        $this->area           = $outlet->area;
        $this->editMode  = true;
        $this->showModal = true;
        $this->resetErrorBag();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetFields();
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'code'           => strtoupper(trim($this->code)),
            'name'           => trim($this->name),
            'category'       => $this->category ?: null,
            'address'        => $this->address ?: null,
            'phone_number'   => $this->phone_number ?: null,
            'pic_name'       => $this->pic_name ?: null,
            'opening_time'   => $this->opening_time,
            'closing_time'   => $this->closing_time,
            'target_monthly' => $this->target_monthly ?: 0,
            'coord_lat'      => $this->coord_lat !== '' && $this->coord_lat !== null ? (float)$this->coord_lat : null,
            'coord_long'     => $this->coord_long !== '' && $this->coord_long !== null ? (float)$this->coord_long : null,
            'radius_check'   => (int)($this->radius_check ?? 100),
            'status'         => $this->status,
            'area'           => $this->area ?: null,
        ];

        if ($this->editMode) {
            Outlet::findOrFail($this->editingId)->update($data);
            session()->flash('success', 'Outlet berhasil diperbarui.');
        } else {
            Outlet::create($data);
            session()->flash('success', 'Outlet baru berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function resetFields(): void
    {
        $this->code           = '';
        $this->name           = '';
        $this->category       = '';
        $this->address        = '';
        $this->phone_number   = '';
        $this->pic_name       = '';
        $this->opening_time   = '08:00';
        $this->closing_time   = '22:00';
        $this->target_monthly = 0;
        $this->coord_lat      = null;
        $this->coord_long     = null;
        $this->radius_check   = 100;
        $this->status         = 'active';
        $this->area           = '';
    }

    public function openDetail(int $id): void
    {
        $this->detailOutlet = Outlet::findOrFail($id);
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->detailOutlet = null;
    }

    public function confirmDelete(int $id): void
    {
        $outlet = Outlet::findOrFail($id);
        $this->deletingId = $id;
        $this->deletingName = $outlet->name;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $outlet = Outlet::findOrFail($this->deletingId);
            $outlet->delete();
            session()->flash('success', 'Outlet berhasil dihapus (soft delete).');
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->deletingName = '';
    }

    public function render()
    {
        $outlets = Outlet::query()
            ->when($this->search, fn($q) => $q->where(function ($q) {
                $q->where('code', 'like', '%' . $this->search . '%')
                  ->orWhere('name', 'like', '%' . $this->search . '%')
                  ->orWhere('address', 'like', '%' . $this->search . '%');
            }))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderBy('code')
            ->paginate(20);

        return view('livewire.owner.outlet-management', ['outlets' => $outlets]);
    }
}
