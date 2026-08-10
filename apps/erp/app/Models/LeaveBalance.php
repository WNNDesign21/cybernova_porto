<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveBalance extends Model
{
    protected $fillable = [
        'employee_id', 'leave_type_id', 'year',
        'opening_balance', 'earned_balance', 'used_balance',
        'adjusted_balance', 'expired_balance', 'notes',
    ];

    protected $casts = [
        'opening_balance'  => 'decimal:2',
        'earned_balance'   => 'decimal:2',
        'used_balance'     => 'decimal:2',
        'adjusted_balance' => 'decimal:2',
        'expired_balance'  => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LeaveTransaction::class);
    }

    /**
     * Saldo tersedia saat ini (computed).
     * = opening + earned + adjusted - used
     */
    public function getCurrentBalanceAttribute(): float
    {
        return (float)$this->opening_balance
            + (float)$this->earned_balance
            + (float)$this->adjusted_balance
            - (float)$this->used_balance;
    }

    /**
     * Scope: untuk karyawan tertentu di tahun tertentu
     */
    public function scopeForEmployee($query, int $employeeId, int $year)
    {
        return $query->where('employee_id', $employeeId)->where('year', $year);
    }
}
