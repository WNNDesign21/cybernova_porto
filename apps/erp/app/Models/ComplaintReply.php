<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintReply extends Model
{
    protected $fillable = [
        'complaint_id',
        'author_id',
        'type',
        'message',
        'attachment_path',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id')->withTrashed();
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'response'   => 'Respon',
            'validation' => 'Validasi Direktur',
            'rollback'   => 'Dikembalikan',
            'system'     => 'Sistem',
            default      => $this->type,
        };
    }
}
