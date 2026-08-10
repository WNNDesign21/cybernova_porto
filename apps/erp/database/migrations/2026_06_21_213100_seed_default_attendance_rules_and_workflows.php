<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Seed attendance_rules
        $rules = [
            [
                'rule_code' => 'forgot',
                'display_name' => 'Lupa Absensi',
                'requires_camera' => false,
                'requires_gps' => false,
                'requires_face_match' => false,
                'requires_attachment' => true,
                'requires_notes' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'sick',
                'display_name' => 'Sakit',
                'requires_camera' => false,
                'requires_gps' => false,
                'requires_face_match' => false,
                'requires_attachment' => true,
                'requires_notes' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'leave',
                'display_name' => 'Izin / Cuti',
                'requires_camera' => false,
                'requires_gps' => false,
                'requires_face_match' => false,
                'requires_attachment' => true,
                'requires_notes' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'present_normal',
                'display_name' => 'Absen Normal (Tidak Telat)',
                'requires_camera' => true,
                'requires_gps' => true,
                'requires_face_match' => true,
                'requires_attachment' => false,
                'requires_notes' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'present_late',
                'display_name' => 'Masuk Telat',
                'requires_camera' => true,
                'requires_gps' => true,
                'requires_face_match' => true,
                'requires_attachment' => false,
                'requires_notes' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'early_leave',
                'display_name' => 'Pulang Cepat',
                'requires_camera' => false,
                'requires_gps' => false,
                'requires_face_match' => false,
                'requires_attachment' => false,
                'requires_notes' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'forgot_out',
                'display_name' => 'Lupa Absen Pulang',
                'requires_camera' => false,
                'requires_gps' => false,
                'requires_face_match' => false,
                'requires_attachment' => true,
                'requires_notes' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_code' => 'dayoff',
                'display_name' => 'Dayoff (Libur Kerja)',
                'requires_camera' => false,
                'requires_gps' => false,
                'requires_face_match' => false,
                'requires_attachment' => false,
                'requires_notes' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('attendance_rules')->insert($rules);

        // 2. Seed approval_workflows
        $workflows = [
            // Lupa Absensi: HRD -> Owner
            ['rule_code' => 'forgot', 'step_number' => 1, 'approver_role' => 'hrd', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'forgot', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Sakit: HRD -> Owner
            ['rule_code' => 'sick', 'step_number' => 1, 'approver_role' => 'hrd', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'sick', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Izin / Cuti: HRD -> Owner
            ['rule_code' => 'leave', 'step_number' => 1, 'approver_role' => 'hrd', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'leave', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Absen Normal: Manager (Final)
            ['rule_code' => 'present_normal', 'step_number' => 1, 'approver_role' => 'manager', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Masuk Telat: Manager -> Owner
            ['rule_code' => 'present_late', 'step_number' => 1, 'approver_role' => 'manager', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'present_late', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Pulang Cepat: Manager -> Owner
            ['rule_code' => 'early_leave', 'step_number' => 1, 'approver_role' => 'manager', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'early_leave', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Lupa Absen Pulang: HRD -> Owner
            ['rule_code' => 'forgot_out', 'step_number' => 1, 'approver_role' => 'hrd', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'forgot_out', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],

            // Dayoff: HRD -> Owner
            ['rule_code' => 'dayoff', 'step_number' => 1, 'approver_role' => 'hrd', 'is_final' => false, 'created_at' => now(), 'updated_at' => now()],
            ['rule_code' => 'dayoff', 'step_number' => 2, 'approver_role' => 'owner', 'is_final' => true, 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('approval_workflows')->insert($workflows);

        // 3. Seed menu permission for Owner Settings
        DB::table('permissions')->insert([
            'menu_key' => 'owner_attendance_settings',
            'menu_name' => 'Pengaturan Absensi',
            'category' => 'management',
            'allowed_roles' => json_encode(['owner' => 'full']),
            'allowed_positions' => json_encode([]),
            'allowed_users' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('permissions')->where('menu_key', 'owner_attendance_settings')->delete();
        DB::table('approval_workflows')->truncate();
        DB::table('attendance_rules')->truncate();
    }
};
