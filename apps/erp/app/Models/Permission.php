<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $fillable = [
        'menu_key',
        'menu_name',
        'category',
        'allowed_roles',
        'allowed_positions',
        'allowed_users',
    ];

    protected $casts = [
        'allowed_roles' => 'array',
        'allowed_positions' => 'array',
        'allowed_users' => 'array',
    ];
}
