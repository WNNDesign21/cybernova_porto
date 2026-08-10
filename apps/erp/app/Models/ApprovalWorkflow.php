<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalWorkflow extends Model
{
    protected $fillable = [
        'rule_code',
        'step_number',
        'approver_role',
        'is_final',
    ];

    protected $casts = [
        'step_number' => 'integer',
        'is_final' => 'boolean',
    ];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AttendanceRule::class, 'rule_code', 'rule_code');
    }
}
