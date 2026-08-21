<?php

namespace App\Livewire\Owner;

use App\Models\ApprovalFlow;
use App\Models\ApprovalFlowStep;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\User;
use App\Services\UniversalApprovalService;
use Livewire\Component;

class ApprovalFlowConfig extends Component
{
    public string $activeModule = 'expense'; // 'expense', 'purchase', 'recruitment', 'stock_opname', 'sales_visit'

    public bool $showModal = false;
    public ?int $editingFlowId = null;

    // Form fields
    public string $name = '';
    public string $description = '';
    public ?int   $outlet_id = null;
    public ?float $min_amount = null;
    public ?float $max_amount = null;
    public ?int   $cs_delegate_position_id = null;
    public ?int   $cs_delegate_user_id = null;
    public ?int   $payment_delegate_position_id = null;
    public ?int   $payment_delegate_user_id = null;
    public bool   $is_active = true;

    // Steps state
    public array $steps = []; // array of ['step_order', 'approver_type', 'approver_position_id', 'approver_user_id', 'is_final_step']

    protected array $rules = [
        'name'        => 'required|string|max:255',
        'activeModule'=> 'required|string',
        'outlet_id'   => 'nullable|exists:outlets,id',
        'min_amount'  => 'nullable|numeric|min:0',
        'max_amount'  => 'nullable|numeric|min:0',
        'cs_delegate_position_id' => 'nullable|exists:positions,id',
        'cs_delegate_user_id'     => 'nullable|exists:users,id',
        'payment_delegate_position_id' => 'nullable|exists:positions,id',
        'payment_delegate_user_id'     => 'nullable|exists:users,id',
        'steps'       => 'required|array|min:1',
        'steps.*.approver_type' => 'required|in:position,user',
    ];

    public function mount(): void
    {
        UniversalApprovalService::seedDefaultFlows();
    }

    public function autoSeed(): void
    {
        UniversalApprovalService::seedDefaultFlows($this->activeModule);
        session()->flash('success', 'Alur persetujuan standar berhasil diinisialisasi otomatis!');
    }

    public function setActiveModule(string $mod): void
    {
        $this->activeModule = $mod;
    }

    public function openCreateModal(): void
    {
        $this->reset(['editingFlowId', 'name', 'description', 'outlet_id', 'min_amount', 'max_amount', 'cs_delegate_position_id', 'cs_delegate_user_id', 'is_active']);
        $this->is_active = true;

        $modNames = [
            'expense'      => 'Beban & Operasional',
            'purchase'     => 'Pembelian Barang',
            'recruitment'  => 'Penambahan Karyawan',
            'stock_opname' => 'Stok Opname Harian',
            'sales_visit'  => 'Kunjungan Sales Area',
        ];

        $this->name = 'Alur Persetujuan ' . ($modNames[$this->activeModule] ?? ucfirst($this->activeModule));

        if ($this->activeModule === 'sales_visit') {
            $csPosId = Position::where('title', 'like', '%Customer Service%')->value('id');
            $this->steps = [
                [
                    'step_order'           => 1,
                    'step_label'           => 'Verifikasi Setoran & Transfer Saldo CS',
                    'approver_type'        => 'position',
                    'approver_position_id' => $csPosId,
                    'approver_user_id'     => null,
                    'is_final_step'        => true,
                ]
            ];
        } else {
            $this->steps = [
                [
                    'step_order'           => 1,
                    'step_label'           => '',
                    'approver_type'        => 'position',
                    'approver_position_id' => null,
                    'approver_user_id'     => null,
                    'is_final_step'        => true,
                ]
            ];
        }

        $this->showModal = true;
    }

    public function addStep(): void
    {
        $count = count($this->steps);
        if ($count > 0) {
            $this->steps[$count - 1]['is_final_step'] = false;
        }

        $this->steps[] = [
            'step_order'           => $count + 1,
            'step_label'           => '',
            'approver_type'        => 'position',
            'approver_position_id' => null,
            'approver_user_id'     => null,
            'delegate_position_id' => null,
            'delegate_user_id'     => null,
            'is_final_step'        => true,
        ];
    }

    public function addStepBeforeCS(): void
    {
        $csPosId = Position::where('title', 'like', '%Customer Service%')->value('id');
        $csIndex = -1;
        foreach ($this->steps as $i => $st) {
            if ($st['approver_type'] === 'position' && $st['approver_position_id'] == $csPosId) {
                $csIndex = $i;
                break;
            }
        }

        $newStep = [
            'step_order'           => 1,
            'step_label'           => '',
            'approver_type'        => 'position',
            'approver_position_id' => null,
            'approver_user_id'     => null,
            'delegate_position_id' => null,
            'delegate_user_id'     => null,
            'is_final_step'        => false,
        ];

        if ($csIndex >= 0) {
            array_splice($this->steps, $csIndex, 0, [$newStep]);
        } else {
            array_unshift($this->steps, $newStep);
        }

        $this->reorderSteps();
    }

    public function addStepAfterCS(): void
    {
        $this->steps[] = [
            'step_order'           => count($this->steps) + 1,
            'step_label'           => '',
            'approver_type'        => 'position',
            'approver_position_id' => null,
            'approver_user_id'     => null,
            'delegate_position_id' => null,
            'delegate_user_id'     => null,
            'is_final_step'        => true,
        ];

        $this->reorderSteps();
    }

    public function moveStepUp(int $index): void
    {
        if ($index <= 0 || !isset($this->steps[$index])) return;

        $temp = $this->steps[$index - 1];
        $this->steps[$index - 1] = $this->steps[$index];
        $this->steps[$index] = $temp;

        $this->reorderSteps();
    }

    public function moveStepDown(int $index): void
    {
        if ($index >= count($this->steps) - 1 || !isset($this->steps[$index])) return;

        $temp = $this->steps[$index + 1];
        $this->steps[$index + 1] = $this->steps[$index];
        $this->steps[$index] = $temp;

        $this->reorderSteps();
    }

    public function setStepAsPayment(int $index): void
    {
        if (!isset($this->steps[$index])) return;

        $posPaymentId = Position::where('title', 'LIKE', '%PAYMENT%')->value('id') ?? 18;
        $this->steps[$index]['step_label'] = 'Pencairan Dana & Pembayaran (Payment)';
        $this->steps[$index]['approver_type'] = 'position';
        $this->steps[$index]['approver_position_id'] = $posPaymentId;
        $this->steps[$index]['approver_user_id'] = null;
    }

    public function removeStep(int $index): void
    {
        if (count($this->steps) <= 1) return;

        array_splice($this->steps, $index, 1);
        $this->reorderSteps();
    }

    private function reorderSteps(): void
    {
        $total = count($this->steps);
        foreach ($this->steps as $i => &$st) {
            $st['step_order'] = $i + 1;
            $st['is_final_step'] = ($i === $total - 1);
        }
    }

    public function editFlow(int $id): void
    {
        $flow = ApprovalFlow::with('steps')->findOrFail($id);
        $this->editingFlowId = $flow->id;
        $this->activeModule  = $flow->module;
        $this->name          = $flow->name;
        $this->description   = $flow->description ?? '';
        $this->outlet_id     = $flow->outlet_id;
        $this->min_amount    = $flow->min_amount;
        $this->max_amount    = $flow->max_amount;
        $this->cs_delegate_position_id = $flow->cs_delegate_position_id;
        $this->cs_delegate_user_id     = $flow->cs_delegate_user_id;
        $this->payment_delegate_position_id = $flow->payment_delegate_position_id;
        $this->payment_delegate_user_id     = $flow->payment_delegate_user_id;
        $this->is_active     = $flow->is_active;

        $this->steps = [];
        foreach ($flow->steps->sortBy('step_order') as $s) {
            $this->steps[] = [
                'step_order'           => $s->step_order,
                'step_label'           => $s->step_label ?? '',
                'approver_type'        => $s->approver_type,
                'approver_position_id' => $s->approver_position_id,
                'approver_user_id'     => $s->approver_user_id,
                'delegate_position_id' => $s->delegate_position_id,
                'delegate_user_id'     => $s->delegate_user_id,
                'is_final_step'        => $s->is_final_step,
            ];
        }

        $this->showModal = true;
    }

    public function saveFlow(): void
    {
        $this->validate();

        $flowData = [
            'module'      => $this->activeModule,
            'name'        => $this->name,
            'description' => $this->description,
            'outlet_id'   => $this->outlet_id ?: null,
            'min_amount'  => $this->min_amount ?: null,
            'max_amount'  => $this->max_amount ?: null,
            'is_active'   => $this->is_active,
        ];

        if ($this->editingFlowId) {
            $flow = ApprovalFlow::findOrFail($this->editingFlowId);
            $flow->update($flowData);
            $flow->steps()->delete();
        } else {
            $flow = ApprovalFlow::create($flowData);
        }

        foreach ($this->steps as $idx => $st) {
            $flow->steps()->create([
                'step_order'           => $idx + 1,
                'step_label'           => $st['step_label'] ?: null,
                'approver_type'        => $st['approver_type'],
                'approver_position_id' => $st['approver_type'] === 'position' ? ($st['approver_position_id'] ?: null) : null,
                'approver_user_id'     => $st['approver_type'] === 'user' ? ($st['approver_user_id'] ?: null) : null,
                'delegate_position_id' => !empty($st['delegate_position_id']) ? $st['delegate_position_id'] : null,
                'delegate_user_id'     => !empty($st['delegate_user_id']) ? $st['delegate_user_id'] : null,
                'is_final_step'        => ($idx === count($this->steps) - 1),
            ]);
        }

        UniversalApprovalService::syncPermissionsForFlow($flow->fresh('steps'));
        UniversalApprovalService::syncExpenseApprovalLogs();
        UniversalApprovalService::syncPurchaseApprovalLogs();
        UniversalApprovalService::syncStockOpnameApprovalLogs();
        UniversalApprovalService::syncSalesVisitApprovalLogs();

        session()->flash('success', 'Alur persetujuan berhasil disimpan, hak akses & antrean approval disinkronkan otomatis!');
        $this->showModal = false;
    }

    public function toggleActive(int $id): void
    {
        $flow = ApprovalFlow::findOrFail($id);
        $flow->update(['is_active' => !$flow->is_active]);
    }

    public function deleteFlow(int $id): void
    {
        $flow = ApprovalFlow::findOrFail($id);
        $flow->delete();
        session()->flash('success', 'Alur persetujuan berhasil dihapus.');
    }

    public function render()
    {
        $flows = ApprovalFlow::with(['steps.position', 'steps.user', 'steps.delegatePosition', 'steps.delegateUser', 'outlet', 'csDelegatePosition', 'csDelegateUser'])
            ->where('module', $this->activeModule)
            ->orderBy('is_active', 'desc')
            ->get();

        $outlets   = Outlet::orderBy('code')->get();
        $positions = Position::orderBy('title')->get();
        $users     = User::orderBy('name')->get();

        return view('livewire.owner.approval-flow-config', compact('flows', 'outlets', 'positions', 'users'));
    }
}
