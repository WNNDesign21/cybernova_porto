<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BrandExpenseLimit;
use App\Models\Expense;

class RecalculateBrandLimits extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'brand-limit:recalculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $signature_description = 'Hitung ulang seluruh spent_amount pada tabel brand_expense_limits berdasarkan data expenses riil.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai sinkronisasi hitung ulang limit anggaran merek...');

        $limits = BrandExpenseLimit::all();
        $bar = $this->output->createProgressBar(count($limits));
        $bar->start();

        foreach ($limits as $limit) {
            $startOfMonth = \Carbon\Carbon::parse($limit->period . '-01')->startOfMonth()->format('Y-m-d');
            $endOfMonth = \Carbon\Carbon::parse($limit->period . '-01')->endOfMonth()->format('Y-m-d');

            $rawBrandCode = trim(explode(' ', $limit->brand_code)[0]);

            $spent = (float) Expense::where(function($q) use ($rawBrandCode) {
                    $q->where('brand_code', $rawBrandCode)
                      ->orWhere('brand_code', 'like', $rawBrandCode . ' %')
                      ->orWhere('brand_code', 'like', $rawBrandCode . '%');
                })
                ->whereBetween('date', [$startOfMonth, $endOfMonth])
                ->where('status', '!=', 'rejected')
                ->sum('amount');

            $limit->update([
                'spent_amount' => $spent,
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Sinkronisasi limit anggaran merek selesai!');
    }
}
