<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $fillable = [
        'code', 'name', 'pool_type', 'is_paid', 'requires_document',
        'max_days_per_request', 'special_days_allotment', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_paid'             => 'boolean',
        'requires_document'   => 'boolean',
        'is_active'           => 'boolean',
    ];

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveTransactions(): HasMany
    {
        return $this->hasMany(LeaveTransaction::class);
    }

    /** Scope hanya tipe yang aktif */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /** Apakah tipe ini menggunakan saldo Pool 1 (tahunan) */
    public function isAnnualPool(): bool
    {
        return $this->pool_type === 'annual';
    }

    /** Apakah tipe ini merupakan jatah khusus per-event (Pool 2) */
    public function isSpecialPool(): bool
    {
        return $this->pool_type === 'special';
    }
}
