<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('permissions')->insert([
            'menu_key' => 'mgmt_expense_master',
            'menu_name' => 'Merek & Jenis Beban',
            'category' => 'management',
            'allowed_roles' => json_encode(['owner']),
            'allowed_positions' => json_encode([]),
            'allowed_users' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('permissions')->where('menu_key', 'mgmt_expense_master')->delete();
    }
};
