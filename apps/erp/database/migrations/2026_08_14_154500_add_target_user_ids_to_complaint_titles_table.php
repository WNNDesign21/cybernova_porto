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
        if (Schema::hasTable('complaint_titles') && !Schema::hasColumn('complaint_titles', 'target_user_ids')) {
            Schema::table('complaint_titles', function (Blueprint $table) {
                $table->json('target_user_ids')->nullable()->after('target_position_ids');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('complaint_titles') && Schema::hasColumn('complaint_titles', 'target_user_ids')) {
            Schema::table('complaint_titles', function (Blueprint $table) {
                $table->dropColumn('target_user_ids');
            });
        }
    }
};
