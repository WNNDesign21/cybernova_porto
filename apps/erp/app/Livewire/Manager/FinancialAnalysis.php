<?php

namespace App\Livewire\Manager;

use Livewire\Component;
use App\Models\Outlet;
use App\Models\Position;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialAnalysis extends Component
{
    // Filter mode: 'monthly', 'yearly', 'date'
    public string $period = 'monthly';

    // Monthly filter
    public int $filterFromMonth;
    public int $filterToMonth;
    public int $selectedYear;

    // Yearly filter
    public int $filterFromYear;
    public int $filterToYear;

    // Custom date filter
    public string $filterFromDate = '';
    public string $filterToDate = '';

    // Optional filters
    public string $search = '';
    public string $selectedOutletId = '';
    public string $selectedPositionId = '';

    // Sort settings
    public string $sortField = 'total_laba';
    public string $sortDirection = 'desc';

    public function mount(): void
    {
        $now = Carbon::now();
        $this->filterFromMonth = $now->month;
        $this->filterToMonth   = $now->month;
        $this->selectedYear    = $now->year;

        $this->filterFromYear  = $now->year;
        $this->filterToYear    = $now->year;

        $this->filterFromDate  = $now->copy()->startOfMonth()->format('Y-m-d');
        $this->filterToDate    = $now->copy()->endOfMonth()->format('Y-m-d');
    }

    public function setPeriod(string $mode): void
    {
        $this->period = $mode;
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'desc';
        }
    }

    private function resolveDateRange(): array
    {
        if ($this->period === 'monthly') {
            $startDate = Carbon::create($this->selectedYear, $this->filterFromMonth, 1)->startOfMonth();
            $endDate   = Carbon::create($this->selectedYear, $this->filterToMonth, 1)->endOfMonth();
        } elseif ($this->period === 'yearly') {
            $startDate = Carbon::create($this->filterFromYear, 1, 1)->startOfYear();
            $endDate   = Carbon::create($this->filterToYear, 12, 31)->endOfYear();
        } else { // 'date'
            $startDate = Carbon::parse($this->filterFromDate)->startOfDay();
            $endDate   = Carbon::parse($this->filterToDate)->endOfDay();
        }

        return [$startDate, $endDate];
    }

    public function render()
    {
        [$startDate, $endDate] = $this->resolveDateRange();

        $startStr = $startDate->toDateString();
        $endStr   = $endDate->toDateString();

        // Hitung jumlah karyawan aktif per outlet untuk pembagian proporsional Tarik Tunai
        $activeEmpCounts = DB::table('employees as emp')
            ->join('users as us', 'us.id', '=', 'emp.user_id')
            ->where('emp.is_active', 1)
            ->where('us.email', '!=', 'system@mitrasubur.com')
            ->whereNotNull('emp.outlet_id')
            ->select('emp.outlet_id', DB::raw('COUNT(*) as total_guards'))
            ->groupBy('emp.outlet_id')
            ->pluck('total_guards', 'emp.outlet_id')
            ->toArray();

        $query = DB::table('employees as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->leftJoin('outlets as o', 'o.id', '=', 'e.outlet_id')
            ->leftJoin('positions as p', 'p.id', '=', 'e.position_id')
            ->leftJoin('daily_sales_items as dsi', function ($join) use ($startStr, $endStr) {
                $join->on(function($onQuery) {
                    $onQuery->on('dsi.sales_code', '=', 'e.employee_code')
                            ->orOn('dsi.sales_code', '=', 'o.code');
                })
                ->join('daily_sales_reports as dsr', function ($sub) use ($startStr, $endStr) {
                    $sub->on('dsr.id', '=', 'dsi.daily_sales_report_id')
                        ->whereBetween('dsr.date', [$startStr, $endStr]);
                });
            })
            ->where('e.is_active', 1)
            ->where('u.email', '!=', 'system@mitrasubur.com')
            ->select(
                'e.id as employee_id',
                'e.employee_code',
                'e.outlet_id',
                'u.name as employee_name',
                'o.name as outlet_name',
                'o.code as outlet_code',
                'p.title as position_title',
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type IN ('IPOS_FINANCE', 'IPOS_DETAIL') AND dsi.sales_code = e.employee_code THEN dsi.amount ELSE 0 END), 0) as omset_ipos"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TRXX' AND dsi.sales_code = e.employee_code THEN dsi.amount ELSE 0 END), 0) as raw_otomax_emp_omset"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TRXX' AND dsi.sales_code = o.code THEN dsi.amount ELSE 0 END), 0) as raw_otomax_outlet_omset"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TARIK_TUNAI' AND dsi.sales_code = e.employee_code THEN dsi.amount ELSE 0 END), 0) as raw_tt_emp_omset"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TARIK_TUNAI' AND dsi.sales_code = o.code THEN dsi.amount ELSE 0 END), 0) as raw_tt_outlet_omset"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type IN ('IPOS_FINANCE', 'IPOS_DETAIL') AND dsi.sales_code = e.employee_code THEN dsi.laba ELSE 0 END), 0) as laba_ipos"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TRXX' AND dsi.sales_code = e.employee_code THEN dsi.laba ELSE 0 END), 0) as raw_otomax_emp_laba"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TRXX' AND dsi.sales_code = o.code THEN dsi.laba ELSE 0 END), 0) as raw_otomax_outlet_laba"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TARIK_TUNAI' AND dsi.sales_code = e.employee_code THEN dsi.laba ELSE 0 END), 0) as raw_tt_emp_laba"),
                DB::raw("COALESCE(SUM(CASE WHEN dsi.type = 'TARIK_TUNAI' AND dsi.sales_code = o.code THEN dsi.laba ELSE 0 END), 0) as raw_tt_outlet_laba")
            )
            ->groupBy('e.id', 'e.employee_code', 'e.outlet_id', 'u.name', 'o.name', 'o.code', 'p.title');

        if (!empty($this->selectedOutletId)) {
            $query->where('e.outlet_id', $this->selectedOutletId);
        }

        if (!empty($this->selectedPositionId)) {
            $query->where('e.position_id', $this->selectedPositionId);
        }

        if (!empty(trim($this->search))) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('u.name', 'like', $term)
                  ->orWhere('e.employee_code', 'like', $term)
                  ->orWhere('o.name', 'like', $term)
                  ->orWhere('o.code', 'like', $term)
                  ->orWhere('p.title', 'like', $term);
            });
        }

        $rawEmployees = $query->get();

        // Calculate proportional Tarik Tunai & Otomax breakdown per employee
        $employees = $rawEmployees->map(function ($emp) use ($activeEmpCounts) {
            $guardsCount = ($emp->outlet_id && isset($activeEmpCounts[$emp->outlet_id])) ? max(1, $activeEmpCounts[$emp->outlet_id]) : 1;

            $empTtOmset     = (float) $emp->raw_tt_emp_omset;
            $outletTtOmset  = (float) $emp->raw_tt_outlet_omset / $guardsCount;
            $omsetTarikTunai = $empTtOmset + $outletTtOmset;

            $empTtLaba     = (float) $emp->raw_tt_emp_laba;
            $outletTtLaba  = (float) $emp->raw_tt_outlet_laba / $guardsCount;
            $labaTarikTunai = $empTtLaba + $outletTtLaba;

            $empOtoOmset    = (float) $emp->raw_otomax_emp_omset;
            $outletOtoOmset = (float) $emp->raw_otomax_outlet_omset / $guardsCount;
            $omsetOtomax    = $empOtoOmset + $outletOtoOmset;

            $empOtoLaba    = (float) $emp->raw_otomax_emp_laba;
            $outletOtoLaba = (float) $emp->raw_otomax_outlet_laba / $guardsCount;
            $labaOtomax    = $empOtoLaba + $outletOtoLaba;

            $omsetIpos = (float) $emp->omset_ipos;
            $labaIpos  = (float) $emp->laba_ipos;

            $totalOmzet = $omsetIpos + $omsetOtomax + $omsetTarikTunai;
            $totalLaba  = $labaIpos + $labaOtomax + $labaTarikTunai;

            $emp->omset_otomax     = $omsetOtomax;
            $emp->laba_otomax      = $labaOtomax;
            $emp->omset_tarik_tunai = $omsetTarikTunai;
            $emp->laba_tarik_tunai  = $labaTarikTunai;
            $emp->total_omzet       = $totalOmzet;
            $emp->total_laba        = $totalLaba;

            return $emp;
        });

        // Apply Collection sorting after calculation
        $allowedSorts = ['total_laba', 'total_omzet', 'omset_ipos', 'omset_otomax', 'omset_tarik_tunai', 'laba_ipos', 'laba_otomax', 'laba_tarik_tunai', 'employee_name', 'outlet_name', 'position_title'];
        $sortColumn   = in_array($this->sortField, $allowedSorts) ? $this->sortField : 'total_laba';
        $isAsc        = strtolower($this->sortDirection) === 'asc';

        if ($isAsc) {
            $employees = $employees->sortBy($sortColumn)->values();
        } else {
            $employees = $employees->sortByDesc($sortColumn)->values();
        }

        // Calculate summary cards
        $totalLabaKotor     = $employees->sum('total_laba');
        $totalOmzet         = $employees->sum('total_omzet');
        $activeEarnerCount  = $employees->where('total_laba', '>', 0)->count();
        $totalEmployeeCount = $employees->count();
        $avgLaba            = $totalEmployeeCount > 0 ? ($totalLabaKotor / $totalEmployeeCount) : 0;
        $topEarner          = $employees->sortByDesc('total_laba')->first();

        $outlets   = Outlet::orderBy('name', 'asc')->get();
        $positions = Position::orderBy('title', 'asc')->get();

        return view('livewire.manager.financial-analysis', [
            'employees'          => $employees,
            'totalLabaKotor'     => $totalLabaKotor,
            'totalOmzet'         => $totalOmzet,
            'activeEarnerCount'  => $activeEarnerCount,
            'totalEmployeeCount' => $totalEmployeeCount,
            'avgLaba'            => $avgLaba,
            'topEarner'          => $topEarner,
            'outlets'            => $outlets,
            'positions'          => $positions,
            'startDate'          => $startDate,
            'endDate'            => $endDate,
        ]);
    }
}
