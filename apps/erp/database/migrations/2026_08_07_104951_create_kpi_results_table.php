<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel materialized KPI results untuk SQL-level search/sort/paginate.
     * Composite unique key: employee_id + period_start + period_end + target_type + outlet_filter_id.
     */
    public function up(): void
    {
        if (!Schema::hasTable('kpi_results')) {
            Schema::create('kpi_results', function (Blueprint $table) {
                $table->id();

                // Identifiers
                $table->unsignedBigInteger('employee_id');
                $table->date('period_start');
                $table->date('period_end');
                $table->string('target_type', 100)->default('all');
                $table->unsignedBigInteger('outlet_filter_id')->nullable();

                // Denormalized search fields (untuk SQL WHERE)
                $table->string('employee_name', 255)->index();
                $table->string('employee_code', 50)->index();
                $table->string('outlet_code', 50)->nullable()->index();
                $table->string('outlet_name', 255)->nullable()->index();

                // KPI computed values (untuk SQL ORDER BY)
                $table->decimal('total_kpi', 18, 2)->default(0);
                $table->decimal('total_sales', 18, 2)->default(0);
                $table->decimal('achievement_pct', 10, 4)->default(0);
                $table->unsignedInteger('total_kpi_qty')->default(0);
                $table->unsignedInteger('total_sales_qty')->default(0);
                $table->decimal('achievement_qty_pct', 10, 4)->default(0);
                $table->decimal('result_diff', 18, 2)->default(0);
                $table->decimal('result_qty_diff', 10, 2)->default(0);
                $table->decimal('estimated_cashback', 18, 2)->default(0);

                $table->timestamps();

                // Composite unique key — satu baris per karyawan per periode+filter
                $table->unique(
                    ['employee_id', 'period_start', 'period_end', 'target_type', 'outlet_filter_id'],
                    'kpi_results_composite_unique'
                );

                // Index untuk query performa
                $table->index(['period_start', 'period_end', 'target_type'], 'kpi_period_type_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_results');
    }
};
