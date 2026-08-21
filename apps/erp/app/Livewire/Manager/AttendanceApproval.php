<?php

namespace App\Livewire\Manager;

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

    public $isAuthorized = false;
    public $isSalesManager = false;
    public $isHRD = false;
    public $filterOvertime = false;
    
    // Tab states
    public string $activeTab = 'pending'; // 'pending', 'dayoff', 'history'
    public string $historyFilter = 'all'; // 'all', 'approved', 'rejected'

    // Search and filters
    public string $searchTerm = '';
    public $filterDepartment = null;
    public $filterFromDate = null;
    public $filterToDate = null;
    public $filterMonth;
    public $filterYear;
    public $filterShift = ''; // Filter by shift name

    // Bulk action states
    public array $selectedIds = [];
    public bool $selectAll = false;
    public string $bulkNote = '';
    public int $perPage = 9;

    // Modal detail
    public bool $showDetailModal = false;
    public ?int $selectedAttendanceId = null;
    public string $rejectReason = '';

    public function mount()
    {
        $user = Auth::user();
        $employee = $user->employee;
        if (!$employee) {
            return redirect()->route('login');
        }
        
        $this->isAuthorized = $user->hasAccess('approvals_attendance');
        $this->isSalesManager = ($user->role === 'DEP SALES MANAGER AREA');
        $this->isHRD = ($user->role === 'DEP HRD');
        
        $this->filterMonth = now()->month;
        $this->filterYear  = now()->year;

        if (request()->has('open_id')) {
            $this->openDetail(request()->query('open_id'));
        }
    }

    public function updatingFilterOvertime() { $this->resetPage(); }
    public function updatingActiveTab() { $this->resetPage(); }
    public function updatingHistoryFilter() { $this->resetPage(); }
    public function updatingSearchTerm() { $this->resetPage(); }
    public function updatingFilterDepartment() { $this->resetPage(); }
    public function updatingFilterFromDate() { $this->resetPage(); }
    public function updatingFilterToDate() { $this->resetPage(); }
    public function updatingFilterMonth() { $this->resetPage(); }
    public function updatingFilterYear() { $this->resetPage(); }
    public function updatingPerPage() { $this->resetPage(); }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedIds = $this->pending_attendances->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedIds = [];
        }
    }

    private function applyFilters($query)
    {
        if (!empty($this->searchTerm)) {
            $query->whereHas('employee.user', function ($q) {
                $q->where('name', 'like', '%' . $this->searchTerm . '%');
            });
        }

        if (!empty($this->filterDepartment)) {
            $query->whereHas('employee.position', function($q) {
                $q->where('department_id', $this->filterDepartment);
            });
        }

        if (!empty($this->filterShift)) {
            $query->where('shift_name', $this->filterShift);
        }

        if ($this->filterFromDate && $this->filterToDate) {
            $query->where(function($q) {
                $q->whereBetween('clock_in', [$this->filterFromDate, $this->filterToDate])
                  ->orWhere(function($sub) {
                      $sub->whereNull('clock_in')
                          ->whereBetween('created_at', [$this->filterFromDate, $this->filterToDate]);
                  });
            });
        } elseif ($this->filterMonth && $this->filterYear) {
            $query->where(function ($q) {
                $q->where(function ($inner) {
                    $inner->whereMonth('clock_in', (int) $this->filterMonth)
                          ->whereYear('clock_in', (int) $this->filterYear);
                })->orWhere(function ($inner) {
                    $inner->whereNull('clock_in')
                          ->whereMonth('created_at', (int) $this->filterMonth)
                          ->whereYear('created_at', (int) $this->filterYear);
                });
            });
        }

        return $query;
    }

    private function checkAuthorizedRole($user, $approverRole)
    {
        $positionId = $user->employee->position_id ?? null;
        if ($approverRole == $positionId) {
            return true;
        }
        if ($approverRole === 'hrd' && $positionId == 20) {
            return true;
        }
        if ($approverRole === 'manager' && in_array($positionId, [14, 22])) {
            return true;
        }
        return false;
    }

    public function getPendingAttendancesProperty()
    {
        if (!$this->isAuthorized) {
            return collect([]);
        }

        $positionId = Auth::user()->employee->position_id ?? null;
        $roles = [$positionId];
        if ($positionId == 20) {
            $roles[] = 'hrd';
        }
        if (in_array($positionId, [14, 22])) {
            $roles[] = 'manager';
        }

        if ($this->activeTab === 'history') {
            $query = Attendance::where(function($q) {
                $q->where('tier1_approved_by', Auth::user()->id)
                  ->orWhere('tier2_approved_by', Auth::user()->id);
            })->with(['employee.user', 'employee.position', 'employee.outlet']);

            if ($this->historyFilter === 'approved') {
                $query->whereIn('approval_status', ['tier1_approved', 'tier2_approved']);
            } elseif ($this->historyFilter === 'rejected') {
                $query->where('approval_status', 'rejected');
            }

            $query = $this->applyFilters($query);

            return $query->orderBy('updated_at', 'desc')->paginate((int)$this->perPage);
        }
 
        $query = Attendance::whereIn('pending_approver_role', $roles)
            ->with(['employee.user', 'employee.position', 'employee.outlet']);
 
        if ($this->activeTab === 'dayoff') {
            $query->where('status', 'dayoff');
        } else {
            $query->where('status', '!=', 'dayoff');
        }
 
        if ($this->filterOvertime) {
            $query->where('overtime_hours', '>', 0);
        }
 
        $query = $this->applyFilters($query);
 
        return $query->orderBy('created_at', 'desc')->paginate((int)$this->perPage);
    }

    public function getAllPendingCountProperty()
    {
        if (!$this->isAuthorized) {
            return 0;
        }
        $positionId = Auth::user()->employee->position_id ?? null;
        $roles = [$positionId];
        if ($positionId == 20) {
            $roles[] = 'hrd';
        }
        if (in_array($positionId, [14, 22])) {
            $roles[] = 'manager';
        }
        $query = Attendance::whereIn('pending_approver_role', $roles)->where('status', '!=', 'dayoff');
        $query = $this->applyFilters($query);
        return $query->count();
    }

    public function getDayoffPendingCountProperty()
    {
        if (!$this->isAuthorized) {
            return 0;
        }
        $positionId = Auth::user()->employee->position_id ?? null;
        $roles = [$positionId];
        if ($positionId == 20) {
            $roles[] = 'hrd';
        }
        if (in_array($positionId, [14, 22])) {
            $roles[] = 'manager';
        }
        $query = Attendance::whereIn('pending_approver_role', $roles)->where('status', 'dayoff');
        $query = $this->applyFilters($query);
        return $query->count();
    }

    public function getHistoryCountProperty()
    {
        if (!$this->isAuthorized) {
            return 0;
        }
        $query = Attendance::where(function($q) {
            $q->where('tier1_approved_by', Auth::user()->id)
              ->orWhere('tier2_approved_by', Auth::user()->id);
        });
        $query = $this->applyFilters($query);
        return $query->count();
    }

    public function getOvertimePendingCountProperty()
    {
        if (!$this->isAuthorized) {
            return 0;
        }
        $positionId = Auth::user()->employee->position_id ?? null;
        $roles = [$positionId];
        if ($positionId == 20) {
            $roles[] = 'hrd';
        }
        if (in_array($positionId, [14, 22])) {
            $roles[] = 'manager';
        }
        $query = Attendance::whereIn('pending_approver_role', $roles)->where('status', '!=', 'dayoff')->where('overtime_hours', '>', 0);
        $query = $this->applyFilters($query);
        return $query->count();
    }

    public function bulkApprove()
    {
        if (empty($this->selectedIds)) {
            session()->flash('notify', ['message' => 'Pilih minimal satu absensi untuk diproses.', 'type' => 'error']);
            return;
        }

        $user = Auth::user();
        if (!$user->hasAccess('approvals_attendance')) {
            session()->flash('notify', ['message' => 'Anda tidak memiliki hak akses untuk menyetujui absensi.', 'type' => 'error']);
            return;
        }

        $processedCount = 0;
        foreach ($this->selectedIds as $id) {
            $attendance = Attendance::find($id);
            if ($attendance && $this->checkAuthorizedRole($user, $attendance->pending_approver_role)) {
                if (!empty($this->bulkNote)) {
                    $attendance->update(['notes' => $this->bulkNote]);
                }
                $attendance->proceedToNextWorkflowStep($user);
                $processedCount++;
            }
        }

        $this->selectedIds = [];
        $this->selectAll = false;
        $this->bulkNote = '';
        session()->flash('notify', ['message' => "$processedCount absensi berhasil disetujui secara masal.", 'type' => 'success']);
    }

    public function bulkReject()
    {
        if (empty($this->selectedIds)) {
            session()->flash('notify', ['message' => 'Pilih minimal satu absensi untuk diproses.', 'type' => 'error']);
            return;
        }

        $user = Auth::user();
        if (!$user->hasAccess('approvals_attendance')) {
            session()->flash('notify', ['message' => 'Anda tidak memiliki hak akses untuk menolak absensi.', 'type' => 'error']);
            return;
        }

        $processedCount = 0;
        foreach ($this->selectedIds as $id) {
            $attendance = Attendance::find($id);
            if ($attendance && $this->checkAuthorizedRole($user, $attendance->pending_approver_role)) {
                if (!empty($this->bulkNote)) {
                    $attendance->update(['notes' => '[DITOLAK] ' . $this->bulkNote]);
                }
                $attendance->rejectWorkflow($user);
                $processedCount++;
            }
        }

        $this->selectedIds = [];
        $this->selectAll = false;
        $this->bulkNote = '';
        session()->flash('notify', ['message' => "$processedCount absensi berhasil ditolak secara masal.", 'type' => 'error']);
    }

    public function approve($id)
    {
        $user = Auth::user();
        if (!$user->hasAccess('approvals_attendance')) {
            session()->flash('notify', ['message' => 'Anda tidak memiliki hak akses untuk menyetujui absensi.', 'type' => 'error']);
            return;
        }

        $attendance = Attendance::findOrFail($id);
        $canApprove = $this->checkAuthorizedRole($user, $attendance->pending_approver_role);

        if ($canApprove) {
            $attendance->proceedToNextWorkflowStep($user);
            session()->flash('notify', ['message' => 'Absensi disetujui.', 'type' => 'success']);
            $this->closeDetail();
        } else {
            session()->flash('notify', ['message' => 'Anda tidak berwenang memproses persetujuan tingkat ini.', 'type' => 'error']);
        }
    }

    public function reject($id, string $reason = '')
    {
        $user = Auth::user();
        if (!$user->hasAccess('approvals_attendance')) {
            session()->flash('notify', ['message' => 'Anda tidak memiliki hak akses untuk menolak absensi.', 'type' => 'error']);
            return;
        }

        $attendance = Attendance::findOrFail($id);
        $canReject = $this->checkAuthorizedRole($user, $attendance->pending_approver_role);

        if ($canReject) {
            $reason = $reason ?: $this->rejectReason;
            if (!empty($reason)) {
                $attendance->update(['notes' => '[DITOLAK] ' . $reason]);
            }
            $attendance->rejectWorkflow($user);
            $this->rejectReason = '';
            session()->flash('notify', ['message' => 'Absensi ditolak. Upah harian karyawan akan dihanguskan.', 'type' => 'error']);
            $this->closeDetail();
        } else {
            session()->flash('notify', ['message' => 'Anda tidak berwenang memproses persetujuan tingkat ini.', 'type' => 'error']);
        }
    }

    public function rejectOvertime($id)
    {
        $user = Auth::user();
        if (!$user->hasAccess('approvals_attendance')) {
            session()->flash('notify', ['message' => 'Anda tidak memiliki hak akses untuk menolak lembur.', 'type' => 'error']);
            return;
        }

        $attendance = Attendance::findOrFail($id);
        $canRejectOvertime = $this->checkAuthorizedRole($user, $attendance->pending_approver_role);

        if ($canRejectOvertime) {
            $originalNotes = $attendance->overtime_notes;
            $originalHours = $attendance->overtime_hours;
            $attendance->update([
                'overtime_hours' => 0.0,
                'overtime_notes' => '[Lembur Ditolak] (Asal: ' . $originalHours . ' Jam, Catatan: ' . $originalNotes . ')',
            ]);
            $attendance->proceedToNextWorkflowStep($user);
            session()->flash('notify', ['message' => 'Absensi disetujui, tetapi pengajuan lembur ditolak.', 'type' => 'success']);
            $this->closeDetail();
        } else {
            session()->flash('notify', ['message' => 'Anda tidak berwenang memproses persetujuan tingkat ini.', 'type' => 'error']);
        }
    }

    public function openDetail(int $id): void
    {
        $this->selectedAttendanceId = $id;
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedAttendanceId = null;
        $this->rejectReason = '';
    }

    public function getSelectedAttendanceProperty()
    {
        if (!$this->selectedAttendanceId) return null;

        return Attendance::with([
            'employee.user',
            'employee.outlet',
            'employee.position',
            'outlet',
            'approvedByTier1',
            'approvedByTier2',
        ])->find($this->selectedAttendanceId);
    }

    public function render()
    {
        return view('livewire.manager.attendance-approval', [
            'departments' => \App\Models\Department::orderBy('name')->get(),
            'shifts' => \App\Models\Shift::orderBy('shift_name')->get(),
        ]);
    }
}
