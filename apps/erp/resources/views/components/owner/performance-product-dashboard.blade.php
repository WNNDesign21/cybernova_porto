<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use App\Models\DailySalesItem;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component {
    use WithPagination;

    public $period = 'monthly'; // 'monthly', 'yearly', 'custom', 'all'
    public $selectedMonth;
    public $selectedYear;
    public $startDate;
    public $endDate;
    public $filterFromMonth;
    public $filterToMonth;
    public $filterFromYear;
    public $filterToYear;
    public $search = '';
    public $sortBy = 'total_amount';
    public $sortDirection = 'desc';
    public $selectedOutletId = null;
    public $perPage = 10;
    public $employeeSearch = '';
    public $outletAchievementFilter = 'all';

    // ApexCharts initial data arrays
    public $initialTrendDates = [];
    public $initialTrendSales = [];
    public $initialTrendQty = [];

    public $initialCategoryLabels = [];
    public $initialCategorySeries = [];

    public function mount()
    {
        $this->selectedMonth = (int) Carbon::now()->month;
        $this->selectedYear = (int) Carbon::now()->year;
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->filterFromMonth = $this->selectedMonth;
        $this->filterToMonth = $this->selectedMonth;
        $this->filterFromYear = $this->selectedYear - 2;
        $this->filterToYear = $this->selectedYear;

        // Apply performance scope restriction based on department
        $scope = Auth::user()?->getPerformanceScope();
        if ($scope && $scope['is_restricted'] && $scope['outlet_id']) {
            $this->selectedOutletId = $scope['outlet_id'];
        }

        $this->calculateChartsData();
    }

    public function updatedPeriod()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedSelectedMonth()
    {
        $this->selectedMonth = (int) $this->selectedMonth;
        $this->calculateChartsData();
    }
    public function updatedSelectedYear()
    {
        $this->selectedYear = (int) $this->selectedYear;
        $this->calculateChartsData();
    }
    public function updatedFilterFromMonth()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedFilterToMonth()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedFilterFromYear()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedFilterToYear()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedStartDate()
    {
        if ($this->period === 'custom') {
            $this->resetPage();
            $this->calculateChartsData();
        }
    }
    public function updatedEndDate()
    {
        if ($this->period === 'custom') {
            $this->resetPage();
            $this->calculateChartsData();
        }
    }
    public function updatedSearch()
    {
        $this->resetPage();
    }
    public function updatedSelectedOutletId()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedPerPage()
    {
        $this->resetPage();
    }
    public function updatedEmployeeSearch()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function updatedOutletAchievementFilter()
    {
        $this->resetPage();
        $this->calculateChartsData();
    }
    public function selectEmployeeByName($name)
    {
        $this->employeeSearch = $name;
        $this->resetPage();
        $this->calculateChartsData();
    }

    public function setSort($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'desc';
        }
    }

    private function applyDateFilter($query)
    {
        $m = $this->selectedMonth;
        $y = $this->selectedYear;
        $start = $this->startDate;
        $end = $this->endDate;

        $startDateStr = null;
        $endDateStr = null;

        if ($this->period === 'monthly') {
            $startDateStr = Carbon::create($y, (int) $this->filterFromMonth, 1)->startOfMonth()->toDateString();
            $endDateStr = Carbon::create($y, (int) $this->filterToMonth, 1)->endOfMonth()->toDateString();
        } elseif ($this->period === 'yearly') {
            $startDateStr = Carbon::create((int) $this->filterFromYear, 1, 1)->startOfYear()->toDateString();
            $endDateStr = Carbon::create((int) $this->filterToYear, 12, 31)->endOfYear()->toDateString();
        } elseif ($this->period === 'custom' && $start && $end) {
            $startDateStr = $start;
            $endDateStr = $end;
        }

        if ($startDateStr && $endDateStr) {
            $reportIds = \App\Models\DailySalesReport::whereBetween('date', [$startDateStr, $endDateStr])->pluck('id')->toArray();
            $query->whereIn('daily_sales_items.daily_sales_report_id', $reportIds);
        }

        if ($this->selectedOutletId) {
            $empCodes = \App\Models\Employee::where('outlet_id', $this->selectedOutletId)->whereNotNull('employee_code')->pluck('employee_code')->toArray();
            if (empty($empCodes)) {
                $empCodes = ['NONE'];
            }
            $query->whereIn('daily_sales_items.sales_code', $empCodes);
        }

        if ($this->outletAchievementFilter !== 'all') {
            if ($this->outletAchievementFilter === 'ipos') {
                $query->whereIn('daily_sales_items.type', ['IPOS_FINANCE', 'IPOS_DETAIL']);
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $query->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $query->where('daily_sales_items.type', 'TARIK_TUNAI');
            }
        }

        if ($this->employeeSearch) {
            $search = $this->employeeSearch;
            if (strpos($search, ' - ') !== false) {
                $search = explode(' - ', $search)[0];
            }
            
            $empCodes = \App\Models\Employee::where('employee_code', 'like', '%' . $search . '%')
                ->orWhereHas('user', function ($qu) use ($search) {
                    $qu->where('name', 'like', '%' . $search . '%');
                })
                ->pluck('employee_code')
                ->toArray();

            $query->where(function($q) use ($search, $empCodes) {
                $q->where('daily_sales_items.sales_code', 'like', '%' . $search . '%')
                  ->orWhere('daily_sales_items.sales_name', 'like', '%' . $search . '%');
                if (!empty($empCodes)) {
                    $q->orWhereIn('daily_sales_items.sales_code', $empCodes);
                }
            });
        }
    }

    private function getCachedData()
    {
        $m = $this->selectedMonth;
        $y = $this->selectedYear;
        $start = $this->startDate;
        $end = $this->endDate;

        $startDateStr = null;
        $endDateStr = null;

        if ($this->period === 'monthly') {
            $startDateStr = Carbon::create($y, (int) $this->filterFromMonth, 1)->startOfMonth()->toDateString();
            $endDateStr = Carbon::create($y, (int) $this->filterToMonth, 1)->endOfMonth()->toDateString();
        } elseif ($this->period === 'yearly') {
            $startDateStr = Carbon::create((int) $this->filterFromYear, 1, 1)->startOfYear()->toDateString();
            $endDateStr = Carbon::create((int) $this->filterToYear, 12, 31)->endOfYear()->toDateString();
        } elseif ($this->period === 'custom' && $start && $end) {
            $startDateStr = $start;
            $endDateStr = $end;
        }

        if (!$startDateStr || !$endDateStr) {
            return [
                'total_revenue' => 0.0, 'total_qty' => 0, 'total_unique' => 0,
                'laba_tarik_tunai' => 0.0, 'laba_otomax' => 0.0, 'laba_ipos' => 0.0,
                'best_category' => 'N/A', 'best_category_revenue' => 0.0,
                'chartTrend' => ['dates' => [], 'sales' => [], 'qty' => []],
                'chartCategory' => ['labels' => [], 'series' => []],
                'products' => []
            ];
        }

        if ($this->employeeSearch) {
            return $this->calculateDataDirectly($startDateStr, $endDateStr);
        }

        $cacheVersion = \Illuminate\Support\Facades\Cache::get('perf_prod_version', 1);
        
        $startCarbon = Carbon::parse($startDateStr);
        $endCarbon = Carbon::parse($endDateStr);
        $months = [];
        $current = $startCarbon->copy()->startOfMonth();
        while ($current->lte($endCarbon)) {
            $months[] = $current->format('Y-m');
            $current->addMonth();
        }

        $aggregated = [
            'total_revenue' => 0.0, 'total_qty' => 0, 'total_unique_items' => [],
            'laba_tarik_tunai' => 0.0, 'laba_otomax' => 0.0, 'laba_ipos' => 0.0,
            'categories' => [],
            'chartTrend' => ['dates' => [], 'sales' => [], 'qty' => []],
            'products' => []
        ];

        foreach ($months as $monthKey) {
            $monthCacheKey = 'perf_prod_m_' . $monthKey . '_v' . $cacheVersion . '_' . $this->selectedOutletId . '_' . $this->outletAchievementFilter;
            $monthData = \Illuminate\Support\Facades\Cache::remember($monthCacheKey, 3600, function() use ($monthKey) {
                $monthStart = Carbon::parse($monthKey . '-01')->startOfMonth()->toDateString();
                $monthEnd = Carbon::parse($monthKey . '-01')->endOfMonth()->toDateString();
                return $this->calculateDataForRange($monthStart, $monthEnd);
            });

            $aggregated['total_revenue'] += $monthData['total_revenue'];
            $aggregated['total_qty'] += $monthData['total_qty'];
            $aggregated['laba_tarik_tunai'] += $monthData['laba_tarik_tunai'];
            $aggregated['laba_otomax'] += $monthData['laba_otomax'];
            $aggregated['laba_ipos'] += $monthData['laba_ipos'];

            foreach ($monthData['products'] as $p) {
                $key = ($p['item_name'] ?? '') . '||' . ($p['category'] ?? '') . '||' . ($p['type'] ?? '');
                if (!isset($aggregated['products'][$key])) {
                    $aggregated['products'][$key] = [
                        'item_name' => $p['item_name'] ?? '',
                        'category' => $p['category'] ?? '',
                        'type' => $p['type'] ?? '',
                        'total_qty' => 0,
                        'total_amount' => 0.0
                    ];
                }
                $aggregated['products'][$key]['total_qty'] += $p['total_qty'] ?? 0;
                $aggregated['products'][$key]['total_amount'] += $p['total_amount'] ?? 0.0;
                if (!empty($p['item_name'])) {
                    $aggregated['total_unique_items'][$p['item_name']] = true;
                }
            }

            foreach ($monthData['chartCategory']['labels'] as $idx => $label) {
                $aggregated['categories'][$label] = ($aggregated['categories'][$label] ?? 0.0) + $monthData['chartCategory']['series'][$idx];
            }

            foreach ($monthData['chartTrend']['dates'] as $idx => $dateLabel) {
                $aggregated['chartTrend']['dates'][] = $dateLabel;
                $aggregated['chartTrend']['sales'][] = $monthData['chartTrend']['sales'][$idx];
                $aggregated['chartTrend']['qty'][] = $monthData['chartTrend']['qty'][$idx];
            }
        }

        $categoriesSorted = collect($aggregated['categories'])->sortDesc();
        $labels = [];
        $series = [];
        $othersAmount = 0.0;
        $i = 0;
        foreach ($categoriesSorted as $catName => $amount) {
            if ($i < 7) {
                $labels[] = $catName;
                $series[] = $amount;
            } else {
                $othersAmount += $amount;
            }
            $i++;
        }
        if ($othersAmount > 0) {
            $labels[] = 'Lainnya';
            $series[] = $othersAmount;
        }

        $bestCatName = 'N/A';
        $bestCatVal = 0.0;
        if (!empty($aggregated['categories'])) {
            $bestCatName = key($aggregated['categories']);
            $bestCatVal = current($aggregated['categories']);
        }

        return [
            'total_revenue' => $aggregated['total_revenue'],
            'total_qty' => $aggregated['total_qty'],
            'total_unique' => count($aggregated['total_unique_items']),
            'laba_tarik_tunai' => $aggregated['laba_tarik_tunai'],
            'laba_otomax' => $aggregated['laba_otomax'],
            'laba_ipos' => $aggregated['laba_ipos'],
            'best_category' => $bestCatName,
            'best_category_revenue' => $bestCatVal,
            'chartTrend' => $aggregated['chartTrend'],
            'chartCategory' => [
                'labels' => $labels,
                'series' => $series
            ],
            'products' => array_values($aggregated['products'])
        ];
    }

    private function calculateDataForRange($startDateStr, $endDateStr)
    {
        $reportIds = \App\Models\DailySalesReport::whereBetween('date', [$startDateStr, $endDateStr])->pluck('id')->toArray();

        $hudQuery = DailySalesItem::query()->whereIn('daily_sales_items.daily_sales_report_id', $reportIds);
        if ($this->selectedOutletId) {
            $empCodes = \App\Models\Employee::where('outlet_id', $this->selectedOutletId)->whereNotNull('employee_code')->pluck('employee_code')->toArray();
            if (empty($empCodes)) {
                $empCodes = ['NONE'];
            }
            $hudQuery->whereIn('daily_sales_items.sales_code', $empCodes);
        }
        if ($this->outletAchievementFilter !== 'all') {
            if ($this->outletAchievementFilter === 'ipos') {
                $hudQuery->whereIn('daily_sales_items.type', ['IPOS_FINANCE', 'IPOS_DETAIL']);
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $hudQuery->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $hudQuery->where('daily_sales_items.type', 'TARIK_TUNAI');
            }
        }

        $hudStats = (clone $hudQuery)->selectRaw("
            SUM(CASE WHEN type NOT IN ('TARIK_TUNAI', 'IPOS_DETAIL') THEN amount ELSE 0 END) as total_revenue,
            SUM(CASE WHEN type NOT IN ('TARIK_TUNAI', 'IPOS_DETAIL') THEN quantity ELSE 0 END) as total_qty,
            SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0 END) as laba_tarik_tunai,
            SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0 END) as laba_otomax,
            SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0 END) as laba_ipos
        ")->first();

        $query = (clone $hudQuery)->where('daily_sales_items.type', '!=', 'IPOS_FINANCE');
        $trendDates = [];
        $trendSales = [];
        $trendQty = [];

        $startDate = Carbon::parse($startDateStr);
        $endDate = Carbon::parse($endDateStr);

        $items = $query
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->selectRaw('daily_sales_reports.date, SUM(daily_sales_items.amount) as total_amount, SUM(daily_sales_items.quantity) as total_qty')
            ->groupBy('daily_sales_reports.date')
            ->get()
            ->keyBy(fn($item) => Carbon::parse($item->date)->toDateString());

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dateStr = $date->toDateString();
            $trendDates[] = $date->format('d M');
            $dayItem = $items->get($dateStr);
            $trendSales[] = $dayItem ? (float) $dayItem->total_amount : 0.0;
            $trendQty[] = $dayItem ? (int) $dayItem->total_qty : 0;
        }

        $catQuery = (clone $hudQuery)->where('type', '!=', 'IPOS_FINANCE');
        $categories = $catQuery->selectRaw('category, SUM(amount) as total_amount')->groupBy('category')->orderByDesc('total_amount')->get();

        $labels = [];
        $series = [];
        foreach ($categories as $cat) {
            $labels[] = empty($cat->category) ? 'Uncategorized' : $cat->category;
            $series[] = (float) $cat->total_amount;
        }

        $prodQuery = (clone $hudQuery)->where('type', '!=', 'IPOS_FINANCE');
        $productsData = $prodQuery->selectRaw('item_name, category, type, SUM(quantity) as total_qty, SUM(amount) as total_amount')
            ->groupBy('item_name', 'category', 'type')
            ->get()
            ->toArray();

        return [
            'total_revenue' => (float) ($hudStats->total_revenue ?? 0),
            'total_qty' => (int) ($hudStats->total_qty ?? 0),
            'laba_tarik_tunai' => (float) ($hudStats->laba_tarik_tunai ?? 0),
            'laba_otomax' => (float) ($hudStats->laba_otomax ?? 0),
            'laba_ipos' => (float) ($hudStats->laba_ipos ?? 0),
            'chartTrend' => [
                'dates' => $trendDates,
                'sales' => $trendSales,
                'qty' => $trendQty
            ],
            'chartCategory' => [
                'labels' => $labels,
                'series' => $series
            ],
            'products' => $productsData
        ];
    }

    private function calculateDataDirectly($startDateStr, $endDateStr)
    {
        $data = $this->calculateDataForRange($startDateStr, $endDateStr);
        
        $reportIds = \App\Models\DailySalesReport::whereBetween('date', [$startDateStr, $endDateStr])->pluck('id')->toArray();
        $hudQuery = DailySalesItem::query()->whereIn('daily_sales_items.daily_sales_report_id', $reportIds);
        $this->applyDateFilter($hudQuery);
        $totalUnique = $hudQuery->whereNotIn('type', ['TARIK_TUNAI', 'IPOS_DETAIL'])->distinct('item_name')->count('item_name');

        $data['total_unique'] = $totalUnique;
        
        $labels = [];
        $series = [];
        $othersAmount = 0.0;
        foreach ($data['chartCategory']['labels'] as $idx => $label) {
            if ($idx < 7) {
                $labels[] = $label;
                $series[] = $data['chartCategory']['series'][$idx];
            } else {
                $othersAmount += $data['chartCategory']['series'][$idx];
            }
        }
        if ($othersAmount > 0) {
            $labels[] = 'Lainnya';
            $series[] = $othersAmount;
        }
        $data['chartCategory']['labels'] = $labels;
        $data['chartCategory']['series'] = $series;

        $bestCatName = 'N/A';
        $bestCatVal = 0.0;
        if (!empty($labels)) {
            $bestCatName = $labels[0];
            $bestCatVal = $series[0];
        }
        $data['best_category'] = $bestCatName;
        $data['best_category_revenue'] = $bestCatVal;

        return $data;
    }

    public function calculateChartsData()
    {
        $data = $this->getCachedData();
        $this->initialTrendDates = $data['chartTrend']['dates'];
        $this->initialTrendSales = $data['chartTrend']['sales'];
        $this->initialTrendQty = $data['chartTrend']['qty'];
        $this->initialCategoryLabels = $data['chartCategory']['labels'];
        $this->initialCategorySeries = $data['chartCategory']['series'];

        $this->dispatch(
            'update-productcharts',
            dates: $this->initialTrendDates,
            sales: $this->initialTrendSales,
            qty: $this->initialTrendQty,
            labels: $this->initialCategoryLabels,
            series: $this->initialCategorySeries
        );
    }

    #[Computed]
    public function productDetails()
    {
        $data = $this->getCachedData();
        $products = collect($data['products']);

        if ($this->search) {
            $search = strtolower($this->search);
            $products = $products->filter(function($p) use ($search) {
                return str_contains(strtolower($p['item_name'] ?? ''), $search) ||
                       str_contains(strtolower($p['category'] ?? ''), $search) ||
                       str_contains(strtolower($p['type'] ?? ''), $search);
            });
        }

        $sortMap = ['item_name', 'category', 'type', 'total_qty', 'total_amount'];
        if (in_array($this->sortBy, $sortMap)) {
            $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';
            if ($this->sortBy === 'total_qty' || $this->sortBy === 'total_amount') {
                $products = $products->sortBy($this->sortBy, SORT_NUMERIC, $direction === 'desc');
            } else {
                $products = $products->sortBy($this->sortBy, SORT_REGULAR, $direction === 'desc');
            }
        }

        $currentPage = $this->getPage();
        $perPage = $this->perPage;
        
        $paginatedItems = $products->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $total = $products->count();

        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedItems,
            $total,
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
        );

        $itemNames = $paginatedItems->pluck('item_name')->toArray();
        
        $bestAgents = [];
        if (!empty($itemNames)) {
            $bestAgentQuery = DailySalesItem::query();
            $this->applyDateFilter($bestAgentQuery);
            $bestAgentsData = $bestAgentQuery->whereIn('item_name', $itemNames)
                ->selectRaw('item_name, sales_name, SUM(quantity) as qty')
                ->groupBy('item_name', 'sales_name')
                ->get()
                ->groupBy('item_name');

            foreach ($bestAgentsData as $itemName => $salesGroup) {
                $bestAgents[$itemName] = $salesGroup->sortByDesc('qty')->first();
            }
        }

        $paginated->getCollection()->transform(function ($product) use ($bestAgents) {
            $bestAgent = $bestAgents[$product['item_name']] ?? null;
            $obj = (object) $product;
            $obj->best_agent_name = $bestAgent ? $bestAgent->sales_name : '-';
            $obj->best_agent_qty = $bestAgent ? $bestAgent->qty : 0;
            return $obj;
        });

        return $paginated;
    }

    public function with()
    {
        $scope = Auth::user()?->getPerformanceScope();
        $isRestricted = $scope && $scope['is_restricted'];
        if ($isRestricted && $scope['outlet_id']) {
            $this->selectedOutletId = $scope['outlet_id'];
        }

        $data = $this->getCachedData();
        $totalLaba = $data['laba_otomax'] + $data['laba_tarik_tunai'] + $data['laba_ipos'];
        $allOutlets = \App\Models\Outlet::where('status', 'active')->orderBy('code', 'asc')->get();

        $user = auth()->user();
        $showLabaCard = false;
        if ($user) {
            if ($user->isOwner()) {
                $showLabaCard = true;
            } else {
                $pos = strtoupper(trim($user->employee?->position?->title ?? ''));
                $allowedPositions = [
                    'OWNER', 'DIREKTUR UTAMA', 'DIREKTUR', 'MANAGER SALES',
                    'SALES MANAGER', 'HRD', 'ADMIN DATA ENTRY', 'ADMIN SALDO'
                ];
                if (in_array($pos, $allowedPositions)) {
                    $showLabaCard = true;
                }
            }
        }

        return [
            'totalRevenue' => $data['total_revenue'],
            'totalQty' => $data['total_qty'],
            'totalUnique' => $data['total_unique'],
            'totalLaba' => $totalLaba,
            'totalLabaOtomax' => $data['laba_otomax'],
            'totalLabaTarikTunai' => $data['laba_tarik_tunai'],
            'totalLabaIpos' => $data['laba_ipos'],
            'bestCategory' => $data['best_category'],
            'bestCategoryRevenue' => $data['best_category_revenue'],
            'allOutlets' => $allOutlets,
            'showLabaCard' => $showLabaCard,
            'allActiveEmployees' => \App\Models\Employee::with('user')->where('is_active', true)->whereNotNull('employee_code')->get(),
        ];
    }
};
?>

<div class="space-y-6 pb-20 text-xs" style="font-family: 'Instrument Sans', sans-serif;">
    @include('components.owner.partials.performance-product._header')
    @include('components.owner.partials.performance-product._hud-cards')
    @include('components.owner.partials.performance-product._charts')
    @include('components.owner.partials.performance-product._product-table')
</div>

@script
<script>
    window.addEventListener('update-productcharts', event => {
        const payload = event.detail.dates ? event.detail : (event.detail[0] || {});

        if (window.productTrendInstance && payload.sales) {
            window.productTrendInstance.updateOptions({
                series: [
                    { name: 'Omzet (Rp)', type: 'area', data: payload.sales },
                    { name: 'Qty Terjual', type: 'column', data: payload.qty }
                ],
                xaxis: { categories: payload.dates }
            }, false, true);
        }

        if (window.productCategoryInstance && payload.series) {
            window.productCategoryInstance.updateOptions({ labels: payload.labels });
            window.productCategoryInstance.updateSeries(payload.series);
        }
    });
</script>
@endscript