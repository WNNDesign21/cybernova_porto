<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutationApprovalLog extends Model
{
    protected $table = 'mutation_approval_logs';

    protected $fillable = [
        'employee_outlet_history_id',
        'flow_id',
        'step_order',
        'status',
        'approved_by',
        'notes',
        'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function employeeOutletHistory(): BelongsTo
    {
        return $this->belongsTo(EmployeeOutletHistory::class, 'employee_outlet_history_id');
    }

    public function flow(): BelongsTo
    {
        return $this->belongsTo(MutationApprovalFlow::class, 'flow_id');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
