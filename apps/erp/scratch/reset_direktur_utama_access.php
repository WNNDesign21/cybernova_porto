<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Permission;

echo "=== RESET AKSES JABATAN DIREKTUR UTAMA PADA MENU PESAN ===\n\n";

$menuKeys = ['my_complaints', 'complaints_inbox'];

foreach ($menuKeys as $key) {
    $perm = Permission::where('menu_key', $key)->first();
    if ($perm) {
        $allowedPositions = $perm->allowed_positions ?: [];
        if (isset($allowedPositions[25])) {
            unset($allowedPositions[25]);
            $perm->update(['allowed_positions' => $allowedPositions]);
            echo "Sukses: Akses Jabatan Direktur Utama (ID 25) pada '{$key}' di-reset ke None! ✅\n";
        } else {
            echo "Info: Jabatan Direktur Utama memang tidak memiliki setelan khusus pada '{$key}'.\n";
        }
    }
}
