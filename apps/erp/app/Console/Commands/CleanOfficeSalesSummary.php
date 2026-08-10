<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanOfficeSalesSummary extends Command
{
    protected $signature   = 'db:clean-office-sales';
    protected $description = 'Delete sales summaries for Office outlet to prevent ledger display issues';

    public function handle(): int
    {
        $officeOutlet = \App\Models\Outlet::where('code', 'Office')->first();
        if ($officeOutlet) {
            $deleted = \App\Models\SalesSummary::where('outlet_id', $officeOutlet->id)->delete();
            $this->info("SUCCESS: Deleted {$deleted} Office sales summaries.");
        } else {
            $this->error("ERROR: Office outlet not found.");
        }

        return Command::SUCCESS;
    }
}
