<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;
use Carbon\Carbon;

$emp = Employee::whereHas('user', fn($q) => $q->where('name', 'like', '%ANDRE ARDIANSYAH%'))->first();
$payroll = \App\Models\Payroll::where('employee_id', $emp->id)->where('month', 7)->where('year', 2026)->first();
$snap = $payroll->base_snap;

echo "=== detail_late_snap saat ini ===\n";
foreach (($snap['detail_late_snap'] ?? []) as $r) {
    echo "  " . json_encode($r) . "\n";
}
echo "Total: " . count($snap['detail_late_snap'] ?? []) . " baris\n";
echo "potongan_keterlambatan: " . var_export($snap['potongan_keterlambatan'] ?? 'NOT SET', true) . "\n";
