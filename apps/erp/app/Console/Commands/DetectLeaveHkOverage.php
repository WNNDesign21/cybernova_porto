<?php

namespace App\Console\Commands;

use App\Services\LeaveAccrualService;
use App\Services\LeaveSettingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DetectLeaveHkOverage extends Command
{
    protected $signature   = 'leave:detect-hk-overage {--month= : Bulan referensi (default: bulan lalu)} {--year= : Tahun referensi}';
    protected $description = 'Deteksi kelebihan HK dari payroll bulan lalu dan buat antrian konversi cuti.';

    public function handle(LeaveAccrualService $accrual, LeaveSettingService $settings): int
    {
        $refDate = Carbon::now()->subMonth();
        $month   = (int)($this->option('month') ?? $refDate->month);
        $year    = (int)($this->option('year') ?? $refDate->year);

        $this->info("Mendeteksi kelebihan HK untuk periode {$month}/{$year}...");

        $mode       = $settings->hkConversionMode();
        $conversions = $accrual->detectHkOverage($month, $year);

        if ($conversions->isEmpty()) {
            $this->info('Tidak ada kelebihan HK yang ditemukan.');
            return self::SUCCESS;
        }

        $this->info("Ditemukan {$conversions->count()} karyawan dengan kelebihan HK.");

        if ($mode === 'auto') {
            $this->info('Mode AUTO — semua langsung dikreditkan ke saldo cuti.');
        } elseif ($mode === 'semi_auto') {
            $this->info('Mode SEMI_AUTO — menunggu review & approval Owner di dashboard.');
        } else {
            $this->info('Mode MANUAL — silakan proses secara manual melalui dashboard.');
        }

        return self::SUCCESS;
    }
}
