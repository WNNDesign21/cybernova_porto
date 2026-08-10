<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandExpenseLimit extends Model
{
    protected $fillable = [
        'brand_code',
        'limit_amount',
        'spent_amount',
        'period',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(ExpenseBrand::class, 'brand_code', 'code');
    }

    /**
     * Get remaining limit amount
     */
    public function getRemainingAmountAttribute(): float
    {
        return (float) ($this->limit_amount - $this->spent_amount);
    }
}
