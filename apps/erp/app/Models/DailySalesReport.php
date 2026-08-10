<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailySalesReport extends Model
{
    protected $fillable = [
        'date',
        'filename',
        'total_qty',
        'total_amount',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(DailySalesItem::class);
    }
}
