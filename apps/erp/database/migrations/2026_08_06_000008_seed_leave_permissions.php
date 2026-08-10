<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['menu_key' => 'mgmt_leave_overview',     'menu_name' => 'Leave: Lihat Semua Saldo',           'category' => 'hrd', 'allowed_roles' => json_encode(['owner'])],
            ['menu_key' => 'mgmt_leave_approve',      'menu_name' => 'Leave: Approval Final (Owner)',      'category' => 'hrd', 'allowed_roles' => json_encode(['owner'])],
            ['menu_key' => 'mgmt_leave_settings',     'menu_name' => 'Leave: Kelola Pengaturan Kebijakan', 'category' => 'hrd', 'allowed_roles' => json_encode(['owner'])],
            ['menu_key' => 'mgmt_leave_manual_credit','menu_name' => 'Leave: Input Manual Saldo',          'category' => 'hrd', 'allowed_roles' => json_encode(['owner'])],
            ['menu_key' => 'mgmt_leave_upmk',         'menu_name' => 'Leave: Proses Pencairan UPMK',       'category' => 'hrd', 'allowed_roles' => json_encode(['owner'])],
            ['menu_key' => 'mgmt_leave_hk_conversion','menu_name' => 'Leave: Approve Konversi HK',         'category' => 'hrd', 'allowed_roles' => json_encode(['owner'])],
            ['menu_key' => 'manager_leave_approve',   'menu_name' => 'Leave: Approval Level Manager',      'category' => 'hrd', 'allowed_roles' => json_encode(['owner', 'manager'])],
            ['menu_key' => 'employee_leave_request',  'menu_name' => 'Leave: Ajukan Cuti',                 'category' => 'hrd', 'allowed_roles' => json_encode(['owner', 'manager', 'employee'])],
            ['menu_key' => 'employee_leave_view',     'menu_name' => 'Leave: Lihat Saldo Cuti Sendiri',    'category' => 'hrd', 'allowed_roles' => json_encode(['owner', 'manager', 'employee'])],
        ];

        foreach ($permissions as $perm) {
            $exists = DB::table('permissions')->where('menu_key', $perm['menu_key'])->exists();
            if (!$exists) {
                DB::table('permissions')->insert(array_merge($perm, [
                    'allowed_positions' => json_encode([]),
                    'allowed_users'     => json_encode([]),
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]));
            }
        }

    }

    public function down(): void
    {
        $keys = [
            'mgmt_leave_overview', 'mgmt_leave_approve', 'mgmt_leave_settings',
            'mgmt_leave_manual_credit', 'mgmt_leave_upmk', 'mgmt_leave_hk_conversion',
            'manager_leave_approve', 'employee_leave_request', 'employee_leave_view',
        ];
        DB::table('permissions')->whereIn('menu_key', $keys)->delete();
    }
};
