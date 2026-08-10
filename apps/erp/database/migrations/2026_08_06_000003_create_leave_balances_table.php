<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->smallInteger('year');
            $table->decimal('opening_balance', 8, 2)->default(0)->comment('Saldo awal di awal tahun');
            $table->decimal('earned_balance', 8, 2)->default(0)->comment('Total perolehan sepanjang tahun');
            $table->decimal('used_balance', 8, 2)->default(0)->comment('Total yang sudah dipakai');
            $table->decimal('adjusted_balance', 8, 2)->default(0)->comment('Koreksi manual HRD/Owner');
            $table->decimal('expired_balance', 8, 2)->default(0)->comment('Yang hangus saat reset');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year'], 'uq_leave_balance');
            $table->index(['employee_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
