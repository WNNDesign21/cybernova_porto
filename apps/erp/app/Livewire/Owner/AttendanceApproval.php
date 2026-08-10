<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;

class AttendanceApproval extends Component
{
    use WithPagination;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    // Tab: 'tier2'=menunggu persetujuan Owner | 'pending'=belum disetujui manager | 'approved'=sudah disetujui final | 'rejected'=absen ditolak
    public string $activeTab = 'tier2';

    // Search and Filters
    public string $searchTerm = '';
    public $filterDepartment = null;
    public $filterFromDate = null;
    public $filterToDate = null;
    public $filterMonth;
    public $filterYear;
    public $filterStatus = ''; // Filter jenis pengajuan absen (status)
    public $filterShift = '';  // Filter jenis shift

    // Bulk selection
    public array $selectedIds = [];
    public bool $selectAll = false;

    // Per Page pagination
    public int $perPage = 50;

    protected $queryString = [
        'perPage' => ['except' => 50],
        'activeTab' => ['except' => 'tier2'],
        'searchTerm' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterShift' => ['except' => ''],
    ];

    // Modal detail
    public bool $showDetailModal = false;
    public ?int $selectedAttendanceId = null;
    public string $notes = ''; // Approval/rejection notes

    // Take Over Approval flow
    public bool $showTakeoverConfirm = false;
    public bool $showTakeoverAction = false;
    public ?int $takeoverAttendanceId = null;
    public string $takeoverRejectReason = '';

    // Deferred Loading
    public bool $readyToLoad = false;

    public function loadData()
    {
        $this->readyToLoad = true;
    }

    public function mount()
    {
        $this->filterMonth = now()->month;
        $this->filterYear  = now()->year;

        if (request()->has('open_id')) {
            $openId = (int) request()->query('open_id');
            $att = Attendance::find($openId);
            if ($att) {
                $date = $att->clock_in ? \Carbon\Carbon::parse($att->clock_in) : \Carbon\Carbon::parse($att->created_at);
                $this->filterMonth = $date->month;
                $this->filterYear = $date->year;
                
                // Set tab active yang sesuai dengan status approval agar data ter-load di list page
                if ($att->approval_status === 'pending') {
                    $this->activeTab = 'pending';
                } elseif ($att->approval_status === 'tier1_approved') {
                    $this->activeTab = 'tier2';
                } elseif ($att->approval_status === 'tier2_approved') {
                    $this->activeTab = 'approved';
                } elseif ($att->approval_status === 'rejected') {
                    $this->activeTab = 'rejected';
                }
            }
            $this->readyToLoad = true;
            $this->openDetail($openId);
        }
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedIds = $this->getCurrentPageIds();
        } else {
            $this->selectedIds = [];
        }
    }

    private function getCurrentPageIds()
    {
        $list = match($this->activeTab) {
            'tier2'       => $this->pendingAttendances,
            'pending'     => $this->pendingManagerAttendances,
            'pending_hrd' => $this->pendingHrdAttendances,
            'approved'    => $this->approvedAttendances,
            'rejected'    => $this->rejectedAttendances,
            default       => collect(),
        };

        return collect($list->items())->pluck('id')->map(fn($id) => (string)$id)->toArray();
    }

    public function approveSelected()
    {
        if (empty($this->selectedIds)) {
            session()->flash('notify', ['message' => 'Pilih absensi terlebih dahulu!', 'type' => 'error']);
            return;
        }

        $count = 0;
        foreach ($this->selectedIds as $id) {
            $att = Attendance::find($id);
            if ($att && in_array($att->pending_approver_role, ['owner', '21'])) {
                $att->snapshotToHistory('Bulk Approval Owner', Auth::id());
                $att->proceedToNextWorkflowStep(Auth::user());
                $count++;
            }
        }

        $this->reset(['selectedIds', 'selectAll']);
        session()->flash('notify', ['message' => "Berhasil menyetujui final $count absensi.", 'type' => 'success']);
    }

    public function rejectSelected()
    {
        if (empty($this->selectedIds)) {
            session()->flash('notify', ['message' => 'Pilih absensi terlebih dahulu!', 'type' => 'error']);
            return;
        }

        $count = 0;
        foreach ($this->selectedIds as $id) {
            $att = Attendance::find($id);
            if ($att && in_array($att->pending_approver_role, ['owner', '21'])) {
                $att->snapshotToHistory('Bulk Rejection Owner', Auth::id());
                $att->rejectWorkflow(Auth::user());
                $count++;
            }
        }

        $this->reset(['selectedIds', 'selectAll']);
        session()->flash('notify', ['message' => "Berhasil menolak $count absensi.", 'type' => 'error']);
    }

    public function updatingActiveTab()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingPerPage()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingSearchTerm()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterMonth()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterYear()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterDepartment()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterFromDate()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterToDate()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterStatus()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    public function updatingFilterShift()
    {
        $this->resetPage();
        $this->reset(['selectedIds', 'selectAll']);
    }

    private function applyDateFilter($query)
    {
        $m = (int) $this->filterMonth;
        $y = (int) $this->filterYear;

        $query = $query->where(function ($q) use ($m, $y) {
            $q->where(function ($inner) use ($m, $y) {
                $inner->whereNotNull('attendances.clock_in')
                      ->whereMonth('attendances.clock_in', $m)
                      ->whereYear('attendances.clock_in', $y);
            })->orWhere(function ($inner) use ($m, $y) {
                $inner->whereNull('attendances.clock_in')
                      ->whereNotNull('attendances.clock_out')
                      ->whereMonth('attendances.clock_out', $m)
                      ->whereYear('attendances.clock_out', $y);
            })->orWhere(function ($inner) use ($m, $y) {
                $inner->whereNull('attendances.clock_in')
                      ->whereNull('attendances.clock_out')
                      ->whereMonth('attendances.created_at', $m)
                      ->whereYear('attendances.created_at', $y);
            });
        });

        if ($this->filterStatus) {
            $query = $query->where('attendances.status', $this->filterStatus);
        }

        if ($this->filterShift) {
            $query = $query->where('attendances.shift_name', $this->filterShift);
        }

        return $query;
    }

    // ─── Stats Computed Properties ────────────────────────────────────────

    public function getPendingOwnerCountProperty()
    {
        $query = Attendance::whereIn('pending_approver_role', ['owner', '21']);
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        return $this->applyDateFilter($query)->count();
    }

    public function getPendingManagerCountProperty()
    {
        $query = Attendance::where(function($q) {
            $q->whereIn('pending_approver_role', ['manager', '14', '22'])
              ->orWhere(function($inner) {
                  $inner->where('approval_status', 'pending')
                        ->where(function($sub) {
                            $sub->whereNull('pending_approver_role')
                                ->orWhere('pending_approver_role', '');
                        });
              });
        });
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        return $this->applyDateFilter($query)->count();
    }

    public function getPendingHrdCountProperty()
    {
        $query = Attendance::whereIn('pending_approver_role', ['hrd', '20']);
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        return $this->applyDateFilter($query)->count();
    }

    public function getApprovedFinalCountProperty()
    {
        $query = Attendance::where('approval_status', 'tier2_approved');
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        return $this->applyDateFilter($query)->count();
    }

    // New rejected count
    public function getRejectedCountProperty()
    {
        $query = Attendance::where('approval_status', 'rejected');
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        return $this->applyDateFilter($query)->count();
    }

    public function getLateCountProperty()
    {
        $query = Attendance::where('status', 'present');
        $query = $this->applyDateFilter($query);
        return $query->join('shifts', 'attendances.shift_name', '=', 'shifts.shift_name')
            ->whereRaw('TIME(attendances.clock_in) > TIME(ADDTIME(CONCAT(shifts.schedule_in, ":00"), "00:10:00"))')
            ->count();
    }

    // ─── Computed: antrean menunggu persetujuan Owner (tier2) ─────────────
    public function getPendingAttendancesProperty()
    {
        if (!$this->readyToLoad) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
        }

        $query = Attendance::whereIn('pending_approver_role', ['owner', '21']);
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        $query = $query->with([
            'employee.user',
            'employee.outlet',
            'employee.position',
            'outlet',
            'approvedByTier1',
            'approvedByTier2',
        ]);

        $query = $this->applyDateFilter($query);

        if (!empty($this->searchTerm)) {
            $query->whereHas('employee.user', function ($q) {
                $q->where('name', 'like', '%' . $this->searchTerm . '%');
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($this->perPage);
    }

    // ─── Computed: absensi pending (belum disetujui manager) ──────────────
    public function getPendingManagerAttendancesProperty()
    {
        if (!$this->readyToLoad) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
        }

        $query = Attendance::where(function($q) {
            $q->whereIn('pending_approver_role', ['manager', '14', '22'])
              ->orWhere(function($inner) {
                  $inner->where('approval_status', 'pending')
                        ->where(function($sub) {
                            $sub->whereNull('pending_approver_role')
                                ->orWhere('pending_approver_role', '');
                        });
              });
        });
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        $query = $query->with([
            'employee.user',
            'employee.outlet',
            'employee.position',
            'outlet',
            'approvedByTier1',
            'approvedByTier2',
        ]);

        $query = $this->applyDateFilter($query);

        if (!empty($this->searchTerm)) {
            $query->whereHas('employee.user', function ($q) {
                $q->where('name', 'like', '%' . $this->searchTerm . '%');
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($this->perPage);
    }

    // ─── Computed: absensi pending (belum disetujui hrd) ──────────────
    public function getPendingHrdAttendancesProperty()
    {
        if (!$this->readyToLoad) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
        }

        $query = Attendance::whereIn('pending_approver_role', ['hrd', '20']);
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        $query = $query->with([
            'employee.user',
            'employee.outlet',
            'employee.position',
            'outlet',
            'approvedByTier1',
            'approvedByTier2',
        ]);

        $query = $this->applyDateFilter($query);

        if (!empty($this->searchTerm)) {
            $query->whereHas('employee.user', function ($q) {
                $q->where('name', 'like', '%' . $this->searchTerm . '%');
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($this->perPage);
    }

    // ─── Computed: absensi sudah disetujui final (tier2) dengan filter ────
    public function getApprovedAttendancesProperty()
    {
        if (!$this->readyToLoad) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
        }

        $query = Attendance::where('approval_status', 'tier2_approved');
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }

        $query = $query->with([
            'employee.user',
            'employee.outlet',
            'employee.position',
            'outlet',
            'approvedByTier1',
            'approvedByTier2',
        ]);

        $query = $this->applyDateFilter($query);

        if (!empty($this->searchTerm)) {
            $query->whereHas('employee.user', function ($q) {
                $q->where('name', 'like', '%' . $this->searchTerm . '%');
            });
        }

        return $query->orderBy('tier2_approved_at', 'desc')->paginate($this->perPage);
    }

        // New computed: rejected attendances list
    public function getRejectedAttendancesProperty()
    {
        if (!$this->readyToLoad) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->perPage);
        }
        $query = Attendance::where('approval_status', 'rejected');
        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q){ $q->where('department_id', $this->filterDepartment); });
        }
        if ($this->filterFromDate && $this->filterToDate) {
            $query->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate]);
        }
        $query = $this->applyDateFilter($query);
        if (!empty($this->searchTerm)) {
            $query->whereHas('employee.user', function ($q) { $q->where('name', 'like', '%' . $this->searchTerm . '%'); });
        }
        return $query->orderBy('created_at', 'desc')->paginate($this->perPage);
    }

    public function getSelectedAttendanceProperty()
    {
        if (! $this->selectedAttendanceId) return null;

        return Attendance::with([
            'employee.user',
            'employee.outlet',
            'employee.position',
            'outlet',
            'approvedByTier1',
            'approvedByTier2',
        ])->find($this->selectedAttendanceId);
    }

    // ─── Actions ──────────────────────────────────────────────────────────

    public function openDetail(int $id): void
    {
        $this->selectedAttendanceId = $id;
        $this->notes = '';
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedAttendanceId = null;
        $this->notes = '';
    }

    public function approve(int $id): void
    {
        $attendance = Attendance::findOrFail($id);

        if ($this->notes) {
            $attendance->notes = $attendance->notes ? $attendance->notes . ' | ' . $this->notes : $this->notes;
        }
        $attendance->proceedToNextWorkflowStep(Auth::user());
        session()->flash('notify', [
            'message' => 'Absensi disetujui final. Upah harian dihitung.',
            'type'    => 'success',
        ]);
        $this->closeDetail();
    }

    public function reject(int $id): void
    {
        $this->validate([
            'notes' => 'required|min:3'
        ], [
            'notes.required' => 'Keterangan penolakan wajib diisi.',
            'notes.min' => 'Keterangan penolakan minimal 3 karakter.'
        ]);

        $attendance = Attendance::findOrFail($id);

        $attendance->notes = $attendance->notes ? $attendance->notes . ' | ' . $this->notes : $this->notes;
        $attendance->rejectWorkflow(Auth::user());
        session()->flash('notify', [
            'message' => 'Absensi ditolak. Upah harian hangus.',
            'type'    => 'error',
        ]);
        $this->closeDetail();
    }

    public function cancelApproval(int $id): void
    {
        $attendance = Attendance::findOrFail($id);

        if (in_array($attendance->approval_status, ['tier2_approved', 'rejected'])) {
            $attendance->update([
                'approval_status'   => 'tier1_approved',
                'pending_approver_role' => 'owner',
                'tier2_approved_by' => null,
                'tier2_approved_at' => null,
            ]);
            session()->flash('notify', [
                'message' => 'Persetujuan dibatalkan dan dikembalikan ke antrean pending.',
                'type'    => 'success',
            ]);
            $this->closeDetail();
        }
    }

    // ─── Take Over Approval (bypass Tier 1) ───────────────────────────────

    public function initiateTakeover(int $id): void
    {
        $this->takeoverAttendanceId = $id;
        $this->takeoverRejectReason = '';
        $this->showTakeoverConfirm = true;
    }

    public function confirmTakeover(): void
    {
        $this->showTakeoverConfirm = false;
        $this->showTakeoverAction = true;
    }

    public function cancelTakeover(): void
    {
        $this->showTakeoverConfirm = false;
        $this->showTakeoverAction = false;
        $this->takeoverAttendanceId = null;
        $this->takeoverRejectReason = '';
    }

    public function takeoverApprove(): void
    {
        $attendance = Attendance::findOrFail($this->takeoverAttendanceId);
        $attendance->snapshotToHistory('Take Over Approval (Disetujui Owner)', Auth::id());

        $attendance->update([
            'approval_status'       => 'tier2_approved',
            'pending_approver_role' => null,
            'tier1_approved_by'     => null,
            'tier1_approved_at'     => null,
            'tier2_approved_by'     => Auth::id(),
            'tier2_approved_at'     => now(),
        ]);
        
        $employee = $attendance->employee;
        if ($employee) {
            if ($attendance->status === 'leave') {
                $employee->decrement('leave_balance');
            } elseif ($attendance->status === 'sick') {
                $employee->decrement('renew_leave_balance');
            }
        }

        session()->flash('notify', [
            'message' => '⚡ Take Over Approval berhasil. Absensi disetujui final oleh Owner/Direktur.',
            'type'    => 'success',
        ]);
        $this->cancelTakeover();
        $this->closeDetail();
    }

    public function takeoverReject(): void
    {
        $this->validate([
            'takeoverRejectReason' => 'required|min:5',
        ], [
            'takeoverRejectReason.required' => 'Keterangan penolakan wajib diisi.',
            'takeoverRejectReason.min'      => 'Keterangan penolakan minimal 5 karakter.',
        ]);

        $attendance = Attendance::findOrFail($this->takeoverAttendanceId);
        $attendance->snapshotToHistory('Take Over Rejection (Ditolak Owner)', Auth::id());

        $existingNotes = $attendance->notes ?? '';
        $rejectNote    = '[TAKE OVER REJECT] ' . $this->takeoverRejectReason;
        $finalNotes    = $existingNotes ? $existingNotes . ' | ' . $rejectNote : $rejectNote;

        $attendance->update([
            'approval_status'       => 'rejected',
            'pending_approver_role' => null,
            'tier1_approved_by'     => null,
            'tier1_approved_at'     => null,
            'tier2_approved_by'     => Auth::id(),
            'tier2_approved_at'     => now(),
            'notes'                 => $finalNotes,
        ]);

        session()->flash('notify', [
            'message' => '⚡ Take Over Rejection berhasil. Absensi ditolak final oleh Owner/Direktur.',
            'type'    => 'error',
        ]);
        $this->cancelTakeover();
        $this->closeDetail();
    }

    public function render()
    {
        return view('livewire.owner.attendance-approval', [
            'departments' => \App\Models\Department::orderBy('name')->get(),
            'shifts' => \App\Models\Shift::orderBy('shift_name')->get(),
        ]);
    }
}
