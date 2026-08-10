<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveHkConversion extends Model
{
    protected $fillable = [
        'employee_id', 'reference_month', 'reference_year',
        'allocated_hk', 'actual_hk_worked', 'excess_hk', 'converted_days',
        'days_to_leave', 'days_to_cash', 'cash_amount', 'expiry_date',
        'status', 'reviewed_by', 'reviewed_at', 'review_notes', 'leave_transaction_id',
    ];

    protected $casts = [
        'converted_days' => 'decimal:2',
        'days_to_leave'  => 'decimal:2',
        'days_to_cash'   => 'decimal:2',
        'cash_amount'    => 'decimal:2',
        'expiry_date'    => 'date',
        'reviewed_at'    => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function leaveTransaction(): BelongsTo
    {
        return $this->belongsTo(LeaveTransaction::class);
    }

    /** Scope: hanya yang menunggu review */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /** Nama bulan referensi yang human-readable */
    public function getPeriodLabelAttribute(): string
    {
        return \Carbon\Carbon::create($this->reference_year, $this->reference_month, 1)
            ->translatedFormat('F Y');
    }
}
