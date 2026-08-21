<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('approval_flow_steps', function (Blueprint $table) {
            if (!Schema::hasColumn('approval_flow_steps', 'delegate_position_id')) {
                $table->foreignId('delegate_position_id')->nullable()->after('approver_user_id')->constrained('positions')->nullOnDelete();
            }
            if (!Schema::hasColumn('approval_flow_steps', 'delegate_user_id')) {
                $table->foreignId('delegate_user_id')->nullable()->after('delegate_position_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_flow_steps', function (Blueprint $table) {
            $table->dropForeign(['delegate_position_id']);
            $table->dropForeign(['delegate_user_id']);
            $table->dropColumn(['delegate_position_id', 'delegate_user_id']);
        });
    }
};
