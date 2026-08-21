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
        // 1. Ubah enum scope_type & tambah scope_position_id pada kpi_product_targets
        Schema::table('kpi_product_targets', function (Blueprint $table) {
            $table->unsignedBigInteger('scope_position_id')->nullable()->after('scope_employee_id');
            $table->foreign('scope_position_id')->references('id')->on('positions')->nullOnDelete();
        });

        // Ubah enum scope_type untuk memasukkan 'position' lewat DB statement jika MySQL
        if (\Illuminate\Support\Facades\DB::getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE kpi_product_targets MODIFY COLUMN scope_type ENUM('global', 'outlet', 'employee', 'position') DEFAULT 'global'");
        }

        // 2. Tambahkan position_id pada outlet_product_targets
        Schema::table('outlet_product_targets', function (Blueprint $table) {
            $table->unsignedBigInteger('position_id')->nullable()->after('outlet_id');
            $table->foreign('position_id')->references('id')->on('positions')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_product_targets', function (Blueprint $table) {
            $table->dropForeign(['scope_position_id']);
            $table->dropColumn('scope_position_id');
        });
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE kpi_product_targets MODIFY COLUMN scope_type ENUM('global', 'outlet', 'employee') DEFAULT 'global'");

        Schema::table('outlet_product_targets', function (Blueprint $table) {
            $table->dropForeign(['position_id']);
            $table->dropColumn('position_id');
        });
    }
};
