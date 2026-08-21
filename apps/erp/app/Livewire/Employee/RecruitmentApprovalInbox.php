<?php

namespace App\Livewire\Employee;

use App\Models\ApprovalLog;
use App\Models\RecruitmentRequest;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class RecruitmentApprovalInbox extends Component
{
    use WithPagination;

    public string $activeTab = 'pending'; // 'pending', 'history'
    public string $stepFilter = 'all'; // 'all', '1', '2', '3'
    public string $search = '';

    // Modal States
    public bool   $showDetailModal = false;
    public ?RecruitmentRequest $selectedRequest = null;

    public bool   $showRejectModal = false;
    public ?int   $rejectLogId = null;
    public string $rejectNotes = '';

    public function setStepFilter(string $step): void
    {
        $this->stepFilter = $step;
        $this->resetPage();
    }

    public function openDetailModal(int $id): void
    {
        $this->selectedRequest = RecruitmentRequest::with([
            'employee.user',
            'outlet',
            'department',
            'position',
            'createdUser',
            'createdEmployee',
            'approvalLogs.position',
            'approvalLogs.approverUser',
            'approvalLogs.actionUser',
        ])->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function processApprove(int $logId): void
    {
        $user = Auth::user();
        try {
            $success = UniversalApprovalService::processDecision($logId, 'approve', 'Disetujui', $user);

            if ($success) {
                session()->flash('success', 'Permohonan Karyawan Baru berhasil disetujui & Akun/Profil Karyawan Sukses Dibuat!');
            } else {
                session()->flash('error', 'Gagal memproses persetujuan atau status permohonan telah berubah.');
            }
        } catch (\Throwable $e) {
            session()->flash('error', '❌ GAGAL DISIMPAN KE DATABASE: ' . $e->getMessage());
        }
    }

    public function openRejectModal(int $logId): void
    {
        $this->rejectLogId = $logId;
        $this->rejectNotes = '';
        $this->showRejectModal = true;
    }

    public function submitReject(): void
    {
        if (!$this->rejectLogId) return;

        $user = Auth::user();
        $success = UniversalApprovalService::processDecision($this->rejectLogId, 'reject', $this->rejectNotes ?: 'Ditolak', $user);

        if ($success) {
            session()->flash('success', 'Permohonan Karyawan Baru telah ditolak.');
        } else {
            session()->flash('error', 'Gagal menolak permohonan.');
        }

        $this->showRejectModal = false;
        $this->rejectLogId = null;
        $this->rejectNotes = '';
    }

    public function rollback(int $logId): void
    {
        $user = Auth::user();
        $success = UniversalApprovalService::rollbackDecision($logId, $user);

        if ($success) {
            session()->flash('success', 'Persetujuan berhasil dibatalkan (Rollback)! Status kembali Pending.');
        } else {
            session()->flash('error', 'Tidak dapat membatalkan persetujuan karena step berikutnya sudah diproses.');
        }
    }

    public function render()
    {
        $user  = Auth::user();
        $posId = $user?->employee?->position_id;

        $pendingLogs = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'approvable.position', 'approvable.department', 'step', 'flow'])
            ->where('approvable_type', RecruitmentRequest::class)
            ->where('status', 'pending')
            ->whereHasMorph('approvable', [RecruitmentRequest::class], function ($eQuery) {
                $eQuery->whereNotIn('status', ['approved', 'rejected']);
            })
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->when($this->stepFilter !== 'all', function ($q) {
                $q->where('step_order', (int)$this->stepFilter);
            })
            ->when($this->search, function ($q) {
                $q->whereHasMorph('approvable', [RecruitmentRequest::class], function ($rQuery) {
                    $rQuery->where('candidate_name', 'like', '%' . $this->search . '%')
                           ->orWhere('ticket_number', 'like', '%' . $this->search . '%')
                           ->orWhere('employee_code', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        $historyLogs = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'approvable.position', 'approvable.department', 'step', 'actionUser'])
            ->where('approvable_type', RecruitmentRequest::class)
            ->whereIn('status', ['approved', 'rejected', 'skipped'])
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id)
                  ->orWhere('action_by', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->orderBy('action_at', 'desc')
            ->paginate(12);

        $stepCounts = [
            '1' => ApprovalLog::where('approvable_type', RecruitmentRequest::class)->where('status', 'pending')->where('step_order', 1)->whereHasMorph('approvable', [RecruitmentRequest::class], fn($q) => $q->whereNotIn('status', ['approved', 'rejected']))->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))->count(),
            '2' => ApprovalLog::where('approvable_type', RecruitmentRequest::class)->where('status', 'pending')->where('step_order', 2)->whereHasMorph('approvable', [RecruitmentRequest::class], fn($q) => $q->whereNotIn('status', ['approved', 'rejected']))->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))->count(),
            '3' => ApprovalLog::where('approvable_type', RecruitmentRequest::class)->where('status', 'pending')->where('step_order', 3)->whereHasMorph('approvable', [RecruitmentRequest::class], fn($q) => $q->whereNotIn('status', ['approved', 'rejected']))->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))->count(),
        ];

        return view('livewire.employee.recruitment-approval-inbox', compact('pendingLogs', 'historyLogs', 'stepCounts'));
    }
}
