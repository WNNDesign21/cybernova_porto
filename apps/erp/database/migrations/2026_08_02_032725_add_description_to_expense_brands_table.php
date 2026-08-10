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
            if (!Schema::hasColumn('expense_brands', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_brands', function (Blueprint $table) {
            if (Schema::hasColumn('expense_brands', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
