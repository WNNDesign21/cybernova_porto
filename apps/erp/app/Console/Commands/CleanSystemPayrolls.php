<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Payroll;
use App\Models\Employee;

class CleanSystemPayrolls extends Command
{
    protected $signature = 'payroll:clean-system';
    protected $description = 'Hapus semua record payroll milik akun sistem (system@mitrasubur.com / Mantan Karyawan) dari database';

    public function handle()
    {
        $systemEmployeeIds = Employee::whereHas('user', function ($q) {
            $q->where('email', 'system@mitrasubur.com')
              ->orWhere('email', 'tariktunai@mitrasubur.com');
        })->pluck('id')->toArray();

        if (empty($systemEmployeeIds)) {
            $this->info('Tidak ada karyawan sistem ditemukan. Tidak ada yang perlu dihapus.');
            return 0;
        }

        $count = Payroll::whereIn('employee_id', $systemEmployeeIds)->count();

        if ($count === 0) {
            $this->info('Tidak ada payroll record untuk karyawan sistem. Database sudah bersih.');
            return 0;
        }

        Payroll::whereIn('employee_id', $systemEmployeeIds)->delete();
        $this->info("Berhasil menghapus {$count} payroll record milik akun Mantan Karyawan / Sistem.");

        return 0;
    }
}
