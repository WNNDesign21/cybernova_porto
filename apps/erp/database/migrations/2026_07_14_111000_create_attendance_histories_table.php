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
        Schema::create('attendance_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->onDelete('cascade');
            $table->integer('version_number');
            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();
            $table->string('shift_name')->nullable();
            $table->string('status');
            $table->decimal('overtime_hours', 8, 2)->default(0);
            $table->text('overtime_notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('clock_out_photo_path')->nullable();
            $table->text('proof_img')->nullable(); // JSON array
            $table->text('notes')->nullable();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->onDelete('set null');
            $table->string('approval_status');
            $table->string('nh_schedule_in')->nullable();
            $table->string('nh_schedule_out')->nullable();
            $table->decimal('nh_hourly_rate', 10, 2)->nullable();
            $table->integer('nh_rest_minutes')->default(0);
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('change_reason');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_histories');
    }
};
