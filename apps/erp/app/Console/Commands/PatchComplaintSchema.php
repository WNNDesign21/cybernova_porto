<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class PatchComplaintSchema extends Command
{
    protected $signature   = 'db:patch-complaint-schema';
    protected $description = 'Ensure reporter_last_read_at and responder_last_read_at columns exist in complaints table';

    public function handle(): int
    {
        $patched = false;

        if (! Schema::hasColumn('complaints', 'reporter_last_read_at')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->timestamp('reporter_last_read_at')->nullable()->after('status');
            });
            $this->info('PATCHED: reporter_last_read_at column added.');
            $patched = true;
        } else {
            $this->info('OK: reporter_last_read_at already exists.');
        }

        if (! Schema::hasColumn('complaints', 'responder_last_read_at')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->timestamp('responder_last_read_at')->nullable()->after('reporter_last_read_at');
            });
            $this->info('PATCHED: responder_last_read_at column added.');
            $patched = true;
        } else {
            $this->info('OK: responder_last_read_at already exists.');
        }

        // Data healing untuk sync key permission
        \Illuminate\Support\Facades\DB::table('permissions')
            ->where('menu_key', 'Employee Attendance_history')
            ->update(['menu_key' => 'my_attendance_history']);

        return Command::SUCCESS;
    }
}
