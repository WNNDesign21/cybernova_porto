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
        Schema::table('employee_outlet_histories', function (Blueprint $table) {
            $table->string('status')->default('pending_sales_manager')->after('notes');
            $table->string('sales_manager_approval')->nullable()->after('status');
            $table->text('sales_manager_notes')->nullable()->after('sales_manager_approval');
            $table->string('director_approval')->nullable()->after('sales_manager_notes');
            $table->text('director_notes')->nullable()->after('director_approval');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_outlet_histories', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'sales_manager_approval',
                'sales_manager_notes',
                'director_approval',
                'director_notes'
            ]);
        });
    }
};
