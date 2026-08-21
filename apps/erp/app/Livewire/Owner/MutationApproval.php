<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\EmployeeOutletHistory;
use App\Models\MutationApprovalLog;
use App\Services\MutationApprovalService;

class MutationApproval extends Component
{
    use WithPagination;

    public string $activeTab = 'pending_owner'; // pending_owner, pending_manager, history
    public array $notes = [];
    public bool $showDetailModal = false;
    public ?int $selectedMutationId = null;

    public function openDetailModal(int $id): void
    {
        $this->selectedMutationId = $id;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedMutationId = null;
    }

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function processApproval($logId, $decision, $notesText = '')
    {
        $user = auth()->user();
        $log = MutationApprovalLog::findOrFail($logId);
        $mutation = $log->employeeOutletHistory;

        if (!MutationApprovalService::canApprove($mutation, $user)) {
            session()->flash('error', 'Anda tidak memiliki otoritas untuk memproses persetujuan ini.');
            return;
        }

        MutationApprovalService::processDecision($logId, $decision, $notesText ?: ($this->notes[$logId] ?? null), $user);

        unset($this->notes[$logId]);
        session()->flash('success', 'Keputusan persetujuan berhasil diproses!');
    }

    public function render()
    {
        $user = auth()->user();
        $mutations = collect();

        if (!$user->isOwner() && $this->activeTab === 'pending_manager') {
            $this->activeTab = 'pending_owner';
        }

        if ($this->activeTab === 'pending_owner') {
            $mutations = EmployeeOutletHistory::with(['employee.user', 'outlet', 'creator', 'flow.steps.approverPosition', 'approvalLogs.approver'])
                ->where('status', 'pending')
                ->whereNotNull('flow_id')
                ->orderBy('created_at', 'desc')
                ->get()
                ->filter(function ($mutation) use ($user) {
                    if ($user->isOwner()) {
                        // Untuk tab Perlu Persetujuan Owner/Direktur, HANYA tampil jika giliran step saat ini ADALAH step owner!
                        return MutationApprovalService::isOwnerStep($mutation);
                    }
                    return MutationApprovalService::canApprove($mutation, $user);
                });
        } elseif ($this->activeTab === 'pending_manager') {
            $mutations = EmployeeOutletHistory::with(['employee.user', 'outlet', 'creator', 'flow.steps.approverPosition', 'approvalLogs.approver'])
                ->where('status', 'pending')
                ->whereNotNull('flow_id')
                ->orderBy('created_at', 'desc')
                ->get()
                ->filter(function ($mutation) {
                    // Untuk tab Pending Manager/HRD, HANYA tampil jika giliran step saat ini MASIH di Manager/HRD
                    return !MutationApprovalService::isOwnerStep($mutation);
                });
        } else {
            // Tab Riwayat Keputusan
            if ($user->isOwner()) {
                $mutations = EmployeeOutletHistory::with(['employee.user', 'outlet', 'creator', 'flow.steps.approverPosition', 'approvalLogs.approver'])
                    ->whereIn('status', ['approved', 'rejected', 'rollback_hrd'])
                    ->orderBy('updated_at', 'desc')
                    ->paginate(15);
            } else {
                $mutations = MutationApprovalLog::with(['employeeOutletHistory.employee.user', 'employeeOutletHistory.outlet', 'employeeOutletHistory.creator', 'employeeOutletHistory.flow.steps.approverPosition', 'employeeOutletHistory.approvalLogs.approver'])
                    ->where('approved_by', $user->id)
                    ->orderBy('decided_at', 'desc')
                    ->paginate(15);
            }
        }

        $detailMutation = $this->selectedMutationId
            ? EmployeeOutletHistory::with(['employee.user', 'employee.position', 'employee.outlet', 'outlet', 'creator', 'flow.steps.approverPosition', 'approvalLogs.approver'])->find($this->selectedMutationId)
            : null;

        return view('livewire.owner.mutation-approval', [
            'mutations' => $mutations,
            'detailMutation' => $detailMutation,
        ]);
    }
}
