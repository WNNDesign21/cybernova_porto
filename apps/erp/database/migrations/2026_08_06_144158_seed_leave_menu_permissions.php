<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;
use App\Models\Position;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ambil seluruh ID Jabatan/Position untuk default access
        $allPositions = Position::pluck('id')->map(fn($id) => (string)$id)->toArray();
        $positionsFullAccess = [];
        foreach ($allPositions as $posId) {
            $positionsFullAccess[$posId] = 'full';
        }

        $leavePermissions = [
            [
                'menu_key'          => 'manager_leave_approve',
                'name'              => 'Persetujuan Cuti',
                'menu_name'         => 'Persetujuan Cuti',
                'category'          => 'approval',
                'allowed_positions' => $positionsFullAccess,
            ],
            [
                'menu_key'          => 'mgmt_leave_overview',
                'name'              => 'Manajemen Cuti',
                'menu_name'         => 'Manajemen Cuti',
                'category'          => 'management',
                'allowed_positions' => $positionsFullAccess,
            ],
            [
                'menu_key'          => 'mgmt_leave_settings',
                'name'              => 'Pengaturan Kebijakan Cuti',
                'menu_name'         => 'Pengaturan Kebijakan Cuti',
                'category'          => 'setting',
                'allowed_positions' => $positionsFullAccess,
            ],
            [
                'menu_key'          => 'employee_leave_view',
                'name'              => 'Saldo & Pengajuan Cuti',
                'menu_name'         => 'Saldo & Pengajuan Cuti',
                'category'          => 'my_attendance',
                'allowed_positions' => $positionsFullAccess,
            ],
        ];

        foreach ($leavePermissions as $perm) {
            $existing = Permission::where('menu_key', $perm['menu_key'])->first();
            if (!$existing) {
                Permission::create([
                    'menu_key'          => $perm['menu_key'],
                    'name'              => $perm['name'],
                    'menu_name'         => $perm['menu_name'],
                    'category'          => $perm['category'],
                    'allowed_positions' => $perm['allowed_positions'],
                    'allowed_users'     => [],
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::whereIn('menu_key', [
            'manager_leave_approve',
            'mgmt_leave_overview',
            'mgmt_leave_settings',
            'employee_leave_view',
        ])->delete();
    }
};
