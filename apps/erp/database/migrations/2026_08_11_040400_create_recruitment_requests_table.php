<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->foreignId('position_id')->constrained('positions')->cascadeOnDelete();
            $table->integer('qty_needed')->default(1);
            $table->string('reason')->nullable(); // 'replacement', 'expansion', 'workload_increase'
            $table->text('job_description')->nullable();
            $table->string('urgency')->default('normal'); // 'normal', 'high', 'urgent'
            $table->text('notes')->nullable();
            $table->string('status')->default('pending'); // 'pending', 'approved', 'rejected'
            $table->integer('current_step_order')->default(1);
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index(['outlet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_requests');
    }
};
