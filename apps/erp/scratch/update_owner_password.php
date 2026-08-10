<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "=== MENGUBAH PASSWORD OWNERLOCAL@GMAIL.COM ===\n\n";

$email = 'ownerlocal@gmail.com';
$user = User::where('email', $email)->first();

if ($user) {
    $user->password = Hash::make('admin');
    $user->save();
    echo "Password untuk user '{$email}' berhasil diubah menjadi 'admin' (dan di-hash)! ✅\n";
} else {
    echo "Gagal: User dengan email '{$email}' tidak ditemukan di database. ❌\n";
}
