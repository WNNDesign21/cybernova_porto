<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    use Auditable, SoftDeletes;
    
    protected $fillable = [
        'code',
        'name',
        'area',
        'category',
        'address',
        'phone_number',
        'pic_name',
        'opening_time',
        'closing_time',
        'target_monthly',
        'coord_lat',
        'coord_long',
        'radius_check',
        'status',
        'kpi_target_wook',
        'kpi_target_anti_gores',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function productTargets(): HasMany
    {
        return $this->hasMany(OutletProductTarget::class);
    }
}
