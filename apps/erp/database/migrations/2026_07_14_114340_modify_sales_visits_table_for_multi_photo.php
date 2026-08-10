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
        Schema::table('sales_visits', function (Blueprint $table) {
            $table->text('visit_photo_img')->change()->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales_visits', function (Blueprint $table) {
            $table->string('visit_photo_img', 255)->change()->nullable();
        });
    }
};
