<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutletDepartmentLimit extends Model
{
    protected $fillable = [
        'outlet_id',
        'limit_amount',
        'spent_amount',
        'period',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Get remaining limit amount
     */
    public function getRemainingAmountAttribute(): float
    {
        return (float) ($this->limit_amount - $this->spent_amount);
    }
}
