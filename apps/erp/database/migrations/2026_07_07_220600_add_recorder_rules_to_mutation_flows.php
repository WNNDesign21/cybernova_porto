<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mutation_approval_flows', function (Blueprint $table) {
            $table->string('recorder_role')->nullable()->default('hrd'); // hrd, manager, owner, all
            $table->foreignId('recorder_position_id')->nullable()->constrained('positions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mutation_approval_flows', function (Blueprint $table) {
            $table->dropForeign(['recorder_position_id']);
            $table->dropColumn(['recorder_role', 'recorder_position_id']);
        });
    }
};
