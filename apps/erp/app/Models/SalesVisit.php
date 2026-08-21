<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesVisit extends Model {
    protected $fillable = [
        'visit_no', 'employee_id', 'outlet_id', 'date',
        'shop_attendant_1', 'shop_attendant_2',
        'deposit_amount', 'deposit_proof_img', 'visit_photo_img', 'cs_transfer_proof_img',
        'is_order_sent', 'is_voucher_suspicious', 'is_audit_requested',
        'is_expired_checked', 'expired_card_found',
        'shop_capital_amount', 'is_capital_safe', 'capital_remaining',
        'is_goods_displayed', 'is_stock_safe', 'display_loss_notes',
        'is_shop_clean', 'is_trash_clean',
        'is_receivable_checked', 'receivable_notes',
        'is_well_dressed', 'is_offering_products', 'is_prime_service', 'is_product_knowledge_good', 'questioned_product', 'general_notes',
        'server_dept_notes', 'warehouse_dept_notes', 'sales_manager_notes', 'trainer_notes', 'cs_notes',
        'status', 'current_step_order', 'is_edited_by_cs', 'cs_edited_by_user_id', 'cs_edited_at', 'edit_history', 'disposition_history',
        'verified_by_cs_id', 'verified_at', 'approved_by_owner_id', 'approved_at'
    ];

    public function approvalLogs()
    {
        return $this->morphMany(ApprovalLog::class, 'approvable')->orderBy('step_order', 'asc');
    }

    protected $casts = [
        'date' => 'date',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'cs_edited_at' => 'datetime',
        'deposit_amount' => 'decimal:2',
        'shop_capital_amount' => 'decimal:2',
        'capital_remaining' => 'decimal:2',
        'is_edited_by_cs' => 'boolean',
        'edit_history' => 'array',
        'disposition_history' => 'array',
    ];

    public function getVisitPhotoImgAttribute($value)
    {
        if (empty($value)) {
            return [];
        }

        // Jika value sudah bertipe array (misal jika Laravel melakukan cast internal)
        if (is_array($value)) {
            return $value;
        }

        // Cek jika data adalah JSON array valid
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Jika data lama adalah string path mentah, jadikan array satu elemen
        return [$value];
    }

    public function setVisitPhotoImgAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['visit_photo_img'] = json_encode(array_values($value));
        } else {
            $this->attributes['visit_photo_img'] = $value;
        }
    }

    protected static function boot(): void {
        parent::boot();
        static::creating(function (SalesVisit $model) {
            $year = now()->format('Y');
            $count = static::whereYear('created_at', $year)->count() + 1;
            $model->visit_no = 'KJS-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        });
    }

    public function dynamicComplaints(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Complaint::class, 'reporter_employee_id', 'employee_id')
            ->where('subject', 'like', 'Catatan Kunjungan ' . $this->visit_no . '%');
    }

    public function employee(): BelongsTo {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function outlet(): BelongsTo {
        return $this->belongsTo(Outlet::class)->withTrashed();
    }

    public function csVerifier(): BelongsTo {
        return $this->belongsTo(User::class, 'verified_by_cs_id');
    }

    public function ownerApprover(): BelongsTo {
        return $this->belongsTo(User::class, 'approved_by_owner_id');
    }

    public function csEditor(): BelongsTo {
        return $this->belongsTo(User::class, 'cs_edited_by_user_id');
    }

    public function getStatusLabelAttribute(): string {
        if ($this->status === 'pending' || str_starts_with($this->status, 'pending_')) {
            $pendingLog = $this->approvalLogs->where('status', 'pending')->first();
            if ($pendingLog) {
                $targetName = $pendingLog->position?->title ?? $pendingLog->approverUser?->name ?? 'Approver';
                return "Step {$pendingLog->step_order} Pending [{$targetName}]";
            }
            return '⏳ Pending Approval';
        }

        return match ($this->status) {
            'approved' => '✓ Disetujui',
            'rejected' => '✕ Ditolak',
            'rollback' => '↩ Perlu Revisi',
            default    => $this->status,
        };
    }

    /**
     * Link WhatsApp Kirim Saldo (Disposisi CS)
     */
    public function getWhatsappKirimUrlAttribute(): string {
        $phone = '6283899994546'; // Standard CS Payment Gateway / Target Gateway
        $text = "KIRIM." . optional($this->outlet)->code . "." . (int)$this->deposit_amount . ".445566.Kunjungan Sales " . optional(optional($this->employee)->user)->name;
        return "https://api.whatsapp.com/send?phone=" . $phone . "&text=" . urlencode($text);
    }

    /**
     * Link WhatsApp Konfirmasi Status Ke Sales Area
     */
    public function getWhatsappNotifySalesUrlAttribute(): string {
        $salesPhone = optional($this->employee)->phone_number ?: '';
        // Format to international prefix
        if (str_starts_with($salesPhone, '0')) {
            $salesPhone = '62' . substr($salesPhone, 1);
        }
        
        $statusText = '';
        if ($this->status === 'pending_owner') {
            $statusText = "telah diverifikasi oleh CS dan sedang diajukan ke Owner untuk persetujuan final. Catatan CS: " . ($this->cs_notes ?: '-');
        } elseif ($this->status === 'rejected') {
            $statusText = "DITOLAK oleh CS dengan catatan: " . ($this->cs_notes ?: '-');
        } elseif ($this->status === 'rollback') {
            $statusText = "DI-ROLLBACK (Silakan Edit Kembali Laporan Anda di sistem) dengan alasan: " . ($this->cs_notes ?: '-');
        }

        $text = "Halo " . optional(optional($this->employee)->user)->name . ", Laporan kunjungan Anda di " . optional($this->outlet)->name . " pada tanggal " . $this->date->format('d M Y') . " " . $statusText;
        return "https://api.whatsapp.com/send?phone=" . $salesPhone . "&text=" . urlencode($text);
    }
}
