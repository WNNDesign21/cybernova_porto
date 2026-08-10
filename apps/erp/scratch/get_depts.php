<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "PERMISSIONS:\n";
foreach (App\Models\Permission::all() as $p) {
    echo "Key: {$p->menu_key} | Name: {$p->menu_name} | Cat: {$p->category}\n";
}
