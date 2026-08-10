<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$count = \App\Models\Employee::whereHas('user', function($q) {
    $q->where('name', 'like', '%Mantan Karyawan%')
      ->orWhere('name', 'like', '%Sistem%')
      ->orWhere('email', 'system@mitrasubur.com')
      ->orWhere('email', 'tariktunai@mitrasubur.com');
})->orWhere('employee_code', 'MS000')->update(['is_active' => false]);

echo "Successfully updated {$count} system/fallback employee accounts to is_active = false\n";
