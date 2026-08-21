<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kpi_results')) {
            // 1. Eksekusi RAW ALTER TABLE untuk menjamin metric_id menjadi NULLABLE jika di MySQL
            if (Schema::hasColumn('kpi_results', 'metric_id') && DB::getDriverName() === 'mysql') {
                try {
                    DB::statement("ALTER TABLE `kpi_results` MODIFY `metric_id` BIGINT UNSIGNED NULL;");
                } catch (\Throwable $e) {
                    // Fallback jika tipe data metric_id di DB produksi sedikit berbeda
                    try {
                        DB::statement("ALTER TABLE `kpi_results` CHANGE `metric_id` `metric_id` BIGINT UNSIGNED NULL;");
                    } catch (\Throwable $ex) {}
                }
            }

            // 2. Pastikan seluruh kolom baru Tahap 3 tersedia
            Schema::table('kpi_results', function (Blueprint $table) {
                if (!Schema::hasColumn('kpi_results', 'period_start')) {
                    $table->date('period_start')->nullable()->after('employee_id');
                }
                if (!Schema::hasColumn('kpi_results', 'period_end')) {
                    $table->date('period_end')->nullable()->after('period_start');
                }
                if (!Schema::hasColumn('kpi_results', 'target_type')) {
                    $table->string('target_type', 100)->default('all')->after('period_end');
                }
                if (!Schema::hasColumn('kpi_results', 'outlet_filter_id')) {
                    $table->unsignedBigInteger('outlet_filter_id')->nullable()->after('target_type');
                }
                if (!Schema::hasColumn('kpi_results', 'employee_name')) {
                    $table->string('employee_name')->nullable();
                }
                if (!Schema::hasColumn('kpi_results', 'employee_code')) {
                    $table->string('employee_code', 50)->nullable();
                }
                if (!Schema::hasColumn('kpi_results', 'outlet_code')) {
                    $table->string('outlet_code', 50)->nullable();
                }
                if (!Schema::hasColumn('kpi_results', 'outlet_name')) {
                    $table->string('outlet_name')->nullable();
                }
                if (!Schema::hasColumn('kpi_results', 'total_kpi')) {
                    $table->decimal('total_kpi', 18, 2)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'total_sales')) {
                    $table->decimal('total_sales', 18, 2)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'achievement_pct')) {
                    $table->decimal('achievement_pct', 10, 4)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'total_kpi_qty')) {
                    $table->unsignedInteger('total_kpi_qty')->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'total_sales_qty')) {
                    $table->unsignedInteger('total_sales_qty')->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'achievement_qty_pct')) {
                    $table->decimal('achievement_qty_pct', 10, 4)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'result_diff')) {
                    $table->decimal('result_diff', 18, 2)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'result_qty_diff')) {
                    $table->decimal('result_qty_diff', 10, 2)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'estimated_cashback')) {
                    $table->decimal('estimated_cashback', 18, 2)->default(0);
                }
                if (!Schema::hasColumn('kpi_results', 'recap_payload')) {
                    $table->json('recap_payload')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // No-op for safety
    }
};
