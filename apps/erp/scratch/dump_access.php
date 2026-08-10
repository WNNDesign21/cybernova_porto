<?php

use App\Models\User;

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = User::where('email', 'ownerlocal@gmail.com')->first();
echo "User: " . $user->name . "\n";
echo "Email: " . $user->email . "\n";
echo "Jabatan ID: " . ($user->employee->position_id ?? 'none') . " (" . ($user->employee->position->name ?? 'none') . ")\n";
echo "Departemen ID: " . ($user->employee->position->department_id ?? 'none') . " (" . ($user->employee->position->department->name ?? 'none') . ")\n";
echo "hasAccess('owner_complaints', 'view'): " . ($user->hasAccess('owner_complaints', 'view') ? 'YES' : 'NO') . "\n";
echo "hasAccess('owner_complaints', 'edit'): " . ($user->hasAccess('owner_complaints', 'edit') ? 'YES' : 'NO') . "\n";
echo "hasAccess('owner_complaints', 'full'): " . ($user->hasAccess('owner_complaints', 'full') ? 'YES' : 'NO') . "\n";

// Cek dari mana asalnya akses ini
$permission = \App\Models\Permission::where('menu_key', 'owner_complaints')->first();
if ($permission) {
    echo "Permission ID: " . $permission->id . "\n";
    echo "Allowed Roles (Dept): " . json_encode($permission->allowed_roles) . "\n";
    echo "Allowed Positions: " . json_encode($permission->allowed_positions) . "\n";
    echo "Allowed Users: " . json_encode($permission->allowed_users) . "\n";
}
