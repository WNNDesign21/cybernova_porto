<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Perbaiki data di tabel approval_workflows
        if (Schema::hasTable('approval_workflows')) {
            DB::table('approval_workflows')
                ->whereIn('approver_role', ['20', '14'])
                ->update(['approver_role' => 'hrd']);

            DB::table('approval_workflows')
                ->where('approver_role', '1')
                ->update(['approver_role' => 'owner']);
        }

        // 2. Perbaiki data absensi yang tersangkut di record numeric role
        if (Schema::hasTable('attendances')) {
            DB::table('attendances')
                ->whereIn('pending_approver_role', ['20', '14'])
                ->update(['pending_approver_role' => 'hrd']);

            DB::table('attendances')
                ->where('pending_approver_role', '1')
                ->update(['pending_approver_role' => 'owner']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu reverse karena ini perbaikan data typo/salah konfigurasi
    }
};
