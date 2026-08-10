<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

try {
    DB::beginTransaction();
    $user = User::where('email', 'direktur@mitrasubur.com')->first();
    if (!$user) {
        throw new Exception("User not found!");
    }
    
    echo "Updating user {$user->id} role from {$user->role} to owner...\n";
    $user->update([
        'role' => 'owner'
    ]);
    
    echo "Update successful! New role: " . $user->fresh()->role . "\n";
    DB::rollBack();
} catch (Exception $e) {
    DB::rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
} catch (Throwable $t) {
    DB::rollBack();
    echo "THROWABLE: " . $t->getMessage() . "\n";
}
