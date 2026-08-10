<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeavePolicy extends Model
{
    protected $fillable = [
        'key', 'value', 'label', 'description',
        'input_type', 'options', 'group', 'is_editable',
    ];

    protected $casts = [
        'options'     => 'array',
        'is_editable' => 'boolean',
    ];

    /**
     * Ambil nilai kebijakan berdasarkan key dengan default fallback.
     * Casting otomatis: boolean string → bool, JSON string → array.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $policy = static::where('key', $key)->first();
        if (!$policy) return $default;

        $val = $policy->value;

        // Cast boolean
        if ($policy->input_type === 'boolean') {
            return filter_var($val, FILTER_VALIDATE_BOOLEAN);
        }

        // Cast number
        if ($policy->input_type === 'number') {
            return is_numeric($val) ? (str_contains($val, '.') ? (float)$val : (int)$val) : $default;
        }

        // Cast JSON
        if ($policy->input_type === 'json') {
            return json_decode($val, true) ?? $default;
        }

        return $val;
    }

    /**
     * Set nilai kebijakan berdasarkan key.
     */
    public static function setValue(string $key, mixed $value): void
    {
        static::where('key', $key)->update([
            'value'      => is_array($value) ? json_encode($value) : (string)$value,
            'updated_at' => now(),
        ]);
    }

    /** Scope: ambil semua dalam satu grup */
    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }
}
