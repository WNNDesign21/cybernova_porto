<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceHistory extends Component
{
    use WithPagination;

    public $month;
    public $year;
    public $status = '';
    public $approvalStatus = '';

    // Detail Modal State
    public $showDetailModal = false;
    public $selectedAttendance = null;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    public $availableApprovers = [];
    public $selectedApproverPhone = '';
    public $approverRoleLabel = '';

    private function cleanPhone($phone)
    {
        if (empty($phone)) return '';
        $cleaned = preg_replace('/[^0-9]/', '', $phone);
        // If it starts with 0, replace with 62
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62' . substr($cleaned, 1);
        }
        return $cleaned;
    }

    public function showDetail($id)
    {
        $this->selectedAttendance = Attendance::with(['approvedByTier1', 'approvedByTier2'])->find($id);
        if ($this->selectedAttendance) {
            $this->availableApprovers = [];
            $this->selectedApproverPhone = '';
            
            $isT1Approved = !empty($this->selectedAttendance->tier1_approved_at) || in_array($this->selectedAttendance->approval_status, ['tier1_approved', 'tier2_approved', 'rejected']);
            $isFinished = in_array($this->selectedAttendance->approval_status, ['tier2_approved', 'rejected']);

            if (!$isFinished) {
                $currentStepNumber = $isT1Approved ? 2 : 1;
                
                $rCode = $this->selectedAttendance->rule_code;
                if (empty($rCode)) {
                    $rCode = $this->selectedAttendance->status === 'present' ? 'present_normal' : $this->selectedAttendance->status;
                }
                
                $wf = \App\Models\ApprovalWorkflow::where('rule_code', $rCode)->where('step_number', $currentStepNumber)->first();
                
                $currentRole = null;
                if ($wf) {
                    $currentRole = $wf->approver_role;
                } else {
                    $currentRole = $currentStepNumber === 1 ? 'manager' : 'owner';
                }

                $managerQuery = function($q) {
                    $q->whereHas('user', function($u) {
                        $u->where('role', 'DEP SALES MANAGER AREA');
                    })->whereHas('position', function($p) {
                        $p->where('title', 'LIKE', '%Manager sales%')
                          ->orWhere('title', 'LIKE', '%sales manager%');
                    });
                };

                $hrdQuery = function($q) {
                    $q->whereHas('user', function($u) {
                        $u->where('role', 'DEP HRD');
                    })->whereHas('position', function($p) {
                        $p->where('title', 'LIKE', '%Admin data entry%')
                          ->orWhere('title', 'LIKE', '%HRD%');
                    });
                };

                $approvers = collect();

                if ($currentRole === 'manager') {
                    $this->approverRoleLabel = 'Manager';
                    $approvers = Employee::where('outlet_id', $this->selectedAttendance->outlet_id)
                        ->where('is_active', true)
                        ->where($managerQuery)
                        ->with('user')
                        ->get();

                    if ($approvers->isEmpty()) {
                        $approvers = Employee::where('is_active', true)->where($managerQuery)->with('user')->get();
                    }
                } elseif ($currentRole === 'hrd') {
                    $this->approverRoleLabel = 'HRD';
                    $approvers = Employee::where('is_active', true)->where($hrdQuery)->with('user')->get();
                } elseif ($currentRole === 'owner') {
                    $this->approverRoleLabel = 'Owner';
                    $approvers = Employee::where('is_active', true)->whereHas('user', function($q) {
                        $q->where('role', 'owner');
                    })->with('user')->get();
                } else {
                    $this->approverRoleLabel = strtoupper($currentRole);
                    $approversManager = Employee::where('is_active', true)->where($managerQuery)->with('user')->get();
                    $approversHRD = Employee::where('is_active', true)->where($hrdQuery)->with('user')->get();
                    $approvers = $approversManager->merge($approversHRD);
                }

                foreach ($approvers as $appr) {
                    if (!empty($appr->phone_number)) {
                        $this->availableApprovers[] = [
                            'name' => $appr->user->name,
                            'phone' => $this->cleanPhone($appr->phone_number)
                        ];
                    }
                }
            }

            if (count($this->availableApprovers) > 0) {
                $this->selectedApproverPhone = $this->availableApprovers[0]['phone'];
            }

            $this->showDetailModal = true;
        }
    }

    public function closeDetail()
    {
        $this->showDetailModal = false;
        $this->selectedAttendance = null;
        $this->availableApprovers = [];
        $this->selectedApproverPhone = '';
        $this->approverRoleLabel = '';
    }

    public function cancelRequest($id)
    {
        $user = Auth::user();
        $employee = Employee::ensureEmployeeRecordForUser($user);
        if (!$employee) return;

        $attendance = Attendance::where('employee_id', $employee->id)->findOrFail($id);

        // Can only cancel if not approved finally (i.e. approval_status is pending or tier1_approved)
        if (!in_array($attendance->approval_status, ['pending', 'tier1_approved'])) {
            session()->flash('error', 'Pengajuan sudah diproses, tidak bisa dibatalkan.');
            return;
        }

        // Find the latest revision for this attendance (if it was a revision/edit of an approved attendance)
        $latestRevision = \App\Models\AttendanceRevision::where('attendance_id', $attendance->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($latestRevision) {
            // Restore previous values
            $attendance->update([
                'clock_in' => $latestRevision->clock_in,
                'clock_out' => $latestRevision->clock_out,
                'shift_name' => $latestRevision->shift_name,
                'outlet_id' => $latestRevision->outlet_id,
                'status' => $latestRevision->status,
                'notes' => $latestRevision->notes,
                'approval_status' => 'tier2_approved', // Restore back to approved status
                'pending_approver_role' => null,
            ]);
            // Delete the revision we rolled back to
            $latestRevision->delete();
        } else {
            // If it was a brand new pengajuan, delete it
            $attendance->delete();
        }

        session()->flash('success', 'Pengajuan berhasil dibatalkan.');
        $this->closeDetail();
    }

    public function mount()
    {
        $this->month = Carbon::now()->month;
        $this->year = Carbon::now()->year;
    }

    public function updatingMonth()
    {
        $this->resetPage();
    }

    public function updatingYear()
    {
        $this->resetPage();
    }

    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function updatingApprovalStatus()
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();
        $employee = Employee::ensureEmployeeRecordForUser($user);

        if (!$employee) {
            return view('livewire.employee.attendance-history', [
                'attendances' => collect([])
            ]);
        }

        $query = Attendance::where('employee_id', $employee->id);

        if ($this->month && $this->year) {
            $query->where(function($q) {
                $q->where(function($inner) {
                    $inner->whereMonth('clock_in', $this->month)
                          ->whereYear('clock_in', $this->year);
                })->orWhere(function($inner) {
                    $inner->whereNull('clock_in')
                          ->whereMonth('created_at', $this->month)
                          ->whereYear('created_at', $this->year);
                });
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->approvalStatus !== '') {
            if ($this->approvalStatus === 'approved') {
                $query->where('approval_status', 'tier2_approved');
            } elseif ($this->approvalStatus === 'rejected') {
                $query->where('approval_status', 'rejected');
            } elseif ($this->approvalStatus === 'pending') {
                $query->whereIn('approval_status', ['pending', 'tier1_approved']);
            }
        }

        $attendances = $query->orderByRaw('COALESCE(clock_in, created_at) DESC')->paginate(10);

        return view('livewire.employee.attendance-history', [
            'attendances' => $attendances
        ]);
    }
}
