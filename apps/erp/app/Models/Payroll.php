<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    use Auditable;

    protected $fillable = [
        'employee_id',
        'month',
        'year',
        'base_snap',
        'incentive',
        'deduction',
        'net_pay',
    ];

    protected $casts = [
        // Kita tidak memakai 'encrypted:json' karena datanya dienkripsi dengan encryptString (tanpa serialisasi).
    ];

    public function getBaseSnapAttribute($value)
    {
        if (empty($value)) {
            return [];
        }

        try {
            // Dekripsi sebagai string biasa, lalu decode json-nya
            $decrypted = \Illuminate\Support\Facades\Crypt::decryptString($value);
            return json_decode($decrypted, true) ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }

    public function setBaseSnapAttribute($value)
    {
        $this->attributes['base_snap'] = !empty($value) 
            ? \Illuminate\Support\Facades\Crypt::encryptString(json_encode($value))
            : null;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function getOutletAttribute()
    {
        if (!$this->employee) {
            return null;
        }
        $date = \Carbon\Carbon::create($this->year, $this->month, 1)->endOfMonth()->format('Y-m-d');
        return $this->employee->getOutletForDate($date);
    }
}
