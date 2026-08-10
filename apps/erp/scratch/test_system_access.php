<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

echo "=== TDD FULL: VERIFIKASI AKSES SISTEM (SYSTEM ACCESS) ===\n\n";

DB::beginTransaction();

try {
    // 1. Buat test data
    $user = User::create([
        'name' => 'Test Employee Access',
        'email' => 'test_access_' . uniqid() . '@mitrasubur.com',
        'password' => bcrypt('password'),
        'role' => 'DEP SALES'
    ]);

    $position = Position::create([
        'title' => 'Sales Staff',
        'base_salary' => 3500000
    ]);

    $outletId = DB::table('outlets')->first()->id ?? null;

    $employee = Employee::create([
        'user_id' => $user->id,
        'position_id' => $position->id,
        'outlet_id' => $outletId,
        'nik' => 'NIK' . rand(1000, 9999),
        'join_date' => now(),
        'is_active' => true
    ]);

    echo "User & Karyawan Test berhasil dibuat.\n";

    // 2. Case: Default Access (Belum diberi izin)
    // Cek menu mgmt_positions
    $menuKey = 'mgmt_positions';
    
    // Pastikan record permission ada di DB
    $permission = Permission::updateOrCreate(
        ['menu_key' => $menuKey],
        [
            'menu_name' => 'Jabatan dan Gaji',
            'category' => 'setting',
            'allowed_roles' => [],
            'allowed_positions' => [],
            'allowed_users' => []
        ]
    );

    // Default: Harus false (tidak punya akses)
    $hasAccessBefore = $user->hasPageAction($menuKey, 'view');
    assertTest(!$hasAccessBefore, "1. User tidak memiliki akses default ke '{$menuKey}' sebelum dikonfigurasi.");

    // 3. Case: Memberikan akses view via Jabatan (position: Sales Staff)
    $allowedPositions = $permission->allowed_positions ?: [];
    $allowedPositions[$position->id] = 'view';
    $permission->update(['allowed_positions' => $allowedPositions]);

    // Refresh model & cek akses
    $hasAccessAfterPos = $user->hasPageAction($menuKey, 'view');
    assertTest($hasAccessAfterPos, "2. User mendapat akses 'view' ke '{$menuKey}' setelah Jabatan 'Sales Staff' diizinkan.");

    // Cek action edit/create (harus false karena levelnya cuma view)
    $hasEditAfterPos = $user->hasPageAction($menuKey, 'edit');
    assertTest(!$hasEditAfterPos, "3. User TIDAK mendapat akses 'edit' ke '{$menuKey}' jika hanya diberi level 'view'.");

    // 4. Case: Memberikan akses edit via Jabatan (ditingkatkan)
    $allowedPositions[$position->id] = 'edit';
    $permission->update(['allowed_positions' => $allowedPositions]);

    // Cek edit
    $hasEditAfterPosUpdate = $user->hasPageAction($menuKey, 'edit');
    assertTest($hasEditAfterPosUpdate, "4. User mendapat akses 'edit' setelah Jabatannya diizinkan level 'edit'.");

    // 5. Case: Override User Khusus (User specific override: 'none')
    $allowedUsers = $permission->allowed_users ?: [];
    $allowedUsers[$user->id] = 'none';
    $permission->update(['allowed_users' => $allowedUsers]);

    $hasAccessOverride = $user->hasPageAction($menuKey, 'view');
    assertTest(!$hasAccessOverride, "5. User diblokir dari '{$menuKey}' setelah override individu diset ke 'none' (prioritas override user).");

    // 6. Case: Override User Khusus (User specific override: 'full')
    $allowedUsers[$user->id] = 'full';
    $permission->update(['allowed_users' => $allowedUsers]);

    $hasDeleteOverride = $user->hasPageAction($menuKey, 'delete');
    assertTest($hasDeleteOverride, "6. User mendapat akses 'delete' setelah override individu diset ke 'full'.");

    // 7. Case: Halaman Manajemen Departemen (mgmt_departments)
    $deptPermission = Permission::updateOrCreate(
        ['menu_key' => 'mgmt_departments'],
        [
            'menu_name' => 'Departemen',
            'category' => 'setting',
            'allowed_roles' => [],
            'allowed_positions' => [],
            'allowed_users' => []
        ]
    );
    // Beri izin view pada mgmt_departments untuk user ini
    $deptUsers = $deptPermission->allowed_users ?: [];
    $deptUsers[$user->id] = 'view';
    $deptPermission->update(['allowed_users' => $deptUsers]);

    $hasDeptAccess = $user->hasPageAction('mgmt_departments', 'view');
    assertTest($hasDeptAccess, "7. User diizinkan mengakses halaman Manajemen Departemen ('mgmt_departments').");

    // 8. Case: Alur Approval Mutasi (mgmt_mutation_flow) - Pengujian file MutationFlowConfig yang sudah kita perbaiki
    $flowPermission = Permission::updateOrCreate(
        ['menu_key' => 'mgmt_mutation_flow'],
        [
            'menu_name' => 'Alur Approval Mutasi',
            'category' => 'setting',
            'allowed_roles' => [],
            'allowed_positions' => [],
            'allowed_users' => []
        ]
    );
    $flowUsers = $flowPermission->allowed_users ?: [];
    $flowUsers[$user->id] = 'view';
    $flowPermission->update(['allowed_users' => $flowUsers]);

    // Test instance of livewire component simulation
    $hasFlowAccess = $user->hasPageAction('mgmt_mutation_flow', 'view');
    assertTest($hasFlowAccess, "8. User diizinkan mengakses halaman Alur Approval Mutasi ('mgmt_mutation_flow') secara dinamis.");

    // 9. Case: Pengaturan Absensi (owner_attendance_settings)
    $attSettingsPermission = Permission::updateOrCreate(
        ['menu_key' => 'owner_attendance_settings'],
        [
            'menu_name' => 'Pengaturan Absensi',
            'category' => 'setting',
            'allowed_roles' => [],
            'allowed_positions' => [],
            'allowed_users' => []
        ]
    );
    // Cek mapping middleware path owner/attendance-settings ke key owner_attendance_settings
    $mappedKeyAtt = \App\Http\Middleware\SystemAccessMiddleware::getMenuKeyFromPath('owner/attendance-settings');
    assertTest($mappedKeyAtt === 'owner_attendance_settings', "9. Path 'owner/attendance-settings' dipetakan dengan benar ke key 'owner_attendance_settings'.");

    // 10. Case: Pengaturan Target (owner_outlet_targets)
    $targetPermission = Permission::updateOrCreate(
        ['menu_key' => 'owner_outlet_targets'],
        [
            'menu_name' => 'Pengaturan Target',
            'category' => 'setting',
            'allowed_roles' => [],
            'allowed_positions' => [],
            'allowed_users' => []
        ]
    );
    // Cek mapping middleware path owner/outlet-targets ke key owner_outlet_targets
    $mappedKeyTarget = \App\Http\Middleware\SystemAccessMiddleware::getMenuKeyFromPath('owner/outlet-targets');
    assertTest($mappedKeyTarget === 'owner_outlet_targets', "10. Path 'owner/outlet-targets' dipetakan dengan benar ke key 'owner_outlet_targets'.");

    echo "\n=== SELURUH SKENARIO UJI COBA SUKSES! 100% PASS ===\n";

} catch (\Exception $e) {
    echo "\nFAIL: Terjadi error saat testing: " . $e->getMessage() . "\n";
} finally {
    // Rollback transaksional untuk membersihkan DB
    DB::rollBack();
    echo "Pemulihan database (Rollback) berhasil dilakukan. Database kembali bersih! ✅\n";
}

function assertTest($condition, $message) {
    if ($condition) {
        echo " [PASS] {$message} ✅\n";
    } else {
        throw new \Exception("ASSERT FAILED: {$message}");
    }
}
