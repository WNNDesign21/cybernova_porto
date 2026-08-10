<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

$user = User::where('email', 'ownerlocal@gmail.com')->with('employee.position.department')->first();

if ($user) {
    echo "=== DATA USER ownerlocal@gmail.com ===\n";
    echo "ID: " . $user->id . "\n";
    echo "Name: " . $user->name . "\n";
    echo "Role User (di tabel users): " . $user->role . "\n";
    
    $emp = $user->employee;
    if ($emp) {
        echo "NIK Karyawan: " . $emp->nik . "\n";
        echo "Outlet ID: " . $emp->outlet_id . "\n";
        
        $pos = $emp->position;
        if ($pos) {
            echo "ID Jabatan: " . $pos->id . "\n";
            echo "Nama Jabatan (Position): " . $pos->title . "\n";
            
            $dept = $pos->department;
            if ($dept) {
                echo "ID Departemen: " . $dept->id . "\n";
                echo "Nama Departemen: " . $dept->name . "\n";
            } else {
                echo "Departemen tidak ditemukan untuk jabatan ini.\n";
            }
        } else {
            echo "Jabatan tidak ditemukan untuk karyawan ini.\n";
        }
    } else {
        echo "Karyawan tidak terelasi dengan user ini.\n";
    }
} else {
    echo "User ownerlocal@gmail.com tidak ditemukan.\n";
}
