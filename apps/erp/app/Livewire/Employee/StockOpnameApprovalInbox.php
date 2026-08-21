<?php

namespace App\Livewire\Employee;

use App\Models\ApprovalLog;
use App\Models\StockOpnameReport;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Livewire\WithPagination;

class StockOpnameApprovalInbox extends Component
{
    use WithPagination;

    public string $activeTab = 'pending'; // 'pending', 'history'
    public string $stepFilter = 'all'; // 'all', '1', '2', '3'
    public string $search = '';

    // Modal States
    public bool   $showDetailModal = false;
    public ?StockOpnameReport $selectedReport = null;
    public ?array $activeLock = null; // ['user_name' => X, 'position' => Y] if locked by someone else

    public function mount(): void
    {
        UniversalApprovalService::syncStockOpnameApprovalLogs();
    }

    // Flagged / Revisi Modal
    public bool   $showFlaggedModal = false;
    public ?int   $flaggedLogId = null;
    public string $flaggedNotes = '';

    public function setStepFilter(string $step): void
    {
        $this->stepFilter = $step;
        $this->resetPage();
    }

    public function openDetailModal(int $reportId): void
    {
        $user = Auth::user();
        $this->selectedReport = StockOpnameReport::with([
            'employee.user',
            'employee.position',
            'outlet',
            'reviewer',
            'revisions.user',
            'approvalLogs.position',
            'approvalLogs.approverUser',
            'approvalLogs.actionUser',
        ])->findOrFail($reportId);

        // Check Concurrency Lock
        $cacheKey = 'so_lock_' . $reportId;
        $lockData = Cache::get($cacheKey);

        if ($lockData && $lockData['user_id'] != $user->id) {
            $this->activeLock = $lockData;
        } else {
            $this->activeLock = null;
            // Acquire lock for 2 minutes for current user
            $posTitle = $user->employee?->position?->title ?? $user->role;
            Cache::put($cacheKey, [
                'user_id'   => $user->id,
                'user_name' => $user->name,
                'position'  => $posTitle,
                'locked_at' => now()->format('H:i:s'),
            ], now()->addMinutes(2));
        }

        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        if ($this->selectedReport && !$this->activeLock) {
            Cache::forget('so_lock_' . $this->selectedReport->id);
        }
        $this->showDetailModal = false;
        $this->selectedReport  = null;
        $this->activeLock      = null;
    }

    public function processApprove(int $logId): void
    {
        $user = Auth::user();
        $log = ApprovalLog::find($logId);
        if (!$log) return;

        $cacheKey = 'so_lock_' . $log->approvable_id;
        $lockData = Cache::get($cacheKey);
        if ($lockData && $lockData['user_id'] != $user->id) {
            session()->flash('error', "Laporan ini sedang ditinjau oleh {$lockData['user_name']} ({$lockData['position']}).");
            return;
        }

        $success = UniversalApprovalService::processDecision($logId, 'approve', 'Disetujui', $user);

        if ($success) {
            Cache::forget($cacheKey);
            session()->flash('success', 'Laporan Stock Opname Harian berhasil disetujui!');
        } else {
            session()->flash('error', 'Gagal memproses persetujuan atau status telah berubah.');
        }

        $this->closeDetailModal();
    }

    public function openFlaggedModal(int $logId): void
    {
        $this->flaggedLogId = $logId;
        $this->flaggedNotes = '';
        $this->showFlaggedModal = true;
    }

    public function submitFlagged(): void
    {
        if (!$this->flaggedLogId) return;
        $this->validate(['flaggedNotes' => 'required|string|min:5'], [], ['flaggedNotes' => 'Catatan Revisi']);

        $user = Auth::user();
        $log = ApprovalLog::find($this->flaggedLogId);
        if (!$log) return;

        $report = $log->approvable;
        if ($report) {
            $report->update([
                'status'      => 'flagged',
                'owner_notes' => $this->flaggedNotes,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);
            $report->recordRevision('flagged', $user->id);

            $log->update([
                'status'    => 'flagged',
                'notes'     => 'Perlu Tindak Lanjut: ' . $this->flaggedNotes,
                'action_by' => $user->id,
                'action_at' => now(),
            ]);
        }

        Cache::forget('so_lock_' . $log->approvable_id);
        session()->flash('success', 'Laporan telah ditandai Perlu Tindak Lanjut (Revisi).');
        $this->showFlaggedModal = false;
        $this->flaggedLogId = null;
        $this->flaggedNotes = '';
        $this->closeDetailModal();
    }

    public function processReject(int $logId): void
    {
        $user = Auth::user();
        $log = ApprovalLog::find($logId);
        if (!$log) return;

        $cacheKey = 'so_lock_' . $log->approvable_id;
        $lockData = Cache::get($cacheKey);
        if ($lockData && $lockData['user_id'] != $user->id) {
            session()->flash('error', "Laporan ini sedang ditinjau oleh {$lockData['user_name']} ({$lockData['position']}).");
            return;
        }

        $success = UniversalApprovalService::processDecision($logId, 'reject', 'Ditolak oleh Approver', $user);

        if ($success) {
            Cache::forget($cacheKey);
            session()->flash('success', 'Laporan Stock Opname Harian telah ditolak.');
        } else {
            session()->flash('error', 'Gagal menolak laporan.');
        }

        $this->closeDetailModal();
    }

    public function render()
    {
        $user  = Auth::user();
        $posId = $user?->employee?->position_id;

        $pendingLogs = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'step', 'flow'])
            ->where('approvable_type', StockOpnameReport::class)
            ->where('status', 'pending')
            ->whereHasMorph('approvable', [StockOpnameReport::class], function ($eQuery) {
                $eQuery->whereNotIn('status', ['reviewed', 'resolved', 'rejected', 'flagged']);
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
                $q->whereHasMorph('approvable', [StockOpnameReport::class], function ($rQuery) {
                    $rQuery->whereHas('employee.user', fn($u) => $u->where('name', 'like', '%' . $this->search . '%'))
                           ->orWhereHas('outlet', fn($o) => $o->where('name', 'like', '%' . $this->search . '%'));
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        $historyLogs = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'step', 'actionUser'])
            ->where('approvable_type', StockOpnameReport::class)
            ->whereIn('status', ['approved', 'rejected', 'skipped', 'flagged'])
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id)
                  ->orWhere('action_by', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->whereIn('id', function ($sub) {
                $sub->selectRaw('MAX(id)')
                    ->from('approval_logs')
                    ->where('approvable_type', StockOpnameReport::class)
                    ->whereIn('status', ['approved', 'rejected', 'skipped', 'flagged'])
                    ->groupBy('approvable_id');
            })
            ->orderBy('action_at', 'desc')
            ->paginate(12);

        $availableSteps = ApprovalLog::where('approvable_type', StockOpnameReport::class)
            ->where('status', 'pending')
            ->select('step_order')
            ->distinct()
            ->pluck('step_order');

        $stepCounts = [];
        foreach ($availableSteps as $stOrder) {
            $stepCounts[(string)$stOrder] = ApprovalLog::where('approvable_type', StockOpnameReport::class)
                ->where('status', 'pending')
                ->where('step_order', $stOrder)
                ->whereHasMorph('approvable', [StockOpnameReport::class], fn($q) => $q->whereNotIn('status', ['reviewed', 'resolved', 'rejected']))
                ->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))
                ->count();
        }

        return view('livewire.employee.stock-opname-approval-inbox', compact('pendingLogs', 'historyLogs', 'stepCounts'));
    }
}
