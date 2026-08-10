<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$atts = App\Models\Attendance::where('approval_status', 'tier1_approved')->get();
foreach($atts as $a) {
    echo "ID: " . $a->id . ", Pending Role: " . $a->pending_approver_role . "\n";
}
