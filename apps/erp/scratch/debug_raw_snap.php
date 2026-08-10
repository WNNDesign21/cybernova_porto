<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Payroll;

$user = User::where('name', 'like', '%ANDRE ARDIANSYAH%')->first();
$emp = $user->employee;

$p = Payroll::where('employee_id', $emp->id)->where('month', 7)->where('year', 2026)->first();

echo "=== RAW BASE SNAP FOR ANDRE ARDIANSYAH ===\n";
print_r($p->base_snap);
