<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;

echo "=== TESTING EXPANDED EMPLOYEE SEARCH ===\n";

function runSearch($term) {
    echo "\nSearching for: \"$term\"\n";
    
    $employees = Employee::with(['user', 'outlet', 'position'])
        ->where(function($query) use ($term) {
            $likeTerm = "%{$term}%";
            $query->where('employee_code', 'like', $likeTerm)
                  ->orWhere('nik', 'like', $likeTerm)
                  ->orWhere('phone_number', 'like', $likeTerm)
                  ->orWhere('npwp', 'like', $likeTerm)
                  ->orWhere('religion', 'like', $likeTerm)
                  ->orWhere('employment_status', 'like', $likeTerm)
                  ->orWhereHas('user', function($u) use ($likeTerm) {
                      $u->where('name', 'like', $likeTerm)
                        ->orWhere('email', 'like', $likeTerm);
                  })
                  ->orWhereHas('position', function($p) use ($likeTerm) {
                      $p->where('title', 'like', $likeTerm);
                  })
                  ->orWhereHas('outlet', function($o) use ($likeTerm) {
                      $o->where('name', 'like', $likeTerm);
                  });
        })
        ->get();
        
    echo "Found " . $employees->count() . " employees:\n";
    foreach ($employees as $emp) {
        $name = $emp->user->name ?? 'No Name';
        $email = $emp->user->email ?? 'No Email';
        $pos = $emp->position->title ?? 'No Position';
        $outlet = $emp->outlet->name ?? 'No Outlet';
        echo "- [Code: {$emp->employee_code}] $name ($email) | NIK: {$emp->nik} | Telp: {$emp->phone_number} | Pos: $pos | Outlet: $outlet | Status: {$emp->employment_status}\n";
    }
}

// Get some real data samples first to test search terms
$sample = Employee::with(['user', 'outlet', 'position'])->first();
if ($sample) {
    runSearch($sample->user->name);
    runSearch(substr($sample->nik, 0, 4));
    runSearch($sample->outlet->name);
    runSearch($sample->position->title);
} else {
    echo "No employees found in database to sample test.\n";
}
