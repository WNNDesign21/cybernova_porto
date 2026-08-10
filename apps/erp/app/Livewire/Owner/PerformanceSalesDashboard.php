<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Employee;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\Department;
use App\Models\DailySalesItem;
use App\Models\DailySalesReport;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PerformanceSalesDashboard extends Component
{
    use WithPagination;

    // Filters
    public $month;
    public $year;
    public $outlet_id = 'all'; // Cabang Penjualan / Transaksi
    public $placement_outlet_id = 'all'; // Cabang Penempatan Utama Karyawan
    public $position_id = 'all';
    public $department_id = 'all';
    public $search = '';
    public $sort_by = 'omset_desc'; // omset_desc, omset_asc, qty_desc, qty_asc, name_asc
    public $source_type = 'all'; // all, ipos, otomax

    // Detail Modal State
    public $showDetailModal = false;
    public $selectedEmployee = null;
    public $selectedEmployeeDailyStats = [];
    public $selectedEmployeeCategories = [];
    public $selectedEmployeeOutlets = [];
    public $detailActiveTab = 'daily'; // daily, category

    protected $queryString = [
        'month' => ['except' => ''],
        'year' => ['except' => ''],
        'outlet_id' => ['except' => 'all'],
        'placement_outlet_id' => ['except' => 'all'],
        'position_id' => ['except' => 'all'],
        'search' => ['except' => ''],
    ];

    public function mount()
    {
        $this->month = (int) date('m');
        $this->year = (int) date('Y');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingOutletId()
    {
        $this->resetPage();
    }

    public function updatingPlacementOutletId()
    {
        $this->resetPage();
    }

    public function updatingPositionId()
    {
        $this->resetPage();
    }

    public function updatingDepartmentId()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function updatingSourceType()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->month = (int) date('m');
        $this->year = (int) date('Y');
        $this->outlet_id = 'all';
        $this->placement_outlet_id = 'all';
        $this->position_id = 'all';
        $this->department_id = 'all';
        $this->search = '';
        $this->sort_by = 'omset_desc';
        $this->source_type = 'all';
        $this->resetPage();
    }

    public function openDetailModal($employeeId)
    {
        $employee = Employee::with(['user', 'position', 'outlet'])->find($employeeId);
        if (!$employee) return;

        $this->selectedEmployee = $employee;
        $this->detailActiveTab = 'daily';

        $mInt = (int) $this->month;
        $yInt = (int) $this->year;

        $startDate = Carbon::create($yInt, $mInt, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::create($yInt, $mInt, 1)->endOfMonth()->toDateString();

        $employeeCodes = array_unique(array_filter([
            strtolower(trim($employee->employee_code ?? '')),
            $employee->user ? strtolower(trim($employee->user->name)) : '',
        ]));

        if (empty($employeeCodes)) {
            $this->selectedEmployeeDailyStats = [];
            $this->selectedEmployeeCategories = [];
            $this->selectedEmployeeOutlets = [];
            $this->showDetailModal = true;
            return;
        }

        // Query items for this employee in selected month & year
        $itemsQuery = DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$startDate, $endDate])
            ->whereIn(DB::raw('LOWER(daily_sales_items.sales_code)'), $employeeCodes);

        if ($this->outlet_id !== 'all') {
            $itemsQuery->where('daily_sales_items.outlet_id', $this->outlet_id);
        }

        if ($this->source_type === 'ipos') {
            $itemsQuery->where('daily_sales_items.type', 'IPOS_FINANCE');
        } elseif ($this->source_type === 'otomax') {
            $itemsQuery->where('daily_sales_items.type', 'TRXX');
        }

        $items = $itemsQuery->select(
            'daily_sales_reports.date',
            'daily_sales_items.outlet_id',
            'daily_sales_items.type',
            'daily_sales_items.quantity',
            'daily_sales_items.amount',
            'daily_sales_items.category',
            'daily_sales_items.item_name'
        )->get();

        $outlets = Outlet::pluck('name', 'id')->toArray();

        // 1. Group Daily Stats
        $dailyMap = [];
        foreach ($items as $item) {
            $d = $item->date;
            if (!isset($dailyMap[$d])) {
                $dailyMap[$d] = [
                    'date' => $d,
                    'outlets' => [],
                    'ipos_qty' => 0,
                    'ipos_omset' => 0.0,
                    'otomax_qty' => 0,
                    'otomax_omset' => 0.0,
                    'total_qty' => 0,
                    'total_omset' => 0.0,
                ];
            }

            $otName = $outlets[$item->outlet_id] ?? ('Cabang #' . $item->outlet_id);
            if ($item->outlet_id && !in_array($otName, $dailyMap[$d]['outlets'])) {
                $dailyMap[$d]['outlets'][] = $otName;
            }

            $qty = (int) $item->quantity;
            $amt = (float) $item->amount;

            if ($item->type === 'TRXX') {
                $dailyMap[$d]['otomax_qty'] += $qty;
                $dailyMap[$d]['otomax_omset'] += $amt;
            } else {
                $dailyMap[$d]['ipos_qty'] += $qty;
                $dailyMap[$d]['ipos_omset'] += $amt;
            }
            $dailyMap[$d]['total_qty'] += $qty;
            $dailyMap[$d]['total_omset'] += $amt;
        }

        ksort($dailyMap);
        $this->selectedEmployeeDailyStats = array_values($dailyMap);

        // 2. Group Categories Breakdown
        $catMap = [];
        foreach ($items as $item) {
            $cat = trim($item->category ?: 'Uncategorized');
            if (!isset($catMap[$cat])) {
                $catMap[$cat] = [
                    'category' => $cat,
                    'qty' => 0,
                    'omset' => 0.0,
                ];
            }
            $catMap[$cat]['qty'] += (int) $item->quantity;
            $catMap[$cat]['omset'] += (float) $item->amount;
        }
        usort($catMap, fn($a, $b) => $b['omset'] <=> $a['omset']);
        $this->selectedEmployeeCategories = $catMap;

        // 3. Group Outlets Served
        $otMap = [];
        foreach ($items as $item) {
            $otId = $item->outlet_id ?: 0;
            $otName = $outlets[$otId] ?? 'Lainnya';
            if (!isset($otMap[$otId])) {
                $otMap[$otId] = [
                    'name' => $otName,
                    'qty' => 0,
                    'omset' => 0.0,
                ];
            }
            $otMap[$otId]['qty'] += (int) $item->quantity;
            $otMap[$otId]['omset'] += (float) $item->amount;
        }
        usort($otMap, fn($a, $b) => $b['omset'] <=> $a['omset']);
        $this->selectedEmployeeOutlets = $otMap;

        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedEmployee = null;
    }

    public function render()
    {
        $mInt = (int) $this->month;
        $yInt = (int) $this->year;

        $startDate = Carbon::create($yInt, $mInt, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::create($yInt, $mInt, 1)->endOfMonth()->toDateString();

        // 1. Fetch eligible employees (Excluding Owner ID 1 and Direktur ID 2)
        $employeesQuery = Employee::with(['user', 'position', 'outlet'])
            ->whereNotIn('position_id', [1, 2]); // Exclude Owner & Direktur

        if ($this->position_id !== 'all') {
            $employeesQuery->where('position_id', $this->position_id);
        }

        if ($this->department_id !== 'all') {
            $employeesQuery->whereHas('position', function($q) {
                $q->where('department_id', $this->department_id);
            });
        }

        if ($this->placement_outlet_id !== 'all') {
            $employeesQuery->where('outlet_id', $this->placement_outlet_id);
        }

        if ($this->outlet_id !== 'all') {
            $targetOutletId = $this->outlet_id;
            $employeesQuery->where(function($q) use ($targetOutletId, $startDate, $endDate) {
                $q->where('outlet_id', $targetOutletId)
                  ->orWhereIn('employee_code', function($sub) use ($targetOutletId, $startDate, $endDate) {
                      $sub->select('daily_sales_items.sales_code')
                          ->from('daily_sales_items')
                          ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                          ->where('daily_sales_items.outlet_id', $targetOutletId)
                          ->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);
                  });
            });
        }

        if ($this->search) {
            $search = strtolower($this->search);
            $employeesQuery->where(function($q) use ($search) {
                $q->whereHas('user', function($userQuery) use ($search) {
                    $userQuery->whereRaw("LOWER(name) LIKE ?", ["%{$search}%"]);
                })->orWhereRaw("LOWER(employee_code) LIKE ?", ["%{$search}%"]);
            });
        }

        $allEmployees = $employeesQuery->get();

        // Map sales_code -> employee_id
        $codeToEmployeeMap = [];
        foreach ($allEmployees as $emp) {
            if ($emp->employee_code) {
                $codeToEmployeeMap[strtolower(trim($emp->employee_code))] = $emp->id;
            }
        }

        // 2. Fetch Sales Outlets per sales_code
        $outletsAggQuery = DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->leftJoin('outlets', 'daily_sales_items.outlet_id', '=', 'outlets.id')
            ->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);

        if ($this->outlet_id !== 'all') {
            $outletsAggQuery->where('daily_sales_items.outlet_id', $this->outlet_id);
        }

        $outletsAggregated = $outletsAggQuery->select(
            DB::raw('LOWER(daily_sales_items.sales_code) as sales_code'),
            'outlets.name as outlet_name',
            'outlets.code as outlet_code'
        )->distinct()->get();

        $employeeOutletsMap = [];
        foreach ($outletsAggregated as $otRow) {
            $code = $otRow->sales_code;
            if (isset($codeToEmployeeMap[$code]) && $otRow->outlet_name) {
                $empId = $codeToEmployeeMap[$code];
                if (!isset($employeeOutletsMap[$empId])) {
                    $employeeOutletsMap[$empId] = [];
                }
                $label = $otRow->outlet_code ? ($otRow->outlet_code . ' - ' . $otRow->outlet_name) : $otRow->outlet_name;
                if (!in_array($label, $employeeOutletsMap[$empId])) {
                    $employeeOutletsMap[$empId][] = $label;
                }
            }
        }

        // 3. Fetch Daily Sales Items grouped by sales_code, type, and outlet_id
        $salesQuery = DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$startDate, $endDate]);

        if ($this->outlet_id !== 'all') {
            $salesQuery->where('daily_sales_items.outlet_id', $this->outlet_id);
        }

        if ($this->source_type === 'ipos') {
            $salesQuery->where('daily_sales_items.type', 'IPOS_FINANCE');
        } elseif ($this->source_type === 'otomax') {
            $salesQuery->where('daily_sales_items.type', 'TRXX');
        }

        $salesAggregated = $salesQuery->select(
            DB::raw('LOWER(daily_sales_items.sales_code) as sales_code'),
            'daily_sales_items.type',
            DB::raw('SUM(daily_sales_items.quantity) as total_qty'),
            DB::raw('SUM(daily_sales_items.amount) as total_omset'),
            DB::raw('COUNT(DISTINCT daily_sales_reports.date) as active_days')
        )
        ->groupBy(DB::raw('LOWER(daily_sales_items.sales_code)'), 'daily_sales_items.type')
        ->get();

        // Aggregate by Employee ID
        $employeePerformanceMap = [];
        foreach ($allEmployees as $emp) {
            $employeePerformanceMap[$emp->id] = [
                'employee' => $emp,
                'sales_outlets' => $employeeOutletsMap[$emp->id] ?? [],
                'ipos_qty' => 0,
                'ipos_omset' => 0.0,
                'otomax_qty' => 0,
                'otomax_omset' => 0.0,
                'total_qty' => 0,
                'total_omset' => 0.0,
                'active_days' => 0,
            ];
        }

        foreach ($salesAggregated as $row) {
            $code = $row->sales_code;
            if (isset($codeToEmployeeMap[$code])) {
                $empId = $codeToEmployeeMap[$code];
                $qty = (int) $row->total_qty;
                $omset = (float) $row->total_omset;

                if ($row->type === 'TRXX') {
                    $employeePerformanceMap[$empId]['otomax_qty'] += $qty;
                    $employeePerformanceMap[$empId]['otomax_omset'] += $omset;
                } else {
                    $employeePerformanceMap[$empId]['ipos_qty'] += $qty;
                    $employeePerformanceMap[$empId]['ipos_omset'] += $omset;
                }

                $employeePerformanceMap[$empId]['total_qty'] += $qty;
                $employeePerformanceMap[$empId]['total_omset'] += $omset;
                $employeePerformanceMap[$empId]['active_days'] = max($employeePerformanceMap[$empId]['active_days'], (int)$row->active_days);
            }
        }

        // Convert map to Collection
        $performanceCollection = collect(array_values($employeePerformanceMap));

        // Sort Collection
        if ($this->sort_by === 'omset_desc') {
            $performanceCollection = $performanceCollection->sortByDesc('total_omset')->values();
        } elseif ($this->sort_by === 'omset_asc') {
            $performanceCollection = $performanceCollection->sortBy('total_omset')->values();
        } elseif ($this->sort_by === 'qty_desc') {
            $performanceCollection = $performanceCollection->sortByDesc('total_qty')->values();
        } elseif ($this->sort_by === 'qty_asc') {
            $performanceCollection = $performanceCollection->sortBy('total_qty')->values();
        } elseif ($this->sort_by === 'name_asc') {
            $performanceCollection = $performanceCollection->sortBy(fn($item) => $item['employee']->user ? $item['employee']->user->name : $item['employee']->employee_code)->values();
        }

        // Summary Stats Cards
        $totalOmset = $performanceCollection->sum('total_omset');
        $totalQty = $performanceCollection->sum('total_qty');
        $activeEmployeesCount = $performanceCollection->filter(fn($item) => $item['total_omset'] > 0)->count();
        $avgOmset = $activeEmployeesCount > 0 ? $totalOmset / $activeEmployeesCount : 0;

        // Top 3 Leaderboard
        $topPerformers = $performanceCollection->filter(fn($i) => $i['total_omset'] > 0)->take(3)->values();

        // Paginate manually
        $page = $this->getPage();
        $perPage = 15;
        $paginatedItems = new \Illuminate\Pagination\LengthAwarePaginator(
            $performanceCollection->forPage($page, $perPage),
            $performanceCollection->count(),
            $perPage,
            $page,
            ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
        );

        return view('livewire.owner.performance-sales-dashboard', [
            'performanceData' => $paginatedItems,
            'topPerformers' => $topPerformers,
            'summary' => [
                'total_omset' => $totalOmset,
                'total_qty' => $totalQty,
                'active_employees' => $activeEmployeesCount,
                'avg_omset' => $avgOmset,
            ],
            'outlets' => Outlet::where('status', 'active')->get(),
            'positions' => Position::whereNotIn('id', [1, 2])->get(),
            'departments' => Department::all(),
        ]);
    }
}
