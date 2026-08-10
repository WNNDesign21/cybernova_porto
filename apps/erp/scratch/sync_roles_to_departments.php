<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

$users = User::with('employee.position.department')->get();
echo "--- SYNCHRONIZING USERS ROLES TO DEPARTMENTS ---\n";
$updatedCount = 0;
foreach ($users as $u) {
    if ($u->role === 'owner') {
        echo "User #{$u->id} '{$u->name}' is owner. Skipping.\n";
        continue;
    }

    $deptName = null;
    if ($u->employee && $u->employee->position && $u->employee->position->department) {
        $deptName = $u->employee->position->department->name;
    }

    if ($deptName) {
        if ($u->role !== $deptName) {
            echo "Updating User #{$u->id} '{$u->name}' role from '{$u->role}' to '{$deptName}'.\n";
            $u->role = $deptName;
            $u->save();
            $updatedCount++;
        } else {
            echo "User #{$u->id} '{$u->name}' role is already '{$deptName}'.\n";
        }
    } else {
        // Fallback for users without employees/positions/departments
        $fallback = 'DEP CREW STORE';
        if ($u->role !== $fallback) {
            echo "User #{$u->id} '{$u->name}' has no department. Updating to fallback '{$fallback}'.\n";
            $u->role = $fallback;
            $u->save();
            $updatedCount++;
        }
    }
}
echo "--- SYNCHRONIZATION COMPLETE. Updated: {$updatedCount} users ---\n";
