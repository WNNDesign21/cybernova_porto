<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Payroll;
use App\Models\Employee;

// Hapus semua payroll milik email system@mitrasubur.com
$systemIds = Employee::whereHas('user', function($q) {
    $q->where('email', 'system@mitrasubur.com');
})->pluck('id')->toArray();

if (!empty($systemIds)) {
    $count = Payroll::whereIn('employee_id', $systemIds)->count();
    echo "Menghapus {$count} payroll record untuk 'Mantan Karyawan / Sistem'...\n";
    Payroll::whereIn('employee_id', $systemIds)->delete();
    echo "Selesai! Semua payroll Mantan Karyawan / Sistem telah dihapus.\n";
} else {
    echo "Tidak ada karyawan system@ ditemukan.\n";
}
