<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insert([
            'menu_key' => 'mgmt_employee_mutations',
            'menu_name' => 'Mutasi Cabang',
            'category' => 'management',
            'allowed_roles' => json_encode([]),
            'allowed_positions' => json_encode([]),
            'allowed_users' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    public function down(): void
    {
        DB::table('permissions')->where('menu_key', 'mgmt_employee_mutations')->delete();
    }
};
