<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah status kolom di MySQL menjadi VARCHAR(50) agar bisa menampung 'pending_close' secara fleksibel dan aman
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('status', 50)->default('open')->change();
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            // Kembalikan ke ENUM jika dirollback
            $table->enum('status', [
                'open',
                'in_progress',
                'responded',
                'pending_validation',
                'closed',
                'rejected',
            ])->default('open')->change();
        });
    }
};
