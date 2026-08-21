<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RecruitmentRequest extends Model
{
    protected $fillable = [
        'ticket_number',
        'employee_id',
        'candidate_name',
        'candidate_email',
        'candidate_password',
        'employee_code',
        'outlet_id',
        'department_id',
        'position_id',
        'nik',
        'phone_number',
        'gender',
        'employment_status',
        'join_date',
        'contract_end',
        'place_of_birth',
        'date_of_birth',
        'marital_status',
        'religion',
        'blood_type',
        'full_address',
        'npwp',
        'bpjs_number',
        'bank_name',
        'bank_acc',
        'has_bpjs',
        'bpjs_deduction',
        'custom_salary',
        'working_days',
        'emergency_contact_name',
        'emergency_contact',
        'photo_path',
        'doc_ktp',
        'doc_kk',
        'doc_npwp_file',
        'doc_contract_file',
        'qty_needed',
        'reason',
        'job_description',
        'urgency',
        'notes',
        'status',
        'current_step_order',
        'created_user_id',
        'created_employee_id',
    ];

    protected $casts = [
        'qty_needed'         => 'integer',
        'current_step_order' => 'integer',
        'has_bpjs'           => 'boolean',
        'bpjs_deduction'     => 'decimal:2',
        'custom_salary'      => 'decimal:2',
        'join_date'          => 'date',
        'contract_end'       => 'date',
        'date_of_birth'      => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function createdUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }

    public function createdEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_employee_id')->withTrashed();
    }

    public function approvalLogs(): MorphMany
    {
        return $this->morphMany(ApprovalLog::class, 'approvable')->orderBy('step_order', 'asc');
    }
}
