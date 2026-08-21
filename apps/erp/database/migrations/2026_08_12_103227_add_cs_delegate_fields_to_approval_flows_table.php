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
            $table->foreignId('cs_delegate_position_id')->nullable()->constrained('positions')->nullOnDelete()->after('max_amount');
            $table->foreignId('cs_delegate_user_id')->nullable()->constrained('users')->nullOnDelete()->after('cs_delegate_position_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->dropForeign(['cs_delegate_position_id']);
            $table->dropForeign(['cs_delegate_user_id']);
            $table->dropColumn(['cs_delegate_position_id', 'cs_delegate_user_id']);
        });
    }
};
