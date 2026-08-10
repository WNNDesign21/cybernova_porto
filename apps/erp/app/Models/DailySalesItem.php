<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySalesItem extends Model
{
    protected $fillable = [
        'daily_sales_report_id',
        'outlet_id',
        'sales_code',
        'sales_name',
        'item_name',
        'type',
        'category',
        'quantity',
        'amount',
        'laba',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(DailySalesReport::class, 'daily_sales_report_id');
    }
    
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'sales_code', 'employee_code');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
