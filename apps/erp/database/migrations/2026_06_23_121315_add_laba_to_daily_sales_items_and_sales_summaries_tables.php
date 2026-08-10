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
            $table->decimal('laba', 15, 2)->default(0)->after('amount');
        });

        Schema::table('sales_summaries', function (Blueprint $table) {
            $table->decimal('total_laba', 15, 2)->default(0)->after('total_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_sales_items', function (Blueprint $table) {
            $table->dropColumn('laba');
        });

        Schema::table('sales_summaries', function (Blueprint $table) {
            $table->dropColumn('total_laba');
        });
    }
};
