<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiResult extends Model
{
    protected $fillable = [
        'employee_id',
        'period_start',
        'period_end',
        'target_type',
        'outlet_filter_id',
        'employee_name',
        'employee_code',
        'outlet_code',
        'outlet_name',
        'total_kpi',
        'total_sales',
        'achievement_pct',
        'total_kpi_qty',
        'total_sales_qty',
        'achievement_qty_pct',
        'result_diff',
        'result_qty_diff',
        'estimated_cashback',
    ];

    protected $casts = [
        'period_start'        => 'date',
        'period_end'          => 'date',
        'total_kpi'           => 'float',
        'total_sales'         => 'float',
        'achievement_pct'     => 'float',
        'total_kpi_qty'       => 'integer',
        'total_sales_qty'     => 'integer',
        'achievement_qty_pct' => 'float',
        'result_diff'         => 'float',
        'result_qty_diff'     => 'float',
        'estimated_cashback'  => 'float',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
