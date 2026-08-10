<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\NationalHoliday;
use Carbon\Carbon;

class SyncNationalHolidays extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-national-holidays';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync Indonesian national holidays from public API to database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $currentYear = date('Y');
        $yearsToSync = [$currentYear];

        // If it's October, November, or December, pre-fetch next year's holidays as well
        $currentMonth = (int)date('n');
        if ($currentMonth >= 10) {
            $yearsToSync[] = $currentYear + 1;
        }

        $this->info("Starting sync for years: " . implode(', ', $yearsToSync));

        foreach ($yearsToSync as $year) {
            try {
                $response = Http::withoutVerifying()->timeout(15)->get("https://libur.deno.dev/api", [
                    'year' => $year
                ]);

                if ($response->successful()) {
                    $holidays = $response->json();
                    if (is_array($holidays)) {
                        $count = 0;
                        foreach ($holidays as $item) {
                            if (!empty($item['date']) && !empty($item['name'])) {
                                $dateStr = Carbon::parse($item['date'])->toDateString();
                                $nameStr = trim($item['name']);
                                
                                NationalHoliday::updateOrCreate(
                                    ['date' => $dateStr],
                                    ['name' => $nameStr]
                                );
                                $count++;
                            }
                        }
                        $this->info("Successfully synced {$count} holidays for year {$year}.");
                    } else {
                        $this->error("Invalid API response format for year {$year}.");
                    }
                } else {
                    $this->error("Failed to fetch holidays for year {$year}. HTTP Status: " . $response->status());
                }
            } catch (\Exception $e) {
                $this->error("Error syncing year {$year}: " . $e->getMessage());
            }
        }

        $this->info("National holidays sync complete.");
    }
}
