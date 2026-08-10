<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    protected $fillable = ['code', 'name'];

    public function brands(): HasMany
    {
        return $this->hasMany(ExpenseBrand::class, 'category_code', 'code');
    }
}
