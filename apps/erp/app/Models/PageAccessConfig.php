<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageAccessConfig extends Model
{
    protected $fillable = [
        'page_key',
        'target_type',
        'target_ids',
        'allowed_tabs',
        'allowed_actions',
        'data_scope',
        'is_active',
    ];

    protected $casts = [
        'target_ids'      => 'array',
        'allowed_tabs'    => 'array',
        'allowed_actions' => 'array',
        'is_active'       => 'boolean',
    ];
}
