<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Outlet;
use App\Models\Transaction;
use App\Models\Expense;use App\Models\Employee;
use App\Models\Department;
use App\Models\Position;
use App\Models\SalesSummary;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $outletId;
    public $period = 'monthly'; // 'monthly', 'yearly', 'all', 'date'
    public $selectedMonth;
    public $selectedYear;
    public $selectedDepartmentId = null;
    public $selectedPositionId = null;
    public $selectedDate;

    public $initialPulseDates = [];
    public $initialPulseSales = [];
    public $initialPulseExpenses = [];

    public function mount()
    {
        $this->selectedMonth = (int) Carbon::now()->month;
        $this->selectedYear = (int) Carbon::now()->year;        $maxSalesDate = SalesSummary::max('date');
        $this->selectedDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->format('Y-m-d') : Carbon::today()->format('Y-m-d');

        // Get manager's outlet
        $employee = Auth::user()->employee;
        if (!$employee || !$employee->outlet_id) {
            return redirect()->route('login');
        }
        $this->outletId = $employee->outlet_id;
        $this->calculateInitialData();
    }

    public function calculateInitialData()
    {
        $this->updatePulseChart();
    }

    public function updatedPeriod() { $this->updatePulseChart(); }
    public function updatedSelectedMonth() { $this->updatePulseChart(); }
    public function updatedSelectedYear() { $this->updatePulseChart(); }
    public function updatedSelectedDepartmentId($value) {
        $this->selectedPositionId = null;
        $this->calculateInitialData();
    }
    public function updatedSelectedPositionId() {
        $this->calculateInitialData();
    }
    public function updatedSelectedDate() {
        $this->calculateInitialData();
    }

    public function updatePulseChart()
    {
        $chartDates = [];
        $chartSales = [];
        $chartExpenses = [];

        if ($this->period === 'monthly') {
            $startDate = Carbon::create($this->selectedYear, $this->selectedMonth, 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
            if ($startDate->isCurrentMonth()) $endDate = now();

            $salesQuery = Transaction::where('outlet_id', $this->outletId)->where('status', 'success');
            $expensesQuery = Expense::where('status', 'approved')->where('outlet_id', $this->outletId);

            $salesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $expensesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $sales = $salesQuery->get()->groupBy(fn($item) => Carbon::parse($item->created_at)->toDateString())
                ->map(fn($group) => $group->sum('amount'));
            $expenses = $expensesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->toDateString())
                ->map(fn($group) => $group->sum('amount'));

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $chartDates[] = $date->format('d M');
                $dateStr = $date->toDateString();
                $chartSales[] = (float) ($sales->get($dateStr) ?? 0);
                $chartExpenses[] = (float) ($expenses->get($dateStr) ?? 0);
            }
        } elseif ($this->period === 'yearly') {
            $salesQuery = Transaction::where('outlet_id', $this->outletId)->where('status', 'success')->whereYear('created_at', $this->selectedYear);
            $expensesQuery = Expense::where('status', 'approved')->where('outlet_id', $this->outletId)->whereYear('date', $this->selectedYear);

            $salesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $expensesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $sales = $salesQuery->get()->groupBy(fn($item) => Carbon::parse($item->created_at)->month)
                ->map(fn($group) => $group->sum('amount'));
            $expenses = $expensesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->month)
                ->map(fn($group) => $group->sum('amount'));

            for ($m = 1; $m <= 12; $m++) {
                $date = Carbon::create($this->selectedYear, $m, 1);
                $chartDates[] = $date->format('M');
                $chartSales[] = (float) ($sales->get($m) ?? 0);
                $chartExpenses[] = (float) ($expenses->get($m) ?? 0);
            }
        } elseif ($this->period === 'date') {
            $endDate = Carbon::parse($this->selectedDate);
            $startDate = $endDate->copy()->subDays(14); // 15 days total ending at selected date

            $salesQuery = Transaction::where('outlet_id', $this->outletId)->where('status', 'success')
                ->whereBetween('created_at', [$startDate->startOfDay()->toDateTimeString(), $endDate->endOfDay()->toDateTimeString()]);
            $expensesQuery = Expense::where('status', 'approved')->where('outlet_id', $this->outletId)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

            $salesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $expensesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $sales = $salesQuery->get()->groupBy(fn($item) => Carbon::parse($item->created_at)->toDateString())
                ->map(fn($group) => $group->sum('amount'));
            $expenses = $expensesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->toDateString())
                ->map(fn($group) => $group->sum('amount'));

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $chartDates[] = $date->format('d M');
                $dateStr = $date->toDateString();
                $chartSales[] = (float) ($sales->get($dateStr) ?? 0);
                $chartExpenses[] = (float) ($expenses->get($dateStr) ?? 0);
            }
        } else {
            // All Time
            $salesQuery = Transaction::where('outlet_id', $this->outletId)->where('status', 'success');
            $expensesQuery = Expense::where('status', 'approved')->where('outlet_id', $this->outletId);

            $salesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $expensesQuery->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                        $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                    });
                });
            })->when($this->selectedPositionId, function ($q) {
                $q->whereIn('employee_id', function ($sub) {
                    $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
                });
            });

            $sales = $salesQuery->get()->groupBy(fn($item) => Carbon::parse($item->created_at)->year)
                ->map(fn($group) => $group->sum('amount'));
            $expenses = $expensesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->year)
                ->map(fn($group) => $group->sum('amount'));

            for ($y = now()->year - 4; $y <= now()->year; $y++) {
                $chartDates[] = (string) $y;
                $chartSales[] = (float) ($sales->get($y) ?? 0);
                $chartExpenses[] = (float) ($expenses->get($y) ?? 0);
            }
        }

        $this->initialPulseDates = $chartDates;
        $this->initialPulseSales = $chartSales;
        $this->initialPulseExpenses = $chartExpenses;

        $this->dispatch('update-pulse', dates: $chartDates, sales: $chartSales, expenses: $chartExpenses);
    }

    public function with()
    {
        $m = (int) $this->selectedMonth;
        $y = (int) $this->selectedYear;
        $outlet = Outlet::find($this->outletId);

        $qRev = Transaction::where('outlet_id', $this->outletId)->where('status', 'success');
        $qExp = Expense::where('status', 'approved')->where('outlet_id', $this->outletId);

        if ($this->period === 'monthly') {
            $qRev->whereMonth('created_at', $m)->whereYear('created_at', $y);
            $qExp->whereMonth('date', $m)->whereYear('date', $y);
        } elseif ($this->period === 'yearly') {
            $qRev->whereYear('created_at', $y);
            $qExp->whereYear('date', $y);
        } elseif ($this->period === 'date') {
            $qRev->whereDate('created_at', $this->selectedDate);
            $qExp->whereDate('date', $this->selectedDate);
        }

        // Apply filters
        $qRev->when($this->selectedDepartmentId, function ($q) {
            $q->whereIn('employee_id', function ($sub) {
                $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                    $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                });
            });
        })->when($this->selectedPositionId, function ($q) {
            $q->whereIn('employee_id', function ($sub) {
                $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
            });
        });

        $qExp->when($this->selectedDepartmentId, function ($q) {
            $q->whereIn('employee_id', function ($sub) {
                $sub->select('id')->from('employees')->whereIn('position_id', function ($subPos) {
                    $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                });
            });
        })->when($this->selectedPositionId, function ($q) {
            $q->whereIn('employee_id', function ($sub) {
                $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId);
            });
        });

        $revenue = $qRev->sum('amount');
        $expenses = $qExp->sum('amount');
        $profit = $revenue - $expenses;
        
        $target = (float) ($outlet->target_monthly ?? 0);
        if ($target <= 0) {
            $target = 1;
        }
        if ($this->period === 'yearly') $target *= 12;
        $achievement = min(500, round(($revenue / $target) * 100));

        // Subordinate Performance (Sales per Employee) filtered by department and position
        $subordinates = Employee::where('outlet_id', $this->outletId)
            ->where('id', '!=', Auth::user()->employee->id) // Exclude manager themselves
            ->when($this->selectedDepartmentId, function ($q) {
                $q->whereIn('position_id', function ($subPos) {
                    $subPos->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId);
                });
            })
            ->when($this->selectedPositionId, function ($q) {
                $q->where('position_id', $this->selectedPositionId);
            })
            ->with(['user', 'position'])
            ->get()
            ->map(function($emp) use ($m, $y) {
                $q = Transaction::where('employee_id', $emp->id)->where('status', 'success');
                if ($this->period === 'monthly') {
                    $q->whereMonth('created_at', $m)->whereYear('created_at', $y);
                } elseif ($this->period === 'yearly') {
                    $q->whereYear('created_at', $y);
                } elseif ($this->period === 'date') {
                    $q->whereDate('created_at', $this->selectedDate);
                }
                $emp->period_sales = $q->sum('amount');
                return $emp;
            })->sortByDesc('period_sales');

        $departments = Department::orderBy('name')->get();
        $filteredPositions = Position::when($this->selectedDepartmentId, function($q) {
            $q->where('department_id', $this->selectedDepartmentId);
        })->orderBy('title')->get();

        return [
            'outlet' => $outlet,
            'revenue' => $revenue,
            'expenses' => $expenses,
            'profit' => $profit,
            'achievement' => $achievement,
            'subordinates' => $subordinates,
            'margin' => $revenue > 0 ? round(($profit / $revenue) * 100) : 0,
            'departments' => $departments,
            'filteredPositions' => $filteredPositions,
        ];
    }
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Performance Outlet</h1>
            <p class="text-xs font-semibold text-slate-400 mt-1">Monitoring Operasional & Performa Staf - {{ $outlet->name }}</p>
        </div>
        
        <div class="flex flex-wrap items-center gap-3">
            <!-- Year/Date Selector -->
            @if($period === 'monthly')
                <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-sm">
                    <select wire:model.live="selectedMonth" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->format('F') }}</option>
                        @endfor
                    </select>
                    <div class="w-px h-4 bg-slate-200"></div>
                    <select wire:model.live="selectedYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                        @for($i = now()->year; $i >= now()->year - 5; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </div>
            @elseif($period === 'yearly')
                <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-sm">
                    <select wire:model.live="selectedYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                        @for($i = now()->year; $i >= now()->year - 5; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </div>
            @elseif($period === 'date')
                <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-sm">
                    <input type="date" wire:model.live="selectedDate" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                </div>
            @endif

            <!-- Period Type Selector -->
            <div class="flex bg-slate-100 p-1 rounded-xl border border-slate-200">
                <button wire:click="$set('period', 'date')" 
                        class="px-4 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'date' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Tanggal
                </button>
                <button wire:click="$set('period', 'monthly')" 
                        class="px-4 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'monthly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Bulan
                </button>
                <button wire:click="$set('period', 'yearly')" 
                        class="px-4 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'yearly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Tahun
                </button>
            </div>

            <!-- Department Selector -->
            <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-sm">
                <select wire:model.live="selectedDepartmentId" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    <option value="">Semua Departemen</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Position Selector -->
            <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-sm">
                <select wire:model.live="selectedPositionId" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    <option value="">Semua Jabatan</option>
                    @foreach($filteredPositions as $pos)
                        <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Stats HUD -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Revenue Card -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/60 border-l-4 border-l-blue-500 shadow-sm">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Revenue</div>
            <div class="text-xl font-black text-slate-900 mt-1">Rp {{ number_format($revenue, 0, ',', '.') }}</div>
            <div class="text-[10px] text-emerald-500 font-bold mt-1">{{ $achievement }}% dari target</div>
        </div>
        <!-- Expenses Card -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/60 border-l-4 border-l-red-500 shadow-sm">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Expenses</div>
            <div class="text-xl font-black text-slate-900 mt-1">Rp {{ number_format($expenses, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400 font-bold mt-1">Biaya Operasional Terencana</div>
        </div>
        <!-- Net Profit Card -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/60 border-l-4 border-l-emerald-500 shadow-sm">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Net Profit</div>
            <div class="text-xl font-black text-emerald-700 mt-1">Rp {{ number_format($profit, 0, ',', '.') }}</div>
            <div class="text-[10px] text-emerald-500 font-bold mt-1">Margin: {{ $margin }}%</div>
        </div>
        <!-- Outlet Status Card -->
        <div class="bg-slate-950 p-5 rounded-2xl border border-slate-900 shadow-sm text-white">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status Outlet</div>
            <div class="text-xl font-black mt-1 text-white">ONLINE</div>
            <div class="text-[10px] text-emerald-400 font-bold mt-1">Operational Optimized</div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <!-- Left: Trend Chart -->
        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 xl:col-span-2">
            <h3 class="text-base font-black text-slate-900 mb-4">Analisis Tren Performa</h3>
            <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4">
                <div wire:ignore>
                    <div id="pulse-chart" class="w-full h-[250px]"
                         x-data="{
                             chart: null,
                             init() {
                                 const options = {
                                     series: [
                                        { name: 'Sales', data: @js($initialPulseSales) },
                                        { name: 'Expenses', data: @js($initialPulseExpenses) }
                                     ],
                                     chart: { type: 'area', height: 250, fontFamily: 'Instrument Sans, sans-serif', toolbar: { show: false } },
                                     colors: ['#10b981', '#ef4444'],
                                     fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.05 } },
                                     dataLabels: { enabled: false },
                                     stroke: { curve: 'smooth', width: 3 },
                                     xaxis: { categories: @js($initialPulseDates), labels: { style: { fontSize: '10px' } } },
                                     yaxis: { labels: { style: { fontSize: '10px' }, formatter: (v) => 'Rp ' + (v/1000).toFixed(0) + 'K' } },
                                     tooltip: { y: { formatter: (v) => 'Rp ' + v.toLocaleString('id-ID') } },
                                     legend: { position: 'top', horizontalAlign: 'right' }
                                 };
                                 this.chart = new ApexCharts(this.$el, options);
                                 this.chart.render();
                                 window.pulseChartInstance = this.chart;
                             }
                         }">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Staff Achievement Leaderboard -->
        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <h3 class="text-base font-black text-slate-900 mb-4">Pencapaian Staf</h3>
            <div class="space-y-4">
                @php $maxSales = $subordinates->max('period_sales') ?: 1; @endphp
                @forelse($subordinates as $sub)
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/60">
                    <div class="flex justify-between items-center mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-slate-200 rounded-full overflow-hidden flex items-center justify-center font-black text-slate-500 text-xs uppercase shadow-inner">
                                @if($sub->user && $sub->user->profile_photo_path)
                                    <img src="{{ asset('storage/' . $sub->user->profile_photo_path) }}" class="w-full h-full object-cover">
                                @else
                                    {{ substr($sub->user->name, 0, 1) }}
                                @endif
                            </div>
                            <div>
                                <div class="text-xs font-black text-slate-800 leading-none">{{ $sub->user->name }}</div>
                                <div class="text-[10px] text-slate-400 font-bold mt-1 leading-none">{{ $sub->position->title }}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs font-black text-slate-900">Rp {{ number_format($sub->period_sales/1000, 0) }}K</div>
                            <div class="text-[9px] text-emerald-500 font-bold mt-0.5 leading-none">Kontribusi: {{ round(($sub->period_sales / max(1, $revenue)) * 100) }}%</div>
                        </div>
                    </div>
                    <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                        <div class="bg-blue-600 h-full rounded-full transition-all duration-1000" style="width: {{ ($sub->period_sales / $maxSales) * 100 }}%"></div>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center bg-slate-50 border border-dashed border-slate-200 rounded-2xl">
                    <div class="text-xs font-semibold text-slate-400">Belum ada data kontribusi staf.</div>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@script
<script>
    window.addEventListener('update-pulse', event => {
        const payload = event.detail.dates ? event.detail : (event.detail[0] || {});
        if (window.pulseChartInstance) {
            window.pulseChartInstance.updateOptions({
                series: [
                    { name: 'Sales', data: payload.sales },
                    { name: 'Expenses', data: payload.expenses }
                ],
                xaxis: { categories: payload.dates }
            });
        }
    });
</script>
@endscript
