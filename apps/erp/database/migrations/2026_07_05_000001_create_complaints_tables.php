<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 20)->unique();
            $table->foreignId('reporter_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('reporter_outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            // Target: jabatan / departemen / karyawan spesifik
            $table->enum('target_type', ['position', 'department', 'employee']);
            $table->unsignedBigInteger('target_id');
            $table->enum('urgency', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->string('subject');
            $table->text('body');
            $table->string('attachment_path')->nullable();
            $table->enum('status', [
                'open',
                'in_progress',
                'responded',
                'pending_validation',
                'closed',
                'rejected',
            ])->default('open');
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['target_type', 'target_id']);
            $table->index('status');
            $table->index('reporter_employee_id');
        });

        Schema::create('complaint_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['response', 'validation', 'rollback', 'system'])->default('response');
            $table->text('message');
            $table->string('attachment_path')->nullable();
            $table->timestamps();

            $table->index('complaint_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_replies');
        Schema::dropIfExists('complaints');
    }
};
