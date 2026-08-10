<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_hk_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->tinyInteger('reference_month');
            $table->smallInteger('reference_year');
            $table->unsignedTinyInteger('allocated_hk')->comment('HK yang dialokasikan untuk karyawan');
            $table->unsignedTinyInteger('actual_hk_worked')->comment('Aktual HK yang dikerjakan');
            $table->unsignedTinyInteger('excess_hk')->comment('Kelebihan HK (actual - allocated)');
            $table->decimal('converted_days', 5, 2)->comment('Hari cuti yang akan dikreditkan (ratio 1:1)');
            $table->enum('status', ['pending', 'approved', 'rejected', 'auto_applied'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('leave_transaction_id')->nullable()->constrained('leave_transactions')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'reference_month', 'reference_year'], 'uq_hk_conversion');
            $table->index(['status', 'reference_year', 'reference_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_hk_conversions');
    }
};
