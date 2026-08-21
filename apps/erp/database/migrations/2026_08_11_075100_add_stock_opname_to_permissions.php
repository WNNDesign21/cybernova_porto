<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $entry = [
            'menu_key'          => 'approvals_stock_opname',
            'menu_name'         => 'Persetujuan Stok Opname',
            'category'          => 'approvals',
            'allowed_roles'     => json_encode(['owner']),
            'allowed_positions' => json_encode([]),
            'allowed_users'     => json_encode([]),
            'created_at'        => now(),
            'updated_at'        => now(),
        ];

        $exists = DB::table('permissions')->where('menu_key', $entry['menu_key'])->exists();
        if (!$exists) {
            DB::table('permissions')->insert($entry);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('menu_key', 'approvals_stock_opname')->delete();
    }
};
