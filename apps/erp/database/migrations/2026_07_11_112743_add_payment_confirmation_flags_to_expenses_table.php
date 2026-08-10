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
        Schema::table('expenses', function (Blueprint $table) {
            $table->boolean('wa_kirim_sent')->default(false)->after('is_rollback');
            $table->boolean('wa_konfirmasi_sent')->default(false)->after('wa_kirim_sent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['wa_kirim_sent', 'wa_konfirmasi_sent']);
        });
    }
};
