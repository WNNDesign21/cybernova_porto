<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Hari Kerja per bulan: 22, 26, 28 hari
            $table->unsignedTinyInteger('working_days')->default(26)->after('custom_salary');
            // Surat Peringatan: JSON array [{type, file_path, issued_at, expires_at, notes}]
            $table->json('warning_letters')->nullable()->after('working_days');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['working_days', 'warning_letters']);
        });
    }
};
