<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use App\Models\Employee;
use App\Models\SalesSummary;
use App\Models\Transaction; 
use App\Models\DailySalesItem;
use App\Models\Outlet;
use App\Models\Department;
use App\Models\Position;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public $selectedEmployeeId = null;
    public $period = 'monthly'; // 'monthly', 'yearly', 'all', 'date'
    public $selectedMonth;
    public $selectedYear;
    public $selectedDepartmentId = null;
    public $selectedPositionId = null;
    public $selectedDate;

    public $filterFromDate;
    public $filterToDate;
    public $filterFromMonth;
    public $filterToMonth;
    public $filterFromYear;
    public $filterToYear;

    public $initialPulseDates = [];
    public $initialPulseSales = [];
    public $top5Names = [];
    public $top5Sales = [];
    
    public $showProductModal = false;

    // Filters for employee list
    public $employeeSearch = '';
    public $employeeSort = 'sales_desc';
    public $employeeFilterOutlet = 'all';
    public $outletAchievementFilter = 'all';

    public function mount()
    {
        // Enforce outlet limit based on department (robust, not position-title-based)
        $scope = Auth::user()?->getPerformanceScope();
        if ($scope && $scope['is_restricted'] && $scope['outlet_id']) {
            $this->employeeFilterOutlet = $scope['outlet_id'];
        }

        // Get the latest sales date in the database to determine default month and year
        $latestSale = SalesSummary::orderByDesc('date')->first();
        if ($latestSale) {
            $latestCarbon = Carbon::parse($latestSale->date);
            $this->selectedMonth = (int) $latestCarbon->month;
            $this->selectedYear = (int) $latestCarbon->year;
        } else {
            $this->selectedMonth = (int) Carbon::now()->month;
            $this->selectedYear = (int) Carbon::now()->year;
        }

        $maxSalesDate = SalesSummary::max('date');
        $this->selectedDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->format('Y-m-d') : Carbon::today()->format('Y-m-d');

        $this->filterFromDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->startOfMonth()->format('Y-m-d') : Carbon::today()->startOfMonth()->format('Y-m-d');
        $this->filterToDate = $this->selectedDate;
        $this->filterFromMonth = $this->selectedMonth;
        $this->filterToMonth = $this->selectedMonth;
        $this->filterFromYear = $this->selectedYear - 2;
        $this->filterToYear = $this->selectedYear;

        // Find the employee with the highest sales in the selected month/year
        $bestSalesQuery = SalesSummary::whereMonth('date', $this->selectedMonth)
            ->whereYear('date', $this->selectedYear);

        if ($this->employeeFilterOutlet !== 'all') {
            $bestSalesQuery->where('outlet_id', $this->employeeFilterOutlet);
        }

        $bestSales = $bestSalesQuery->select('employee_id')
            ->selectRaw('SUM(total_amount) as total_sales')
            ->groupBy('employee_id')
            ->orderByDesc('total_sales')
            ->first();

        $empId = null;
        if ($bestSales) {
            $empId = $bestSales->employee_id;
        }

        // Fallback to employee with highest sales overall (any period) if no sales in selected month
        if (!$empId) {
            $bestSalesOverallQuery = SalesSummary::query();
            if ($this->employeeFilterOutlet !== 'all') {
                $bestSalesOverallQuery->where('outlet_id', $this->employeeFilterOutlet);
            }
            $bestSalesOverall = $bestSalesOverallQuery->select('employee_id')
                ->selectRaw('SUM(total_amount) as total_sales')
                ->groupBy('employee_id')
                ->orderByDesc('total_sales')
                ->first();
            if ($bestSalesOverall) {
                $empId = $bestSalesOverall->employee_id;
            }
        }

        // Fallback to the first active employee if no sales exist yet
        if (!$empId) {
            $firstEmpQuery = Employee::where('is_active', true)->whereNotNull('employee_code');
            if ($this->employeeFilterOutlet !== 'all') {
                $firstEmpQuery->where('outlet_id', $this->employeeFilterOutlet);
            }
            $firstEmp = $firstEmpQuery->first();
            $empId = $firstEmp ? $firstEmp->id : null;
        }

        if ($empId) {
            $this->selectedEmployeeId = $empId;
            $this->calculateInitialData();
        }
    }

    public function calculateInitialData()
    {
        // Enforce outlet limit for Crew Store users
        $user = Auth::user();
        if ($user && $user->employee) {
            $positionTitle = strtolower($user->employee->position->title ?? '');
            if ($positionTitle === 'crew store') {
                $this->employeeFilterOutlet = $user->employee->outlet_id;
            }
        }
        $this->updateTop5Chart();
        $this->updatePulseChart();
    }

    public function updatedPeriod() { 
        $this->updateTop5Chart();
        $this->updatePulseChart(); 
    }
    public function updatedSelectedMonth() { 
        $this->selectedMonth = (int) $this->selectedMonth;
        $this->updateTop5Chart();
        $this->updatePulseChart(); 
    }
    public function updatedSelectedYear() { 
        $this->selectedYear = (int) $this->selectedYear;
        $this->updateTop5Chart();
        $this->updatePulseChart(); 
    }
    public function updatedFilterFromDate() { $this->calculateInitialData(); }
    public function updatedFilterToDate() { $this->calculateInitialData(); }
    public function updatedFilterFromMonth() { $this->calculateInitialData(); }
    public function updatedFilterToMonth() { $this->calculateInitialData(); }
    public function updatedFilterFromYear() { $this->calculateInitialData(); }
    public function updatedFilterToYear() { $this->calculateInitialData(); }
    public function updatedEmployeeFilterOutlet() { $this->calculateInitialData(); }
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
    public function updatedOutletAchievementFilter() {
        $this->updateTop5Chart();
        $this->updatePulseChart();
    }

    public function updateTop5Chart()
    {
        $m = (int) $this->selectedMonth;
        $y = (int) $this->selectedYear;

        if ($this->outletAchievementFilter !== 'all') {
            $qSales = \App\Models\DailySalesItem::query()
                ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id');
            if ($this->period === 'monthly') {
                $startDate = Carbon::create((int)$this->selectedYear, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
                $endDate = Carbon::create((int)$this->selectedYear, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
                $qSales->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);
            } elseif ($this->period === 'yearly') {
                $startDate = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
                $endDate = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
                $qSales->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);
            } elseif ($this->period === 'date') {
                $qSales->whereBetween('daily_sales_reports.date', [$this->filterFromDate, $this->filterToDate]);
            }

            if ($this->selectedDepartmentId) {
                $qSales->whereIn('daily_sales_items.sales_code', fn($sub) => $sub->select('employee_code')->from('employees')->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)));
            }
            if ($this->selectedPositionId) {
                $qSales->whereIn('daily_sales_items.sales_code', fn($sub) => $sub->select('employee_code')->from('employees')->where('position_id', $this->selectedPositionId));
            }
            if ($this->employeeFilterOutlet !== 'all') {
                $qSales->whereIn('daily_sales_items.sales_code', fn($sub) => $sub->select('employee_code')->from('employees')->where('outlet_id', $this->employeeFilterOutlet));
            }

            if ($this->outletAchievementFilter === 'ipos') {
                $qSales->where('daily_sales_items.type', 'IPOS_FINANCE');
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $qSales->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $qSales->where('daily_sales_items.type', 'TARIK_TUNAI');
            }

            $employeeIdMap = \App\Models\Employee::whereNotNull('employee_code')
                ->pluck('id', 'employee_code')
                ->toArray();

            $salesByCode = $qSales->select('daily_sales_items.sales_code')
                ->selectRaw('SUM(daily_sales_items.amount) as total')
                ->groupBy('daily_sales_items.sales_code')
                ->pluck('total', 'daily_sales_items.sales_code')
                ->toArray();

            $salesData = [];
            foreach ($salesByCode as $code => $total) {
                $empId = $employeeIdMap[$code] ?? null;
                if ($empId) {
                    $salesData[$empId] = (float) $total;
                }
            }
        } else {
            $qSales = SalesSummary::query();
            if ($this->period === 'monthly') {
                $startDate = Carbon::create((int)$this->selectedYear, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
                $endDate = Carbon::create((int)$this->selectedYear, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
                $qSales->whereBetween('date', [$startDate, $endDate]);
            } elseif ($this->period === 'yearly') {
                $startDate = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
                $endDate = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
                $qSales->whereBetween('date', [$startDate, $endDate]);
            } elseif ($this->period === 'date') {
                $qSales->whereBetween('date', [$this->filterFromDate, $this->filterToDate]);
            }

            if ($this->selectedDepartmentId) {
                $qSales->whereHas('employee.position', function ($q) {
                    $q->where('department_id', $this->selectedDepartmentId);
                });
            }
            if ($this->selectedPositionId) {
                $qSales->whereHas('employee', function ($q) {
                    $q->where('position_id', $this->selectedPositionId);
                });
            }
            if ($this->employeeFilterOutlet !== 'all') {
                $qSales->where('outlet_id', $this->employeeFilterOutlet);
            }

            $salesData = $qSales->select('employee_id')
                ->selectRaw('SUM(total_amount) as total_sales')
                ->groupBy('employee_id')
                ->pluck('total_sales', 'employee_id')
                ->toArray();
        }

        $qEmp = Employee::with('user')->where('is_active', true);
        if ($this->employeeFilterOutlet !== 'all') {
            $qEmp->where('outlet_id', $this->employeeFilterOutlet);
        }
        if ($this->selectedDepartmentId) {
            $qEmp->whereHas('position', function ($q) {
                $q->where('department_id', $this->selectedDepartmentId);
            });
        }
        if ($this->selectedPositionId) {
            $qEmp->where('position_id', $this->selectedPositionId);
        }

        if ($this->period === 'date') {
            $evalDate = $this->filterToDate;
        } else {
            $evalDate = Carbon::today()->format('Y-m-d');
        }

        $employees = $qEmp->get()->map(function ($emp) use ($salesData, $evalDate) {
            $emp->monthly_sales = (float) ($salesData[$emp->id] ?? 0.0);
            $emp->hist_outlet_id = $emp->getOutletIdForDate($evalDate);
            return $emp;
        });

        if ($this->employeeFilterOutlet !== 'all') {
            $employees = $employees->filter(function($emp) {
                return $emp->hist_outlet_id == $this->employeeFilterOutlet;
            });
        }

        $top5 = $employees->sortByDesc('monthly_sales')->take(10)->values();
        $this->top5Names = $top5->map(fn($e) => $e->user->name ?? $e->employee_code)->toArray();
        $this->top5Sales = $top5->pluck('monthly_sales')->toArray();

        $this->dispatch('update-topsales', names: $this->top5Names, sales: $this->top5Sales);
    }

    public function updatePulseChart()
    {
        if (!$this->selectedEmployeeId) return;

        $emp = Employee::find($this->selectedEmployeeId);
        if (!$emp) return;
        $empCode = $emp->employee_code;

        $chartDates = [];
        $chartSales = [];

        $getSalesForEmployeeRange = function($startDateStr, $endDateStr) use ($empCode) {
            if ($this->outletAchievementFilter !== 'all') {
                $q = \App\Models\DailySalesItem::query()
                    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                    ->where('daily_sales_items.sales_code', $empCode)
                    ->whereBetween('daily_sales_reports.date', [$startDateStr, $endDateStr]);
                if ($this->outletAchievementFilter === 'ipos') {
                    $q->where('daily_sales_items.type', 'IPOS_FINANCE');
                } elseif ($this->outletAchievementFilter === 'otomax') {
                    $q->where('daily_sales_items.type', 'TRXX');
                } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                    $q->where('daily_sales_items.type', 'TARIK_TUNAI');
                }
                return $q->get()->groupBy(fn($item) => Carbon::parse($item->date)->toDateString())->map(fn($g) => $g->sum('amount'));
            } else {
                return SalesSummary::where('employee_id', $this->selectedEmployeeId)
                    ->whereBetween('date', [$startDateStr, $endDateStr])
                    ->get()
                    ->keyBy(fn($item) => Carbon::parse($item->date)->toDateString());
            }
        };

        if ($this->period === 'monthly') {
            $startDate = Carbon::create((int) $this->selectedYear, (int) $this->filterFromMonth, 1)->startOfMonth();
            $endDate = Carbon::create((int) $this->selectedYear, (int) $this->filterToMonth, 1)->endOfMonth();
            
            if ($startDate->isCurrentMonth()) {
                $endDate = now();
            }

            $sales = $getSalesForEmployeeRange($startDate->toDateString(), $endDate->toDateString());

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $chartDates[] = $date->format('d M');
                $dateStr = $date->toDateString();
                $chartSales[] = (float) ($sales->get($dateStr)->total_amount ?? $sales->get($dateStr) ?? 0);
            }
        } elseif ($this->period === 'yearly') {
            $sales = $getSalesForEmployeeRange(
                Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString(),
                Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString()
            );

            if ($this->outletAchievementFilter !== 'all') {
                $salesByYear = $sales->groupBy(fn($val, $key) => Carbon::parse($key)->year)->map(fn($g) => $g->sum());
            } else {
                $salesByYear = $sales->groupBy(fn($item) => Carbon::parse($item->date)->year)
                    ->map(fn($group) => $group->sum('total_amount'));
            }

            for ($y = (int)$this->filterFromYear; $y <= (int)$this->filterToYear; $y++) {
                $chartDates[] = (string) $y;
                $chartSales[] = (float) ($salesByYear->get($y) ?? 0);
            }
        } elseif ($this->period === 'date') {
            $startDate = Carbon::parse($this->filterFromDate);
            $endDate = Carbon::parse($this->filterToDate);
            
            $sales = $getSalesForEmployeeRange($startDate->toDateString(), $endDate->toDateString());

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $chartDates[] = $date->format('d M');
                $dateStr = $date->toDateString();
                $chartSales[] = (float) ($sales->get($dateStr)->total_amount ?? $sales->get($dateStr) ?? 0);
            }
        } else {
            $sales = $getSalesForEmployeeRange(now()->subYears(4)->startOfYear()->toDateString(), now()->endOfYear()->toDateString());

            if ($this->outletAchievementFilter !== 'all') {
                $salesByYear = $sales->groupBy(fn($val, $key) => Carbon::parse($key)->year)->map(fn($g) => $g->sum());
            } else {
                $salesByYear = $sales->groupBy(fn($item) => Carbon::parse($item->date)->year)
                    ->map(fn($group) => $group->sum('total_amount'));
            }

            for ($y = now()->year - 4; $y <= now()->year; $y++) {
                $chartDates[] = (string) $y;
                $chartSales[] = (float) ($salesByYear->get($y) ?? 0);
            }
        }

        $this->initialPulseDates = $chartDates;
        $this->initialPulseSales = $chartSales;

        $this->dispatch('update-salestrend', dates: $chartDates, sales: $chartSales);
    }

    public function selectEmployee($id)
    {
        $this->selectedEmployeeId = $id;
        $this->updatePulseChart();
    }

    public function selectEmployeeByName($name)
    {
        $this->employeeSearch = $name;
        if (empty($name)) {
            $this->selectedEmployeeId = null;
        } else {
            $emp = Employee::where('is_active', true)
                ->where(function($q) use ($name) {
                    $q->where('employee_code', $name)
                      ->orWhereHas('user', fn($qu) => $qu->where('name', $name));
                })->first();
            if ($emp) {
                $this->selectedEmployeeId = $emp->id;
            }
        }
        $this->updatePulseChart();
    }

    public function openProductModal()
    {
        $this->resetPage(); 
        $this->showProductModal = true;

        $emp = Employee::find($this->selectedEmployeeId);
        if (!$emp) return;

        $m = (int) $this->selectedMonth;
        $y = (int) $this->selectedYear;

        $categories = DailySalesItem::whereHas('report', function ($q) use ($m, $y) {
            if ($this->period === 'monthly') {
                $startDate = Carbon::create((int)$this->selectedYear, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
                $endDate = Carbon::create((int)$this->selectedYear, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
                $q->whereBetween('date', [$startDate, $endDate]);
            } elseif ($this->period === 'yearly') {
                $startDate = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
                $endDate = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
                $q->whereBetween('date', [$startDate, $endDate]);
            } elseif ($this->period === 'date') {
                $q->whereBetween('date', [$this->filterFromDate, $this->filterToDate]);
            }
        })
        ->where('sales_code', $emp->employee_code)
        ->selectRaw('category, SUM(amount) as total_amount')
        ->groupBy('category')
        ->orderByDesc('total_amount')
        ->get();

        $labels = $categories->pluck('category')->map(fn($c) => empty($c) ? 'Uncategorized' : $c)->toArray();
        $series = $categories->pluck('total_amount')->map(fn($a) => (float) $a)->toArray();

        $this->dispatch('update-categorychart', labels: $labels, series: $series);
    }

    public function closeProductModal()
    {
        $this->showProductModal = false;
    }

    #[Computed]
    public function productDetails()
    {
        if (!$this->selectedEmployeeId || !$this->showProductModal) return collect([]);

        $emp = Employee::find($this->selectedEmployeeId);
        if (!$emp) return collect([]);

        $m = (int) $this->selectedMonth;
        $y = (int) $this->selectedYear;

        $query = DailySalesItem::whereHas('report', function ($q) use ($m, $y) {
            if ($this->period === 'monthly') {
                $startDate = Carbon::create((int)$this->selectedYear, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
                $endDate = Carbon::create((int)$this->selectedYear, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
                $q->whereBetween('date', [$startDate, $endDate]);
            } elseif ($this->period === 'yearly') {
                $startDate = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
                $endDate = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
                $q->whereBetween('date', [$startDate, $endDate]);
            } elseif ($this->period === 'date') {
                $q->whereBetween('date', [$this->filterFromDate, $this->filterToDate]);
            }
        })
        ->where('sales_code', $emp->employee_code)
        ->selectRaw('item_name, category, SUM(quantity) as total_qty, SUM(amount) as total_amount')
        ->groupBy('item_name', 'category')
        ->orderByDesc('total_amount');

        return $query->paginate(10);
    }

    public function with()
    {
        // Force outlet restriction based on department (always, even after Livewire re-render)
        $scope = Auth::user()?->getPerformanceScope();
        $isCrewStore = $scope && $scope['is_restricted'];
        $crewStoreOutletId = $isCrewStore ? $scope['outlet_id'] : null;
        if ($isCrewStore && $crewStoreOutletId) {
            $this->employeeFilterOutlet = $crewStoreOutletId;
        }
        $today = Carbon::today();
        $m = (int) $this->selectedMonth;
        $y = (int) $this->selectedYear;

        if ($this->period === 'monthly') {
            $startDate = Carbon::create($y, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($y, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
        } elseif ($this->period === 'yearly') {
            $startDate = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
            $endDate = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
        } elseif ($this->period === 'date') {
            $startDate = $this->filterFromDate;
            $endDate = $this->filterToDate;
        } else {
            $startDate = '2000-01-01';
            $endDate = '2100-12-31';
        }

        $applyFilter = function($q) use ($isCrewStore, $crewStoreOutletId) {
            if ($isCrewStore && $crewStoreOutletId) {
                $q->where('outlet_id', $crewStoreOutletId);
            }
            if (!$isCrewStore && $this->selectedDepartmentId) {
                $q->whereHas('employee.position', function ($q) {
                    $q->where('department_id', $this->selectedDepartmentId);
                });
            }
            if (!$isCrewStore && $this->selectedPositionId) {
                $q->whereHas('employee', function ($q) {
                    $q->where('position_id', $this->selectedPositionId);
                });
            }
        };

        if ($this->outletAchievementFilter !== 'all') {
            $qSalesGroup = \App\Models\DailySalesItem::query()
                ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                ->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);

            if ($this->outletAchievementFilter === 'ipos') {
                $qSalesGroup->where('daily_sales_items.type', 'IPOS_FINANCE');
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $qSalesGroup->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $qSalesGroup->where('daily_sales_items.type', 'TARIK_TUNAI');
            }

            if ($this->employeeFilterOutlet !== 'all') {
                $allowedEmps = \App\Models\Employee::where('outlet_id', $this->employeeFilterOutlet)->pluck('employee_code')->toArray();
                $qSalesGroup->whereIn('daily_sales_items.sales_code', $allowedEmps);
            }

            if ($this->selectedDepartmentId || $this->selectedPositionId) {
                $allowedEmps2 = \App\Models\Employee::whereNotNull('employee_code')
                    ->when($this->selectedDepartmentId, fn($sub) => $sub->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)))
                    ->when($this->selectedPositionId, fn($sub) => $sub->where('position_id', $this->selectedPositionId))
                    ->pluck('employee_code')
                    ->toArray();
                $qSalesGroup->whereIn('daily_sales_items.sales_code', $allowedEmps2);
            }

            $employeeIdMap = \App\Models\Employee::whereNotNull('employee_code')
                ->pluck('id', 'employee_code')
                ->toArray();

            $salesByCode = $qSalesGroup->select('daily_sales_items.sales_code')
                ->selectRaw('SUM(daily_sales_items.amount) as total_sales, SUM(daily_sales_items.quantity) as total_qty')
                ->groupBy('daily_sales_items.sales_code')
                ->get()
                ->toArray();

            $employeeSalesData = [];
            foreach ($salesByCode as $row) {
                $empId = $employeeIdMap[$row['sales_code']] ?? null;
                if ($empId) {
                    $employeeSalesData[$empId] = [
                        'employee_id' => $empId,
                        'total_sales' => (float) $row['total_sales'],
                        'total_qty' => (int) $row['total_qty'],
                    ];
                }
            }

            $globalRevenue = array_sum(array_column($employeeSalesData, 'total_sales'));
            $globalQty = array_sum(array_column($employeeSalesData, 'total_qty'));

            // Calculate outlet totals for product category contribution
            $employeeOutletMap = \App\Models\Employee::whereNotNull('employee_code')
                ->pluck('outlet_id', 'employee_code')
                ->toArray();

            $qOutletSalesGroup = \App\Models\DailySalesItem::query()
                ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                ->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);

            if ($this->outletAchievementFilter === 'ipos') {
                $qOutletSalesGroup->where('daily_sales_items.type', 'IPOS_FINANCE');
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $qOutletSalesGroup->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $qOutletSalesGroup->where('daily_sales_items.type', 'TARIK_TUNAI');
            }

            $salesByCode2 = $qOutletSalesGroup->select('daily_sales_items.sales_code')
                ->selectRaw('SUM(daily_sales_items.amount) as total')
                ->groupBy('daily_sales_items.sales_code')
                ->pluck('total', 'daily_sales_items.sales_code')
                ->toArray();

            $outletTotals = [];
            foreach ($salesByCode2 as $code => $total) {
                $outletId = $employeeOutletMap[$code] ?? null;
                if ($outletId) {
                    $outletTotals[$outletId] = ($outletTotals[$outletId] ?? 0.0) + (float) $total;
                }
            }
        } else {
            $qSalesGroup = \App\Models\DailySalesItem::query()
                ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                ->whereBetween('daily_sales_reports.date', [$startDate, $endDate])
                ->whereIn('daily_sales_items.type', ['IPOS_FINANCE', 'IPOS_DETAIL', 'TRXX']);

            if ($this->employeeFilterOutlet !== 'all') {
                $allowedEmps = \App\Models\Employee::where('outlet_id', $this->employeeFilterOutlet)->pluck('employee_code')->toArray();
                $qSalesGroup->whereIn('daily_sales_items.sales_code', $allowedEmps);
            }

            if ($this->selectedDepartmentId || $this->selectedPositionId) {
                $allowedEmps2 = \App\Models\Employee::whereNotNull('employee_code')
                    ->when($this->selectedDepartmentId, fn($sub) => $sub->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)))
                    ->when($this->selectedPositionId, fn($sub) => $sub->where('position_id', $this->selectedPositionId))
                    ->pluck('employee_code')
                    ->toArray();
                $qSalesGroup->whereIn('daily_sales_items.sales_code', $allowedEmps2);
            }

            $employeeIdMap = \App\Models\Employee::whereNotNull('employee_code')
                ->pluck('id', 'employee_code')
                ->toArray();

            $salesByCode = $qSalesGroup->select('daily_sales_items.sales_code')
                ->selectRaw('SUM(daily_sales_items.amount) as total_sales, SUM(daily_sales_items.quantity) as total_qty')
                ->groupBy('daily_sales_items.sales_code')
                ->get()
                ->toArray();

            $employeeSalesData = [];
            foreach ($salesByCode as $row) {
                $empId = $employeeIdMap[$row['sales_code']] ?? null;
                if ($empId) {
                    $employeeSalesData[$empId] = [
                        'employee_id' => $empId,
                        'total_sales' => (float) $row['total_sales'],
                        'total_qty'   => (int) $row['total_qty'],
                    ];
                }
            }

            $globalRevenue = array_sum(array_column($employeeSalesData, 'total_sales'));
            $globalQty     = array_sum(array_column($employeeSalesData, 'total_qty'));

            $outletTotals = [];
        }

        $allOutlets = Outlet::orderBy('code')->get();
        $outletsById = $allOutlets->keyBy('id');

        if ($this->period === 'date') {
            $evalDate = $this->filterToDate;
        } else {
            $evalDate = Carbon::today()->format('Y-m-d');
        }

        $employees = Employee::with(['user', 'outlet', 'position'])
            ->where('is_active', true)
            ->whereNotNull('employee_code')
            ->when($isCrewStore && $crewStoreOutletId, function ($q) use ($crewStoreOutletId) {
                $q->where('outlet_id', $crewStoreOutletId);
            })
            ->when(!$isCrewStore && $this->selectedDepartmentId, function ($q) {
                $q->whereHas('position', function ($q2) {
                    $q2->where('department_id', $this->selectedDepartmentId);
                });
            })
            ->when(!$isCrewStore && $this->selectedPositionId, function ($q) {
                $q->where('position_id', $this->selectedPositionId);
            })
            ->when($this->employeeSearch, function ($q) {
                $search = $this->employeeSearch;
                if (strpos($search, ' - ') !== false) {
                    $search = explode(' - ', $search)[0];
                }
                $q->where(function ($q) use ($search) {
                    $q->where('employee_code', 'like', '%' . $search . '%')
                      ->orWhereHas('user', function ($qu) use ($search) {
                          $qu->where('name', 'like', '%' . $search . '%');
                      });
                });
            })
            ->get()
            ->map(function ($emp) use ($employeeSalesData, $outletTotals, $evalDate, $outletsById) {
                $salesInfo = $employeeSalesData[$emp->id] ?? null;
                $sales = $salesInfo ? (float) $salesInfo['total_sales'] : 0.0;
                $qty = $salesInfo ? (int) $salesInfo['total_qty'] : 0;
                
                $histOutletId = $emp->getOutletIdForDate($evalDate);
                $histOutlet = $outletsById->get($histOutletId);
                
                $outletTotal = $outletTotals[$histOutletId] ?? 0;
                $contribution = $outletTotal > 0 ? ($sales / $outletTotal) * 100 : 0;
                
                $emp->period_sales = $sales;
                $emp->period_qty = $qty;
                $emp->contribution_pct = min(100, $contribution);
                $emp->hist_outlet_id = $histOutletId;
                $emp->hist_outlet_code = $histOutlet->code ?? 'N/A';
                $emp->hist_outlet_name = $histOutlet->name ?? 'N/A';
                
                return $emp;
            });

        // Filter by historical outlet if specified
        if ($this->employeeFilterOutlet !== 'all') {
            $employees = $employees->filter(function($emp) {
                return $emp->hist_outlet_id == $this->employeeFilterOutlet;
            });
        }

        // Apply custom sorting
        if ($this->employeeSort === 'name_asc') {
            $employees = $employees->sortBy(fn($e) => strtolower($e->user->name ?? $e->employee_code))->values();
        } elseif ($this->employeeSort === 'name_desc') {
            $employees = $employees->sortByDesc(fn($e) => strtolower($e->user->name ?? $e->employee_code))->values();
        } elseif ($this->employeeSort === 'outlet_asc') {
            $employees = $employees->sortBy(fn($e) => strtolower($e->hist_outlet_code))->values();
        } elseif ($this->employeeSort === 'outlet_desc') {
            $employees = $employees->sortByDesc(fn($e) => strtolower($e->hist_outlet_code))->values();
        } elseif ($this->employeeSort === 'sales_asc') {
            $employees = $employees->sortBy('period_sales')->values();
        } elseif ($this->employeeSort === 'qty_desc') {
            $employees = $employees->sortByDesc('period_qty')->values();
        } else {
            // Default sales_desc
            $employees = $employees->sortByDesc('period_sales')->values();
        }
        
        $topEmployee = $employees->first();

        $selectedEmployee = null;
        $empTodaySales = 0;
        $empPeriodSales = 0;
        $empPeriodQty = 0;
        $empContribution = 0;
        $selectedEmployeeHistOutlet = null;

        if ($this->selectedEmployeeId) {
            $selectedEmployee = $employees->firstWhere('id', $this->selectedEmployeeId);
        }

        if (!$selectedEmployee && $topEmployee) {
            $this->selectedEmployeeId = $topEmployee->id;
            $selectedEmployee = $topEmployee;
        }

        if ($selectedEmployee) {
            if ($this->outletAchievementFilter !== 'all') {
                $qToday = \App\Models\DailySalesItem::query()
                    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                    ->where('daily_sales_items.sales_code', $selectedEmployee->employee_code)
                    ->whereDate('daily_sales_reports.date', $today);
                if ($this->outletAchievementFilter === 'ipos') {
                    $qToday->where('daily_sales_items.type', 'IPOS_FINANCE');
                } elseif ($this->outletAchievementFilter === 'otomax') {
                    $qToday->where('daily_sales_items.type', 'TRXX');
                } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                    $qToday->where('daily_sales_items.type', 'TARIK_TUNAI');
                }
                $empTodaySales = (float) $qToday->sum('daily_sales_items.amount');
            } else {
                $empTodaySales = SalesSummary::where('employee_id', $selectedEmployee->id)
                                             ->whereDate('date', $today)
                                             ->sum('total_amount');
            }
            $empPeriodSales = $selectedEmployee->period_sales;
            $empPeriodQty = $selectedEmployee->period_qty;
            $empContribution = $selectedEmployee->contribution_pct;
            $selectedEmployeeHistOutlet = $outletsById->get($selectedEmployee->hist_outlet_id);
        } else {
            $this->selectedEmployeeId = null;
        }

        $departments = Department::orderBy('name')->get();
        $positions = collect([]);
        if ($this->selectedDepartmentId) {
            $positions = Position::where('department_id', $this->selectedDepartmentId)->orderBy('title')->get();
        } else {
            $positions = Position::orderBy('title')->get();
        }

        $allOutlets = Outlet::orderBy('code')->get();
        $allActiveEmployees = Employee::with('user')->where('is_active', true)->whereNotNull('employee_code')->get();

        return [
            'globalRevenue' => $globalRevenue,
            'globalQty' => $globalQty,
            'topEmployee' => $topEmployee,
            'employees' => $employees,
            'selectedEmployee' => $selectedEmployee,
            'selectedEmployeeHistOutlet' => $selectedEmployeeHistOutlet,
            'empTodaySales' => $empTodaySales,
            'empPeriodSales' => $empPeriodSales,
            'empPeriodQty' => $empPeriodQty,
            'empContribution' => min(100, $empContribution),
            'allOutlets' => $allOutlets,
            'departments' => $departments,
            'positions' => $positions,
            'allActiveEmployees' => $allActiveEmployees,
        ];
    }
};
?>

<div class="space-y-6 pb-20 text-xs">
    <!-- Dashboard Header & Filters & HUD HUD -->
    @include('livewire.owner.performance.outlet-comparison')

    <!-- Main Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Salesperson Detail Card -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-6 flex flex-col min-h-[500px]">
            @include('livewire.owner.performance.sales-chart')
        </div>

        <!-- Right: Employee Grid -->
        @include('livewire.owner.performance.top-employees')
    </div>



    <!-- PRODUCT DETAILS MODAL -->
    @if($showProductModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-md">
        <div class="bg-white w-full max-w-4xl rounded-3xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-sm flex-shrink-0">
                        @if($selectedEmployee->user && $selectedEmployee->user->profile_photo_path)
                            <img src="{{ asset('storage/' . $selectedEmployee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                        @else
                            {{ substr($selectedEmployee->user->name ?? $selectedEmployee->employee_code, 0, 1) }}
                        @endif
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-800 tracking-tight">Rincian Produk Terjual</h3>
                        <p class="text-[10px] text-slate-400 font-bold mt-0.5">
                            Sales: <span class="text-blue-600 font-black">{{ $selectedEmployee->user->name ?? $selectedEmployee->employee_code }}</span> | Periode: {{ $period === 'monthly' ? \Carbon\Carbon::create()->month((int) $selectedMonth)->translatedFormat('F').' '.$selectedYear : ($period === 'yearly' ? $selectedYear : ($period === 'date' ? \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y') : 'Semua Waktu')) }}
                        </p>
                    </div>
                </div>
                <button wire:click="closeProductModal" class="bg-transparent border-none text-slate-400 hover:text-slate-800 cursor-pointer p-1.5 rounded-full hover:bg-slate-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Modal Body (Grid Layout) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 overflow-hidden flex-1">
                
                <!-- Left: Category Chart -->
                <div class="p-5 border-b lg:border-b-0 lg:border-r border-slate-100 bg-white overflow-y-auto">
                    <h4 class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-4">Distribusi Kategori Produk</h4>
                    
                    <div wire:ignore>
                        <div id="category-donut-chart" class="w-full min-h-[300px]"
                             x-data="{
                                 chart: null,
                                 init() {
                                     const options = {
                                         series: [],
                                         labels: [],
                                         chart: { type: 'donut', height: 320, fontFamily: 'Instrument Sans, sans-serif' },
                                         colors: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#64748b'],
                                         plotOptions: {
                                            pie: { donut: { size: '70%', labels: { show: true, name: { fontSize: '10px' }, value: { fontSize: '14px', fontWeight: 800, formatter: function (val) { return 'Rp ' + (val/1000).toFixed(0) + 'K' } }, total: { show: true, label: 'Total', fontSize: '12px', formatter: function (w) { return 'Rp ' + (w.globals.seriesTotals.reduce((a, b) => a + b, 0)/1000).toFixed(0) + 'K' } } } } }
                                         },
                                         dataLabels: { enabled: false },
                                         stroke: { width: 0 },
                                         legend: { position: 'bottom', fontSize: '10px' },
                                         tooltip: { y: { formatter: function(value) { return 'Rp ' + value.toLocaleString('id-ID'); } } }
                                     };
                                     this.chart = new ApexCharts(this.$el, options);
                                     this.chart.render();
                                     window.categoryChartInstance = this.chart;
                                 }
                             }">
                        </div>
                    </div>
                </div>

                <!-- Right: Paginated Details Table -->
                <div class="lg:col-span-2 flex flex-col bg-slate-50 overflow-hidden">
                    <div class="overflow-y-auto flex-1 p-5">
                        <h4 class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-4">Rincian Item Terjual</h4>
                        
                        <div class="bg-white rounded-2xl border border-slate-200/60 overflow-hidden shadow-sm">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                        <th class="py-3 px-4">Nama Item</th>
                                        <th class="py-3 px-4">Kategori</th>
                                        <th class="py-3 px-4 text-right">Qty</th>
                                        <th class="py-3 px-4 text-right">Total Rp</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                                    @forelse($this->productDetails as $item)
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-slate-800 max-w-[200px] truncate" title="{{ $item->item_name }}">{{ $item->item_name }}</div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider">{{ $item->category ?: 'N/A' }}</span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-black text-blue-600 font-mono">
                                            {{ number_format($item->total_qty, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-black text-emerald-600 font-mono">
                                            {{ number_format($item->total_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="py-12 text-center text-slate-400 font-bold">
                                            Tidak ada data produk yang terjual pada periode ini.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Pagination Nav -->
                    @if($this->productDetails->hasPages())
                    <div class="p-4 border-t border-slate-200/60 bg-white">
                        {{ $this->productDetails->links(data: ['scrollTo' => false]) }}
                    </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
    @endif

</div>

@script
<script>


    window.addEventListener('update-salestrend', event => {
        const payload = event.detail.dates ? event.detail : (event.detail[0] || {});
        if (window.salesTrendInstance && payload.sales) {
            const isSingle = payload.sales.length <= 1;
            window.salesTrendInstance.updateOptions({
                chart: { type: isSingle ? 'bar' : 'area' },
                stroke: { width: isSingle ? 0 : 2.5 },
                series: [{ name: 'Omzet', data: payload.sales }],
                xaxis: { categories: payload.dates }
            }, false, true); // updateOptions(options, redrawPaths, animate)
        }
    });

    window.addEventListener('update-categorychart', event => {
        const payload = event.detail.labels ? event.detail : (event.detail[0] || {});
        if (window.categoryChartInstance && payload.series) {
            window.categoryChartInstance.updateOptions({
                labels: payload.labels
            });
            window.categoryChartInstance.updateSeries(payload.series);
        }
    });
</script>
@endscript
