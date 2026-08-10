<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Delete all seeded/dummy expenses on the server
        DB::table('expenses')
            ->where('description', 'like', '%rutin%')
            ->orWhereIn('description', ['Listrik April', 'Sewa Ruko', 'Biaya bulanan outlet'])
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No rollback action needed for deleting dummy data
    }
};
