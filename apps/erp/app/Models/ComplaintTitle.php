<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintTitle extends Model
{
    protected $table = 'complaint_titles';

    protected $fillable = [
        'title',
        'description',
        'target_position_ids',
    ];

    protected $casts = [
        'target_position_ids' => 'array',
    ];
}
