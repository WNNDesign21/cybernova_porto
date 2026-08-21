<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Complaint extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ticket_no',
        'reporter_employee_id',
        'reporter_outlet_id',
        'target_type',
        'target_id',
        'urgency',
        'subject',
        'body',
        'attachment_path',
        'status',
        'responded_at',
        'closed_at',
        'reporter_last_read_at',
        'responder_last_read_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
        'closed_at'    => 'datetime',
        'reporter_last_read_at' => 'datetime',
        'responder_last_read_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Complaint $model) {
            if (empty($model->ticket_no)) {
                $year   = now()->format('Y');
                $prefix = 'KK-' . $year . '-';
                
                $lastTicket = static::withTrashed()
                    ->where('ticket_no', 'like', $prefix . '%')
                    ->orderByRaw("CAST(SUBSTRING_INDEX(ticket_no, '-', -1) AS UNSIGNED) DESC")
                    ->first();

                $lastNum = 0;
                if ($lastTicket && preg_match('/-(\d+)$/', $lastTicket->ticket_no, $matches)) {
                    $lastNum = (int) $matches[1];
                }

                $nextNum = $lastNum + 1;
                $model->ticket_no = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    // ─── Relations ───────────────────────────────────────────────────────────

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reporter_employee_id')->withTrashed();
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'reporter_outlet_id')->withTrashed();
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ComplaintReply::class)->orderBy('created_at');
    }

    // ─── Polymorphic-style target resolvers ──────────────────────────────────

    public function targetPosition(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'target_id')->withTrashed();
    }

    public function targetDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'target_id')->withTrashed();
    }

    public function targetEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'target_id')->withTrashed();
    }

    public function targetOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'target_id')->withTrashed();
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(ComplaintDestination::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ComplaintMember::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function getTargetLabelAttribute(): string
    {
        $dests = $this->destinations;
        if ($dests->isEmpty()) {
            return match ($this->target_type) {
                'position'   => optional($this->targetPosition)->title   ?? 'Jabatan #' . $this->target_id,
                'department' => optional($this->targetDepartment)->name  ?? 'Departemen #' . $this->target_id,
                'employee'   => $this->targetEmployee?->user?->name      ?? 'Karyawan #' . $this->target_id,
                'outlet'     => optional($this->targetOutlet)->name      ?? 'Outlet #' . $this->target_id,
                default      => '-',
            };
        }

        return $dests->map(fn($d) => $d->target_label)->join(', ');
    }

    public function getUrgencyLabelAttribute(): string
    {
        return match ($this->urgency) {
            'low'      => 'Rendah',
            'medium'   => 'Sedang',
            'high'     => 'Tinggi',
            'critical' => 'Sangat Mendesak',
            default    => $this->urgency,
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open'               => 'Menunggu Respon',
            'in_progress'        => 'Sedang Ditindaklanjuti',
            'responded'          => 'Sudah Direspon',
            'pending_validation' => 'Menunggu Validasi Direktur',
            'pending_close'      => 'Menunggu Persetujuan Selesai',
            'closed'             => 'Selesai',
            'rejected'           => 'Ditolak',
            default              => $this->status,
        };
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /** Semua tiket yang ditujukan ke user tertentu (via table complaint_members) */
    public function scopeForResponder(Builder $query, \App\Models\User $user): Builder
    {
        return $query->whereHas('members', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        });
    }

    public function scopePendingValidation(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending_validation', 'pending_close']);
    }

    public function scopeActiveForEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('reporter_employee_id', $employeeId);
    }

    public function hasUnreadMessagesForReporter(): bool
    {
        if ($this->status === 'closed') return false;

        $lastReply = $this->replies()->latest()->first();
        if (!$lastReply) return false;

        $reporterUserId = $this->reporter?->user_id;
        if ($lastReply->author_id === $reporterUserId) return false;

        if (!$this->reporter_last_read_at) return true;
        return $lastReply->created_at->gt($this->reporter_last_read_at);
    }

    public function hasUnreadMessagesForResponder(): bool
    {
        if ($this->status === 'closed') return false;

        $lastReply = $this->replies()->latest()->first();
        if (!$lastReply) {
            if ($this->status === 'open' && !$this->responder_last_read_at) {
                return true;
            }
            return false;
        }

        $reporterUserId = $this->reporter?->user_id;
        if ($lastReply->author_id !== $reporterUserId) return false;

        if (!$this->responder_last_read_at) return true;
        return $lastReply->created_at->gt($this->responder_last_read_at);
    }
}
