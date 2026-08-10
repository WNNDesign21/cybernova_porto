<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameReport extends Model
{
    protected $fillable = [
        'employee_id',
        'outlet_id',
        'work_date',
        'uang_modal',
        'saldo_apk',
        'penjualan_acc',
        'livin_dongle',
        'livin_qr',
        'total_beban',
        'total_cash',
        'hasil',
        'bukti_mutasi_url',
        'status',
        'owner_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'work_date'   => 'date',
        'reviewed_at' => 'datetime',
        'uang_modal'  => 'decimal:2',
        'saldo_apk'   => 'decimal:2',
        'penjualan_acc' => 'decimal:2',
        'livin_dongle'  => 'decimal:2',
        'livin_qr'      => 'decimal:2',
        'total_beban'   => 'decimal:2',
        'total_cash'    => 'decimal:2',
        'hasil'         => 'decimal:2',
    ];

    // ─── Relations ────────────────────────────────────────────────────────

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ─── Accessors ────────────────────────────────────────────────────────

    /** Status hasil: 'surplus', 'deficit', 'balanced' */
    public function getHasilStatusAttribute(): string
    {
        if (is_null($this->hasil)) return 'balanced';
        if ((float)$this->hasil > 0) return 'surplus';
        if ((float)$this->hasil < 0) return 'deficit';
        return 'balanced';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending'  => 'Menunggu Tinjauan',
            'reviewed' => 'Sudah Ditinjau',
            'flagged'  => 'Perlu Tindak Lanjut',
            'resolved' => 'Selesai',
            default    => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending'  => 'amber',
            'reviewed' => 'green',
            'flagged'  => 'red',
            'resolved' => 'blue',
            default    => 'slate',
        };
    }
}
