<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PurchaseRequest extends Model
{
    use Auditable;
    protected $fillable = [
        'ticket_number',
        'employee_id',
        'outlet_id',
        'item_name',
        'qty',
        'estimated_price',
        'total_price',
        'urgency',
        'notes',
        'attachment_url',
        'paid_by',
        'paid_at',
        'payment_proof_file',
        'payment_notes',
        'status',
        'is_rollback',
        'rollback_notes',
        'current_step_order',
    ];

    protected $casts = [
        'qty'             => 'integer',
        'estimated_price' => 'decimal:2',
        'total_price'     => 'decimal:2',
        'is_rollback'     => 'boolean',
        'current_step_order' => 'integer',
        'paid_at'         => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function approvalLogs(): MorphMany
    {
        return $this->morphMany(ApprovalLog::class, 'approvable')->orderBy('step_order', 'asc');
    }

    /**
     * Generate WhatsApp link to send/disburse funds for purchase request.
     */
    public function getWhatsappKirimUrlAttribute(): string
    {
        $phone = '6283899994546';
        $amt = (int)$this->total_price;
        $notes = $this->notes ?: '';
        $iposNo = '-';
        if (preg_match('/\(No\.\s*IPOS:\s*([^)]+)\)/i', $notes, $m)) {
            $iposNo = trim($m[1]);
        }
        $text = "KIRIM.PEMBELIAN." . $amt . ".1234 _ " . ($this->outlet?->name ?? 'OFFICE') . "_" . $iposNo . "_" . ($this->item_name ?: 'Pembelian');
        
        return "https://api.whatsapp.com/send?phone=" . $phone . "&text=" . urlencode($text);
    }

    /**
     * Generate WhatsApp link to confirm status back to employee for purchase request.
     */
    public function getWhatsappKonfirmasiUrlAttribute(): string
    {
        $employeePhone = $this->employee ? $this->employee->phone_number : '';
        $cleanPhone = preg_replace('/[^0-9]/', '', (string)$employeePhone);
        
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '62' . $cleanPhone;
        }

        $notes = $this->notes ?: '';
        $iposNo = '-';
        if (preg_match('/\(No\.\s*IPOS:\s*([^)]+)\)/i', $notes, $m)) {
            $iposNo = trim($m[1]);
        }

        $text = "Pengajuan Pembelian Anda [{$this->ticket_number}] telah SELESAI DICAIKAN & DIBAYAR. Barang/Item: {$this->item_name}, No IPOS: {$iposNo}, Nominal: Rp " . number_format($this->total_price, 0, ',', '.');

        return "https://api.whatsapp.com/send?phone=" . $cleanPhone . "&text=" . urlencode($text);
    }
}
