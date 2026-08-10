<?php

namespace App\Services;

use App\Models\SalesSummary;
use App\Models\Expense;

use App\Models\Outlet;
use Carbon\Carbon;

class FinancialTrendService
{
    public function __construct(protected FinancialReportService $report) {}

    /**
     * Get chart trend data arrays, keyed by period type.
     *
     * @return array array of ['label'=>string, 'revenue'=>float, 'expense'=>float]
     */
    public function getTrendData(
        string $period,
        Carbon $startDate,
        Carbon $endDate,
        string $selectedDate,
        int    $filterFromYear,
        int    $filterToYear,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): array {
        $trendData = [];

        if ($period === 'date') {
            $trendEndDate   = Carbon::parse($selectedDate);
            $trendStartDate = $trendEndDate->copy()->subDays(14);

            $qSalesTrend    = SalesSummary::whereBetween('date', [$trendStartDate->toDateString(), $trendEndDate->toDateString()]);
            $qExpensesTrend = Expense::where('status', 'approved')->whereBetween('date', [$trendStartDate->toDateString(), $trendEndDate->toDateString()]);

            if ($outletId) {
                if (is_array($outletId)) {
                    $qSalesTrend->whereIn('outlet_id', $outletId);
                    $qExpensesTrend->whereIn('outlet_id', $outletId);
                } else {
                    $qSalesTrend->where('outlet_id', $outletId);
                    $qExpensesTrend->where('outlet_id', $outletId);
                }
            }
            if ($departmentId) {
                $qSalesTrend->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
                $qExpensesTrend->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
            }
            if ($positionId) {
                $qSalesTrend->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
                $qExpensesTrend->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
            }

            $dailyRevenue = [];
            foreach ($qSalesTrend->get() as $ss) {
                $d = $ss->date->toDateString();
                $dailyRevenue[$d] = ($dailyRevenue[$d] ?? 0) + $ss->total_amount;
            }

            $dailyExpenses = [];
            foreach ($qExpensesTrend->get() as $exp) {
                $d = Carbon::parse($exp->date)->toDateString();
                $dailyExpenses[$d] = ($dailyExpenses[$d] ?? 0) + $exp->amount;
            }

            $dailyPayroll = [];

            for ($date = $trendStartDate->copy(); $date->lte($trendEndDate); $date->addDay()) {
                $d = $date->toDateString();
                $trendData[] = [
                    'label'   => $date->format('d M'),
                    'revenue' => (float) ($dailyRevenue[$d] ?? 0),
                    'expense' => (float) ($dailyExpenses[$d] ?? 0),
                ];
            }

        } elseif ($period === 'yearly' || $period === 'all') {
            $yearStart = Carbon::create($filterFromYear, 1, 1)->startOfYear()->toDateString();
            $yearEnd   = Carbon::create($filterToYear, 12, 31)->endOfYear()->toDateString();

            $qSalesTrend    = SalesSummary::whereBetween('date', [$yearStart, $yearEnd]);
            $qExpensesTrend = Expense::where('status', 'approved')->whereBetween('date', [$yearStart, $yearEnd]);

            if ($outletId) {
                if (is_array($outletId)) {
                    $qSalesTrend->whereIn('outlet_id', $outletId);
                    $qExpensesTrend->whereIn('outlet_id', $outletId);
                } else {
                    $qSalesTrend->where('outlet_id', $outletId);
                    $qExpensesTrend->where('outlet_id', $outletId);
                }
            }
            if ($departmentId) {
                $qSalesTrend->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
                $qExpensesTrend->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
            }
            if ($positionId) {
                $qSalesTrend->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
                $qExpensesTrend->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
            }

            $yearlyRevenue = [];
            foreach ($qSalesTrend->get() as $ss) {
                $yr = $ss->date->year;
                $yearlyRevenue[$yr] = ($yearlyRevenue[$yr] ?? 0) + $ss->total_amount;
            }

            $yearlyExpenses = [];
            foreach ($qExpensesTrend->get() as $exp) {
                $yr = Carbon::parse($exp->date)->year;
                $yearlyExpenses[$yr] = ($yearlyExpenses[$yr] ?? 0) + $exp->amount;
            }

            for ($i = $filterFromYear; $i <= $filterToYear; $i++) {
                $trendData[] = [
                    'label'   => (string) $i,
                    'revenue' => (float) ($yearlyRevenue[$i] ?? 0),
                    'expense' => (float) ($yearlyExpenses[$i] ?? 0),
                ];
            }

        } else { // monthly
            $qSalesTrend    = SalesSummary::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
            $qExpensesTrend = Expense::where('status', 'approved')->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($outletId) {
                if (is_array($outletId)) {
                    $qSalesTrend->whereIn('outlet_id', $outletId);
                    $qExpensesTrend->whereIn('outlet_id', $outletId);
                } else {
                    $qSalesTrend->where('outlet_id', $outletId);
                    $qExpensesTrend->where('outlet_id', $outletId);
                }
            }
            if ($departmentId) {
                $qSalesTrend->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
                $qExpensesTrend->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
            }
            if ($positionId) {
                $qSalesTrend->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
                $qExpensesTrend->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
            }

            $dailyRevenue = [];
            foreach ($qSalesTrend->get() as $ss) {
                $d = $ss->date->toDateString();
                $dailyRevenue[$d] = ($dailyRevenue[$d] ?? 0) + $ss->total_amount;
            }

            $dailyExpenses = [];
            foreach ($qExpensesTrend->get() as $exp) {
                $d = Carbon::parse($exp->date)->toDateString();
                $dailyExpenses[$d] = ($dailyExpenses[$d] ?? 0) + $exp->amount;
            }

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $d = $date->toDateString();
                $trendData[] = [
                    'label'   => $date->format('d M'),
                    'revenue' => (float) ($dailyRevenue[$d] ?? 0),
                    'expense' => (float) ($dailyExpenses[$d] ?? 0),
                ];
            }
        }

        return $trendData;
    }

    /**
     * Get per-outlet revenue, expense, profit, and margin data (paginated).
     */
    public function getOutletsMatrix(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null,
        int    $perPage = 10
    ) {
        $q = Outlet::query();
        if ($outletId) {
            if (is_array($outletId)) {
                $q->whereIn('id', $outletId);
            } else {
                $q->where('id', $outletId);
            }
        } else {
            $q->whereNotIn('code', ['Office', 'BACKUP']);
        }
        $q->orderBy('name');

        return $q->paginate($perPage)->through(function ($out) use ($startDate, $endDate, $departmentId, $positionId) {
            $targetOutletIds = [$out->id];
            $isGudang = ($out->code === 'GND01');
            if ($isGudang) {
                $mergedOutlets = Outlet::whereIn('code', ['GND01', 'Office', 'BACKUP'])->pluck('id')->toArray();
                if (!empty($mergedOutlets)) {
                    $targetOutletIds = $mergedOutlets;
                }
            }

            $qRev = SalesSummary::whereIn('outlet_id', $targetOutletIds)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
            $qExp = Expense::where('status', 'paid')
                ->whereIn('outlet_id', $targetOutletIds)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

            if ($departmentId) {
                $qRev->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
                $qExp->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId));
            }
            if ($positionId) {
                $qRev->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
                $qExp->whereHas('employee', fn ($q) => $q->where('position_id', $positionId));
            }

            // Pemasukan diganti menjadi Laba Kotor (total_laba dari sales summaries)
            $labaKotor = (float) $qRev->sum('total_laba');
            $exp       = (float) $qExp->sum('amount');
            $profit    = $labaKotor - $exp;

            return [
                'name'    => $isGudang ? 'Dep Gudang Office & Backup' : $out->name,
                'code'    => $isGudang ? 'GND-OFF-BKP' : $out->code,
                'revenue' => $labaKotor, // di-alias sebagai revenue agar blade tetap me-render dengan format Laba Kotor
                'expense' => $exp,
                'profit'  => $profit,
                'margin'  => $labaKotor > 0 ? (int) round(($profit / $labaKotor) * 100) : 0,
            ];
        });
    }

    /**
     * Get top 5 expense categories by total amount.
     */
    public function getTopExpenses(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ) {
        $q = Expense::where('status', 'paid')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

        $this->report->applyOrgFilters($q, $outletId, $departmentId, $positionId);

        return $q->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Get detailed expenses broken down by category and brand.
     */
    public function getDetailedExpenses(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ) {
        $q = Expense::where('status', 'paid')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

        $this->report->applyOrgFilters($q, $outletId, $departmentId, $positionId);

        return $q->selectRaw('category_id, SUM(amount) as total')
            ->with('category')
            ->groupBy('category_id')
            ->orderBy('total', 'desc')
            ->get();
    }

    /**
     * Get data needed for the P&L export (Excel / PDF).
     */
    public function getPlData(
        string $period,
        int    $year,
        string $filterFromDate,
        string $filterToDate,
        int    $filterFromMonth,
        int    $filterToMonth,
        int    $filterFromYear,
        int    $filterToYear,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null,
        float  $hppPercentage = 65
    ): array {
        if ($period === 'date') {
            $startDate   = Carbon::parse($filterFromDate)->startOfDay();
            $endDate     = Carbon::parse($filterToDate)->endOfDay();
            $periodLabel = Carbon::parse($filterFromDate)->translatedFormat('d F Y')
                         . ' s.d '
                         . Carbon::parse($filterToDate)->translatedFormat('d F Y');
        } elseif ($period === 'monthly') {
            $startDate   = Carbon::create($year, $filterFromMonth, 1)->startOfMonth();
            $endDate     = Carbon::create($year, $filterToMonth, 1)->endOfMonth();
            $periodLabel = Carbon::create(null, $filterFromMonth)->translatedFormat('F')
                         . ' s.d '
                         . Carbon::create(null, $filterToMonth)->translatedFormat('F')
                         . ' ' . $year;
        } elseif ($period === 'yearly') {
            $startDate   = Carbon::create($filterFromYear, 1, 1)->startOfYear();
            $endDate     = Carbon::create($filterToYear, 12, 31)->endOfYear();
            $periodLabel = 'Tahun ' . $filterFromYear . ' - ' . $filterToYear;
        } else {
            $startDate   = Carbon::create(2000, 1, 1)->startOfDay();
            $endDate     = Carbon::create(2100, 12, 31)->endOfDay();
            $periodLabel = 'Semua Waktu';
        }

        $totalRevenue  = $this->report->getTotalRevenue($startDate, $endDate, $outletId, $departmentId, $positionId);
        $totalExpenses = $this->report->getTotalExpenses($startDate, $endDate, $outletId, $departmentId, $positionId);


        $aggregates = $this->report->getDailySalesAggregates($startDate, $endDate, $outletId, $departmentId, $positionId);

        $operatingExpenses = $totalExpenses;
        $totalLabaKotor    = $aggregates['labaIpos'] + $aggregates['labaOtomax'] + $aggregates['labaTarikTunai'];
        $netProfit         = $totalLabaKotor - $operatingExpenses;

        $detailedExpenses = $this->getDetailedExpenses($startDate, $endDate, $outletId, $departmentId, $positionId);

        return [
            'period_label'      => $periodLabel,
            'labaIpos'          => $aggregates['labaIpos'],
            'labaOtomax'        => $aggregates['labaOtomax'],
            'labaTarikTunai'    => $aggregates['labaTarikTunai'],
            'total_laba_kotor'  => $totalLabaKotor,
            'salaryExpenses'    => 0.0,
            'operatingExpenses' => $operatingExpenses,
            'detailedExpenses'  => $detailedExpenses,
            'net_profit'        => $netProfit,
        ];
    }
}
