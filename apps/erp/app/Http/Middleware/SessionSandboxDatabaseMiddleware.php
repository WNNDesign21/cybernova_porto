<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class SessionSandboxDatabaseMiddleware
{
    /**
     * Handle an incoming request.
     * Mengisolasi database per-session pengguna secara otomatis.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $sessionId = $session->getId();

        // Pastikan direktori sandbox ada
        $sandboxDir = storage_path('sandbox_db');
        if (!File::exists($sandboxDir)) {
            File::makeDirectory($sandboxDir, 0755, true);
        }

        // Master template database
        $masterDb = database_path('sandbox_template.sqlite');
        if (!File::exists($masterDb) || File::size($masterDb) === 0) {
            $masterDb = database_path('database.sqlite');
        }

        // Jalur database khusus session ini
        $userDbPath = $sandboxDir . DIRECTORY_SEPARATOR . 'sandbox_' . md5($sessionId) . '.sqlite';

        // Jika session ini belum memiliki database terisolasi atau file masih 0 byte, clone dari master template
        if (!File::exists($userDbPath) || File::size($userDbPath) === 0) {
            if (File::exists($masterDb) && File::size($masterDb) > 0) {
                @copy($masterDb, $userDbPath);
                @chmod($userDbPath, 0777);
            }
        }

        // Pastikan target database valid untuk query
        $activeDbPath = (File::exists($userDbPath) && File::size($userDbPath) > 0) ? $userDbPath : $masterDb;

        // Arahkan konfigurasi SQLite Laravel ke file database session ini
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $activeDbPath);
        Config::set('database.connections.sqlite.foreign_key_constraints', false);

        // Reset database connection instance agar membaca file session yang baru
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        // Cleanup: bersihkan database sandbox yang sudah berumur lebih dari 3 jam (expired session)
        $this->cleanOldSandboxes($sandboxDir);

        return $next($request);
    }

    /**
     * Menghapus database sandbox lama yang sudah tidak aktif
     */
    protected function cleanOldSandboxes(string $dir): void
    {
        // Jalankan probabilitas 5% di setiap request agar tidak membebani I/O
        if (rand(1, 20) === 1) {
            $files = File::files($dir);
            $expiryTime = time() - (3 * 3600); // 3 jam
            foreach ($files as $file) {
                if ($file->getMTime() < $expiryTime) {
                    @unlink($file->getRealPath());
                }
            }
        }
    }
}
