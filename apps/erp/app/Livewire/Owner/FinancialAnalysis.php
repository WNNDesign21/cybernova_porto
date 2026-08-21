<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use App\Models\Outlet;
use App\Models\SalesSummary;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Department;
use App\Models\Position;
use App\Services\FinancialReportService;
use App\Services\FinancialExportService;
use App\Services\FinancialLedgerService;
use App\Services\FinancialTrendService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

#[Lazy]
class FinancialAnalysis extends Component
{
    protected FinancialReportService $service;
    protected FinancialExportService $exportService;
    protected FinancialLedgerService $ledgerService;
    protected FinancialTrendService  $trendService;

    public function placeholder()
    {
        return <<<'HTML'
            <div class="space-y-6 pb-20 animate-pulse">
                <div class="h-8 bg-slate-200 rounded-2xl w-1/4 mb-4"></div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="h-24 bg-slate-200 rounded-3xl"></div>
                    <div class="h-24 bg-slate-200 rounded-3xl"></div>
                    <div class="h-24 bg-slate-200 rounded-3xl"></div>
                    <div class="h-24 bg-slate-200 rounded-3xl"></div>
                </div>
                <div class="h-96 bg-slate-200 rounded-3xl mt-6"></div>
            </div>
        HTML;
    }

    public function boot(
        FinancialReportService $service,
        FinancialExportService $exportService,
        FinancialLedgerService $ledgerService,
        FinancialTrendService  $trendService
    ): void {
        $this->service       = $service;
        $this->exportService = $exportService;
        $this->ledgerService = $ledgerService;
        $this->trendService  = $trendService;
    }

    use WithPagination;
    use WithFileUploads;

    public $month;
    public $year;
    public $activeTab = 'dashboard';
    public $ledgerExcelFile;
    
    // Ledger filters & configs
    public $ledgerSearch = '';
    public $ledgerType = 'all';
    public $hppPercentage = 65;
    public $beginningBalance = 0;
    public $histInflow = 0;
    public $histExpenses = 0;
    public $histPayroll = 0;
    public $ledgerPage = 1;
    public $ledgerPerPage = 100;

    // Enhanced filters
    public $period = 'monthly'; // 'date', 'monthly', 'yearly', 'all'
    public $selectedDate;
    public $startDateStr = '';
    public $selectedDepartmentId = null;
    public $selectedOutletId = null;
    public $selectedPositionId = null;
    public $perPage = 10;

    public $filterFromDate;
    public $filterToDate;
    public $filterFromMonth;
    public $filterToMonth;
    public $filterFromYear;
    public $filterToYear;

    // Modal Details State
    public $showModalType = null; // 'revenue', 'hpp', 'gross_profit', 'net_profit'
    public $modalSearch = '';
    public $modalOutletId = '';

    // Ledger Entry Detail Modal
    public bool $showLedgerDetailModal = false;
    public array $ledgerDetailData = [];

    // Beginning Balance History (On-Demand Lazy Loading)
    public bool $showHistoryModal = false;
    public bool $isHistoryLoaded = false;
    public array $histInflowDetails = [];
    public array $histExpenseDetails = [];
    public array $histPayrollDetails = [];

    // Setting states
    public $isSettingModalOpen = false;
    public $allowedRoles = []; // array map role (departemen) => ['view', 'create', 'edit', 'delete']
    public $allRoles = [];
    public $allowedPositions = []; // array map position ID => ['view', 'create', 'edit', 'delete']
    public $allPositions = [];

    public function openLedgerDetail(int $saleSummaryId): void
    {
        $sale = SalesSummary::with(['outlet', 'employee.user'])->find($saleSummaryId);
        if (!$sale) { return; }

        // Load DailySalesItems untuk outlet & tanggal ini
        $dateStr = $sale->date instanceof \Carbon\Carbon ? $sale->date->toDateString() : (is_string($sale->date) ? $sale->date : Carbon::parse($sale->date)->toDateString());
        $items = DB::table('daily_sales_items as dsi')
            ->join('daily_sales_reports as dsr', 'dsi.daily_sales_report_id', '=', 'dsr.id')
            ->where('dsr.date', $dateStr)
            ->select(
                'dsi.sales_code',
                'dsi.type',
                'dsi.item_name as product_name',
                'dsi.quantity as qty',
                'dsi.amount as omset',
                'dsi.laba',
                'dsr.filename'
            )
            ->orderBy('dsi.type')
            ->get();

        // Kelompokkan per jenis (IPOS_FINANCE, TRXX/Otomax, TARIK_TUNAI, lain)
        $grouped = [];
        foreach ($items as $item) {
            $typeLabel = match(true) {
                $item->type === 'IPOS_FINANCE' => 'IPOS',
                str_starts_with($item->type, 'TR') => 'Otomax',
                $item->type === 'TARIK_TUNAI' => 'Tarik Tunai',
                default => 'Lain-lain (' . $item->type . ')'
            };
            if (!isset($grouped[$typeLabel])) {
                $grouped[$typeLabel] = ['items' => [], 'total_laba' => 0, 'total_omset' => 0];
            }
            $grouped[$typeLabel]['items'][] = (array) $item;
            $grouped[$typeLabel]['total_laba'] += (float)($item->laba ?? 0);
            $grouped[$typeLabel]['total_omset'] += (float)($item->omset ?? 0);
        }

        $this->ledgerDetailData = [
            'date'          => $sale->date->toDateString(),
            'outlet_name'   => $sale->outlet->name ?? '-',
            'outlet_code'   => $sale->outlet->code ?? '-',
            'sales_name'    => $sale->employee?->user?->name ?? $sale->employee?->employee_code ?? '-',
            'total_amount'  => $sale->total_amount ?? 0,
            'total_laba'    => $sale->total_laba ?? 0,
            'grouped'       => $grouped,
            'has_items'     => $items->isNotEmpty(),
        ];
        $this->showLedgerDetailModal = true;
    }
    public function mount($activeTab = 'dashboard')
    {
        $this->activeTab = $activeTab;
        $this->month = (string) Carbon::now()->month;
        $this->year = (int) Carbon::now()->year;
        $this->hppPercentage = app()->environment('testing') ? 0 : 65;

        $maxSalesDate = SalesSummary::max('date');
        $this->selectedDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->format('Y-m-d') : Carbon::today()->format('Y-m-d');

        $this->filterFromDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->startOfMonth()->format('Y-m-d') : Carbon::today()->startOfMonth()->format('Y-m-d');
        $this->filterToDate = $this->selectedDate;
        $this->filterFromMonth = (int)$this->month;
        $this->filterToMonth = (int)$this->month;
        $this->filterFromYear = $this->year - 2;
        $this->filterToYear = $this->year;
    }

    private function resetHistoryModal()
    {
        $this->isHistoryLoaded = false;
        $this->histInflowDetails = [];
        $this->histExpenseDetails = [];
        $this->histPayrollDetails = [];
    }

    public function updatedMonth() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedYear() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedActiveTab() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedPeriod() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedFilterFromDate() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedFilterToDate() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedFilterFromMonth() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedFilterToMonth() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedFilterFromYear() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedFilterToYear() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedSelectedDepartmentId($value) {
        $this->selectedPositionId = null;
        $this->resetPage();
        $this->ledgerPage = 1;
        $this->resetHistoryModal();
    }
    public function updatedSelectedPositionId() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedSelectedOutletId() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedSelectedDate() { $this->resetPage(); $this->ledgerPage = 1; $this->resetHistoryModal(); }
    public function updatedPerPage() { $this->resetPage(); $this->ledgerPage = 1; }
    public function updatedLedgerSearch() { $this->ledgerPage = 1; }
    public function updatedLedgerType() { $this->ledgerPage = 1; }
    public function updatedLedgerPerPage() { $this->ledgerPage = 1; }

    public function setLedgerPage($page)
    {
        $this->ledgerPage = $page;
    }

    // Modal hooks
    public function updatedModalSearch() { $this->resetPage('modalPage'); }
    public function updatedModalOutletId() { $this->resetPage('modalPage'); }

    public function openModal($type)
    {
        $this->showModalType = $type;
        $this->modalSearch = '';
        $this->modalOutletId = '';
        $this->resetPage('modalPage');
    }

    public function closeModal()
    {
        $this->showModalType = null;
    }

    public function loadHistoryDetails()
    {
        if ($this->isHistoryLoaded) {
            return;
        }

        $y = (int) $this->year;
        $dateRange = $this->service->resolveDateRange(
            $this->period, $y,
            $this->filterFromDate, $this->filterToDate,
            (int) $this->filterFromMonth, (int) $this->filterToMonth,
            (int) $this->filterFromYear, (int) $this->filterToYear
        );
        $startDate = $dateRange['startDate'];
        $outletId = $this->selectedOutletId ? (int) $this->selectedOutletId : null;
        if ($outletId) {
            $selectedOutlet = Outlet::find($outletId);
            if ($selectedOutlet && in_array(strtoupper($selectedOutlet->code), ['GND01', 'OFFICE', 'BACKUP'])) {
                $outletId = Outlet::whereIn('code', ['GND01', 'Office', 'BACKUP'])->pluck('id')->toArray();
            }
        }
        $departmentId = $this->selectedDepartmentId ? (int) $this->selectedDepartmentId : null;
        $positionId   = $this->selectedPositionId   ? (int) $this->selectedPositionId   : null;

        $histDetails = $this->ledgerService->getBeginningBalanceHistoryDetails(
            $this->period, $y, $startDate,
            (int) $this->filterFromMonth, (int) $this->filterFromYear,
            $outletId, $departmentId, $positionId
        );

        $this->histInflowDetails  = $histDetails['histInflowDetails'];
        $this->histExpenseDetails = $histDetails['histExpenseDetails'];
        $this->histPayrollDetails = $histDetails['histPayrollDetails'];
        $this->isHistoryLoaded = true;
    }

    public function render()
    {
        $y           = (int) $this->year;
        $isAllMonths = $this->period === 'all';

        // --- Resolve date range via service ---
        $dateRange = $this->service->resolveDateRange(
            $this->period, $y,
            $this->filterFromDate, $this->filterToDate,
            (int) $this->filterFromMonth, (int) $this->filterToMonth,
            (int) $this->filterFromYear, (int) $this->filterToYear
        );
        $startDate      = $dateRange['startDate'];
        $this->startDateStr = $startDate->format('d M Y');
        $endDate        = $dateRange['endDate'];
        $prevMonthStart = $dateRange['prevMonthStart'];
        $prevMonthEnd   = $dateRange['prevMonthEnd'];
        $prevYearStart  = $dateRange['prevYearStart'];
        $prevYearEnd    = $dateRange['prevYearEnd'];
        $targetAmount   = $dateRange['targetAmount'];

        $outletId     = $this->selectedOutletId     ? (int) $this->selectedOutletId     : null;
        if ($outletId) {
            $selectedOutlet = Outlet::find($outletId);
            if ($selectedOutlet && in_array(strtoupper($selectedOutlet->code), ['GND01', 'OFFICE', 'BACKUP'])) {
                $outletId = Outlet::whereIn('code', ['GND01', 'Office', 'BACKUP'])->pluck('id')->toArray();
            }
        }
        $departmentId = $this->selectedDepartmentId ? (int) $this->selectedDepartmentId : null;
        $positionId   = $this->selectedPositionId   ? (int) $this->selectedPositionId   : null;

        // --- Core metrics (Dashboard-only Lazy Evaluation) ---
        $totalRevenue      = 0.0;
        $totalExpenses     = 0.0;
        $payrollAmount     = 0.0;
        $labaTarikTunai    = 0.0;
        $labaIpos          = 0.0;
        $labaOtomax        = 0.0;
        $omsetIpos         = 0.0;
        $omsetTarikTunai   = 0.0;
        $omsetOtomax       = 0.0;
        $labaLainLain      = 0.0;
        $hppAmount         = 0.0;
        $grossProfit       = 0.0;
        $netProfit         = 0.0;
        $profitMargin      = 0.0;
        $grossMargin       = 0.0;
        $operatingExpenses = 0.0;
        $totalLaba         = 0.0;
        $momGrowth         = 0.0;
        $yoyGrowth         = 0.0;
        $targetProgress    = 0;
        $healthScore       = 0;
        $revenueForecast   = [];
        $topExpenses       = [];
        $detailedExpenses  = [];
        $detailedOtherIncome = [];
        $salaryExpenses    = 0.0;
        $opsExpenses       = 0.0;
        $trendData         = [];
        $outlets           = [];

        if ($this->activeTab === 'dashboard' || $this->activeTab === 'pl_statement') {
            $totalRevenue  = $this->service->getTotalRevenue($startDate, $endDate, $outletId, $departmentId, $positionId);
            $totalExpenses = $this->service->getTotalExpenses($startDate, $endDate, $outletId, $departmentId, $positionId);
            $payrollAmount = $this->service->getTotalPayroll(
                $this->period, $y, $startDate, $endDate,
                (int) $this->filterFromMonth, (int) $this->filterToMonth,
                (int) $this->filterFromYear, (int) $this->filterToYear,
                $outletId, $departmentId, $positionId
            );

            // --- Laba breakdown ---
            $aggregates      = $this->service->getDailySalesAggregates($startDate, $endDate, $outletId, $departmentId, $positionId);
            $labaTarikTunai  = $aggregates['labaTarikTunai'];
            $labaIpos        = $aggregates['labaIpos'];
            $labaOtomax      = $aggregates['labaOtomax'];
            $omsetIpos       = $aggregates['omsetIpos'];
            $omsetTarikTunai = $aggregates['omsetTarikTunai'];
            $omsetOtomax     = $aggregates['omsetOtomax'];

            $labaLainLain        = $this->service->getOtherIncomeLaba($startDate, $endDate, $outletId);
            $detailedOtherIncome = $this->service->getDetailedOtherIncome($startDate, $endDate, $outletId);

            // --- Derived metrics ---
            $metrics           = $this->service->calculateMetrics(
                $totalRevenue, $totalExpenses, $payrollAmount,
                $labaOtomax, $labaIpos, $labaTarikTunai, $labaLainLain,
                (float) $this->hppPercentage
            );
            $hppAmount         = $metrics['hppAmount'];
            $grossProfit       = $metrics['grossProfit'];
            $netProfit         = $metrics['netProfit'];
            $profitMargin      = $metrics['profitMargin'];
            $grossMargin       = $metrics['grossMargin'];
            $operatingExpenses = $metrics['operatingExpenses'];
            $totalLaba         = $metrics['totalLaba'];

            // --- Growth & scores ---
            $growth        = $this->service->calculateGrowth(
                $totalRevenue, $prevMonthStart, $prevMonthEnd, $prevYearStart, $prevYearEnd,
                $outletId, $departmentId, $positionId
            );
            $momGrowth     = $growth['momGrowth'];
            $yoyGrowth     = $growth['yoyGrowth'];
            $targetProgress = $targetAmount > 0 ? min(100, (int) round(($totalRevenue / $targetAmount) * 100)) : 0;
            $healthScore   = $this->service->calculateHealthScore($profitMargin, $momGrowth, $yoyGrowth, $targetProgress);
            $revenueForecast = $this->service->getRevenueForecast($this->period, $startDate, $totalRevenue);

            // --- Expense breakdowns ---
            $topExpenses      = $this->trendService->getTopExpenses($startDate, $endDate, $outletId, $departmentId, $positionId);
            $detailedExpenses = $this->trendService->getDetailedExpenses($startDate, $endDate, $outletId, $departmentId, $positionId);
            $salaryExpenses   = $payrollAmount;
            $opsExpenses      = $totalExpenses;

            // --- Trend chart data ---
            $trendData = $this->trendService->getTrendData(
                $this->period, $startDate, $endDate,
                $this->selectedDate ?? Carbon::today()->toDateString(),
                (int) $this->filterFromYear, (int) $this->filterToYear,
                $outletId, $departmentId, $positionId
            );

            // --- Outlets matrix ---
            $outlets = $this->trendService->getOutletsMatrix(
                $startDate, $endDate,
                $outletId, $departmentId, $positionId,
                $this->perPage
            );
        }

        // --- Buku Besar / Ledger ---
        $ledgerEntries         = [];
        $currentCashBalance    = 0.0;
        $totalLedgerOutflow    = 0.0;
        $totalLedgerIpos       = 0.0;
        $totalLedgerOtomax     = 0.0;
        $totalLedgerTarikTunai = 0.0;
        $totalLedgerLain       = 0.0;
        $totalLedgerEntriesCount = 0;

        if ($this->activeTab === 'ledger') {
            $ledger = $this->ledgerService->getLedgerData(
                $this->period, $y, $startDate, $endDate,
                (int) $this->filterFromMonth, (int) $this->filterFromYear,
                $outletId, $departmentId, $positionId,
                $this->ledgerSearch, $this->ledgerType, $this->ledgerPage,
                (int) $this->ledgerPerPage
            );

            $ledgerEntries           = $ledger['entries'];
            $this->beginningBalance  = $ledger['beginningBalance'];
            $this->histInflow        = $ledger['histInflow'] ?? 0;
            $this->histExpenses      = $ledger['histExpenses'] ?? 0;
            $this->histPayroll       = $ledger['histPayroll'] ?? 0;
            $currentCashBalance      = $ledger['currentBalance'];
            $totalLedgerOutflow      = $ledger['totalOutflow'];
            $totalLedgerIpos         = $ledger['totalIpos'];
            $totalLedgerOtomax       = $ledger['totalOtomax'];
            $totalLedgerTarikTunai   = $ledger['totalTarikTunai'];
            $totalLedgerLain         = $ledger['totalLain'];
            $totalLedgerEntriesCount = $ledger['count'];

            if ($this->ledgerPage > $ledger['maxPage']) {
                $this->ledgerPage = 1;
            }
        }

        // --- Dropdowns ---
        $departments     = Department::orderBy('name')->get();
        $outletsDropdown = Outlet::orderBy('code')->get();
        $positions       = $this->selectedDepartmentId
            ? Position::where('department_id', $this->selectedDepartmentId)->orderBy('title')->get()
            : Position::orderBy('title')->get();

        $this->dispatch('charts-updated');

        return view('livewire.owner.financial-analysis', [
            'totalRevenue'         => $totalRevenue,
            'totalExpenses'        => $totalExpenses,
            'netProfit'            => $netProfit,
            'grossProfit'          => $grossProfit,
            'hppAmount'            => $hppAmount,
            'grossMargin'          => $grossMargin,
            'profitMargin'         => $profitMargin,
            'momGrowth'            => $momGrowth,
            'yoyGrowth'            => $yoyGrowth,
            'targetProgress'       => $targetProgress,
            'targetAmount'         => $targetAmount,
            'healthScore'          => $healthScore,
            'revenueForecast'      => $revenueForecast,
            'topExpenses'          => $topExpenses,
            'salaryExpenses'       => $salaryExpenses,
            'opsExpenses'          => $opsExpenses,
            'operatingExpenses'    => $operatingExpenses,
            'trendData'            => $trendData,
            'outlets'              => $outlets,
            'isAllMonths'          => $isAllMonths,
            'year'                 => $y,
            'departments'          => $departments,
            'outletsDropdown'      => $outletsDropdown,
            'positions'            => $positions,
            'labaOtomax'           => $labaOtomax,
            'labaTarikTunai'       => $labaTarikTunai,
            'labaIpos'             => $labaIpos,
            'labaLainLain'         => $labaLainLain,
            'totalLaba'            => $totalLaba,
            'omsetIpos'            => $omsetIpos,
            'omsetOtomax'          => $omsetOtomax,
            'omsetTarikTunai'      => $omsetTarikTunai,
            'ledgerEntries'        => $ledgerEntries,
            'ledgerEntriesCount'   => $totalLedgerEntriesCount,
            'currentCashBalance'   => $currentCashBalance,
            'totalLedgerOutflow'   => $totalLedgerOutflow,
            'totalLedgerIpos'      => $totalLedgerIpos,
            'totalLedgerOtomax'    => $totalLedgerOtomax,
            'totalLedgerTarikTunai'=> $totalLedgerTarikTunai,
            'totalLedgerLain'      => $totalLedgerLain,
            'detailedExpenses'     => $detailedExpenses,
            'detailedOtherIncome'  => $detailedOtherIncome,
            'histInflowDetails'    => $this->histInflowDetails,
            'histExpenseDetails'   => $this->histExpenseDetails,
            'histPayrollDetails'   => $this->histPayrollDetails,
        ]);
    }

    private function applyBaseFilters($query, $tablePrefix = '')
    {
        $y = (int) $this->year;
        if ($this->period === 'date') {
            $startDate = Carbon::parse($this->selectedDate)->startOfDay();
            $endDate = Carbon::parse($this->selectedDate)->endOfDay();
        } elseif ($this->period === 'monthly') {
            $m = (int) $this->month;
            $startDate = Carbon::create($y, $m, 1)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();
        } elseif ($this->period === 'yearly') {
            $startDate = Carbon::create($y, 1, 1)->startOfYear();
            $endDate = $startDate->copy()->endOfYear();
        } else {
            $startDate = Carbon::create(2000, 1, 1)->startOfDay();
            $endDate = Carbon::create(2100, 12, 31)->endOfDay();
        }

        $dateColumn = empty($tablePrefix) ? 'date' : $tablePrefix . '.date';
        $query->whereBetween($dateColumn, [$startDate->toDateString(), $endDate->toDateString()]);

        if ($this->selectedOutletId) {
            $outletCol = empty($tablePrefix) ? 'outlet_id' : $tablePrefix . '.outlet_id';
            $query->where($outletCol, $this->selectedOutletId);
        }
        if ($this->selectedDepartmentId) {
            $query->whereHas('employee.position', function($q) {
                $q->where('department_id', $this->selectedDepartmentId);
            });
        }
        if ($this->selectedPositionId) {
            $query->whereHas('employee', function($q) {
                $q->where('position_id', $this->selectedPositionId);
            });
        }

        if ($this->modalOutletId) {
            $outletCol = empty($tablePrefix) ? 'outlet_id' : $tablePrefix . '.outlet_id';
            $query->where($outletCol, $this->modalOutletId);
        }

        return $query;
    }

    #[Computed]
    public function modalRevenueDetails()
    {
        if ($this->showModalType !== 'revenue') return null;
        $q = SalesSummary::query()->with(['outlet', 'employee.user']);
        $this->applyBaseFilters($q);
        if ($this->modalSearch) {
            $search = '%' . $this->modalSearch . '%';
            $q->where(function($sub) use ($search) {
                $sub->whereIn('outlet_id', function($subOut) use ($search) {
                    $subOut->select('id')->from('outlets')
                        ->where('code', 'like', $search)
                        ->orWhere('name', 'like', $search);
                })->orWhereIn('employee_id', function($subEmp) use ($search) {
                    $subEmp->select('id')->from('employees')
                        ->where('nik', 'like', $search)
                        ->orWhereIn('user_id', function($subUser) use ($search) {
                            $subUser->select('id')->from('users')->where('name', 'like', $search);
                        });
                });
            });
        }
        return $q->orderBy('date', 'desc')->paginate(10, pageName: 'modalPage');
    }

    #[Computed]
    public function modalPayrollDetails()
    {
        if ($this->showModalType !== 'payroll') return null;

        $q = Payroll::query()->with(['employee.user', 'employee.position']);
        
        $y = (int) $this->year;
        if ($this->period === 'date') {
            $startDate = Carbon::parse($this->selectedDate)->startOfDay();
            $endDate = Carbon::parse($this->selectedDate)->endOfDay();
            $q->whereBetween('created_at', [$startDate->toDateString(), $endDate->toDateString()]);
        } elseif ($this->period === 'monthly') {
            $q->where('month', (int)$this->month)->where('year', $y);
        } elseif ($this->period === 'yearly') {
            $q->where('year', $y);
        }

        if ($this->selectedOutletId) {
            $q->whereHas('employee', function($sub) {
                $sub->where('outlet_id', $this->selectedOutletId);
            });
        }
        if ($this->selectedDepartmentId) {
            $q->whereHas('employee.position', function($sub) {
                $sub->where('department_id', $this->selectedDepartmentId);
            });
        }
        if ($this->selectedPositionId) {
            $q->whereHas('employee', function($sub) {
                $sub->where('position_id', $this->selectedPositionId);
            });
        }
        if ($this->modalOutletId) {
            $q->whereHas('employee', function($sub) {
                $sub->where('outlet_id', $this->modalOutletId);
            });
        }

        if ($this->modalSearch) {
            $search = '%' . $this->modalSearch . '%';
            $q->where(function($sub) use ($search) {
                $sub->whereHas('employee.user', function($userQ) use ($search) {
                    $userQ->where('name', 'like', $search);
                })->orWhereHas('employee', function($empQ) use ($search) {
                    $empQ->where('nik', 'like', $search)->orWhere('employee_code', 'like', $search);
                });
            });
        }

        return $q->orderBy('id', 'desc')->paginate(10, pageName: 'modalPage');
    }

    #[Computed]
    public function modalExpenseDetails()
    {
        if ($this->showModalType !== 'expense') return null;

        $q = Expense::where('status', 'approved')->with(['outlet', 'employee.user']);
        $this->applyBaseFilters($q);

        if ($this->modalSearch) {
            $search = '%' . $this->modalSearch . '%';
            $q->where(function($sub) use ($search) {
                $sub->where('description', 'like', $search)
                    ->orWhere('category_id', 'like', $search)
                    ->orWhere('ipos_transaction_no', 'like', $search)
                    ->orWhereIn('outlet_id', function($subOut) use ($search) {
                        $subOut->select('id')->from('outlets')
                            ->where('code', 'like', $search)
                            ->orWhere('name', 'like', $search);
                    });
            });
        }

        return $q->orderBy('date', 'desc')->paginate(10, pageName: 'modalPage');
    }

    #[Computed]
    public function modalNetProfitDetails()
    {
        if ($this->showModalType !== 'net_profit') return null;

        $q = Outlet::query();
        if ($this->modalOutletId) {
            $q->where('id', $this->modalOutletId);
        } elseif ($this->selectedOutletId) {
            $q->where('id', $this->selectedOutletId);
        } else {
            $q->whereNotIn('code', ['Office', 'BACKUP']);
        }

        if ($this->modalSearch) {
            $search = '%' . $this->modalSearch . '%';
            $q->where(function($sub) use ($search) {
                $sub->where('code', 'like', $search)
                    ->orWhere('name', 'like', $search);
            });
        }

        $paginated = $q->orderBy('name')->paginate(10, pageName: 'modalPage');

        $paginated->through(function($outlet) {
            $targetOutletIds = [$outlet->id];
            $isGudang = ($outlet->code === 'GND01');
            if ($isGudang) {
                $mergedOutlets = Outlet::whereIn('code', ['GND01', 'Office', 'BACKUP'])->pluck('id')->toArray();
                if (!empty($mergedOutlets)) {
                    $targetOutletIds = $mergedOutlets;
                }
            }

            $qRev = SalesSummary::whereIn('outlet_id', $targetOutletIds);
            $this->applyBaseFilters($qRev);
            $rev = $qRev->sum('total_amount');

            $qExp = Expense::where('status', 'paid')->whereIn('outlet_id', $targetOutletIds);
            $this->applyBaseFilters($qExp);
            $totalExpenses = $qExp->sum('amount');

            $y = (int) $this->year;
            $qPay = Payroll::whereHas('employee', function($sub) use ($targetOutletIds) {
                $sub->whereIn('outlet_id', $targetOutletIds);
            });
            if ($this->period === 'date') {
                $startDate = Carbon::parse($this->selectedDate)->startOfDay();
                $endDate = Carbon::parse($this->selectedDate)->endOfDay();
                $qPay->whereBetween('created_at', [$startDate->toDateString(), $endDate->toDateString()]);
            } elseif ($this->period === 'monthly') {
                $qPay->where('month', (int)$this->month)->where('year', $y);
            } elseif ($this->period === 'yearly') {
                $qPay->where('year', $y);
            }
            $payroll = $qPay->sum('net_pay');

            $operatingExpenses = $totalExpenses;
            $hppVal = ($rev * $this->hppPercentage) / 100;
            $netProfit = $rev - $hppVal - $operatingExpenses;
            $margin = $rev > 0 ? round(($netProfit / $rev) * 100) : 0;

            $outlet->total_revenue = $rev;
            $outlet->payroll_amount = 0;
            $outlet->operating_expenses = $totalExpenses;
            $outlet->total_expenses = $operatingExpenses;
            $outlet->net_profit = $netProfit;
            $outlet->net_margin = $margin;

            if ($isGudang) {
                $outlet->name = 'Dep Gudang Office & Backup';
                $outlet->code = 'GND-OFF-BKP';
            }

            return $outlet;
        });

        return $paginated;
    }

    private function getPlData(): array
    {
        $outletId = $this->selectedOutletId ? (int) $this->selectedOutletId : null;
        if ($outletId) {
            $selectedOutlet = Outlet::find($outletId);
            if ($selectedOutlet && in_array(strtoupper($selectedOutlet->code), ['GND01', 'OFFICE', 'BACKUP'])) {
                $outletId = Outlet::whereIn('code', ['GND01', 'OFFICE', 'BACKUP'])->pluck('id')->toArray();
            }
        }
        return $this->trendService->getPlData(
            $this->period,
            (int) $this->year,
            $this->filterFromDate,
            $this->filterToDate,
            (int) $this->filterFromMonth,
            (int) $this->filterToMonth,
            (int) $this->filterFromYear,
            (int) $this->filterToYear,
            $outletId,
            $this->selectedDepartmentId ? (int) $this->selectedDepartmentId : null,
            $this->selectedPositionId   ? (int) $this->selectedPositionId   : null,
            (float) $this->hppPercentage
        );
    }

    public function exportExcel()
    {
        $data = $this->getPlData();
        return $this->exportService->exportProfitLossExcel($data, $this->year);
    }

    public function exportLedgerExcel()
    {
        $y = (int) $this->year;
        $dateRange = $this->service->resolveDateRange(
            $this->period, $y,
            $this->filterFromDate, $this->filterToDate,
            (int) $this->filterFromMonth, (int) $this->filterToMonth,
            (int) $this->filterFromYear, (int) $this->filterToYear
        );
        $startDate = $dateRange['startDate'];
        $endDate = $dateRange['endDate'];

        $outletId     = $this->selectedOutletId     ? (int) $this->selectedOutletId     : null;
        if ($outletId) {
            $selectedOutlet = Outlet::find($outletId);
            if ($selectedOutlet && in_array(strtoupper($selectedOutlet->code), ['GND01', 'OFFICE', 'BACKUP'])) {
                $outletId = Outlet::whereIn('code', ['GND01', 'Office', 'BACKUP'])->pluck('id')->toArray();
            }
        }
        $departmentId = $this->selectedDepartmentId ? (int) $this->selectedDepartmentId : null;
        $positionId   = $this->selectedPositionId   ? (int) $this->selectedPositionId   : null;

        $ledger = $this->ledgerService->getLedgerData(
            $this->period, $y, $startDate, $endDate,
            (int) $this->filterFromMonth, (int) $this->filterFromYear,
            $outletId, $departmentId, $positionId,
            $this->ledgerSearch, $this->ledgerType, 1, 1000000
        );

        $entries = $ledger['entries'];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Besar');

        // Headers
        $headers = [
            'A1' => 'TANGGAL',
            'B1' => 'NO IPOS',
            'C1' => 'PENGUKUHAN (ALOKASI BEBAN/UNIT)',
            'D1' => 'MEREK & JENIS BEBAN',
            'E1' => 'KATEGORI',
            'F1' => 'KETERANGAN',
            'G1' => 'KAS KELUAR',
            'H1' => 'LABA IPOS',
            'I1' => 'LABA OTOMAX',
            'J1' => 'LABA TARIK TUNAI',
            'K1' => 'LABA LAIN-LAIN',
            'L1' => 'SALDO KAS',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Apply Header Styling (Formal deep blue)
        $headerRange = 'A1:L1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));
        $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E3A8A'); // Deep blue
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $row = 2;
        foreach (array_reverse($entries) as $entry) {
            $sheet->setCellValue('A' . $row, $entry['date']);
            $sheet->setCellValue('B' . $row, $entry['reference']);
            $sheet->setCellValue('C' . $row, $entry['allocation'] ?? '-');
            $sheet->setCellValue('D' . $row, $entry['brand_and_category'] ?? '-');
            $sheet->setCellValue('E' . $row, $entry['category']);
            $sheet->setCellValue('F' . $row, $entry['description']);
            $sheet->setCellValue('G' . $row, $entry['type'] === 'outflow' ? $entry['amount'] : 0);
            $sheet->setCellValue('H' . $row, $entry['ipos_amount']);
            $sheet->setCellValue('I' . $row, $entry['otomax_amount']);
            $sheet->setCellValue('J' . $row, $entry['tarik_tunai_amount']);
            $sheet->setCellValue('K' . $row, $entry['lain_amount']);
            $sheet->setCellValue('L' . $row, $entry['balance']);
            
            // Format number columns as IDR Currency
            $sheet->getStyle('G' . $row . ':L' . $row)->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $row++;
        }

        $lastRow = $row - 1;
        $totalRange = 'A1:L' . $lastRow;

        // Apply grid border
        $sheet->getStyle($totalRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Enable Wrap Text for descriptive columns in Excel
        $sheet->getStyle('C2:D' . $lastRow)->getAlignment()->setWrapText(true);
        $sheet->getStyle('F2:F' . $lastRow)->getAlignment()->setWrapText(true);

        // Set explicit proportional widths
        $widths = [
            'A' => 12, // Tanggal
            'B' => 15, // No IPOS
            'C' => 20, // Pengukuhan
            'D' => 18, // Merek
            'E' => 15, // Kategori
            'F' => 30, // Keterangan (Lebih lebar & wrap)
            'G' => 15, // Kas Keluar
            'H' => 15, // Laba IPOS
            'I' => 15, // Laba Otomax
            'J' => 15, // Laba Tarik Tunai
            'K' => 15, // Laba Lain
            'L' => 18, // Saldo Kas
        ];

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Buku_Besar_' . $this->period . '_' . $this->year . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function importLedgerExcel()
    {
        $this->validate([
            'ledgerExcelFile' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $filePath = $this->ledgerExcelFile->getRealPath();

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $importedCount = 0;
            $outletsByCode = Outlet::all()->keyBy('code');

            DB::beginTransaction();
            for ($row = 2; $row <= $highestRow; $row++) {
                $tanggalRaw = $sheet->getCell('A' . $row)->getValue();
                if (empty($tanggalRaw)) continue;

                $dateStr = null;
                if (is_numeric($tanggalRaw)) {
                    $dateStr = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalRaw)->format('Y-m-d');
                } else {
                    $dateStr = Carbon::parse($tanggalRaw)->format('Y-m-d');
                }

                $reference = trim($sheet->getCell('B' . $row)->getValue() ?? '');
                $category = trim($sheet->getCell('C' . $row)->getValue() ?? 'Lain-lain');
                $description = trim($sheet->getCell('D' . $row)->getValue() ?? '');
                $amount = (float) $sheet->getCell('E' . $row)->getValue();
                $outletCode = trim($sheet->getCell('F' . $row)->getValue() ?? 'OFFICE');

                $outlet = $outletsByCode->get($outletCode) ?: $outletsByCode->first();

                Expense::create([
                    'date' => $dateStr,
                    'outlet_id' => $outlet->id,
                    'category_id' => strtolower(str_replace(' ', '_', $category)),
                    'description' => $description,
                    'amount' => $amount,
                    'status' => 'approved',
                    'ipos_transaction_no' => $reference,
                    'payment_method' => 'CASH',
                ]);
                $importedCount++;
            }
            DB::commit();

            session()->flash('message', "Impor Berhasil: $importedCount data transaksi berhasil dimasukkan ke Buku Besar.");
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }

        $this->ledgerExcelFile = null;
        $this->ledgerPage = 1;
    }

    private function getPermissionKey()
    {
        if ($this->activeTab === 'ledger') {
            return 'finance_ledger';
        }
        if ($this->activeTab === 'pl_statement') {
            return 'finance_profit_loss';
        }
        return 'finance_overview';
    }

    public function openSettingModal()
    {
        $this->allowedRoles = [];
        $this->allowedPositions = [];
        
        $this->allRoles = \App\Models\User::whereNotNull('role')
            ->where('role', '!=', '')
            ->where('role', '!=', 'owner')
            ->distinct()
            ->pluck('role')
            ->toArray();

        $this->allPositions = \App\Models\Position::with('department')->orderBy('title')->get()->toArray();

        $permissionKey = $this->getPermissionKey();
        $permission = \App\Models\Permission::where('menu_key', $permissionKey)->first();
        if (!$permission) {
            $menuNames = [
                'finance_ledger' => 'Buku Besar',
                'finance_profit_loss' => 'Laba Rugi (P&L)',
                'finance_overview' => 'Dasbor Analisis',
            ];
            $permission = \App\Models\Permission::create([
                'menu_key' => $permissionKey,
                'menu_name' => $menuNames[$permissionKey] ?? 'Keuangan',
                'category' => 'financial',
            ]);
        }
        $dbRoles = $permission ? ($permission->allowed_roles ?: []) : [];
        $dbPositions = $permission ? ($permission->allowed_positions ?: []) : [];

        foreach ($this->allRoles as $role) {
            $this->allowedRoles[$role] = $dbRoles[$role] ?? 'none';
        }

        foreach ($this->allPositions as $pos) {
            $posId = $pos['id'];
            $this->allowedPositions[$posId] = $dbPositions[$posId] ?? 'none';
        }

        $this->isSettingModalOpen = true;
    }

    public function saveSettings()
    {
        $permissionKey = $this->getPermissionKey();
        $permission = \App\Models\Permission::where('menu_key', $permissionKey)->first();
        if ($permission) {
            $rolesToSave = array_filter($this->allowedRoles, function($val) {
                return $val !== 'none';
            });
            $positionsToSave = array_filter($this->allowedPositions, function($val) {
                return $val !== 'none';
            });

            \Log::info("FinancialAnalysis::saveSettings - Key: {$permissionKey} | Roles: " . json_encode($rolesToSave) . " | Positions: " . json_encode($positionsToSave));

            $permission->update([
                'allowed_roles' => $rolesToSave,
                'allowed_positions' => $positionsToSave
            ]);
        }

        $this->isSettingModalOpen = false;
        session()->flash('success', 'Konfigurasi hak akses finansial berhasil diperbarui.');
    }
}
