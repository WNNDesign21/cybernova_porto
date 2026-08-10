<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Payroll;

$user = User::where('name', 'like', '%ANDRE ARDIANSYAH%')->first();
if (!$user || !$user->employee) { echo "User not found\n"; exit; }

$p = Payroll::where('employee_id', $user->employee->id)->where('month', 7)->where('year', 2026)->first();
if (!$p) { echo "Payroll not found\n"; exit; }

echo "PAYROLL DATA FOR ANDRE ARDIANSYAH:\n";
echo "normal_hk_dikerjakan in base_snap: " . ($p->base_snap['normal_hk_dikerjakan'] ?? 'NULL') . "\n";
echo "gaji_dikerjakan in base_snap: " . ($p->base_snap['gaji_dikerjakan'] ?? 'NULL') . "\n";
echo "approved_days in base_snap: " . ($p->base_snap['approved_days'] ?? 'NULL') . "\n";
echo "detail_hadir_snap count: " . count($p->base_snap['detail_hadir_snap'] ?? []) . "\n";
