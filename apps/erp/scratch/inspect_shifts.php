<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$shifts = \App\Models\Shift::all(['id', 'shift_name', 'schedule_in', 'schedule_out']);
foreach ($shifts as $s) {
    echo "ID: {$s->id} | Name: {$s->shift_name} | IN: " . var_export($s->getAttributes()['schedule_in'], true) . " | OUT: " . var_export($s->getAttributes()['schedule_out'], true) . "\n";
}
