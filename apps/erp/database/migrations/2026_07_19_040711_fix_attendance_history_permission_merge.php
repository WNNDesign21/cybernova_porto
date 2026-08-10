<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $old = DB::table('permissions')->where('menu_key', 'Employee Attendance_history')->first();
        $new = DB::table('permissions')->where('menu_key', 'my_attendance_history')->first();

        if ($old && $new) {
            $merged = array_merge(
                json_decode($old->allowed_positions ?? '[]', true) ?: [],
                json_decode($new->allowed_positions ?? '[]', true) ?: []
            );
            $mergedRoles = array_merge(
                json_decode($old->allowed_roles ?? '[]', true) ?: [],
                json_decode($new->allowed_roles ?? '[]', true) ?: []
            );
            DB::table('permissions')->where('menu_key', 'my_attendance_history')->update([
                'allowed_positions' => json_encode($merged),
                'allowed_roles'     => json_encode($mergedRoles),
                'menu_name'         => 'Riwayat Absensi',
            ]);
            DB::table('permissions')->where('menu_key', 'Employee Attendance_history')->delete();

        } elseif ($old && !$new) {
            DB::table('permissions')->where('menu_key', 'Employee Attendance_history')->update([
                'menu_key'  => 'my_attendance_history',
                'menu_name' => 'Riwayat Absensi',
            ]);
        }
    }

    public function down(): void {}
};
