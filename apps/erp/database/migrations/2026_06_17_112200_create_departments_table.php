<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Position;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create departments table
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        // 2. Add department_id to positions table
        if (!Schema::hasColumn('positions', 'department_id')) {
            Schema::table('positions', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('id');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
            });
        }

        // 3. Seed departments & positions according to mapping
        $mapping = [
            'DEP HRD' => [
                'ADMIN DATA ENTRY',
                'HRD',
                'TRAINER',
                'Direktur',
                'Owner'
            ],
            'DEP PAYMENT' => [
                'ADMIN SALDO',
                'CUSTOMER SERVICE'
            ],
            'DEP SALES MANAGER AREA' => [
                'CLEANING SERVICE',
                'MANAGER SALES',
                'SALES ZONA',
                'Sales Manager',
                'Sales'
            ],
            'DEP CREW STORE' => [
                'PELAYAN TOKO'
            ],
            'DEP GUDANG' => [
                'STAF GUDANG'
            ]
        ];

        foreach ($mapping as $deptName => $titles) {
            $existingDept = DB::table('departments')->where('name', $deptName)->first();
            if ($existingDept) {
                $deptId = $existingDept->id;
            } else {
                $deptId = DB::table('departments')->insertGetId([
                    'name' => $deptName,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            foreach ($titles as $title) {
                // Check if position already exists in the database
                $existing = Position::where('title', $title)->first();
                if ($existing) {
                    $existing->update([
                        'department_id' => $deptId
                    ]);
                } else {
                    // Create new position using Eloquent (ensuring base_salary encryption is triggered)
                    Position::create([
                        'title' => $title,
                        'base_salary' => str_contains(strtolower($title), 'manager') || str_contains(strtolower($title), 'direktur') || str_contains(strtolower($title), 'hrd') ? 7500000 : 3500000,
                        'meal_allw' => 150000,
                        'transport_allw' => 150000,
                        'department_id' => $deptId,
                        'kpi_config_json' => ['discipline' => 40, 'sales' => 30, 'sop' => 30]
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });

        Schema::dropIfExists('departments');
    }
};
