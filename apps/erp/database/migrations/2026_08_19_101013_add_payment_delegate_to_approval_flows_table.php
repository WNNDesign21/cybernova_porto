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
        Schema::table('approval_flows', function (Blueprint $table) {
            if (!Schema::hasColumn('approval_flows', 'payment_delegate_position_id')) {
                $table->foreignId('payment_delegate_position_id')->nullable()->after('cs_delegate_user_id')->constrained('positions')->nullOnDelete();
            }
            if (!Schema::hasColumn('approval_flows', 'payment_delegate_user_id')) {
                $table->foreignId('payment_delegate_user_id')->nullable()->after('payment_delegate_position_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->dropForeign(['payment_delegate_position_id']);
            $table->dropForeign(['payment_delegate_user_id']);
            $table->dropColumn(['payment_delegate_position_id', 'payment_delegate_user_id']);
        });
    }
};
