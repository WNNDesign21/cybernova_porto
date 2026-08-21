<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalFlow extends Model
{
    protected $fillable = [
        'module',
        'name',
        'description',
        'outlet_id',
        'min_amount',
        'max_amount',
        'cs_delegate_position_id',
        'cs_delegate_user_id',
        'payment_delegate_position_id',
        'payment_delegate_user_id',
        'is_active',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_active'  => 'boolean',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalFlowStep::class)->orderBy('step_order', 'asc');
    }

    public function csDelegatePosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'cs_delegate_position_id');
    }

    public function csDelegateUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cs_delegate_user_id');
    }

    public function paymentDelegatePosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'payment_delegate_position_id');
    }

    public function paymentDelegateUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_delegate_user_id');
    }
}
