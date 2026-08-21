<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $entries = [
            [
                'menu_key'          => 'my_recruitment_request',
                'menu_name'         => 'Pengajuan Karyawan Baru',
                'category'          => 'self_service',
                'allowed_roles'     => json_encode(['owner', 'manager', 'employee']),
                'allowed_positions' => json_encode([]),
                'allowed_users'     => json_encode([]),
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            [
                'menu_key'          => 'approvals_recruitment',
                'menu_name'         => 'Persetujuan Karyawan Baru',
                'category'          => 'approvals',
                'allowed_roles'     => json_encode(['owner']),
                'allowed_positions' => json_encode([]),
                'allowed_users'     => json_encode([]),
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
        ];

        foreach ($entries as $entry) {
            $exists = DB::table('permissions')->where('menu_key', $entry['menu_key'])->exists();
            if (!$exists) {
                DB::table('permissions')->insert($entry);
            }
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('menu_key', [
            'my_recruitment_request',
            'approvals_recruitment',
        ])->delete();
    }
};
