<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;
use App\Helpers\EmployeeLifecycleHelper;

// Simulasi objek Karyawan dengan join_date 4 Aug 2026 dan contract_end_date 20 Aug 2026
$dummyEmp = (object)[
    'join_date' => '2026-08-04',
    'contract_end_date' => '2026-08-20',
];

echo "=== TEST EMPLOYEE LIFECYCLE HELPER ===\n";
echo "Tanggal 01 Aug 2026 (Sebelum Join): " . EmployeeLifecycleHelper::getDayLifecycleStatus($dummyEmp, '2026-08-01') . "\n";
echo "Tanggal 04 Aug 2026 (Tanggal Join) : " . EmployeeLifecycleHelper::getDayLifecycleStatus($dummyEmp, '2026-08-04') . "\n";
echo "Tanggal 10 Aug 2026 (Masa Aktif)   : " . EmployeeLifecycleHelper::getDayLifecycleStatus($dummyEmp, '2026-08-10') . "\n";
echo "Tanggal 20 Aug 2026 (Habis Kontrak): " . EmployeeLifecycleHelper::getDayLifecycleStatus($dummyEmp, '2026-08-20') . "\n";
echo "Tanggal 21 Aug 2026 (Setelah Kontrak): " . EmployeeLifecycleHelper::getDayLifecycleStatus($dummyEmp, '2026-08-21') . "\n";

echo "\nKeaktifan Bulanan:\n";
echo "Bulan 07/2026: " . (EmployeeLifecycleHelper::isEmployeeActiveInMonth($dummyEmp, 7, 2026) ? 'AKTIF' : 'TIDAK AKTIF') . "\n";
echo "Bulan 08/2026: " . (EmployeeLifecycleHelper::isEmployeeActiveInMonth($dummyEmp, 8, 2026) ? 'AKTIF' : 'TIDAK AKTIF') . "\n";
echo "Bulan 09/2026: " . (EmployeeLifecycleHelper::isEmployeeActiveInMonth($dummyEmp, 9, 2026) ? 'AKTIF' : 'TIDAK AKTIF') . "\n";
