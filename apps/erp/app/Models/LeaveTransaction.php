<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveTransaction extends Model
{
    protected $fillable = [
        'employee_id', 'leave_type_id', 'leave_balance_id', 'leave_request_id',
        'transaction_type', 'source_type', 'amount',
        'balance_before', 'balance_after',
        'reference_month', 'reference_year',
        'notes', 'processed_by',
    ];

    protected $casts = [
        'amount'         => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after'  => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function leaveBalance(): BelongsTo
    {
        return $this->belongsTo(LeaveBalance::class);
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /** Label human-readable untuk source_type */
    public function getSourceLabelAttribute(): string
    {
        return match($this->source_type) {
            'hk_conversion' => 'Konversi Kelebihan HK',
            'manual_hrd'    => 'Penambahan Manual HRD',
            'annual_reset'  => 'Reset Tahunan',
            'expiry'        => 'Hangus (Kadaluarsa)',
            'leave_usage'   => 'Penggunaan Cuti',
            'upmk_payout'   => 'Pencairan UPMK',
            'adjustment'    => 'Koreksi Manual',
            'opening'       => 'Saldo Awal',
            default         => $this->source_type,
        };
    }
}
