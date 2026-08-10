<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Console\Commands\SyncEmployeeOutletsCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(SyncEmployeeOutletsCommand::class)->dailyAt('00:01');
Schedule::command('app:sync-national-holidays')->monthlyOn(1, '01:00');

// ─── Leave Management Scheduler ───────────────────────────────────────────────
Schedule::command('leave:detect-hk-overage')->monthlyOn(1, '00:05');  // Tiap tgl 1 jam 00:05
Schedule::command('leave:annual-reset')->yearlyOn(1, 1, '00:01');      // 1 Januari jam 00:01
