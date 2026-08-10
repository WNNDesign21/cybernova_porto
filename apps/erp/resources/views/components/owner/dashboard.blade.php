<?php

use Livewire\Component;
use App\Models\Transaction;
use App\Models\Expense;
use App\Models\Outlet;
use App\Models\Employee;

new class extends Component
{
    public $totalRevenue = 0;
    public $totalExpenses = 0;
    public $burnRate = 0;
    public $laborCost = 0;
    public $recentTransactions = [];

    public function mount()
    {
        $this->loadStats();
    }

    public function loadStats()
    {
        $this->totalRevenue = Transaction::where('status', 'success')
            ->whereMonth('created_at', now()->month)
            ->sum('amount');

        $this->totalExpenses = Expense::whereMonth('date', now()->month)
            ->sum('amount');

        // Burn rate = Total expenses / days in month passed
        $daysPassed = now()->day;
        $this->burnRate = $daysPassed > 0 ? $this->totalExpenses / $daysPassed : 0;

        // Labor cost estimation (simplified for now)
        $this->laborCost = 8500000; // Mocked for now

        $this->recentTransactions = Transaction::with(['outlet', 'employee.user'])
            ->latest()
            ->take(5)
            ->get();
    }
};
?>

<div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-5">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Live P&L (This Month)</p>
            <h3 class="text-lg font-black text-emerald-600 font-mono">
                Rp {{ number_format($totalRevenue - $totalExpenses, 0, ',', '.') }}
            </h3>
            <p class="text-[9px] font-bold text-slate-400 mt-2">
                Revenue: Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-5">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Avg. Daily Burn Rate</p>
            <h3 class="text-lg font-black text-red-500 font-mono">
                Rp {{ number_format($burnRate, 0, ',', '.') }}
            </h3>
            <p class="text-[9px] font-bold text-slate-400 mt-2">
                Efficiency: <span class="text-emerald-600 font-extrabold">Optimal</span>
            </p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-5">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Labor Cost Ratio</p>
            <h3 class="text-lg font-black text-blue-600 font-mono">
                {{ $totalRevenue > 0 ? round(($laborCost / $totalRevenue) * 100, 1) : 0 }}%
            </h3>
            <p class="text-[9px] font-bold text-slate-400 mt-2">
                Target: &lt; 25%
            </p>
        </div>
    </div>

    <div class="mt-8">
        <h2 class="text-xs font-black text-slate-400 uppercase tracking-wider mb-4">Live Transaction Stream</h2>
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 text-[10px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3.5 px-5">Outlet</th>
                            <th class="py-3.5 px-5">Cashier</th>
                            <th class="py-3.5 px-5">Amount</th>
                            <th class="py-3.5 px-5">Method</th>
                            <th class="py-3.5 px-5">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                        @foreach($recentTransactions as $tx)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-5 font-bold text-slate-800">{{ $tx->outlet->name }}</td>
                            <td class="py-4 px-5 text-slate-700">{{ $tx->employee->user->name }}</td>
                            <td class="py-4 px-5 font-black text-slate-900 font-mono">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                            <td class="py-4 px-5">
                                <span class="bg-blue-50 text-blue-600 px-2.5 py-0.5 rounded-lg text-[9px] font-black border border-blue-100/60 uppercase tracking-wider">
                                    {{ $tx->payment_method }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-slate-400 font-medium">{{ $tx->created_at->diffForHumans() }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>