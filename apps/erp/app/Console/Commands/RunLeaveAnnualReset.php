<?php

namespace App\Console\Commands;

use App\Services\LeaveExpiryService;
use App\Services\LeaveSettingService;
use Illuminate\Console\Command;

class RunLeaveAnnualReset extends Command
{
    protected $signature   = 'leave:annual-reset {--year= : Tahun yang di-reset (default: tahun lalu)} {--force : Paksa jalan meski auto_annual_reset=false}';
    protected $description = 'Reset saldo cuti tahunan (Pool 1) — hanguskan sisa saldo yang tidak diambil.';

    public function handle(LeaveExpiryService $expiry, LeaveSettingService $settings): int
    {
        $year = (int)($this->option('year') ?? now()->subYear()->year);

        if (!$settings->autoAnnualReset() && !$this->option('force')) {
            $this->warn('Auto annual reset dinonaktifkan di pengaturan. Gunakan --force untuk memaksa.');
            return self::SUCCESS;
        }

        if ($expiry->hasResetRun($year)) {
            $this->warn("Reset tahun {$year} sudah pernah dijalankan sebelumnya.");
            return self::SUCCESS;
        }

        $this->info("Menjalankan reset saldo cuti tahunan untuk tahun {$year}...");

        // Preview dulu
        $preview = $expiry->previewExpiry($year);
        if (empty($preview)) {
            $this->info('Tidak ada saldo yang perlu di-expire.');
            return self::SUCCESS;
        }

        $this->info(count($preview) . ' karyawan memiliki saldo yang akan hangus.');

        // Eksekusi
        $reset = $expiry->runAnnualReset($year, null); // NULL = sistem/cron

        $this->info("✅ Reset selesai. Total {$reset->total_employees} karyawan, {$reset->total_days_expired} hari cuti dianguskan.");
        return self::SUCCESS;
    }
}
