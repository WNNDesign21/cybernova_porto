<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ubah enum target_type untuk mendukung outlet secara aman
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('target_type', 50)->change(); // Ubah ke string dulu agar flexible
        });

        // 2. Buat tabel complaint_members
        Schema::create('complaint_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['complaint_id', 'user_id']);
            $table->index('complaint_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_members');
        Schema::table('complaints', function (Blueprint $table) {
            $table->enum('target_type', ['position', 'department', 'employee'])->change();
        });
    }
};
