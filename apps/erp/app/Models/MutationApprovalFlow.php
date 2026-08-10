<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MutationApprovalFlow extends Model
{
    protected $table = 'mutation_approval_flows';

    protected $fillable = [
        'name',
        'mutation_type',
        'position_id',
        'is_active',
        'recorder_role',
        'recorder_position_id',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function recorderPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'recorder_position_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(MutationApprovalStep::class, 'flow_id')->orderBy('step_order');
    }
}
