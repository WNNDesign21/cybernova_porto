<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtherIncome extends Model
{
    protected $fillable = [
        'date',
        'category',
        'department',
        'amount',
        'import_filename',
    ];
}
