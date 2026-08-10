<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$employee = \App\Models\Employee::where('user_id', 25)->first();
if ($employee) {
    echo "EMPLOYEE DATA:\n";
    print_r($employee->toArray());
    echo "\nOUTLET DATA:\n";
    if ($employee->outlet) {
        print_r($employee->outlet->toArray());
    } else {
        echo "OUTLET IS NULL\n";
    }
} else {
    echo "EMPLOYEE NOT FOUND FOR USER 25\n";
}
