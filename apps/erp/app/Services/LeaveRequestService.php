<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\NationalHoliday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * LeaveRequestService
 * Manajemen pengajuan cuti: buat, approve, reject, cancel, dan sinkronisasi ke absensi.
 */
class LeaveRequestService
{
    public function __construct(
        protected LeaveSettingService $settings,
        protected LeaveBalanceService $balance,
    ) {}

    /**
     * Buat pengajuan cuti baru.
     */
    public function create(int $employeeId, array $data): LeaveRequest
    {
        $type      = LeaveType::findOrFail($data['leave_type_id']);
        $startDate = Carbon::parse($data['start_date']);
        $endDate   = Carbon::parse($data['end_date']);
        $totalDays = $this->calculateWorkingDays($startDate, $endDate);

        // Selalu mulai dari step 0 (tahap pertama alur)
        $status = 'pending_step_0';

        return LeaveRequest::create([
            'employee_id'   => $employeeId,
            'leave_type_id' => $type->id,
            'start_date'    => $startDate->toDateString(),
            'end_date'      => $endDate->toDateString(),
            'total_days'    => $totalDays,
            'is_urgent'     => $data['is_urgent'] ?? false,
            'reason'        => $data['reason'] ?? null,
            'document_path' => $data['document_path'] ?? null,
            'status'        => $status,
        ]);
    }

    /**
     * Approve pengajuan oleh user pada step tertentu.
     */
    public function approveStep(int $requestId, int $userId, int $currentStepIndex, ?string $notes = null): LeaveRequest
    {
        return DB::transaction(function () use ($requestId, $userId, $currentStepIndex, $notes) {
            $request = LeaveRequest::findOrFail($requestId);

            // Simpan audit catatan approval
            $existingNotes = $request->manager_notes ? $request->manager_notes . "\n" : '';
            $user = \App\Models\User::find($userId);
            $roleLabel = $user ? ($user->name . ' [' . strtoupper($user->role) . ']') : 'Approver';

            $request->update([
                'manager_approval_by' => $userId,
                'manager_approval_at' => now(),
                'manager_notes'       => $existingNotes . "Step " . ($currentStepIndex + 1) . " Approved by {$roleLabel}" . ($notes ? ": {$notes}" : ''),
            ]);

            $nextStep = $this->settings->nextApprovalStep($currentStepIndex);

            if ($nextStep) {
                // Lanjut ke step berikutnya
                $nextStepIndex = $currentStepIndex + 1;
                $request->update(['status' => 'pending_step_' . $nextStepIndex]);
            } else {
                // Final Approval
                $request->update([
                    'status'            => 'approved',
                    'owner_approval_by' => $userId,
                    'owner_approval_at' => now(),
                ]);
                $this->applyToAttendanceAndBalance($request);
            }

            return $request->fresh();
        });
    }

    /**
     * Ambil pengajuan pending yang relevan untuk user tertentu berdasarkan jabatannya di alur.
     */
    public function getPendingApprovalsForUser($user, ?int $outletId = null)
    {
        if (!$user) return collect();

        $levels = $this->settings->approvalLevels();
        if (empty($levels)) return collect();

        $userRole  = strtolower($user->role);
        $userPosId = $user->employee ? $user->employee->position_id : null;
        $isOwner   = $user->isOwner() || $user->role === 'DEP DIREKTUR';

        // Cari step-step mana saja di alur di mana user ini menjadi approver
        $eligibleStepIndexes = [];
        foreach ($levels as $idx => $step) {
            if ($isOwner) {
                $eligibleStepIndexes[] = $idx;
                continue;
            }

            $type   = $step['type'] ?? 'role';
            $target = $step['target'] ?? '';

            if ($type === 'role' && strtolower($target) === $userRole) {
                $eligibleStepIndexes[] = $idx;
            } elseif ($type === 'position' && (int)$target === (int)$userPosId) {
                $eligibleStepIndexes[] = $idx;
            }
        }

        if (empty($eligibleStepIndexes)) {
            return collect();
        }

        $pendingStatuses = array_map(fn($idx) => 'pending_step_' . $idx, $eligibleStepIndexes);

        // Tambahkan backwards compatibility untuk status pending lama
        if ($isOwner) {
            $pendingStatuses[] = 'pending_owner';
            $pendingStatuses[] = 'pending_manager';
        }

        $query = LeaveRequest::with(['employee.user', 'employee.outlet', 'employee.position', 'leaveType'])
            ->whereIn('status', $pendingStatuses)
            ->orderBy('created_at');

        return $query->get();
    }



    /**
     * Tolak pengajuan.
     */
    public function reject(int $requestId, int $userId, string $role, string $reason): LeaveRequest
    {
        $request = LeaveRequest::findOrFail($requestId);
        $request->update([
            'status'            => 'rejected',
            "{$role}_approval_by" => $userId,
            "{$role}_approval_at" => now(),
            "{$role}_notes"       => $reason,
        ]);
        return $request->fresh();
    }

    /**
     * Batalkan pengajuan.
     */
    public function cancel(int $requestId, int $userId): LeaveRequest
    {
        return DB::transaction(function () use ($requestId, $userId) {
            $request = LeaveRequest::findOrFail($requestId);

            // Jika sudah applied ke absensi dan saldo, kembalikan saldo
            if ($request->status === 'approved' && $request->attendance_applied) {
                $type = $request->leaveType;
                if ($type->isAnnualPool()) {
                    $this->balance->credit(
                        $request->employee_id,
                        $request->leave_type_id,
                        $request->total_days,
                        'adjustment',
                        ['notes' => 'Pembatalan cuti #' . $request->id, 'processed_by' => $userId]
                    );
                }
                // Hapus record absensi yang dibuat dari cuti ini
                Attendance::where('leave_request_id', $request->id)->delete();
            }

            $request->update([
                'status'       => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
            ]);
            return $request->fresh();
        });
    }

    /**
     * Hitung hari kerja murni dalam rentang tanggal.
     * Exclude: Sabtu, Minggu, dan hari libur nasional (sesuai policy).
     */
    public function calculateWorkingDays(Carbon $startDate, Carbon $endDate): int
    {
        if ($startDate->gt($endDate)) {
            return 0;
        }

        // Di Mitra Subur Berkah, seluruh hari (termasuk Sabtu & Minggu) dianggap hari kerja potensial
        return (int) $startDate->diffInDays($endDate) + 1;
    }

    /**
     * Cek eligibilitas karyawan untuk mengajukan cuti.
     * Mengembalikan ['eligible' => bool, 'reason' => string|null]
     */
    public function checkEligibility(int $employeeId): array
    {
        $employee = Employee::find($employeeId);
        if (!$employee || !$employee->join_date) {
            return ['eligible' => false, 'reason' => 'Data karyawan tidak ditemukan.'];
        }

        $probationMonths = $this->settings->probationMonths();
        $joinDate        = Carbon::parse($employee->join_date);
        $monthsWorked    = $joinDate->diffInMonths(now());

        if ($monthsWorked < $probationMonths) {
            $remaining = $probationMonths - $monthsWorked;
            return [
                'eligible' => false,
                'reason'   => "Masih dalam masa probation. Hak cuti aktif dalam {$remaining} bulan lagi.",
            ];
        }

        return ['eligible' => true, 'reason' => null];
    }

    /**
     * Ambil pengajuan pending untuk diapprove oleh role tertentu.
     */
    public function getPendingApprovals(string $role, ?int $outletId = null)
    {
        $query = LeaveRequest::with(['employee.user', 'employee.outlet', 'leaveType'])
            ->where('status', 'pending_' . $role)
            ->orderBy('created_at');

        if ($outletId) {
            $query->whereHas('employee', fn($q) => $q->where('outlet_id', $outletId));
        }

        return $query->get();
    }

    /**
     * Apply cuti yang sudah final approved: debit saldo + buat record absensi.
     */
    protected function applyToAttendanceAndBalance(LeaveRequest $request): void
    {
        $type = $request->leaveType;

        // Debit saldo hanya untuk Pool 1 (annual), bukan special
        if ($type->isAnnualPool()) {
            $this->balance->debit(
                $request->employee_id,
                $request->leave_type_id,
                $request->total_days,
                'leave_usage',
                [
                    'leave_request_id' => $request->id,
                    'notes'            => "Penggunaan cuti ({$request->start_date} s/d {$request->end_date})",
                    'processed_by'     => $request->owner_approval_by ?? $request->manager_approval_by,
                ]
            );
        }

        // Buat record absensi dengan status 'leave' untuk setiap hari kerja dalam rentang
        $startDate      = Carbon::parse($request->start_date);
        $endDate        = Carbon::parse($request->end_date);
        $excludeWeekend = $this->settings->excludeWeekend();
        $excludeLibnas  = $this->settings->excludeNationalHoliday();

        $holidays = [];
        if ($excludeLibnas) {
            $holidays = NationalHoliday::whereBetween('date', [
                $startDate->toDateString(), $endDate->toDateString(),
            ])->pluck('date')->map(fn($d) => Carbon::parse($d)->toDateString())->toArray();
        }

        $period   = CarbonPeriod::create($startDate, $endDate);
        $employee = $request->employee;

        foreach ($period as $day) {
            if ($excludeWeekend && $day->isWeekend()) continue;
            if ($excludeLibnas && in_array($day->toDateString(), $holidays)) continue;

            // Skip jika sudah ada absensi pada hari ini
            $exists = Attendance::where('employee_id', $request->employee_id)
                ->whereDate('clock_in', $day->toDateString())
                ->exists();
            if ($exists) continue;

            Attendance::create([
                'employee_id'      => $request->employee_id,
                'outlet_id'        => $employee->outlet_id,
                'clock_in'         => $day->toDateString() . ' 08:00:00',
                'clock_out'        => $day->toDateString() . ' 17:00:00',
                'status'           => 'leave',
                'leave_request_id' => $request->id,
                'approval_status'  => 'approved',
                'notes'            => 'Cuti disetujui #' . $request->id,
            ]);
        }


        $request->update([
            'attendance_applied'    => true,
            'attendance_applied_at' => now(),
        ]);
    }
}
