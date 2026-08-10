<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutletProductTarget extends Model
{
    protected $fillable = [
        'outlet_id',
        'position_id',
        'outlets_json',
        'positions_json',
        'employees_json',
        'items_json',
        'target_month',
        'title_target',
        'target_type',
        'data_source',
        'target_name',
        'target_amount',
        'target_qty',
        'growth_pct',
        'bonus_per_qty',
        'max_bonus_qty_amount',
        'bonus_pct_amount',
        'max_bonus_pct_amount',
        'bonus_flat_amount',
        'bonus_limit_amount',
    ];

    protected $casts = [
        'target_month' => 'date',
        'target_amount' => 'decimal:2',
        'target_qty' => 'integer',
        'growth_pct' => 'decimal:2',
        'bonus_per_qty' => 'decimal:2',
        'max_bonus_qty_amount' => 'decimal:2',
        'bonus_pct_amount' => 'decimal:2',
        'max_bonus_pct_amount' => 'decimal:2',
        'bonus_flat_amount' => 'decimal:2',
        'bonus_limit_amount' => 'decimal:2',
        'outlets_json' => 'array',
        'positions_json' => 'array',
        'employees_json' => 'array',
        'items_json' => 'array',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }
}
