<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Outlet;
use Illuminate\Support\Facades\DB;

class PatchIposOutlets extends Command
{
    protected $signature = 'db:patch-ipos-outlets';
    protected $description = 'Backfill physical outlet_id for IPOS sales items based on invoice invoice DEP code (MSBXX)';

    public function handle()
    {
        $this->info("Starting IPOS physical outlet_id backfill patch...");

        $outlets = Outlet::all();
        $totalAffected = 0;

        foreach ($outlets as $o) {
            if (preg_match('/tkcab(\d+)/i', $o->code, $m)) {
                $num = (int)$m[1];
                $msbPattern1 = '%/MSB' . str_pad($num, 2, '0', STR_PAD_LEFT) . '/%';
                $msbPattern2 = '%/MSB' . $num . '/%';
                
                $affected = DB::table('daily_sales_items')
                    ->where('type', 'IPOS_FINANCE')
                    ->where(function($q) use ($msbPattern1, $msbPattern2) {
                        $q->where('item_name', 'like', $msbPattern1)
                          ->orWhere('item_name', 'like', $msbPattern2);
                    })
                    ->update(['outlet_id' => $o->id]);
                    
                if ($affected > 0) {
                    $totalAffected += $affected;
                    $this->info(" - Outlet ID {$o->id} [{$o->code}]: Linked {$affected} IPOS items.");
                }
            }
        }

        $this->info("Successfully patched {$totalAffected} IPOS sales items with physical outlet_id.");
        return Command::SUCCESS;
    }
}
