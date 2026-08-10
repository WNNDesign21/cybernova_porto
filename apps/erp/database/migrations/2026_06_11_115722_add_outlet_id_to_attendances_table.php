<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('outlet_id')->nullable()->constrained()->onDelete('set null')->after('employee_id');
        });

        // Populate existing attendance records with their employee's outlet_id (database-agnostic subquery)
        DB::table('attendances')->update([
            'outlet_id' => DB::table('employees')
                ->whereColumn('employees.id', 'attendances.employee_id')
                ->select('outlet_id')
                ->limit(1)
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['outlet_id']);
            $table->dropColumn('outlet_id');
        });
    }
};
