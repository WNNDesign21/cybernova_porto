<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Delete junk sales summaries with invalid years (before 2024)
        DB::table('sales_summaries')->where('date', '<', '2024-01-01')->delete();

        // Delete junk daily sales items and reports with invalid years (before 2024)
        $junkReportIds = DB::table('daily_sales_reports')->where('date', '<', '2024-01-01')->pluck('id');
        if ($junkReportIds->isNotEmpty()) {
            DB::table('daily_sales_items')->whereIn('daily_sales_report_id', $junkReportIds)->delete();
            DB::table('daily_sales_reports')->whereIn('id', $junkReportIds)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No rollback needed for junk data deletion
    }
};
