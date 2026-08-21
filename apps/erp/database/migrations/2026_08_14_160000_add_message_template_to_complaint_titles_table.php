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
        if (Schema::hasTable('complaint_titles') && !Schema::hasColumn('complaint_titles', 'message_template')) {
            Schema::table('complaint_titles', function (Blueprint $table) {
                $table->text('message_template')->nullable()->after('description');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('complaint_titles') && Schema::hasColumn('complaint_titles', 'message_template')) {
            Schema::table('complaint_titles', function (Blueprint $table) {
                $table->dropColumn('message_template');
            });
        }
    }
};
