<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Paksa DROP tabel kpi_results lama yang membawa skema legacy korup
        Schema::dropIfExists('kpi_results');

        // 2. Buat ulang tabel kpi_results murni Tahap 3
        Schema::create('kpi_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('target_type', 100)->default('all');
            $table->unsignedBigInteger('outlet_filter_id')->nullable();
            $table->string('employee_name');
            $table->string('employee_code', 50);
            $table->string('outlet_code', 50)->nullable();
            $table->string('outlet_name')->nullable();
            $table->decimal('total_kpi', 18, 2)->default(0);
            $table->decimal('total_sales', 18, 2)->default(0);
            $table->decimal('achievement_pct', 10, 4)->default(0);
            $table->unsignedInteger('total_kpi_qty')->default(0);
            $table->unsignedInteger('total_sales_qty')->default(0);
            $table->decimal('achievement_qty_pct', 10, 4)->default(0);
            $table->decimal('result_diff', 18, 2)->default(0);
            $table->decimal('result_qty_diff', 10, 2)->default(0);
            $table->decimal('estimated_cashback', 18, 2)->default(0);
            $table->json('recap_payload')->nullable();
            $table->timestamps();

            $table->unique(
                ['employee_id', 'period_start', 'period_end', 'target_type', 'outlet_filter_id'],
                'kpi_results_composite_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_results');
    }
};
