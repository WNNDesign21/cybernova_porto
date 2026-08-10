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
            // Merge allowed_positions dari record lama ke record yang benar, lalu hapus duplikat
            $oldPositions = json_decode($old->allowed_positions ?? '[]', true) ?: [];
            $newPositions = json_decode($new->allowed_positions ?? '[]', true) ?: [];
            $merged = array_merge($oldPositions, $newPositions);

            $oldRoles = json_decode($old->allowed_roles ?? '[]', true) ?: [];
            $newRoles = json_decode($new->allowed_roles ?? '[]', true) ?: [];
            $mergedRoles = array_merge($oldRoles, $newRoles);

            DB::table('permissions')->where('menu_key', 'my_attendance_history')->update([
                'allowed_positions' => json_encode($merged),
                'allowed_roles'     => json_encode($mergedRoles),
                'menu_name'         => 'Riwayat Absensi',
            ]);
            DB::table('permissions')->where('menu_key', 'Employee Attendance_history')->delete();

        } elseif ($old && !$new) {
            // Hanya ada record lama, rename saja
            DB::table('permissions')->where('menu_key', 'Employee Attendance_history')->update([
                'menu_key'  => 'my_attendance_history',
                'menu_name' => 'Riwayat Absensi',
            ]);
        }
        // Jika hanya $new yang ada → sudah benar, tidak perlu apa-apa
    }

    public function down(): void {}
};
