<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRule extends Model
{
    protected $fillable = [
        'rule_code',
        'display_name',
        'requires_camera',
        'requires_gps',
        'requires_face_match',
        'requires_attachment',
        'requires_notes',
    ];

    protected $casts = [
        'requires_camera' => 'boolean',
        'requires_gps' => 'boolean',
        'requires_face_match' => 'boolean',
        'requires_attachment' => 'boolean',
        'requires_notes' => 'boolean',
    ];

    public function workflows(): HasMany
    {
        return $this->hasMany(ApprovalWorkflow::class, 'rule_code', 'rule_code')->orderBy('step_number', 'asc');
    }
}
