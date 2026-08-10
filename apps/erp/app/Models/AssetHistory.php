<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'asset_id', 'user_id', 'event', 'description', 'old_value', 'new_value', 'created_at',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
        'created_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getEventLabelAttribute(): string
    {
        return match($this->event) {
            'created' => 'Aset Dibuat',
            'assigned' => 'Diserahkan ke Karyawan',
            'returned' => 'Dikembalikan',
            'status_changed' => 'Status Diubah',
            'edited' => 'Data Diedit',
            'maintenance' => 'Masuk Perbaikan',
            'retired' => 'Dipensiunkan',
            default => ucfirst($this->event),
        };
    }

    public function getEventIconAttribute(): string
    {
        return match($this->event) {
            'created' => '✨',
            'assigned' => '📤',
            'returned' => '📥',
            'status_changed' => '🔄',
            'edited' => '✏️',
            'maintenance' => '🔧',
            'retired' => '📦',
            default => '📋',
        };
    }
}
