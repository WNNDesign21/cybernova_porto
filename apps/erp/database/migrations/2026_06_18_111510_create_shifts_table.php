<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('shift_name')->unique();
            $table->string('description')->nullable();
            $table->string('schedule_in', 5); // e.g. "07:00"
            $table->string('schedule_out', 5); // e.g. "16:00"
            $table->integer('max_overtime')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
