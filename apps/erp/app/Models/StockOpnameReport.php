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
        'current_step_order',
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

    public function revisions()
    {
        return $this->hasMany(StockOpnameRevision::class)->orderBy('version', 'asc');
    }

    public function approvalLogs()
    {
        return $this->morphMany(ApprovalLog::class, 'approvable')->orderBy('step_order', 'asc');
    }

    public function recordRevision(string $actionType, ?int $userId = null): StockOpnameRevision
    {
        $nextVersion = ($this->revisions()->max('version') ?? 0) + 1;

        return $this->revisions()->create([
            'version'          => $nextVersion,
            'uang_modal'       => $this->uang_modal,
            'saldo_apk'        => $this->saldo_apk,
            'penjualan_acc'    => $this->penjualan_acc,
            'livin_dongle'     => $this->livin_dongle,
            'livin_qr'         => $this->livin_qr,
            'total_beban'      => $this->total_beban,
            'total_cash'       => $this->total_cash,
            'hasil'            => $this->hasil,
            'bukti_mutasi_url' => $this->bukti_mutasi_url,
            'status'           => $this->status,
            'owner_notes'      => $this->owner_notes,
            'created_by'       => $userId ?? auth()->id(),
            'action_type'      => $actionType,
        ]);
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
        if ($this->status === 'pending') {
            $pendingLog = $this->approvalLogs->where('status', 'pending')->first();
            if ($pendingLog) {
                $targetName = $pendingLog->position?->title ?? $pendingLog->approverUser?->name ?? 'Approver';
                return "Step {$pendingLog->step_order} Pending [{$targetName}]";
            }
            return '⏳ Pending Approval';
        }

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
