<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->text('late_reason')->nullable()->after('notes');
            $table->text('early_reason')->nullable()->after('late_reason');
            $table->boolean('needs_approval')->default(false)->after('early_reason');
            $table->float('face_match_confidence')->nullable()->after('needs_approval');
        });

        // Seed new permissions
        $permissions = [
            [
                'menu_key' => 'my_attendance_forgot',
                'menu_name' => 'Lupa Absen',
                'category' => 'my_attendance',
                'allowed_roles' => json_encode(['owner' => 'full', 'manager' => 'full', 'employee' => 'full']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'menu_key' => 'my_attendance_sick',
                'menu_name' => 'Sakit',
                'category' => 'my_attendance',
                'allowed_roles' => json_encode(['owner' => 'full', 'manager' => 'full', 'employee' => 'full']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'menu_key' => 'my_attendance_leave',
                'menu_name' => 'Izin/Cuti',
                'category' => 'my_attendance',
                'allowed_roles' => json_encode(['owner' => 'full', 'manager' => 'full', 'employee' => 'full']),
                'allowed_positions' => json_encode([]),
                'allowed_users' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        foreach ($permissions as $p) {
            DB::table('permissions')->insert($p);
        }
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['late_reason', 'early_reason', 'needs_approval', 'face_match_confidence']);
        });

        DB::table('permissions')->whereIn('menu_key', ['my_attendance_forgot', 'my_attendance_sick', 'my_attendance_leave'])->delete();
    }
};
