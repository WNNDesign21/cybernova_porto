<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutationApprovalStep extends Model
{
    protected $table = 'mutation_approval_steps';

    protected $fillable = [
        'flow_id',
        'step_order',
        'approver_position_id',
        'approver_role',
        'is_final',
    ];

    public function flow(): BelongsTo
    {
        return $this->belongsTo(MutationApprovalFlow::class, 'flow_id');
    }

    public function approverPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'approver_position_id');
    }
}
