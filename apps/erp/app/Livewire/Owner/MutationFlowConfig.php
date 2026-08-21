<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use App\Models\MutationApprovalFlow;
use App\Models\MutationApprovalStep;
use App\Models\Position;

class MutationFlowConfig extends Component
{
    public $showFlowModal = false;
    public $flowId = null;
    public $name = '';
    public $mutation_type = 'all';
    public $position_id = null;
    public $recorder_role = 'hrd';
    public $recorder_position_id = null;
    public $steps = [];

    protected $rules = [
        'name' => 'required|string|max:255',
        'mutation_type' => 'required|in:all,permanent,backup',
        'position_id' => 'nullable|exists:positions,id',
        'recorder_role' => 'nullable|string',
        'recorder_position_id' => 'nullable|exists:positions,id',
        'steps.*.step_order' => 'required|integer',
        'steps.*.approver_role' => 'nullable|string',
        'steps.*.approver_position_id' => 'nullable|exists:positions,id',
        'steps.*.is_final' => 'boolean',
    ];

    public function mount()
    {
        if (!auth()->user()->hasPageAction('mgmt_mutation_flow', 'view')) {
            abort(403, 'Unauthorized');
        }
    }

    public function openAddModal()
    {
        $this->resetForm();
        $this->addStep(); // Add first default step
        $this->showFlowModal = true;
    }

    public function openEditModal($id)
    {
        $this->resetForm();
        $flow = MutationApprovalFlow::with('steps')->findOrFail($id);
        $this->flowId = $flow->id;
        $this->name = $flow->name;
        $this->mutation_type = $flow->mutation_type;
        $this->position_id = $flow->position_id;
        $this->recorder_role = $flow->recorder_role ?: 'hrd';
        $this->recorder_position_id = $flow->recorder_position_id;

        foreach ($flow->steps as $step) {
            $this->steps[] = [
                'id' => $step->id,
                'step_order' => $step->step_order,
                'approver_position_id' => $step->approver_position_id,
                'approver_role' => $step->approver_role,
                'is_final' => (bool)$step->is_final,
            ];
        }

        $this->showFlowModal = true;
    }

    public function resetForm()
    {
        $this->flowId = null;
        $this->name = '';
        $this->mutation_type = 'all';
        $this->position_id = null;
        $this->recorder_role = 'hrd';
        $this->recorder_position_id = null;
        $this->steps = [];
        $this->showFlowModal = false;
        $this->resetValidation();
    }

    public function addStep()
    {
        $order = count($this->steps) + 1;
        $this->steps[] = [
            'step_order' => $order,
            'approver_position_id' => null,
            'approver_role' => 'manager',
            'is_final' => false,
        ];
    }

    public function removeStep($index)
    {
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
        // Re-index step_order
        foreach ($this->steps as $idx => $step) {
            $this->steps[$idx]['step_order'] = $idx + 1;
        }
    }

    public function saveFlow()
    {
        $this->validate();

        if ($this->flowId) {
            $flow = MutationApprovalFlow::findOrFail($this->flowId);
            $flow->update([
                'name' => $this->name,
                'mutation_type' => $this->mutation_type,
                'position_id' => $this->position_id ?: null,
                'recorder_role' => $this->recorder_role ?: 'hrd',
                'recorder_position_id' => $this->recorder_position_id ?: null,
            ]);
            $flow->steps()->delete();
        } else {
            $flow = MutationApprovalFlow::create([
                'name' => $this->name,
                'mutation_type' => $this->mutation_type,
                'position_id' => $this->position_id ?: null,
                'recorder_role' => $this->recorder_role ?: 'hrd',
                'recorder_position_id' => $this->recorder_position_id ?: null,
            ]);
        }

        foreach ($this->steps as $stepData) {
            MutationApprovalStep::create([
                'flow_id' => $flow->id,
                'step_order' => $stepData['step_order'],
                'approver_position_id' => $stepData['approver_position_id'] ?: null,
                'approver_role' => $stepData['approver_role'] ?: null,
                'is_final' => $stepData['is_final'] ?? false,
            ]);
        }

        $this->showFlowModal = false;
        $this->resetForm();
        session()->flash('success', 'Alur approval berhasil disimpan!');
    }

    public function deleteFlow($id)
    {
        $flow = MutationApprovalFlow::findOrFail($id);
        $flow->delete();
        session()->flash('success', 'Alur approval berhasil dihapus.');
    }

    public function toggleActive($id)
    {
        $flow = MutationApprovalFlow::findOrFail($id);
        $flow->update([
            'is_active' => !$flow->is_active
        ]);
    }

    public function render()
    {
        return view('livewire.owner.mutation-flow-config', [
            'flows' => MutationApprovalFlow::with(['position', 'recorderPosition', 'steps.approverPosition'])->get(),
            'positions' => Position::orderBy('title')->get(),
        ]);
    }
}
