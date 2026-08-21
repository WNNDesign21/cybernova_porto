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
        if (Schema::hasTable('approval_workflows')) {
            Schema::table('approval_workflows', function (Blueprint $table) {
                if (!Schema::hasColumn('approval_workflows', 'approver_position_id')) {
                    $table->foreignId('approver_position_id')->nullable()->after('approver_role');
                }
                if (!Schema::hasColumn('approval_workflows', 'approver_user_id')) {
                    $table->foreignId('approver_user_id')->nullable()->after('approver_position_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('approval_workflows')) {
            Schema::table('approval_workflows', function (Blueprint $table) {
                if (Schema::hasColumn('approval_workflows', 'approver_user_id')) {
                    $table->dropColumn('approver_user_id');
                }
                if (Schema::hasColumn('approval_workflows', 'approver_position_id')) {
                    $table->dropColumn('approver_position_id');
                }
            });
        }
    }
};
