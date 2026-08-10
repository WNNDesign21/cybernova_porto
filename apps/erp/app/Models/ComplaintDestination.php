<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintDestination extends Model
{
    protected $table = 'complaint_destinations';

    protected $fillable = [
        'complaint_id',
        'target_type',
        'target_id',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function targetPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'target_id');
    }

    public function targetDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'target_id');
    }

    public function targetEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'target_id');
    }

    public function targetOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'target_id');
    }

    public function getTargetLabelAttribute(): string
    {
        return match ($this->target_type) {
            'position'   => optional($this->targetPosition)->title   ?? 'Jabatan #' . $this->target_id,
            'department' => optional($this->targetDepartment)->name  ?? 'Departemen #' . $this->target_id,
            'employee'   => $this->targetEmployee?->user?->name      ?? 'Karyawan #' . $this->target_id,
            'outlet'     => optional($this->targetOutlet)->name      ?? 'Outlet #' . $this->target_id,
            default      => '-',
        };
    }
}
