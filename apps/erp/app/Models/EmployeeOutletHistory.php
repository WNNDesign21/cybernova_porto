<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeOutletHistory extends Model
{
    protected $table = 'employee_outlet_histories';

    protected $fillable = [
        'employee_id',
        'outlet_id',
        'mutation_type',
        'start_date',
        'end_date',
        'notes',
        'status',
        'sales_manager_approval',
        'sales_manager_notes',
        'director_approval',
        'director_notes',
        'doc_sk',
        'flow_id',
        'current_step_order',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function flow(): BelongsTo
    {
        return $this->belongsTo(MutationApprovalFlow::class, 'flow_id');
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(MutationApprovalLog::class, 'employee_outlet_history_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
