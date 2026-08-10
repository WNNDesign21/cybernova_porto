<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('clock_out_photo_path')->nullable()->after('photo_path');
            $table->decimal('overtime_hours', 3, 1)->default(0.0)->after('penalty_points');
            $table->text('overtime_notes')->nullable()->after('overtime_hours');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['clock_out_photo_path', 'overtime_hours', 'overtime_notes']);
        });
    }
};
