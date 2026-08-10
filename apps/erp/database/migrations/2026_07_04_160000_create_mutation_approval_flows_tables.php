<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutation_approval_flows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mutation_type')->default('all'); // permanent, backup, all
            $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete(); // jabatan pengaju (null = all)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mutation_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flow_id')->constrained('mutation_approval_flows')->cascadeOnDelete();
            $table->integer('step_order');
            $table->foreignId('approver_position_id')->nullable()->constrained('positions')->nullOnDelete(); // jabatan approver (null = owner/director)
            $table->string('approver_role')->nullable(); // fallback/helper: owner, manager
            $table->boolean('is_final')->default(false);
            $table->timestamps();
        });

        Schema::create('mutation_approval_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_outlet_history_id');
            // We use raw declaration with foreign key to handle long index names safely
            $table->foreign('employee_outlet_history_id', 'eoh_logs_foreign')
                  ->references('id')->on('employee_outlet_histories')
                  ->cascadeOnDelete();
            $table->foreignId('flow_id')->constrained('mutation_approval_flows')->cascadeOnDelete();
            $table->integer('step_order');
            $table->string('status')->default('pending'); // pending, approved, rejected, rollback
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::table('employee_outlet_histories', function (Blueprint $table) {
            $table->foreignId('flow_id')->nullable()->constrained('mutation_approval_flows')->nullOnDelete();
            $table->integer('current_step_order')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employee_outlet_histories', function (Blueprint $table) {
            $table->dropForeign(['flow_id']);
            $table->dropColumn(['flow_id', 'current_step_order']);
        });

        Schema::dropIfExists('mutation_approval_logs');
        Schema::dropIfExists('mutation_approval_steps');
        Schema::dropIfExists('mutation_approval_flows');
    }
};
