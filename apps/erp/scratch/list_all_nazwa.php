<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$allEmployees = \App\Models\Employee::with('user')->get();
foreach ($allEmployees as $e) {
    if ($e->user) {
        if (str_contains(strtolower($e->user->name), 'nazwa') || str_contains(strtolower($e->user->name), 'adriani')) {
            echo 'Emp ID: ' . $e->id . ' | Code: ' . $e->employee_code . ' | Name: ' . $e->user->name . PHP_EOL;
        }
    }
}
