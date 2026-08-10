<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseImport extends Model
{
    protected $fillable = [
        'filename',
        'period',
        'record_count',
        'imported_by',
    ];

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'expense_import_id');
    }
}
