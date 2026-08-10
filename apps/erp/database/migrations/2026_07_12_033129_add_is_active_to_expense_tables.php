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
        Schema::table('expense_brands', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('category_code');
        });

        Schema::table('expense_categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_brands', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('expense_categories', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
