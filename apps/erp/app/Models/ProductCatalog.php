<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCatalog extends Model
{
    protected $fillable = [
        'item_code',
        'item_name',
        'category',
        'brand',
        'image_path',
        'source_type',
    ];
}
