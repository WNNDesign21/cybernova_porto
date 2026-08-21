<?php

namespace App\Services;

use App\Models\SalesSummary;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\Outlet;
use App\Models\DailySalesItem;
use App\Models\OtherIncome;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Resolve start/end dates and related comparison dates from the filter parameters.
     *
     * @return array{startDate: Carbon, endDate: Carbon, prevMonthStart: Carbon, prevMonthEnd: Carbon, prevYearStart: Carbon, prevYearEnd: Carbon, targetAmount: float, monthlyTarget: float}
     */
    public function resolveDateRange(
        string $period,
        int    $year,
        string $filterFromDate,
        string $filterToDate,
        int    $filterFromMonth,
        int    $filterToMonth,
        int    $filterFromYear,
        int    $filterToYear
    ): array {
        $monthlyTarget = Outlet::sum('target_monthly') ?: 100000000;
        $yearlyTarget  = $monthlyTarget * 12;

        if ($period === 'date') {
            $startDate = Carbon::parse($filterFromDate)->startOfDay();
            $endDate   = Carbon::parse($filterToDate)->endOfDay();

            $prevMonthStart = $startDate->copy()->subMonth();
            $prevMonthEnd   = $endDate->copy()->subMonth();
            $prevYearStart  = $startDate->copy()->subYear();
            $prevYearEnd    = $endDate->copy()->subYear();

            $targetAmount = ($monthlyTarget / 30) * max(1, $startDate->diffInDays($endDate) + 1);

        } elseif ($period === 'monthly') {
            $startDate = Carbon::create($year, $filterFromMonth, 1)->startOfMonth();
            $endDate   = Carbon::create($year, $filterToMonth, 1)->endOfMonth();

            $prevMonthStart = $startDate->copy()->subMonth();
            $prevMonthEnd   = $endDate->copy()->subMonth();
            $prevYearStart  = $startDate->copy()->subYear();
            $prevYearEnd    = $endDate->copy()->subYear();

            $monthsCount  = max(1, $startDate->diffInMonths($endDate) + 1);
            $targetAmount = $monthlyTarget * $monthsCount;

        } elseif ($period === 'yearly') {
            $startDate = Carbon::create($filterFromYear, 1, 1)->startOfYear();
            $endDate   = Carbon::create($filterToYear, 12, 31)->endOfYear();

            $prevMonthStart = $startDate->copy()->subYear();
            $prevMonthEnd   = $endDate->copy()->subYear();
            $prevYearStart  = $startDate->copy()->subYear();
            $prevYearEnd    = $endDate->copy()->subYear();

            $yearsCount   = max(1, $filterToYear - $filterFromYear + 1);
            $targetAmount = $yearlyTarget * $yearsCount;

        } else { // 'all'
            $startDate = Carbon::create(2000, 1, 1)->startOfDay();
            $endDate   = Carbon::create(2100, 12, 31)->endOfDay();

            $prevMonthStart = $startDate->copy();
            $prevMonthEnd   = $endDate->copy();
            $prevYearStart  = $startDate->copy();
            $prevYearEnd    = $endDate->copy();

            $targetAmount = $yearlyTarget * 5;
        }

        return compact(
            'startDate', 'endDate',
            'prevMonthStart', 'prevMonthEnd',
            'prevYearStart', 'prevYearEnd',
            'targetAmount', 'monthlyTarget'
        );
    }

    /**
     * Apply outlet / department / position filters to a query builder.
     */
    public function applyOrgFilters(
        $query,
        $outletId,
        ?int $departmentId,
        ?int $positionId
    ) {
        if ($outletId) {
            if (is_array($outletId)) {
                $query->whereIn('outlet_id', $outletId);
            } else {
                $query->where('outlet_id', $outletId);
            }
        }
        if ($departmentId) {
            $query->whereHas('employee.position', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }
        if ($positionId) {
            $query->whereHas('employee', function ($q) use ($positionId) {
                $q->where('position_id', $positionId);
            });
        }

        return $query;
    }

    /**
     * Get total revenue (omset) for the given date range and org filters.
     */
    public function getTotalRevenue(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): float {
        $aggregates = $this->getDailySalesAggregates($startDate, $endDate, $outletId, $departmentId, $positionId);
        return $aggregates['omsetIpos'] + $aggregates['omsetOtomax'] + $aggregates['omsetTarikTunai'];
    }

    /**
     * Get total approved expenses for the given date range and org filters.
     */
    public function getTotalExpenses(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): float {
        $q = Expense::where('status', 'paid')
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);

        $this->applyOrgFilters($q, $outletId, $departmentId, $positionId);

        return (float) $q->sum('amount');
    }

    /**
     * Get total payroll (net_pay) for the given period and org filters.
     */
    public function getTotalPayroll(
        string $period,
        int    $year,
        Carbon $startDate,
        Carbon $endDate,
        int    $filterFromMonth,
        int    $filterToMonth,
        int    $filterFromYear,
        int    $filterToYear,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): float {
        $q = Payroll::query();

        if ($period === 'date') {
            $q->whereBetween('created_at', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);
        } elseif ($period === 'monthly') {
            $q->where('year', $year)
              ->whereBetween('month', [$filterFromMonth, $filterToMonth]);
        } elseif ($period === 'yearly') {
            $q->whereBetween('year', [$filterFromYear, $filterToYear]);
        }

        if ($outletId) {
            $q->whereHas('employee', function ($sub) use ($outletId) {
                if (is_array($outletId)) {
                    $sub->whereIn('outlet_id', $outletId);
                } else {
                    $sub->where('outlet_id', $outletId);
                }
            });
        }
        if ($departmentId) {
            $q->whereHas('employee.position', function ($sub) use ($departmentId) {
                $sub->where('department_id', $departmentId);
            });
        }
        if ($positionId) {
            $q->whereHas('employee', function ($sub) use ($positionId) {
                $sub->where('position_id', $positionId);
            });
        }

        return (float) $q->sum('net_pay');
    }

    /**
     * Get laba aggregates (IPOS, Otomax, Tarik Tunai, omset each) from DailySalesItem.
     *
     * @return array{labaTarikTunai: float, labaIpos: float, labaOtomax: float, omsetIpos: float, omsetTarikTunai: float, omsetOtomax: float}
     */
    public function getDailySalesAggregates(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): array {
        $q = DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);

        if ($outletId) {
            $q->where(function($subQuery) use ($outletId) {
                if (is_array($outletId)) {
                    $subQuery->whereIn('daily_sales_items.outlet_id', $outletId);
                } else {
                    $subQuery->where('daily_sales_items.outlet_id', $outletId);
                }
            });
        }

        if ($departmentId || $positionId) {
            $q->whereIn('daily_sales_items.sales_code', function ($sub) use ($departmentId, $positionId) {
                $sub->select('employee_code')
                    ->from('employees')
                    ->whereNotNull('employee_code');

                if ($departmentId) {
                    $sub->join('positions', 'employees.position_id', '=', 'positions.id')
                        ->where('positions.department_id', $departmentId);
                }
                if ($positionId) {
                    $sub->where('position_id', $positionId);
                }
            });
        }

        $row = (clone $q)->selectRaw("
            SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI'    THEN daily_sales_items.laba ELSE 0.0 END) as laba_tarik_tunai,
            SUM(CASE WHEN daily_sales_items.type = 'TRXX'           THEN daily_sales_items.laba ELSE 0.0 END) as laba_otomax,
            SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE'   THEN daily_sales_items.laba ELSE 0.0 END) as laba_ipos,
            SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE'   THEN daily_sales_items.amount ELSE 0.0 END) as omset_ipos,
            SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI'    THEN daily_sales_items.amount ELSE 0.0 END) as omset_tarik_tunai,
            SUM(CASE WHEN daily_sales_items.type = 'TRXX'           THEN daily_sales_items.amount ELSE 0.0 END) as omset_otomax
        ")->first();

        return [
            'labaTarikTunai'  => (float) ($row->laba_tarik_tunai  ?? 0.0),
            'labaIpos'        => (float) ($row->laba_ipos         ?? 0.0),
            'labaOtomax'      => (float) ($row->laba_otomax       ?? 0.0),
            'omsetIpos'       => (float) ($row->omset_ipos        ?? 0.0),
            'omsetTarikTunai' => (float) ($row->omset_tarik_tunai ?? 0.0),
            'omsetOtomax'     => (float) ($row->omset_otomax      ?? 0.0),
        ];
    }

    /**
     * Get total laba lain-lain from OtherIncome for the period.
     */
    public function getOtherIncomeLaba(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null
    ): float {
        $q = OtherIncome::whereBetween('date', [
            $startDate->toDateString(),
            $endDate->toDateString(),
        ]);

        if ($outletId) {
            if (is_array($outletId)) {
                $outlets = Outlet::whereIn('id', $outletId)->get();
                if ($outlets->isNotEmpty()) {
                    $q->where(function ($sub) use ($outlets) {
                        foreach ($outlets as $outlet) {
                            $sub->orWhere('department', 'like', '%' . $outlet->code . '%')
                                ->orWhere('department', 'like', '%' . $outlet->name . '%');
                        }
                    });
                }
            } else {
                $outlet = Outlet::find($outletId);
                if ($outlet) {
                    $q->where(function ($sub) use ($outlet) {
                        $sub->where('department', 'like', '%' . $outlet->code . '%')
                            ->orWhere('department', 'like', '%' . $outlet->name . '%');
                    });
                }
            }
        }

        return (float) $q->sum('amount');
    }

    /**
     * Get detailed breakdown of other income grouped by category or department.
     */
    public function getDetailedOtherIncome(
        Carbon $startDate,
        Carbon $endDate,
        $outletId = null
    ) {
        $q = OtherIncome::selectRaw("COALESCE(NULLIF(category, ''), 'Lainnya') as category_name, SUM(amount) as total")
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);

        if ($outletId) {
            if (is_array($outletId)) {
                $outlets = Outlet::whereIn('id', $outletId)->get();
                if ($outlets->isNotEmpty()) {
                    $q->where(function ($sub) use ($outlets) {
                        foreach ($outlets as $outlet) {
                            $sub->orWhere('department', 'like', '%' . $outlet->code . '%')
                                ->orWhere('department', 'like', '%' . $outlet->name . '%');
                        }
                    });
                }
            } else {
                $outlet = Outlet::find($outletId);
                if ($outlet) {
                    $q->where(function ($sub) use ($outlet) {
                        $sub->where('department', 'like', '%' . $outlet->code . '%')
                            ->orWhere('department', 'like', '%' . $outlet->name . '%');
                    });
                }
            }
        }

        return $q->groupBy('category_name')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Calculate derived financial metrics from raw values.
     *
     * @return array{hppAmount: float, grossProfit: float, netProfit: float, profitMargin: int, grossMargin: int, operatingExpenses: float, totalLaba: float}
     */
    public function calculateMetrics(
        float $totalRevenue,
        float $totalExpenses,
        float $payrollAmount,
        float $labaOtomax,
        float $labaIpos,
        float $labaTarikTunai,
        float $labaLainLain,
        float $hppPercentage
    ): array {
        $hppAmount         = ($totalRevenue * $hppPercentage) / 100;
        $grossProfit       = $totalRevenue - $hppAmount;
        $operatingExpenses = $totalExpenses;
        $totalLaba         = $labaOtomax + $labaIpos + $labaTarikTunai + $labaLainLain;
        $netProfit         = $totalLaba - $totalExpenses;
        $profitMargin      = $totalRevenue > 0 ? (int) round(($netProfit / $totalRevenue) * 100) : 0;
        $grossMargin       = $totalRevenue > 0 ? (int) round(($grossProfit / $totalRevenue) * 100) : 0;

        return compact(
            'hppAmount', 'grossProfit', 'netProfit',
            'profitMargin', 'grossMargin', 'operatingExpenses', 'totalLaba'
        );
    }

    /**
     * Calculate MoM and YoY revenue growth percentages.
     *
     * @return array{momGrowth: int, yoyGrowth: int}
     */
    public function calculateGrowth(
        float  $totalRevenue,
        Carbon $prevMonthStart,
        Carbon $prevMonthEnd,
        Carbon $prevYearStart,
        Carbon $prevYearEnd,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): array {
        $qPrevMonth    = SalesSummary::whereBetween('date', [$prevMonthStart->toDateString(), $prevMonthEnd->toDateString()]);
        $qPrevYear     = SalesSummary::whereBetween('date', [$prevYearStart->toDateString(), $prevYearEnd->toDateString()]);

        $this->applyOrgFilters($qPrevMonth, $outletId, $departmentId, $positionId);
        $this->applyOrgFilters($qPrevYear, $outletId, $departmentId, $positionId);

        $revPrevMonth = (float) $qPrevMonth->sum('total_amount');
        $revPrevYear  = (float) $qPrevYear->sum('total_amount');

        $momGrowth = $revPrevMonth > 0 ? (int) round((($totalRevenue - $revPrevMonth) / $revPrevMonth) * 100) : 0;
        $yoyGrowth = $revPrevYear  > 0 ? (int) round((($totalRevenue - $revPrevYear)  / $revPrevYear)  * 100) : 0;

        return compact('momGrowth', 'yoyGrowth');
    }

    /**
     * Calculate financial health score (0–100).
     */
    public function calculateHealthScore(int $profitMargin, int $momGrowth, int $yoyGrowth, int $targetProgress): int
    {
        $marginScore      = min(30, ($profitMargin / 30) * 30);
        $growthScore      = min(30, (max($momGrowth, $yoyGrowth) > 0 ? (max($momGrowth, $yoyGrowth) / 20) * 30 : 0));
        $achievementScore = min(40, ($targetProgress / 100) * 40);

        return (int) round(max(0, $marginScore + $growthScore + $achievementScore));
    }

    /**
     * Get top 5 expense categories by total amount.
     */
    public function getTopExpenses(
        Carbon $startDate,
        Carbon $endDate,
        ?int   $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ) {
        $q = Expense::where('status', 'approved')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

        $this->applyOrgFilters($q, $outletId, $departmentId, $positionId);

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
        ?int   $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ) {
        $q = Expense::where('status', 'approved')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);

        $this->applyOrgFilters($q, $outletId, $departmentId, $positionId);

        return $q->selectRaw('category_id, brand_code, SUM(amount) as total')
            ->with(['category', 'brand'])
            ->groupBy('category_id', 'brand_code')
            ->orderBy('category_id', 'asc')
            ->get();
    }

    /**
     * Get per-outlet revenue, expense, profit, and margin data (paginated).
     */
    public function getOutletsMatrix(
        Carbon $startDate,
        Carbon $endDate,
        ?int   $outletId = null,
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
            $qExp = Expense::where('status', 'approved')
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

            $rev    = (float) $qRev->sum('total_amount');
            $exp    = (float) $qExp->sum('amount');
            $profit = $rev - $exp;

            return [
                'name'    => $isGudang ? 'Dep Gudang Office & Backup' : $out->name,
                'code'    => $isGudang ? 'GND-OFF-BKP' : $out->code,
                'revenue' => $rev,
                'expense' => $exp,
                'profit'  => $profit,
                'margin'  => $rev > 0 ? (int) round(($profit / $rev) * 100) : 0,
            ];
        });
    }

    /**
     * Get revenue forecast for the current month (only applicable for period=monthly in current month).
     */
    public function getRevenueForecast(string $period, Carbon $startDate, float $totalRevenue): float
    {
        if ($period === 'monthly' && $startDate->isCurrentMonth()) {
            $daysPassed   = now()->day;
            $daysInMonth  = $startDate->daysInMonth;
            $dailyAverage = $totalRevenue / max(1, $daysPassed);
            return round($dailyAverage * $daysInMonth);
        }
        return 0.0;
    }
}
