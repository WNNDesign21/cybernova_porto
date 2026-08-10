<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->foreignId('leave_balance_id')->constrained('leave_balances')->cascadeOnDelete();
            $table->foreignId('leave_request_id')->nullable()->constrained('leave_requests')->nullOnDelete();
            $table->enum('transaction_type', ['credit', 'debit']);
            $table->enum('source_type', [
                'hk_conversion',
                'manual_hrd',
                'annual_reset',
                'expiry',
                'leave_usage',
                'upmk_payout',
                'adjustment',
                'opening',
            ]);
            $table->decimal('amount', 8, 2)->comment('Jumlah hari');
            $table->decimal('balance_before', 8, 2);
            $table->decimal('balance_after', 8, 2);
            $table->tinyInteger('reference_month')->nullable();
            $table->smallInteger('reference_year')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'leave_type_id'], 'idx_lt_emp_type');
            $table->index(['employee_id', 'reference_year', 'reference_month'], 'idx_lt_emp_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_transactions');
    }
};
