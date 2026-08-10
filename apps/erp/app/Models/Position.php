<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use Auditable;

    protected $fillable = [
        'title',
        'base_salary',
        'meal_allw',
        'transport_allw',
        'position_allw',
        'kpi_config_json',
        'kpi_view_scope',
        'can_manage_access',
        'can_manage_product_targets',
        'can_manage_brand_targets',
        'department_id',
    ];

    protected $casts = [
        'kpi_config_json' => 'array',
    ];

    private function safeDecrypt($value)
    {
        if (empty($value) || $value === '0.00' || $value === '0') {
            return 0;
        }

        try {
            return (float) \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Exception $e) {
            // Jika gagal decryptString, coba decrypt normal Laravel (untuk backward compatibility)
            try {
                return (float) \Illuminate\Support\Facades\Crypt::decrypt($value);
            } catch (\Exception $ex) {
                // Jika keduanya gagal, berarti nilai di DB adalah plain text angka
                return (float) $value;
            }
        }
    }

    private function safeEncrypt($value)
    {
        return !empty($value) ? \Illuminate\Support\Facades\Crypt::encryptString((string)$value) : null;
    }

    public function getBaseSalaryAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setBaseSalaryAttribute($value)
    {
        $this->attributes['base_salary'] = $this->safeEncrypt($value);
    }

    public function getMealAllwAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setMealAllwAttribute($value)
    {
        $this->attributes['meal_allw'] = $this->safeEncrypt($value);
    }

    public function getTransportAllwAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setTransportAllwAttribute($value)
    {
        $this->attributes['transport_allw'] = $this->safeEncrypt($value);
    }

    public function getPositionAllwAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setPositionAllwAttribute($value)
    {
        $this->attributes['position_allw'] = $this->safeEncrypt($value);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
