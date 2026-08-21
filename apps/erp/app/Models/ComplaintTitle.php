<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintTitle extends Model
{
    protected $table = 'complaint_titles';

    protected $fillable = [
        'title',
        'description',
        'message_template',
        'target_position_ids',
        'target_user_ids',
    ];

    protected $casts = [
        'target_position_ids' => 'array',
        'target_user_ids'     => 'array',
    ];
}
