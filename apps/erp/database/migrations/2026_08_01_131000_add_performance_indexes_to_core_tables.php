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
        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['employee_id', 'clock_in'], 'idx_att_emp_clockin_v2');
            $table->index(['employee_id', 'clock_out'], 'idx_att_emp_clockout_v2');
            $table->index(['approval_status', 'clock_in'], 'idx_att_app_clockin_v2');
        });

        Schema::table('daily_sales_reports', function (Blueprint $table) {
            $table->index('date', 'idx_dsr_date_v2');
        });

        Schema::table('daily_sales_items', function (Blueprint $table) {
            $table->index(['daily_sales_report_id', 'sales_code'], 'idx_dsi_report_sales_v2');
            $table->index('type', 'idx_dsi_type_v2');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['status', 'date', 'outlet_id'], 'idx_exp_status_date_outlet_v2');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->index(['employee_id', 'year', 'month'], 'idx_pay_emp_yr_mth_v2');
        });

        Schema::table('employee_outlet_histories', function (Blueprint $table) {
            $table->index(['employee_id', 'start_date', 'status'], 'idx_eoh_emp_date_status_v2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('idx_att_emp_clockin_v2');
            $table->dropIndex('idx_att_emp_clockout_v2');
            $table->dropIndex('idx_att_app_clockin_v2');
        });

        Schema::table('daily_sales_reports', function (Blueprint $table) {
            $table->dropIndex('idx_dsr_date_v2');
        });

        Schema::table('daily_sales_items', function (Blueprint $table) {
            $table->dropIndex('idx_dsi_report_sales_v2');
            $table->dropIndex('idx_dsi_type_v2');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_exp_status_date_outlet_v2');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropIndex('idx_pay_emp_yr_mth_v2');
        });

        Schema::table('employee_outlet_histories', function (Blueprint $table) {
            $table->dropIndex('idx_eoh_emp_date_status_v2');
        });
    }
};
