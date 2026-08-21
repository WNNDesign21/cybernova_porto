<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE employee_outlet_histories MODIFY COLUMN mutation_type ENUM('permanent', 'backup', 'penempatan_awal') NOT NULL DEFAULT 'permanent'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE employee_outlet_histories MODIFY COLUMN mutation_type ENUM('permanent', 'backup') NOT NULL DEFAULT 'permanent'");
        }
    }
};
