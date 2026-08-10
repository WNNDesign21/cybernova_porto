<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceHistory extends Model
{
    protected $fillable = [
        'attendance_id',
        'version_number',
        'clock_in',
        'clock_out',
        'shift_name',
        'status',
        'overtime_hours',
        'overtime_notes',
        'photo_path',
        'clock_out_photo_path',
        'proof_img',
        'notes',
        'outlet_id',
        'approval_status',
        'nh_schedule_in',
        'nh_schedule_out',
        'nh_hourly_rate',
        'nh_rest_minutes',
        'changed_by_user_id',
        'change_reason',
    ];

    protected $casts = [
        'proof_img' => 'array',
        'clock_in' => 'datetime',
        'clock_out' => 'datetime',
    ];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
