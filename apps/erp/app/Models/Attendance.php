<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'employee_id',
        'outlet_id',
        'shift_name',
        'clock_in',
        'clock_out',
        'photo_path',
        'clock_out_photo_path',
        'proof_img',
        'notes',
        'lat_long',
        'status',
        'request_type',
        'approval_status',
        'pending_approver_role',
        'rule_code',
        'penalty_points',
        'overtime_hours',
        'overtime_notes',
        'nh_schedule_in',
        'nh_schedule_out',
        'nh_hourly_rate',
        'nh_rest_minutes',
        'tier1_approved_by',
        'tier1_approved_at',
        'tier2_approved_by',
        'tier2_approved_at',
    ];

    public function proceedToNextWorkflowStep($approverUser)
    {
        if (empty($this->rule_code)) {
            $this->approval_status = 'tier2_approved';
            $this->pending_approver_role = null;
            $this->save();
            return;
        }

        $currentRole = $this->pending_approver_role;

        if ($currentRole === 'manager' || $currentRole === 'hrd') {
            $this->tier1_approved_by = $approverUser->id;
            $this->tier1_approved_at = now();
        } elseif ($currentRole === 'owner') {
            $this->tier2_approved_by = $approverUser->id;
            $this->tier2_approved_at = now();
        }

        $currentStep = ApprovalWorkflow::where('rule_code', $this->rule_code)
            ->where('approver_role', $currentRole)
            ->first();

        $nextStep = null;
        if ($currentStep) {
            $nextStep = ApprovalWorkflow::where('rule_code', $this->rule_code)
                ->where('step_number', '>', $currentStep->step_number)
                ->orderBy('step_number', 'asc')
                ->first();
        }

        if ($nextStep) {
            $this->pending_approver_role = $nextStep->approver_role;
            $this->approval_status = 'tier1_approved';
        } else {
            $this->pending_approver_role = null;
            $this->approval_status = 'tier2_approved';
        }

        $this->save();

        if ($this->approval_status === 'tier2_approved') {
            $employee = $this->employee;
            if ($employee) {
                if ($this->status === 'leave') {
                    $employee->decrement('leave_balance');
                } elseif ($this->status === 'sick') {
                    $employee->decrement('renew_leave_balance');
                }
            }
        }
    }

    public function rejectWorkflow($approverUser)
    {
        $currentRole = $this->pending_approver_role;

        if ($currentRole === 'manager' || $currentRole === 'hrd') {
            $this->tier1_approved_by = $approverUser->id;
            $this->tier1_approved_at = now();
        } elseif ($currentRole === 'owner') {
            $this->tier2_approved_by = $approverUser->id;
            $this->tier2_approved_at = now();
        }

        $this->pending_approver_role = null;
        $this->approval_status = 'rejected';
        $this->save();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function approvedByTier1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tier1_approved_by');
    }

    public function approvedByTier2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tier2_approved_by');
    }

    public function revisions()
    {
        return $this->hasMany(AttendanceRevision::class, 'attendance_id')->orderBy('created_at', 'desc');
    }

    public function getProofFilesAttribute(): array
    {
        return $this->getProofImages();
    }

    public function getProofImages(): array
    {
        $val = $this->proof_img;
        if (empty($val)) return [];

        $rawFiles = \App\Livewire\Owner\AttendanceRecap::parseProofFiles($val);
        $cleanFiles = [];
        foreach ($rawFiles as $f) {
            $f = str_replace(['//', '\\'], '/', (string)$f);
            $f = ltrim($f, '/');
            if (!empty($f)) {
                $cleanFiles[] = $f;
            }
        }

        return array_values(array_unique($cleanFiles));
    }

    public function histories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AttendanceHistory::class)->orderBy('version_number', 'asc');
    }

    public function snapshotToHistory(string $reason, ?int $changedByUserId = null): void
    {
        // Gunakan lock/max version_number
        $lastVersion = $this->histories()->max('version_number') ?? 0;
        
        $this->histories()->create([
            'version_number'       => $lastVersion + 1,
            'clock_in'             => $this->clock_in ? \Carbon\Carbon::parse($this->clock_in)->setTimezone('Asia/Jakarta')->toDateTimeString() : null,
            'clock_out'            => $this->clock_out ? \Carbon\Carbon::parse($this->clock_out)->setTimezone('Asia/Jakarta')->toDateTimeString() : null,
            'shift_name'           => $this->shift_name,
            'status'               => $this->status,
            'overtime_hours'       => $this->overtime_hours,
            'overtime_notes'       => $this->overtime_notes,
            'photo_path'           => $this->photo_path,
            'clock_out_photo_path' => $this->clock_out_photo_path,
            'proof_img'            => is_array($this->proof_img) ? json_encode($this->proof_img) : $this->proof_img,
            'notes'                => $this->notes,
            'outlet_id'            => $this->outlet_id,
            'approval_status'      => $this->approval_status,
            'nh_schedule_in'       => $this->nh_schedule_in,
            'nh_schedule_out'      => $this->nh_schedule_out,
            'nh_hourly_rate'       => $this->nh_hourly_rate,
            'nh_rest_minutes'      => $this->nh_rest_minutes,
            'changed_by_user_id'   => $changedByUserId,
            'change_reason'        => $reason,
        ]);

        // Pertahankan maksimal hanya 3 versi (hapus versi terlama)
        $histories = $this->histories()->get();
        if ($histories->count() > 3) {
            $toDeleteCount = $histories->count() - 3;
            $histories->take($toDeleteCount)->each(fn($h) => $h->delete());
        }
    }
}
