<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalWorkflow extends Model
{
    protected $fillable = [
        'rule_code',
        'step_number',
        'approver_role',
        'approver_position_id',
        'approver_user_id',
        'is_final',
    ];

    protected $casts = [
        'step_number' => 'integer',
        'is_final' => 'boolean',
    ];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AttendanceRule::class, 'rule_code', 'rule_code');
    }

    public static function syncPermissions(): void
    {
        $permission = Permission::firstOrCreate(
            ['menu_key' => 'approvals_attendance'],
            [
                'name'        => 'Persetujuan Absen',
                'category'    => 'APPROVAL',
                'type'        => 'modul',
                'description' => 'Memvalidasi pengajuan perubahan absensi staf',
            ]
        );

        $workflows = self::all();
        $allowedPositions = [];
        $allowedUsers = [];

        foreach ($workflows as $wf) {
            // 1. Jika ada approver_position_id spesifik
            if ($wf->approver_position_id) {
                $allowedPositions[(string) $wf->approver_position_id] = 'full';
            }

            // 2. Jika ada approver_user_id spesifik
            if ($wf->approver_user_id) {
                $allowedUsers[(string) $wf->approver_user_id] = 'full';
            }

            // 3. Match dari approver_role (misal: 'hrd', 'manager', 'supervisor', atau nama posisi)
            $roleStr = strtolower(trim($wf->approver_role ?? ''));
            if ($roleStr && !in_array($roleStr, ['owner', 'direktur', 'dep direktur'], true)) {
                $matchingPositions = Position::whereRaw('LOWER(title) LIKE ?', ['%' . $roleStr . '%'])
                    ->pluck('id');

                foreach ($matchingPositions as $posId) {
                    $allowedPositions[(string) $posId] = 'full';
                }
            }
        }

        $permission->update([
            'allowed_positions' => $allowedPositions,
            'allowed_users'     => $allowedUsers,
        ]);
    }
}
