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
            $table->enum('scope_type', ['global', 'outlet', 'employee'])->default('global')->after('period_month');
            $table->unsignedBigInteger('scope_outlet_id')->nullable()->after('scope_type');
            $table->unsignedBigInteger('scope_employee_id')->nullable()->after('scope_outlet_id');
            $table->enum('cashback_type', ['none', 'flat_per_qty', 'pct_of_amount'])->default('none')->after('scope_employee_id');
            $table->decimal('cashback_flat_value', 15, 2)->default(0.00)->after('cashback_type');
            $table->decimal('cashback_pct_value', 5, 2)->default(0.00)->after('cashback_flat_value');
            $table->decimal('cashback_limit', 15, 2)->default(0.00)->after('cashback_pct_value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_product_targets', function (Blueprint $table) {
            $table->dropColumn([
                'scope_type',
                'scope_outlet_id',
                'scope_employee_id',
                'cashback_type',
                'cashback_flat_value',
                'cashback_pct_value',
                'cashback_limit'
            ]);
        });
    }
};
