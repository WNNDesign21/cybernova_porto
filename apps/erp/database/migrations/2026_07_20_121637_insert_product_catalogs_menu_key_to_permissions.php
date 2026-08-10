<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $exists = DB::table('permissions')->where('menu_key', 'product_catalogs')->exists();
        if (!$exists) {
            DB::table('permissions')->insert([
                'menu_key' => 'product_catalogs',
                'menu_name' => 'Katalog Produk',
                'category' => 'general',
                'allowed_positions' => json_encode(['1' => 'full', '17' => 'full', '20' => 'full', '21' => 'full']),
                'allowed_roles' => json_encode(['owner' => 'full', 'DEP DIREKTUR' => 'full']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('menu_key', 'product_catalogs')->delete();
    }
};
