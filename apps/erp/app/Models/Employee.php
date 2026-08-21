<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use Auditable, SoftDeletes;
    
    protected $fillable = [
        'user_id',
        'outlet_id',
        'position_id',
        'custom_salary',
        'custom_position_allw',
        'custom_transport_allw',
        'nik',
        'join_date',
        'bank_name',
        'bank_acc',
        'employment_status',
        'emergency_contact',
        'leave_balance',
        'renew_leave_balance',
        'place_of_birth',
        'date_of_birth',
        'gender',
        'marital_status',
        'religion',
        'blood_type',
        'full_address',
        'phone_number',
        'npwp',
        'bpjs_number',
        'has_bpjs',
        'bpjs_deduction',
        'is_active',
        'employee_code',
        'contract_pkwt_1',
        'contract_end',
        'emergency_contact_name',
        'emergency_contact_relation',
        'doc_ktp',
        'doc_kk',
        'doc_npwp',
        'doc_contract',
        'doc_others',
        'working_days',
        'warning_letters',
    ];

    protected $casts = [
        'doc_others'     => 'array',
        'warning_letters'=> 'array',
        'is_active'      => 'boolean',
        'has_bpjs'       => 'boolean',
        'bpjs_deduction' => 'decimal:2',
        'join_date'      => 'date',
        'date_of_birth'  => 'date',
        'contract_pkwt_1'=> 'date',
        'contract_end'   => 'date',
    ];

    public function getNikAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setNikAttribute($value)
    {
        $this->attributes['nik'] = $this->safeEncrypt($value);
    }

    public function getBankAccAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setBankAccAttribute($value)
    {
        $this->attributes['bank_acc'] = $this->safeEncrypt($value);
    }

    public function getNpwpAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setNpwpAttribute($value)
    {
        $this->attributes['npwp'] = $this->safeEncrypt($value);
    }

    public function getCustomSalaryAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setCustomSalaryAttribute($value)
    {
        $this->attributes['custom_salary'] = $this->safeEncrypt($value);
    }

    public function getCustomPositionAllwAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setCustomPositionAllwAttribute($value)
    {
        $this->attributes['custom_position_allw'] = $this->safeEncrypt($value);
    }

    public function getCustomTransportAllwAttribute($value)
    {
        return $this->safeDecrypt($value);
    }

    public function setCustomTransportAllwAttribute($value)
    {
        $this->attributes['custom_transport_allw'] = $this->safeEncrypt($value);
    }

    protected function safeDecrypt($value)
    {
        if (empty($value)) return $value;
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Throwable $e) {
            return $value;
        }
    }

    protected function safeEncrypt($value)
    {
        if (empty($value)) return $value;
        try {
            return \Illuminate\Support\Facades\Crypt::encryptString($value);
        } catch (\Throwable $e) {
            return $value;
        }
    }

    protected static function booted()
    {
        static::created(function ($employee) {
            if ($employee->outlet_id) {
                EmployeeOutletHistory::create([
                    'employee_id' => $employee->id,
                    'outlet_id' => $employee->outlet_id,
                    'mutation_type' => 'permanent',
                    'start_date' => $employee->join_date ? $employee->join_date->format('Y-m-d') : now()->format('Y-m-d'),
                    'end_date' => null,
                    'status' => 'approved',
                ]);
            }
        });

        static::updating(function ($employee) {
            if ($employee->isDirty('outlet_id')) {
                $oldOutletId = $employee->getOriginal('outlet_id');
                $newOutletId = $employee->outlet_id;
                
                if ($oldOutletId) {
                    $todayStr = now()->format('Y-m-d');
                    $yesterdayStr = now()->subDay()->format('Y-m-d');
                    
                    // Close the active history record
                    $activeHistory = EmployeeOutletHistory::where('employee_id', $employee->id)
                        ->where('outlet_id', $oldOutletId)
                        ->whereNull('end_date')
                        ->first();
                        
                    if ($activeHistory) {
                        $startDateStr = \Carbon\Carbon::parse($activeHistory->start_date)->format('Y-m-d');
                        if ($startDateStr >= $todayStr) {
                            $activeHistory->update(['end_date' => $startDateStr]);
                        } else {
                            $activeHistory->update(['end_date' => $yesterdayStr]);
                        }
                    }
                }
                
                EmployeeOutletHistory::create([
                    'employee_id' => $employee->id,
                    'outlet_id' => $newOutletId,
                    'mutation_type' => 'permanent',
                    'start_date' => now()->format('Y-m-d'),
                    'end_date' => null,
                    'status' => 'approved',
                ]);
            }
        });
    }

    private static $outletHistoriesCache = [];

    public function outletHistories(): HasMany
    {
        return $this->hasMany(EmployeeOutletHistory::class);
    }

    public function getOutletIdForDate($date)
    {
        $dateStr = \Carbon\Carbon::parse($date)->toDateString();
        $todayStr = now()->toDateString();
        
        $cacheKey = $this->id;
        if (!isset(self::$outletHistoriesCache[$cacheKey])) {
            self::$outletHistoriesCache[$cacheKey] = \DB::table('employee_outlet_histories')
                ->where('employee_id', $this->id)
                ->orderBy('start_date')
                ->get();
        }

        $histories = self::$outletHistoriesCache[$cacheKey];
        $determinedOutletId = null;
        
        // First pass: look for an active 'backup' mutation
        foreach ($histories as $history) {
            if ($history->status === 'approved' && $history->mutation_type === 'backup') {
                if ($history->start_date <= $dateStr && (is_null($history->end_date) || $history->end_date >= $dateStr)) {
                    $determinedOutletId = $history->outlet_id;
                    break;
                }
            }
        }

        // Second pass: look for an active 'permanent' mutation
        if (!$determinedOutletId) {
            foreach ($histories as $history) {
                if (($history->status === 'approved' || is_null($history->status)) && $history->mutation_type === 'permanent') {
                    if ($history->start_date <= $dateStr && (is_null($history->end_date) || $history->end_date >= $dateStr)) {
                        $determinedOutletId = $history->outlet_id;
                        break;
                    }
                }
            }
        }

        $finalOutletId = $determinedOutletId ?? $this->outlet_id;

        // SELF-HEALING RECONCILER: If checking today and database outlet_id is outdated, reconcile it immediately!
        if ($dateStr === $todayStr && $this->outlet_id !== $finalOutletId && $finalOutletId) {
            \DB::table('employees')->where('id', $this->id)->update([
                'outlet_id' => $finalOutletId,
                'updated_at' => now(),
            ]);
            $this->outlet_id = $finalOutletId;
        }

        return $finalOutletId;
    }

    public function getOutletForDate($date)
    {
        $outletId = $this->getOutletIdForDate($date);
        return \App\Models\Outlet::find($outletId) ?? $this->outlet;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public static function ensureEmployeeRecordForUser($user)
    {
        if (!$user) {
            return null;
        }

        $employee = self::where('user_id', $user->id)->first();
        if ($employee) {
            return $employee;
        }

        $outlet = \App\Models\Outlet::where('status', 'active')->first() ?? \App\Models\Outlet::first();
        if (!$outlet) {
            $outlet = \App\Models\Outlet::create([
                'code' => 'HQ',
                'name' => 'Headquarters',
                'status' => 'active',
            ]);
        }

        $roleTitle = $user->role === 'owner' ? 'Owner' : ($user->role === 'manager' ? 'Manager' : 'Staff');
        $position = \App\Models\Position::where('title', 'like', "%{$roleTitle}%")->first() ?? \App\Models\Position::first();
        if (!$position) {
            $position = \App\Models\Position::create([
                'title' => $roleTitle,
                'base_salary' => '25000000',
            ]);
        }

        return self::create([
            'user_id' => $user->id,
            'outlet_id' => $outlet->id,
            'position_id' => $position->id,
            'nik' => '0000000000',
            'join_date' => now(),
            'employment_status' => 'permanent',
            'is_active' => true,
        ]);
    }

    // ─── Relasi Leave Management ──────────────────────────────────────────────

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveTransactions(): HasMany
    {
        return $this->hasMany(LeaveTransaction::class);
    }

    public function leaveHkConversions(): HasMany
    {
        return $this->hasMany(LeaveHkConversion::class);
    }
}

