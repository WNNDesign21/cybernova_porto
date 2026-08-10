<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveRequest extends Model
{
    protected $fillable = [
        'employee_id', 'leave_type_id',
        'start_date', 'end_date', 'total_days', 'is_urgent', 'reason', 'document_path',
        'status',
        'manager_approval_by', 'manager_approval_at', 'manager_notes',
        'owner_approval_by', 'owner_approval_at', 'owner_notes',
        'attendance_applied', 'attendance_applied_at',
        'cancelled_at', 'cancelled_by',
    ];

    protected $casts = [
        'start_date'            => 'date',
        'end_date'              => 'date',
        'is_urgent'             => 'boolean',
        'attendance_applied'    => 'boolean',
        'manager_approval_at'   => 'datetime',
        'owner_approval_at'     => 'datetime',
        'attendance_applied_at' => 'datetime',
        'cancelled_at'          => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function managerApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approval_by');
    }

    public function ownerApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_approval_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LeaveTransaction::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Scope: pengajuan yang sudah diapprove final */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /** Scope: pending di level tertentu */
    public function scopePendingFor($query, string $role)
    {
        return $query->where('status', 'pending_' . $role);
    }

    /** Cek apakah request ini aktif pada tanggal tertentu */
    public function isActiveOn(string $date): bool
    {
        return $this->status === 'approved'
            && $this->start_date->toDateString() <= $date
            && $this->end_date->toDateString() >= $date;
    }

    /** Label status yang human-readable */
    public function getStatusLabelAttribute(): string
    {
        if (preg_match('/pending_step_(\d+)/', $this->status, $matches)) {
            $stepNum = ((int)$matches[1]) + 1;
            $levels = app(\App\Services\LeaveSettingService::class)->approvalLevels();
            $stepLabel = $levels[$matches[1]]['label'] ?? ("Tahap " . $stepNum);
            return "Menunggu Approval: " . $stepLabel;
        }

        return match($this->status) {
            'pending_manager' => 'Menunggu Approval Manager',
            'pending_owner'   => 'Menunggu Approval Owner',
            'approved'        => 'Disetujui',
            'rejected'        => 'Ditolak',
            'cancelled'       => 'Dibatalkan',
            default           => $this->status,
        };
    }


    /** Badge color untuk UI */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending_manager', 'pending_owner' => 'amber',
            'approved'                         => 'emerald',
            'rejected'                         => 'rose',
            'cancelled'                        => 'slate',
            default                            => 'slate',
        };
    }
}
