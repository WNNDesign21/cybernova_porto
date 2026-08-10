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
        Schema::table('attendances', function (Blueprint $table) {
            $table->time('nh_schedule_in')->nullable()->after('overtime_notes');
            $table->time('nh_schedule_out')->nullable()->after('nh_schedule_in');
            $table->decimal('nh_hourly_rate', 10, 2)->nullable()->after('nh_schedule_out');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['nh_schedule_in', 'nh_schedule_out', 'nh_hourly_rate']);
        });
    }
};
