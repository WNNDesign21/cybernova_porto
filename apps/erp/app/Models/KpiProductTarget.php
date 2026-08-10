<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiProductTarget extends Model
{
    protected $fillable = [
        'target_name',
        'product_keywords',
        'target_qty',
        'target_amount',
        'period_month',
        'scope_type',
        'scope_outlet_id',
        'scope_employee_id',
        'scope_position_id',
        'outlets_json',
        'positions_json',
        'employees_json',
        'cashback_type',
        'cashback_flat_value',
        'cashback_pct_value',
        'cashback_limit',
    ];

    protected $casts = [
        'outlets_json' => 'array',
        'positions_json' => 'array',
        'employees_json' => 'array',
    ];

    public function position()
    {
        return $this->belongsTo(Position::class, 'scope_position_id');
    }
}
