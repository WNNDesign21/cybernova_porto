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
        Schema::table('complaints', function (Blueprint $table) {
            if (!Schema::hasColumn('complaints', 'reporter_last_read_at')) {
                $table->timestamp('reporter_last_read_at')->nullable();
            }
            if (!Schema::hasColumn('complaints', 'responder_last_read_at')) {
                $table->timestamp('responder_last_read_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('complaints', 'reporter_last_read_at')) {
                $cols[] = 'reporter_last_read_at';
            }
            if (Schema::hasColumn('complaints', 'responder_last_read_at')) {
                $cols[] = 'responder_last_read_at';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
