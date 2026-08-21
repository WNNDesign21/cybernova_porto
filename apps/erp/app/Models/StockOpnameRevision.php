<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameRevision extends Model
{
    protected $fillable = [
        'stock_opname_report_id',
        'version',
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
        'created_by',
        'action_type',
    ];

    protected $casts = [
        'uang_modal'    => 'decimal:2',
        'saldo_apk'     => 'decimal:2',
        'penjualan_acc' => 'decimal:2',
        'livin_dongle'  => 'decimal:2',
        'livin_qr'      => 'decimal:2',
        'total_beban'   => 'decimal:2',
        'total_cash'    => 'decimal:2',
        'hasil'         => 'decimal:2',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(StockOpnameReport::class, 'stock_opname_report_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get array of changed attributes compared to a previous revision
     */
    public function getChangesComparedTo(?StockOpnameRevision $previous): array
    {
        if (!$previous) {
            return [];
        }

        $labels = [
            'saldo_apk'        => 'Saldo Apk MSB',
            'uang_modal'       => 'Uang Modal',
            'penjualan_acc'    => 'Penjualan Acc',
            'livin_dongle'     => 'Livin DONGLE',
            'livin_qr'         => 'Livin QR',
            'total_beban'      => 'Total Beban',
            'total_cash'       => 'Total Cash',
            'hasil'            => 'Hasil (Selisih)',
            'bukti_mutasi_url' => 'Bukti Mutasi',
        ];

        $changes = [];
        foreach ($labels as $field => $label) {
            $oldVal = $previous->{$field};
            $newVal = $this->{$field};

            if ($field === 'bukti_mutasi_url') {
                if ($oldVal !== $newVal) {
                    $changes[] = [
                        'label' => $label,
                        'old'   => $oldVal ? 'File lama' : 'Kosong',
                        'new'   => $newVal ? 'File baru diupload' : 'Kosong',
                    ];
                }
            } else {
                if (abs((float)$oldVal - (float)$newVal) > 0.001) {
                    $changes[] = [
                        'label' => $label,
                        'old'   => 'Rp ' . number_format((float)$oldVal, 0, ',', '.'),
                        'new'   => 'Rp ' . number_format((float)$newVal, 0, ',', '.'),
                    ];
                }
            }
        }

        return $changes;
    }
}
