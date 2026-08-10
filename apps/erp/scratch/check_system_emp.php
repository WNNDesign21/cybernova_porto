<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$emps = DB::table('employees')
    ->whereIn('employee_code', ['TKCAB01', 'TKCAB03', 'TKCAB05', 'TKCAB07'])
    ->get(['id', 'employee_code', 'nik', 'is_active', 'user_id']);

foreach ($emps as $e) {
    $u = DB::table('users')->where('id', $e->user_id)->first();
    echo "ID: {$e->id} | CODE: {$e->employee_code} | NIK: {$e->nik} | ACTIVE: {$e->is_active} | USER: " . ($u->name ?? 'NULL') . "\n";
}
