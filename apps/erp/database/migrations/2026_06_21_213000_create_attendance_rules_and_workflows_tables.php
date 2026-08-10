<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create attendance_rules table
        Schema::create('attendance_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_code')->unique();
            $table->string('display_name');
            $table->boolean('requires_camera')->default(false);
            $table->boolean('requires_gps')->default(false);
            $table->boolean('requires_face_match')->default(false);
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('requires_notes')->default(false);
            $table->timestamps();
        });

        // 2. Create approval_workflows table
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('rule_code');
            $table->integer('step_number');
            $table->string('approver_role'); // 'hrd', 'manager', 'owner'
            $table->boolean('is_final')->default(false);
            $table->timestamps();

            $table->foreign('rule_code')
                  ->references('rule_code')
                  ->on('attendance_rules')
                  ->onDelete('cascade');
        });

        // 3. Add pending_approver_role to attendances table
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('pending_approver_role')->nullable()->after('approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('pending_approver_role');
        });
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('attendance_rules');
    }
};
