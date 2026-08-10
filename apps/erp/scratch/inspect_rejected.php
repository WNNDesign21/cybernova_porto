<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$atts = \App\Models\Attendance::whereHas('employee.user', function($q){ $q->where('name', 'like', '%Akun IT%'); })
    ->where('approval_status', 'rejected')
    ->get();

foreach ($atts as $a) {
    echo "ID: {$a->id} | Status: {$a->status} | AppStatus: {$a->approval_status} | In: {$a->clock_in} | Out: {$a->clock_out} | Created: {$a->created_at} | Notes: {$a->notes}\n";
}
