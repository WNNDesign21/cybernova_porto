<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCategory extends Model
{
    protected $fillable = ['name', 'icon', 'color', 'custom_schema', 'is_active'];

    protected $casts = [
        'custom_schema' => 'array',
        'is_active' => 'boolean',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'category_id');
    }

    public function getDateFieldsWithNotifyAttribute(): array
    {
        if (empty($this->custom_schema)) return [];
        return array_filter($this->custom_schema, fn($f) => $f['type'] === 'date' && !empty($f['notify_before_days']));
    }
}
