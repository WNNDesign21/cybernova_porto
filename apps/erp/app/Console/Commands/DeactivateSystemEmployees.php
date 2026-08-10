<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Employee;

class DeactivateSystemEmployees extends Command
{
    protected $signature = 'system:deactivate-fallback-employees';
    protected $description = 'Set semua akun Mantan Karyawan / Sistem menjadi is_active = false secara otomatis di database';

    public function handle()
    {
        $countSystem = Employee::whereHas('user', function($q) {
            $q->where('name', 'like', '%Mantan Karyawan%')
              ->orWhere('name', 'like', '%Sistem%')
              ->orWhere('email', 'system@mitrasubur.com')
              ->orWhere('email', 'tariktunai@mitrasubur.com');
        })->orWhere('employee_code', 'MS000')->update(['is_active' => false]);

        // Nonaktifkan karyawan yang masa kontraknya telah berakhir (contract_end_date <= today)
        $countExpired = Employee::where('is_active', true)
            ->whereNotNull('contract_end_date')
            ->whereDate('contract_end_date', '<=', \Carbon\Carbon::today())
            ->update(['is_active' => false]);

        $this->info("Berhasil meng-deaktifkan {$countSystem} akun Sistem/Mantan dan {$countExpired} karyawan yang masa kontraknya telah habis.");
        return 0;
    }
}
