<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('approval_flow_steps', 'step_label')) {
            Schema::table('approval_flow_steps', function (Blueprint $table) {
                $table->string('step_label')->nullable()->after('step_order');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('approval_flow_steps', 'step_label')) {
            Schema::table('approval_flow_steps', function (Blueprint $table) {
                $table->dropColumn('step_label');
            });
        }
    }
};
