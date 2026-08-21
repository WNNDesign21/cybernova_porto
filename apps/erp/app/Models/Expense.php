<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use Auditable;

    protected $fillable = [
        'outlet_id',
        'employee_id',
        'category_id',
        'amount',
        'description',
        'evidence_img',
        'payment_proof_img',
        'approved_by',
        'manager_approved_by',
        'manager_approved_at',
        'paid_by',
        'paid_at',
        'status',
        'is_rollback',
        'wa_kirim_sent',
        'wa_konfirmasi_sent',
        'date',
        'payment_method',
        'payment_source',
        'cost_center',
        'brand_code',
        'category_code',
        'ipos_transaction_no',
        'expense_import_id',
        'payment_notes',
        'rollback_notes',
        'reject_notes',
        'expense_type',
        'supplier_name',
        'supplier_id',
        'was_rejected',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function approvalLogs(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(ApprovalLog::class, 'approvable')->orderBy('step_order', 'asc');
    }

    public function revisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExpenseRevision::class)->latest();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function managerApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approved_by');
    }

    public function getFullBrandNameAttribute()
    {
        if (empty($this->brand_code)) {
            return '-';
        }
        $rawCode = trim(explode(' ', $this->brand_code)[0]);
        $brandObj = ExpenseBrand::where('code', $rawCode)->first();
        if ($brandObj) {
            return $brandObj->code . ' - ' . $brandObj->name;
        }
        return $this->brand_code;
    }

    public function expenseImport(): BelongsTo
    {
        return $this->belongsTo(ExpenseImport::class, 'expense_import_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id', 'code');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(ExpenseBrand::class, 'brand_code', 'code');
    }

    /**
     * Generate WhatsApp link to send/disburse funds.
     */
    public function getWhatsappKirimUrlAttribute(): string
    {
        $phone = '6283899994546'; // standard country prefix for 83899994546
        $text = "KIRIM." . $this->payment_method . "." . (int)$this->amount . ".1234 _ " . $this->brand_code . "_" . $this->ipos_transaction_no . "_" . ($this->description ?: '-');
        
        return "https://api.whatsapp.com/send?phone=" . $phone . "&text=" . urlencode($text);
    }

    /**
     * Generate WhatsApp link to confirm status back to employee.
     */
    public function getWhatsappKonfirmasiUrlAttribute(): string
    {
        $employeePhone = $this->employee ? $this->employee->phone_number : '';
        
        // 1. Strip all non-numeric characters first
        $cleanPhone = preg_replace('/[^0-9]/', '', $employeePhone);
        
        // 2. Adjust prefixes
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '62' . $cleanPhone;
        }

        $statusText = $this->status === 'approved' ? 'SELESAI' : 'sudah selesai';
        $text = "Pengajuan Kas Beban Anda Status " . $statusText . " No Transaksi Ipos : " . $this->ipos_transaction_no . " Dengan Nominal Rp: " . (int)$this->amount;

        return "https://api.whatsapp.com/send?phone=" . $cleanPhone . "&text=" . urlencode($text);
    }

    /**
     * Generate sequential IPOS transaction number based on today's date.
     * Format: IPOS + DDMMYY + 3-digit sequence (e.g. IPOS260526001)
     */
    public static function generateNextIposNumber(): string
    {
        $prefix = 'IPOS' . date('dmy');
        $lastExpense = self::where('ipos_transaction_no', 'like', $prefix . '%')
            ->orderBy('ipos_transaction_no', 'desc')
            ->first();

        if ($lastExpense) {
            $lastNum = (int) substr($lastExpense->ipos_transaction_no, strlen($prefix));
            $nextNum = str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '001';
        }
        return $prefix . $nextNum;
    }

    public static function boot()
    {
        parent::boot();

        static::saving(function ($expense) {
            if ($expense->payment_method) {
                $expense->payment_method = preg_replace('/^TKTK/i', 'TK', trim($expense->payment_method));
            }
        });

        static::saved(function ($expense) {
            if ($expense->brand_code) {
                self::recalculateBrandLimit($expense->brand_code, $expense->date);
            }
        });

        static::deleted(function ($expense) {
            if ($expense->brand_code) {
                self::recalculateBrandLimit($expense->brand_code, $expense->date);
            }
        });
    }

    public static function recalculateBrandLimit($brandCode, $date)
    {
        if (!$brandCode || !$date) {
            return;
        }

        $parts = explode(' ', trim($brandCode));
        $rawBrandCode = trim($parts[0]);

        $period = \Carbon\Carbon::parse($date)->format('Y-m');
        $startOfMonth = \Carbon\Carbon::parse($date)->startOfMonth()->format('Y-m-d');
        $endOfMonth = \Carbon\Carbon::parse($date)->endOfMonth()->format('Y-m-d');

        // Sum amount of non-rejected expenses that match the raw brand code prefix
        $spent = (float) self::where(function($q) use ($rawBrandCode) {
                $q->where('brand_code', $rawBrandCode)
                  ->orWhere('brand_code', 'like', $rawBrandCode . ' %')
                  ->orWhere('brand_code', 'like', $rawBrandCode . '%');
            })
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('status', '!=', 'rejected')
            ->sum('amount');

        // Update brand limit spent_amount if limit exists
        \App\Models\BrandExpenseLimit::where('brand_code', $rawBrandCode)
            ->where('period', $period)
            ->update(['spent_amount' => $spent]);
    }

    public function getBrandNameAttribute()
    {
        if (!$this->brand_code) return '-';
        $parts = explode(' ', trim($this->brand_code));
        $code = trim($parts[0]);
        if (count($parts) > 1) {
            // Sudah mengandung nama di dalam database (misal: "8-3928 SERVIS TOKO CAB28")
            return $this->brand_code;
        }
        $brand = \App\Models\ExpenseBrand::where('code', $code)->first();
        return $brand ? $brand->code . ' ' . $brand->name : $this->brand_code;
    }

    public function getCategoryNameAttribute()
    {
        $codeRaw = $this->category_code ?: $this->category_id;
        if (!$codeRaw) return '-';
        $parts = explode(' ', trim($codeRaw));
        $code = trim($parts[0]);
        if (count($parts) > 1) {
            // Sudah mengandung nama
            return $codeRaw;
        }
        $category = \App\Models\ExpenseCategory::where('code', $code)->first();
        return $category ? $category->code . ' ' . $category->name : $codeRaw;
    }
}

