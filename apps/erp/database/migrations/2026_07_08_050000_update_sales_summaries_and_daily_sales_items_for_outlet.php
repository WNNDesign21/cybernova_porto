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
        Schema::table('daily_sales_items', function (Blueprint $table) {
            $table->foreignId('outlet_id')->nullable()->constrained()->onDelete('cascade')->after('daily_sales_report_id');
        });

        Schema::table('sales_summaries', function (Blueprint $table) {
            // Drop old unique key
            $table->dropUnique(['date', 'employee_id']);
            // Add new unique key including outlet_id
            $table->unique(['date', 'employee_id', 'outlet_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_summaries', function (Blueprint $table) {
            $table->dropUnique(['date', 'employee_id', 'outlet_id']);
            $table->unique(['date', 'employee_id']);
        });

        Schema::table('daily_sales_items', function (Blueprint $table) {
            $table->dropForeign(['outlet_id']);
            $table->dropColumn('outlet_id');
        });
    }
};
