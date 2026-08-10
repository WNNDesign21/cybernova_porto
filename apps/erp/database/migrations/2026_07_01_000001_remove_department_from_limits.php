<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop foreign keys in try-catch to prevent "key does not exist" errors
        try {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
            });
        } catch (\Exception $e) {}

        try {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->dropForeign(['outlet_id']);
            });
        } catch (\Exception $e) {}

        try {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->dropUnique('limit_outlet_dept_period_unique');
            });
        } catch (\Exception $e) {}

        // Drop department_id column if it exists
        if (Schema::hasColumn('outlet_department_limits', 'department_id')) {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->dropColumn('department_id');
            });
        }

        // Add new unique constraint for outlet_id and period
        try {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->unique(['outlet_id', 'period'], 'limit_outlet_period_unique');
            });
        } catch (\Exception $e) {}
    }

    public function down(): void
    {
        try {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->dropUnique('limit_outlet_period_unique');
            });
        } catch (\Exception $e) {}

        if (!Schema::hasColumn('outlet_department_limits', 'department_id')) {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('cascade');
            });
        }

        try {
            Schema::table('outlet_department_limits', function (Blueprint $table) {
                $table->unique(['outlet_id', 'department_id', 'period'], 'limit_outlet_dept_period_unique');
            });
        } catch (\Exception $e) {}
    }
};
