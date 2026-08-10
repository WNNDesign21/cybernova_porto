<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Outlet;
use App\Models\Employee;
use App\Models\Transaction;
use App\Models\Expense;
use Carbon\Carbon;

class PresentationSeeder extends Seeder
{
    public function run()
    {
        // 1. Get all existing employees and outlets
        $employees = Employee::all();
        $outlets = Outlet::all();

        if ($employees->isEmpty() || $outlets->isEmpty()) {
            return;
        }

        // 2. Generate Transactions & Expenses for last 6 months
        for ($m = 6; $m >= 0; $m--) {
            $monthDate = Carbon::now()->subMonths($m);
            
            foreach ($outlets as $outlet) {
                // Find employees for this outlet or use any random employee
                $outletEmployees = $employees->where('outlet_id', $outlet->id);
                if ($outletEmployees->isEmpty()) $outletEmployees = $employees;

                // ~60 transactions per outlet per month
                for ($t = 0; $t < 60; $t++) {
                    $day = rand(1, $monthDate->daysInMonth);
                    $transDate = $monthDate->copy()->day($day);
                    if ($transDate->isFuture()) continue;

                    Transaction::create([
                        'outlet_id' => $outlet->id,
                        'employee_id' => $outletEmployees->random()->id,
                        'amount' => rand(20, 100) * 25000, // 500k - 2.5M
                        'payment_method' => ['cash', 'transfer', 'qris'][rand(0, 2)],
                        'status' => 'success',
                        'created_at' => $transDate,
                        'updated_at' => $transDate
                    ]);
                }

                // Monthly Expenses
                $expenseCats = ['Bahan Baku', 'Listrik', 'Sewa Gedung', 'Operasional'];
                foreach ($expenseCats as $cat) {
                    Expense::create([
                        'outlet_id' => $outlet->id,
                        'category_id' => $cat,
                        'amount' => rand(10, 50) * 100000,
                        'description' => 'Biaya ' . $cat . ' rutin',
                        'date' => $monthDate->copy()->day(rand(1, 28)),
                    ]);
                }
            }
        }
    }
}
