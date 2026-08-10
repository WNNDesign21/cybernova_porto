<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;




class SyncEmployeeOutletsCommand extends Command
{
    protected $signature = 'app:sync-employee-outlets';
    protected $description = 'Sync the current active outlet for each employee based on approved mutations for today.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $todayStr = now()->format('Y-m-d');
        $employees = \App\Models\Employee::where('is_active', true)->get();

        $syncedCount = 0;
        foreach ($employees as $employee) {
            $correctOutletId = $employee->getOutletIdForDate($todayStr);
            if ($employee->outlet_id !== $correctOutletId) {
                // Update directly bypassing events to avoid creating new history
                \DB::table('employees')->where('id', $employee->id)->update([
                    'outlet_id' => $correctOutletId,
                    'updated_at' => now(),
                ]);
                $syncedCount++;
            }
        }

        $this->info("Successfully synced active outlet for {$syncedCount} employees.");
    }
}
