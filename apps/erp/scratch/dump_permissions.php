<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$permissions = \App\Models\Permission::all();
foreach ($permissions as $p) {
    echo "ID: " . $p->id . " | Menu Key: " . $p->menu_key . " | Label/Name: " . ($p->menu_name ?: 'none') . "\n";
}
