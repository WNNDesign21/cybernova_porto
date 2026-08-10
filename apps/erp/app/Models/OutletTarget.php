<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutletTarget extends Model
{
    protected $fillable = [
        'outlet_id',
        'target_month',
        'target_otomax',
        'growth_otomax',
        'target_ipos',
        'growth_ipos',
        'target_tarik_tunai',
        'growth_tarik_tunai',
        'employee_count',
    ];

    protected $casts = [
        'target_month' => 'date',
        'target_otomax' => 'decimal:2',
        'growth_otomax' => 'decimal:2',
        'target_ipos' => 'decimal:2',
        'growth_ipos' => 'decimal:2',
        'target_tarik_tunai' => 'decimal:2',
        'growth_tarik_tunai' => 'decimal:2',
        'employee_count' => 'integer',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
