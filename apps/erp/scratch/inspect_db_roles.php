<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== DEPARTEMEN DI DATABASE ===\n";
foreach (DB::table('departments')->get() as $d) {
    echo "ID: {$d->id} | Name: {$d->name}\n";
}

echo "\n=== JABATAN (POSITIONS) DI DATABASE ===\n";
foreach (DB::table('positions')->get() as $p) {
    echo "ID: {$p->id} | Title: {$p->title} | Dept ID: {$p->department_id}\n";
}

echo "\n=== DETAIL EMPLOYEE UNTUK USER ownerlocal@gmail.com ===\n";
$user = DB::table('users')->where('email', 'ownerlocal@gmail.com')->first();
if ($user) {
    $emp = DB::table('employees')->where('user_id', $user->id)->first();
    if ($emp) {
        echo "Employee ID: {$emp->id} | NIK: {$emp->nik} | Position ID: {$emp->position_id}\n";
    } else {
        echo "Tidak ada record employee untuk user ini.\n";
    }
}
