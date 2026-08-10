<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insert([
            'menu_key' => 'mgmt_expense_limits',
            'menu_name' => 'Limit Anggaran Beban',
            'category' => 'management',
            'allowed_roles' => json_encode(['owner']),
            'allowed_positions' => json_encode([]),
            'allowed_users' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('permissions')->where('menu_key', 'mgmt_expense_limits')->delete();
    }
};
