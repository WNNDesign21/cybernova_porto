<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->text('position_allw')->nullable()->change();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->text('custom_position_allw')->nullable()->change();
            $table->text('custom_transport_allw')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->decimal('position_allw', 15, 2)->default(0)->change();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('custom_position_allw', 15, 2)->nullable()->change();
            $table->decimal('custom_transport_allw', 15, 2)->nullable()->change();
        });
    }
};
