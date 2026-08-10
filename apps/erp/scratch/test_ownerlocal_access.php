<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Permission;

$user = User::where('email', 'ownerlocal@gmail.com')->first();
$menuKeys = ['my_complaints', 'complaints_inbox', 'owner_complaints'];

echo "=== DIAGNOSTIK EVALUASI IZIN ownerlocal@gmail.com ===\n\n";

if (!$user) {
    die("User tidak ditemukan.\n");
}

echo "User ID: " . $user->id . "\n";
echo "User role (kolom role tabel users): '" . $user->role . "'\n";

foreach ($menuKeys as $key) {
    $permission = Permission::where('menu_key', $key)->first();
    if (!$permission) {
        echo "\n[Key: {$key}] -> Permission tidak ditemukan di DB.\n";
        continue;
    }
    
    echo "\n[Key: {$key}] -> Permission name: '{$permission->menu_name}'\n";
    
    $allowedUsers = $permission->allowed_users ?: [];
    echo "  - User specific override: " . ($allowedUsers[$user->id] ?? 'NOT SET') . "\n";
    
    $employee = $user->employee;
    if ($employee) {
        $pos = $employee->position;
        if ($pos) {
            $allowedPositions = $permission->allowed_positions ?: [];
            echo "  - Allowed level untuk Position ID {$employee->position_id} ('{$pos->title}'): " . ($allowedPositions[$employee->position_id] ?? 'NOT SET') . "\n";
            
            $dept = $pos->department;
            if ($dept) {
                $allowedRoles = $permission->allowed_roles ?: [];
                echo "  - Allowed level untuk Department '{$dept->name}': " . ($allowedRoles[trim($dept->name)] ?? 'NOT SET') . "\n";
            }
        }
    }
    
    $userRole = trim($user->role);
    $allowedRoles = $permission->allowed_roles ?: [];
    echo "  - Allowed level untuk User Role (tabel users) '{$userRole}': " . ($allowedRoles[$userRole] ?? 'NOT SET') . "\n";
    
    $hasAccess = $user->hasAccess($key, 'view');
    echo "  => HAS ACCESS = " . ($hasAccess ? 'TRUE' : 'FALSE') . "\n";
}
