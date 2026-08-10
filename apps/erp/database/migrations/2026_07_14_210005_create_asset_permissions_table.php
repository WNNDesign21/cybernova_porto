<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('asset_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('position_name')->unique();
            $table->boolean('can_view_all')->default(false);
            $table->boolean('can_view_own')->default(true);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_assign')->default(false);
            $table->boolean('can_return')->default(false);
            $table->boolean('can_retire')->default(false);
            $table->boolean('can_manage_categories')->default(false);
            $table->boolean('can_manage_permissions')->default(false);
            $table->boolean('can_print_qr')->default(false);
            $table->boolean('can_export')->default(false);
            $table->timestamps();
        });

        // Seed default permissions
        $defaults = [
            ['position_name' => 'Owner',          'can_view_all' => 1, 'can_view_own' => 1, 'can_create' => 1, 'can_edit' => 1, 'can_assign' => 1, 'can_return' => 1, 'can_retire' => 1, 'can_manage_categories' => 1, 'can_manage_permissions' => 1, 'can_print_qr' => 1, 'can_export' => 1],
            ['position_name' => 'Direktur',        'can_view_all' => 1, 'can_view_own' => 1, 'can_create' => 1, 'can_edit' => 1, 'can_assign' => 1, 'can_return' => 1, 'can_retire' => 1, 'can_manage_categories' => 1, 'can_manage_permissions' => 0, 'can_print_qr' => 1, 'can_export' => 1],
            ['position_name' => 'Manager Sales',   'can_view_all' => 1, 'can_view_own' => 1, 'can_create' => 0, 'can_edit' => 0, 'can_assign' => 0, 'can_return' => 0, 'can_retire' => 0, 'can_manage_categories' => 0, 'can_manage_permissions' => 0, 'can_print_qr' => 1, 'can_export' => 0],
            ['position_name' => 'Payment',         'can_view_all' => 0, 'can_view_own' => 1, 'can_create' => 0, 'can_edit' => 0, 'can_assign' => 0, 'can_return' => 0, 'can_retire' => 0, 'can_manage_categories' => 0, 'can_manage_permissions' => 0, 'can_print_qr' => 0, 'can_export' => 0],
            ['position_name' => 'Sales',            'can_view_all' => 0, 'can_view_own' => 1, 'can_create' => 0, 'can_edit' => 0, 'can_assign' => 0, 'can_return' => 0, 'can_retire' => 0, 'can_manage_categories' => 0, 'can_manage_permissions' => 0, 'can_print_qr' => 0, 'can_export' => 0],
        ];

        foreach ($defaults as $row) {
            \DB::table('asset_permissions')->insertOrIgnore(array_merge($row, [
                'created_at' => now(), 'updated_at' => now()
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_permissions');
    }
};
