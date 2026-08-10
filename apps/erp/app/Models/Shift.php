<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = [
        'shift_name',
        'description',
        'schedule_in',
        'schedule_out',
        'max_overtime',
        'default_overtime_rate',
        'default_rest_minutes',
        'is_office',
        'is_global_store',
        'allowed_outlets',
        'allowed_positions',
        'custom_overtime_rates',
        'is_active',
    ];

    protected $casts = [
        'is_office' => 'boolean',
        'is_global_store' => 'boolean',
        'custom_overtime_rates' => 'array',
        'default_overtime_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
