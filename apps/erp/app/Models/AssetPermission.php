<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetPermission extends Model
{
    protected $fillable = [
        'position_name',
        'can_view_all', 'can_view_own', 'can_create', 'can_edit',
        'can_assign', 'can_return', 'can_retire',
        'can_manage_categories', 'can_manage_permissions',
        'can_print_qr', 'can_export',
    ];

    protected $casts = [
        'can_view_all' => 'boolean', 'can_view_own' => 'boolean',
        'can_create' => 'boolean', 'can_edit' => 'boolean',
        'can_assign' => 'boolean', 'can_return' => 'boolean',
        'can_retire' => 'boolean', 'can_manage_categories' => 'boolean',
        'can_manage_permissions' => 'boolean', 'can_print_qr' => 'boolean',
        'can_export' => 'boolean',
    ];

    public static function forPosition(string $position): ?self
    {
        return static::where('position_name', $position)->first();
    }
}
