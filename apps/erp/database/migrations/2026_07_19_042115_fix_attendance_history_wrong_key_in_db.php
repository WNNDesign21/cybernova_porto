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
        $exists = DB::table('permissions')->where('menu_key', 'my_attendance_history')->exists();
        if ($exists) {
            DB::table('permissions')->where('menu_key', 'my_attendance_attendance_history')->delete();
        } else {
            DB::table('permissions')
                ->where('menu_key', 'my_attendance_attendance_history')
                ->update([
                    'menu_key'  => 'my_attendance_history',
                    'menu_name' => 'Riwayat Absensi',
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('db', function (Blueprint $table) {
            //
        });
    }
};
