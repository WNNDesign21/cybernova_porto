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
        Schema::create('employee_outlet_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('outlet_id')->constrained()->onDelete('cascade');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->timestamps();
            
            $table->index(['employee_id', 'start_date', 'end_date']);
        });

        // Seed initial history data for all existing employees
        $employees = DB::table('employees')->whereNotNull('outlet_id')->get();
        
        foreach ($employees as $employee) {
            $startDate = $employee->join_date ? date('Y-m-d', strtotime($employee->join_date)) : '2020-01-01';
            
            DB::table('employee_outlet_histories')->insert([
                'employee_id' => $employee->id,
                'outlet_id' => $employee->outlet_id,
                'start_date' => $startDate,
                'end_date' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_outlet_histories');
    }
};
