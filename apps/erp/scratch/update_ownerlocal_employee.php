<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Employee;

echo "=== UPDATE JABATAN KARYAWAN ownerlocal@gmail.com ===\n\n";

$user = User::where('email', 'ownerlocal@gmail.com')->first();

if ($user) {
    $emp = Employee::where('user_id', $user->id)->first();
    if ($emp) {
        // Update position_id ke 25 (Direktur Utama di DEP DIREKTUR)
        $emp->position_id = 25;
        $emp->save();
        
        echo "Sukses: Jabatan karyawan untuk 'ownerlocal@gmail.com' berhasil diubah ke Direktur Utama (DEP DIREKTUR)! ✅\n";
    } else {
        echo "Gagal: Record employee tidak ditemukan untuk user ini. ❌\n";
    }
} else {
    echo "Gagal: User ownerlocal@gmail.com tidak ditemukan. ❌\n";
}
