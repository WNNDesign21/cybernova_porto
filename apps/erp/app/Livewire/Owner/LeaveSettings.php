<?php

namespace App\Livewire\Owner;

use App\Models\LeavePolicy;
use App\Models\LeaveType;
use App\Services\LeaveSettingService;
use Livewire\Component;

class LeaveSettings extends Component
{
    public array $settings = [];
    public array $leaveTypeForm = [];
    public bool  $editingType  = false;
    public int   $editTypeId   = 0;

    public array $approvalSteps = [];
    public array $positions     = [];
    public array $systemRoles   = [];

    public function mount(): void
    {
        $this->positions = \App\Models\Position::orderBy('title')->get(['id', 'title'])->toArray();

        // Ambil semua role unik dari tabel users yang ada di database
        $this->systemRoles = \Illuminate\Support\Facades\DB::table('users')
            ->whereNotNull('role')
            ->where('role', '!=', '')
            ->distinct()
            ->orderBy('role')
            ->pluck('role')
            ->toArray();

        $this->loadSettings();
    }


    protected function loadSettings(): void
    {
        $policies = LeavePolicy::orderBy('group')->orderBy('id')->get();
        foreach ($policies as $p) {
            $this->settings[$p->key] = $p->value;
        }

        // Parsing approval_levels ke array steps visual
        $raw = json_decode($this->settings['approval_levels'] ?? '[]', true);
        if (empty($raw)) {
            // Default preset: Manager -> Owner
            $this->approvalSteps = [
                ['type' => 'role', 'target' => 'manager', 'label' => 'Role: MANAGER'],
                ['type' => 'role', 'target' => 'owner', 'label' => 'Role: OWNER'],
            ];
        } else {
            $normalized = [];
            foreach ($raw as $s) {
                if (is_array($s)) {
                    $type   = $s['type'] ?? (is_numeric($s['target'] ?? null) ? 'position' : 'role');
                    $target = $s['target'] ?? ($type === 'position' ? ($this->positions[0]['id'] ?? 1) : ($this->systemRoles[0] ?? 'owner'));
                    $normalized[] = [
                        'type'   => $type,
                        'target' => $target,
                        'label'  => $s['label'] ?? ($type === 'position' ? 'Jabatan' : 'Role'),
                    ];
                } elseif (is_string($s)) {
                    $type   = is_numeric($s) ? 'position' : 'role';
                    $normalized[] = [
                        'type'   => $type,
                        'target' => $s,
                        'label'  => $type === 'position' ? 'Jabatan' : 'Role',
                    ];
                }
            }
            $this->approvalSteps = $normalized;
        }
    }


    public function updatedApprovalSteps($value, $key): void
    {
        // Jika key berupa "0.type", "1.type", dst
        if (str_contains($key, '.type')) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];

            if ($value === 'position' && !empty($this->positions)) {
                $this->approvalSteps[$index]['target'] = $this->positions[0]['id'];
            } elseif ($value === 'role' && !empty($this->systemRoles)) {
                $this->approvalSteps[$index]['target'] = $this->systemRoles[0];
            }
        }
    }

    public function addStep(): void
    {
        $defaultTarget = !empty($this->systemRoles) ? $this->systemRoles[0] : 'manager';
        $this->approvalSteps[] = [
            'type'   => 'role',
            'target' => $defaultTarget,
            'label'  => 'Role: ' . strtoupper($defaultTarget),
        ];
    }


    public function removeStep(int $index): void
    {
        if (count($this->approvalSteps) <= 1) {
            session()->flash('error', 'Minimal harus ada 1 tahapan approval.');
            return;
        }
        array_splice($this->approvalSteps, $index, 1);
    }

    public function moveStepUp(int $index): void
    {
        if ($index > 0) {
            $temp = $this->approvalSteps[$index];
            $this->approvalSteps[$index] = $this->approvalSteps[$index - 1];
            $this->approvalSteps[$index - 1] = $temp;
        }
    }

    public function moveStepDown(int $index): void
    {
        if ($index < count($this->approvalSteps) - 1) {
            $temp = $this->approvalSteps[$index];
            $this->approvalSteps[$index] = $this->approvalSteps[$index + 1];
            $this->approvalSteps[$index + 1] = $temp;
        }
    }

    public function saveSettings(): void
    {
        // Format & rapihkan label per step secara dinamis dari DB
        foreach ($this->approvalSteps as &$step) {
            if ($step['type'] === 'role') {
                $step['label'] = 'Role: ' . strtoupper($step['target']);
            } else {
                $pos = \App\Models\Position::find($step['target']);
                $step['label'] = $pos ? ('Jabatan: ' . $pos->title) : ('Jabatan ID #' . $step['target']);
            }
        }

        $this->settings['approval_levels'] = json_encode(array_values($this->approvalSteps));

        $svc = app(LeaveSettingService::class);
        foreach ($this->settings as $key => $value) {
            $svc->set($key, $value);
        }

        // Jalankan Smart Auto-Map untuk pengajuan pending
        $remappedCount = $svc->remapPendingRequests();

        session()->flash('success', 'Pengaturan alur persetujuan cuti berhasil disimpan!' . ($remappedCount > 0 ? " ({$remappedCount} pengajuan pending otomatis dialihkan ke alur baru)" : ''));
    }




    // ─── Kelola Jenis Cuti ────────────────────────────────────────────────────

    public function openEditType(int $id): void
    {
        $type               = LeaveType::findOrFail($id);
        $this->editTypeId   = $id;
        $this->editingType  = true;
        $this->leaveTypeForm = $type->toArray();
    }

    public function saveLeaveType(): void
    {
        $this->validate([
            'leaveTypeForm.name'                   => 'required|string|max:100',
            'leaveTypeForm.pool_type'              => 'required|in:annual,special',
            'leaveTypeForm.is_paid'                => 'boolean',
            'leaveTypeForm.requires_document'      => 'boolean',
            'leaveTypeForm.special_days_allotment' => 'nullable|integer|min:1',
            'leaveTypeForm.max_days_per_request'   => 'nullable|integer|min:1',
        ]);

        LeaveType::findOrFail($this->editTypeId)->update([
            'name'                   => $this->leaveTypeForm['name'],
            'pool_type'              => $this->leaveTypeForm['pool_type'],
            'is_paid'                => $this->leaveTypeForm['is_paid'] ?? true,
            'requires_document'      => $this->leaveTypeForm['requires_document'] ?? false,
            'special_days_allotment' => $this->leaveTypeForm['special_days_allotment'],
            'max_days_per_request'   => $this->leaveTypeForm['max_days_per_request'],
        ]);

        $this->editingType = false;
        session()->flash('success', 'Jenis cuti berhasil diperbarui.');
    }

    public function toggleTypeActive(int $id): void
    {
        $type = LeaveType::findOrFail($id);
        $type->update(['is_active' => !$type->is_active]);
    }

    public function render()
    {
        return view('livewire.owner.leave-settings', [
            'policies'   => LeavePolicy::orderBy('group')->orderBy('id')->get()->groupBy('group'),
            'leaveTypes' => LeaveType::orderBy('sort_order')->get(),
        ]);
    }
}

