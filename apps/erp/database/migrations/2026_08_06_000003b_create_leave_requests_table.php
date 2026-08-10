<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('total_days')->default(0)->comment('Hari kerja murni, dikecualikan weekend & libnas');
            $table->boolean('is_urgent')->default(false);
            $table->text('reason')->nullable();
            $table->string('document_path', 500)->nullable();
            $table->string('status', 50)->default('pending_step_0');

            $table->foreignId('manager_approval_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manager_approval_at')->nullable();
            $table->text('manager_notes')->nullable();
            $table->foreignId('owner_approval_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('owner_approval_at')->nullable();
            $table->text('owner_notes')->nullable();
            $table->boolean('attendance_applied')->default(false);
            $table->timestamp('attendance_applied_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
