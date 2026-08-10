<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Asset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'asset_code', 'category_id', 'name', 'brand', 'serial_number',
        'purchase_date', 'purchase_price', 'current_value',
        'status', 'condition', 'location', 'outlet_id',
        'specifications', 'notes', 'qr_code_path', 'image_path',
    ];

    protected $casts = [
        'specifications' => 'array',
        'purchase_price' => 'decimal:2',
        'current_value' => 'decimal:2',
        'purchase_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::updated(function (Asset $asset) {
            if ($asset->wasChanged(['status', 'condition', 'specifications', 'location', 'current_value'])) {
                AssetHistory::create([
                    'asset_id' => $asset->id,
                    'user_id' => Auth::id() ?? 1,
                    'event' => 'edited',
                    'description' => 'Data aset diperbarui',
                    'old_value' => $asset->getOriginal(),
                    'new_value' => $asset->getChanges(),
                ]);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssetHistory::class);
    }

    public function getCurrentHolderAttribute(): ?AssetAssignment
    {
        return $this->assignments()->whereNull('returned_at')->with('employee.user')->latest('assigned_at')->first();
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'available' => 'Tersedia',
            'in_use' => 'Digunakan',
            'maintenance' => 'Perbaikan',
            'retired' => 'Pensiun',
            'lost' => 'Hilang',
            default => $this->status,
        };
    }

    public function getConditionLabelAttribute(): string
    {
        return match($this->condition) {
            'excellent' => 'Sangat Baik',
            'good' => 'Baik',
            'fair' => 'Cukup',
            'poor' => 'Buruk',
            default => $this->condition,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'available' => 'emerald',
            'in_use' => 'blue',
            'maintenance' => 'amber',
            'retired' => 'slate',
            'lost' => 'rose',
            default => 'slate',
        };
    }
}
