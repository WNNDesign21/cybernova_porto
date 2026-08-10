<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveAnnualReset extends Model
{
    protected $fillable = [
        'reset_year', 'processed_at', 'processed_by',
        'total_employees', 'total_days_expired', 'summary_json',
    ];

    protected $casts = [
        'processed_at'      => 'datetime',
        'total_days_expired' => 'decimal:2',
        'summary_json'      => 'array',
    ];

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
