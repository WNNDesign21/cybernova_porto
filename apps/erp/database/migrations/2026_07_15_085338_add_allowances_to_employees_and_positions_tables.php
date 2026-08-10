<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->decimal('position_allw', 15, 2)->default(0)->after('transport_allw');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('custom_position_allw', 15, 2)->nullable()->after('custom_salary');
            $table->decimal('custom_transport_allw', 15, 2)->nullable()->after('custom_position_allw');
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('position_allw');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['custom_position_allw', 'custom_transport_allw']);
        });
    }
};
