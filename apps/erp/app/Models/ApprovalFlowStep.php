<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalFlowStep extends Model
{
    protected $fillable = [
        'approval_flow_id',
        'step_order',
        'step_label',
        'approver_type',
        'approver_position_id',
        'approver_user_id',
        'delegate_position_id',
        'delegate_user_id',
        'is_final_step',
    ];

    protected $casts = [
        'step_order'    => 'integer',
        'is_final_step' => 'boolean',
    ];

    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'approval_flow_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'approver_position_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    public function delegatePosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'delegate_position_id');
    }

    public function delegateUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_user_id');
    }
}
