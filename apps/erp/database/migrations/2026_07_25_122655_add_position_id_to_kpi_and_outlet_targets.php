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
        Schema::table('kpi_product_targets', function (Blueprint $table) {
            if (!Schema::hasColumn('kpi_product_targets', 'outlets_json')) {
                $table->json('outlets_json')->nullable();
            }
            if (!Schema::hasColumn('kpi_product_targets', 'positions_json')) {
                $table->json('positions_json')->nullable()->after('outlets_json');
            }
            if (!Schema::hasColumn('kpi_product_targets', 'employees_json')) {
                $table->json('employees_json')->nullable()->after('positions_json');
            }
        });

        Schema::table('positions', function (Blueprint $table) {
            if (!Schema::hasColumn('positions', 'kpi_view_scope')) {
                $table->string('kpi_view_scope')->default('all')->after('kpi_config_json');
            }
            if (!Schema::hasColumn('positions', 'can_manage_access')) {
                $table->boolean('can_manage_access')->default(false)->after('kpi_view_scope');
            }
            if (!Schema::hasColumn('positions', 'can_manage_product_targets')) {
                $table->boolean('can_manage_product_targets')->default(false)->after('can_manage_access');
            }
            if (!Schema::hasColumn('positions', 'can_manage_brand_targets')) {
                $table->boolean('can_manage_brand_targets')->default(false)->after('can_manage_product_targets');
            }
        });

        // Deactivate all Mantan Karyawan / Sistem fallback employees
        \Illuminate\Support\Facades\DB::table('employees')
            ->whereIn('user_id', function($q) {
                $q->select('id')->from('users')
                  ->where('name', 'like', '%Mantan Karyawan%')
                  ->orWhere('name', 'like', '%Sistem%')
                  ->orWhere('email', 'system@mitrasubur.com')
                  ->orWhere('email', 'tariktunai@mitrasubur.com');
            })
            ->orWhere('employee_code', 'MS000')
            ->update(['is_active' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_product_targets', function (Blueprint $table) {
            $table->dropColumn(['outlets_json', 'positions_json', 'employees_json']);
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn(['kpi_view_scope', 'can_manage_access', 'can_manage_product_targets', 'can_manage_brand_targets']);
        });
    }
};
