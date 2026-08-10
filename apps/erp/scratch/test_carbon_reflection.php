<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Carbon\Carbon;

$clockInDateTime = Carbon::parse('2026-06-22 09:03:00');
$r = new ReflectionMethod($clockInDateTime, 'diffInMinutes');
echo "diffInMinutes defined in: " . $r->getFileName() . " line " . $r->getStartLine() . "\n";
