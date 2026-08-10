<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_annual_resets', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('reset_year');
            $table->timestamp('processed_at');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete()->comment('NULL = otomatis sistem');
            $table->unsignedInteger('total_employees')->default(0);
            $table->decimal('total_days_expired', 10, 2)->default(0);
            $table->json('summary_json')->nullable()->comment('Detail per karyawan untuk audit trail');
            $table->timestamps();
            $table->unique('reset_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_annual_resets');
    }
};
