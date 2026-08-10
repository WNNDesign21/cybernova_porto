<?php

namespace App\Livewire\Manager;

use App\Services\LeaveRequestService;
use Livewire\Component;

class LeaveApproval extends Component
{
    public string $activeTab = 'pending';

    public ?\App\Models\LeaveRequest $selectedRequest = null;
    public bool   $showDetailModal = false;
    public bool   $showRejectModal = false;
    public int    $rejectRequestId = 0;
    public string $rejectReason    = '';

    public function openDetail(int $requestId): void
    {
        $this->selectedRequest = \App\Models\LeaveRequest::with(['employee.user', 'employee.outlet', 'employee.position', 'leaveType', 'managerApprovedBy', 'ownerApprovedBy'])->find($requestId);
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedRequest = null;
    }

    public function openRejectModal(int $requestId): void
    {
        $this->rejectRequestId = $requestId;
        $this->rejectReason    = '';
        $this->showRejectModal = true;
    }

    public function executeReject(): void
    {
        $this->validate([
            'rejectReason' => 'required|string|min:5',
        ], [
            'rejectReason.required' => 'Alasan penolakan wajib diisi.',
            'rejectReason.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        app(LeaveRequestService::class)->reject($this->rejectRequestId, auth()->id(), 'manager', $this->rejectReason);

        $this->showRejectModal = false;
        $this->rejectRequestId = 0;
        $this->rejectReason    = '';
        session()->flash('success', 'Pengajuan cuti berhasil ditolak dengan alasan yang tercatat.');
    }

    public function approve(int $requestId, int $stepIndex = 0): void
    {
        app(LeaveRequestService::class)->approveStep($requestId, auth()->id(), $stepIndex);
        session()->flash('success', 'Pengajuan cuti berhasil disetujui.');
    }

    public function reject(int $requestId, string $reason = 'Ditolak oleh Pemeriksa'): void
    {
        $this->openRejectModal($requestId);
    }

    public function render()
    {
        $user     = auth()->user();
        $employee = $user ? $user->employee : null;
        $outletId = $employee ? $employee->outlet_id : null;

        $pendingApprovals = $this->activeTab === 'pending'
            ? app(LeaveRequestService::class)->getPendingApprovalsForUser($user, $outletId)
            : collect();

        $approvalHistory = $this->activeTab === 'history'
            ? \App\Models\LeaveRequest::with(['employee.user', 'employee.outlet', 'employee.position', 'leaveType', 'managerApprovedBy', 'ownerApprovedBy'])
                ->whereIn('status', ['approved', 'rejected'])
                ->when($outletId, function($q) use ($outletId) {
                    $q->whereHas('employee', fn($eq) => $eq->where('outlet_id', $outletId));
                })
                ->orderBy('updated_at', 'desc')
                ->paginate(15)
            : null;

        return view('livewire.manager.leave-approval', [
            'pendingApprovals' => $pendingApprovals,
            'approvalHistory'  => $approvalHistory,
        ]);
    }
}

