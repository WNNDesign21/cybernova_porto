<?php

namespace App\Services;

use App\Models\Outlet;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\OutletTarget;
use App\Models\DailySalesReport;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KpiCalculatorService
{
    /**
     * Cache in-memory KpiProductTarget per-request untuk eliminasi N+1 di dalam date loop.
     */
    private array $ptCache = [];

    private function findPtCached(int $targetId): mixed
    {
        if (!array_key_exists($targetId, $this->ptCache)) {
            $this->ptCache[$targetId] = \App\Models\KpiProductTarget::find($targetId);
        }
        return $this->ptCache[$targetId];
    }

    /**
     * Resolve date range from period and filter values.
     *
     * @return array{startDate: Carbon, endDate: Carbon}
     */
    public function resolveDateRange(
        string $period,
        int    $selectedYear,
        int    $filterFromMonth,
        int    $filterToMonth,
        int    $filterFromYear,
        int    $filterToYear,
        string $filterFromDate,
        string $filterToDate
    ): array {
        if ($period === 'monthly') {
            $startDate = Carbon::create($selectedYear, $filterFromMonth, 1)->startOfMonth();
            $endDate   = Carbon::create($selectedYear, $filterToMonth, 1)->endOfMonth();
        } elseif ($period === 'yearly') {
            $startDate = Carbon::create($filterFromYear, 1, 1)->startOfYear();
            $endDate   = Carbon::create($filterToYear, 12, 31)->endOfYear();
        } elseif ($period === 'date') {
            $startDate = Carbon::parse($filterFromDate)->startOfDay();
            $endDate   = Carbon::parse($filterToDate)->endOfDay();
        } else { // 'all'
            $minDate   = DB::table('daily_sales_reports')->min('date');
            $maxDate   = DB::table('daily_sales_reports')->max('date');
            $startDate = $minDate
                ? Carbon::parse($minDate)->startOfDay()
                : Carbon::now()->subYears(2)->startOfYear();
            $endDate   = $maxDate
                ? Carbon::parse($maxDate)->endOfDay()
                : Carbon::today()->endOfDay();
        }

        // Safety cap: max 90 hari untuk mencegah memory exhaustion
        if ($startDate->diffInDays($endDate) > 90) {
            $endDate = $startDate->copy()->addDays(90);
        }

        return compact('startDate', 'endDate');
    }

    /**
     * Build array of date strings within the given range.
     *
     * @return string[] array of 'Y-m-d' strings
     */
    public function buildDateArray(Carbon $startDate, Carbon $endDate): array
    {
        $dates = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dates[] = $date->format('Y-m-d');
        }
        return $dates;
    }

    /**
     * Fetch approved attendances and index them as [employee_id][date] => attendance.
     * Temuan #1: DB::table() dengan kolom spesifik — eliminasi full Eloquent object + eager-load outlet (~80% payload reduction).
     *
     * @return array<int, array<string, \stdClass>>
     */
    public function buildAttendanceMap(Carbon $startDate, Carbon $endDate): array
    {
        $attendances = DB::table('attendances')
            ->select([
                'id', 'employee_id', 'outlet_id', 'status', 'approval_status',
                'clock_in', 'clock_out', 'notes', 'created_at', 'updated_at',
                DB::raw("DATE(COALESCE(clock_in, created_at)) as att_date"),
            ])
            ->where('approval_status', 'tier2_approved')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where(function ($inner) use ($startDate, $endDate) {
                    $inner->whereBetween('clock_in', [
                        $startDate->copy()->startOfDay(),
                        $endDate->copy()->endOfDay(),
                    ]);
                })->orWhere(function ($inner) use ($startDate, $endDate) {
                    $inner->whereNull('clock_in')
                          ->whereBetween('created_at', [
                              $startDate->copy()->startOfDay(),
                              $endDate->copy()->endOfDay(),
                          ]);
                });
            })
            ->get();

        $map = [];
        foreach ($attendances as $att) {
            $map[$att->employee_id][$att->att_date] = $att; // att_date sudah dihitung di SQL
        }

        return $map;
    }

    /**
     * Build two maps:
     * - $activeOutletMap[employee_id][date] => outlet_id (null = off/sick/leave)
     * - $guardsCountMap[date][outlet_id]    => count of guards on that day
     *
     * @return array{activeOutletMap: array, guardsCountMap: array}
     */
    public function buildOutletAndGuardsMaps(
        array $dates,
        $employees,
        array $attendanceMap,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $activeOutletMap = [];

        // Preload seluruh history mutasi dalam 1 query tunggal untuk mencegah ribuan query N+1 ke database
        $empIds = $employees->pluck('id')->toArray();
        $allHistories = DB::table('employee_outlet_histories')
            ->whereIn('employee_id', $empIds)
            ->orderBy('start_date', 'asc')
            ->get()
            ->groupBy('employee_id');

        // ─── PURE DATABASE: Hitung Jumlah Penjaga Murni PURE HANYA dari Transaksi Otomax (TRXX) Karyawan Riil ───
        $empCodes = $employees->pluck('employee_code')->filter()->toArray();

        $sqlGuards = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->select(
                'daily_sales_reports.date as att_date',
                'daily_sales_items.outlet_id',
                DB::raw('COUNT(DISTINCT LOWER(TRIM(daily_sales_items.sales_code))) as guards_count')
            )
            ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('daily_sales_items.type', 'TRXX')
            ->whereNotNull('daily_sales_items.outlet_id')
            ->whereNotNull('daily_sales_items.sales_code')
            ->where('daily_sales_items.sales_code', '!=', '')
            ->whereRaw('LOWER(TRIM(daily_sales_items.sales_code)) != "ms000"')
            ->where('daily_sales_items.amount', '>', 0)
            ->groupBy('daily_sales_reports.date', 'daily_sales_items.outlet_id')
            ->get();

        $guardsCountMap = [];
        foreach ($sqlGuards as $row) {
            if ($row->outlet_id) {
                $guardsCountMap[$row->att_date][$row->outlet_id] = (int) $row->guards_count;
            }
        }

        // Peta Transaksi Harian Karyawan -> Outlet_ID (Paling Dominan/Riil pada hari itu)
        $empDailyOutletRows = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->select(
                DB::raw('LOWER(daily_sales_items.sales_code) as sales_code'),
                'daily_sales_reports.date',
                'daily_sales_items.outlet_id',
                DB::raw('SUM(daily_sales_items.amount) as total_amount')
            )
            ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('daily_sales_items.type', ['IPOS_DETAIL', 'TRXX'])
            ->whereNotNull('daily_sales_items.outlet_id')
            ->groupBy(DB::raw('LOWER(daily_sales_items.sales_code)'), 'daily_sales_reports.date', 'daily_sales_items.outlet_id')
            ->orderByDesc(DB::raw('SUM(daily_sales_items.amount)'))
            ->get();

        $empSalesOutletMap = [];
        foreach ($empDailyOutletRows as $row) {
            if (!isset($empSalesOutletMap[$row->sales_code][$row->date])) {
                $empSalesOutletMap[$row->sales_code][$row->date] = (int) $row->outlet_id;
            }
        }

        foreach ($dates as $date) {
            foreach ($employees as $emp) {
                $code = strtolower(trim($emp->employee_code ?? ''));
                $activeOutletId = $empSalesOutletMap[$code][$date] ?? $emp->outlet_id;
                $activeOutletMap[$emp->id][$date] = $activeOutletId;
            }
        }

        return compact('activeOutletMap', 'guardsCountMap');
    }

    /**
     * Load OutletTarget records for the period and index as [outlet_id][month_date] => target.
     *
     * @return array<int, array<string, \App\Models\OutletTarget>>
     */
    public function buildTargetMap(Carbon $startDate, Carbon $endDate): array
    {
        $startMonth = $startDate->copy()->startOfMonth()->toDateString();
        $endMonth   = $endDate->copy()->startOfMonth()->toDateString();

        $targets = OutletTarget::whereBetween('target_month', [$startMonth, $endMonth])->get();

        $map = [];
        foreach ($targets as $t) {
            $map[$t->outlet_id][$t->target_month->toDateString()] = $t;
        }

        return $map;
    }

    /**
     * Fetch daily sales data from DailySalesItems and index as [sales_code][date] => total_amount.
     *
     * @return array<string, array<string, float>>
     */
    public function buildSalesMap(Carbon $startDate, Carbon $endDate, string $targetType = 'all'): array
    {
        $q = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()]);

        // Handling Opsi Statis Utama Sumber Data (IPOS Detail & Otomax)
        if ($targetType === 'source_ipos' || $targetType === 'ipos') {
            $q->where('daily_sales_items.type', 'IPOS_DETAIL');
        } elseif ($targetType === 'source_otomax' || $targetType === 'otomax') {
            $q->where('daily_sales_items.type', 'TRXX');
        } elseif ($targetType === 'all') {
            // Semua Data: Murni HANYA IPOS Detail Produk dan Otomax TRXX (Mengecualikan IPOS_FINANCE & TARIK_TUNAI)
            $q->whereIn('daily_sales_items.type', ['IPOS_DETAIL', 'TRXX'])
              ->where('daily_sales_items.item_name', 'not like', '%tarik tunai%');
        } else {
            // Cek apakah targetType merupakan nama target produk dinamis (by ID atau by Target Name Unik)
            $opts = collect();
            $pts = collect();
            if (str_starts_with($targetType, 'pt_')) {
                $targetId = (int) str_replace('pt_', '', $targetType);
                $pt = \App\Models\KpiProductTarget::find($targetId);
                if ($pt) $pts->push($pt);
            } elseif (str_starts_with($targetType, 'opt_')) {
                $optId = (int) str_replace('opt_', '', $targetType);
                $opt = \App\Models\OutletProductTarget::find($optId);
                if ($opt) $opts->push($opt);
            } else {
                // Pencocokan Nama Judul Unik (Grouped Target by Title Name)
                $pts = \App\Models\KpiProductTarget::where('target_name', $targetType)->get();
                $opts = \App\Models\OutletProductTarget::where('title_target', $targetType)
                    ->orWhere('target_name', $targetType)
                    ->get();
            }

            if ($pts->isNotEmpty()) {
                $keywords = [];
                foreach ($pts as $pt) {
                    if (!empty($pt->product_keywords)) {
                        $kwArr = array_filter(array_map('trim', explode(',', $pt->product_keywords)));
                        foreach ($kwArr as $kw) {
                            $keywords[] = $kw;
                            // Smart Token Extractor: Pecah berdasarkan spasi, strip (-), dan koma untuk mengekstrak kata inti seperti "DANA"
                            $tokens = preg_split('/[\s\-_,]+/', $kw);
                            foreach ($tokens as $t) {
                                $tClean = trim($t);
                                if (strlen($tClean) >= 3 && !in_array(strtolower($tClean), ['otx', 'ipos', 'otomax'], true)) {
                                    $keywords[] = $tClean;
                                }
                            }
                        }
                    }
                }
                $keywords = array_unique(array_filter($keywords));

                if (!empty($keywords)) {
                    $q->where(function($sub) use ($keywords) {
                        foreach ($keywords as $kw) {
                            if (preg_match('/^\[.*?\]\s*(.*)$/', $kw, $m)) {
                                $cleanKw = trim($m[1]);
                            } else {
                                $cleanKw = $kw;
                            }
                            $sub->orWhere('daily_sales_items.item_name', 'like', '%' . $cleanKw . '%');
                        }
                    });
                } else {
                    $q->whereRaw('1 = 0');
                }
            } elseif ($opts->isNotEmpty()) {
                $itemsArr = [];
                $dataSources = [];
                foreach ($opts as $opt) {
                    $dataSources[] = $opt->data_source;
                    $itms = !empty($opt->items_json) && is_array($opt->items_json)
                        ? $opt->items_json
                        : array_filter(array_map('trim', explode(',', $opt->target_name)));
                    $itemsArr = array_merge($itemsArr, $itms);
                }
                $itemsArr = array_unique($itemsArr);
                $dataSources = array_unique($dataSources);

                if (in_array('otomax', $dataSources, true) && !in_array('all', $dataSources, true)) {
                    $q->where('daily_sales_items.type', 'TRXX');
                } elseif (in_array('ipos', $dataSources, true) && !in_array('all', $dataSources, true)) {
                    $q->where('daily_sales_items.type', 'IPOS_DETAIL');
                }

                if (!empty($itemsArr)) {
                    $q->where(function($sub) use ($itemsArr) {
                        foreach ($itemsArr as $itemName) {
                            $itemName = trim($itemName);
                            if (empty($itemName)) continue;

                            $sub->orWhere('daily_sales_items.item_name', 'like', '%' . $itemName . '%')
                               ->orWhere('daily_sales_items.category', 'like', '%' . $itemName . '%');
                        }
                    });
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        }

        $salesData = $q->select(
                'daily_sales_items.sales_code',
                DB::raw('SUM(daily_sales_items.amount) as total_amount'),
                DB::raw('SUM(daily_sales_items.quantity) as total_qty')
            )
            ->groupBy('daily_sales_items.sales_code')
            ->get();

        $map = [];
        foreach ($salesData as $item) {
            $map[$item->sales_code] = [
                'amount' => (float) $item->total_amount,
                'qty'    => (int) $item->total_qty,
            ];
        }

        return $map;
    }

    /**
     * Build daily sales map grouped by sales_code AND date for daily detail modal.
     *
     * @return array<string, array<string, array{amount: float, qty: int}>>
     */
    public function buildDailySalesMap(Carbon $startDate, Carbon $endDate, string $targetType = 'all'): array
    {
        $q = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($targetType === 'source_ipos' || $targetType === 'ipos') {
            $q->where('daily_sales_items.type', 'IPOS_DETAIL');
        } elseif ($targetType === 'source_otomax' || $targetType === 'otomax') {
            $q->where('daily_sales_items.type', 'TRXX');
        } elseif ($targetType === 'all') {
            $q->whereIn('daily_sales_items.type', ['IPOS_DETAIL', 'TRXX'])
              ->where('daily_sales_items.item_name', 'not like', '%tarik tunai%');
        } else {
            $opts = collect();
            $pts = collect();
            if (str_starts_with($targetType, 'pt_')) {
                $targetId = (int) str_replace('pt_', '', $targetType);
                $pt = \App\Models\KpiProductTarget::find($targetId);
                if ($pt) $pts->push($pt);
            } elseif (str_starts_with($targetType, 'opt_')) {
                $optId = (int) str_replace('opt_', '', $targetType);
                $opt = \App\Models\OutletProductTarget::find($optId);
                if ($opt) $opts->push($opt);
            } else {
                $pts = \App\Models\KpiProductTarget::where('target_name', $targetType)->get();
                $opts = \App\Models\OutletProductTarget::where('title_target', $targetType)
                    ->orWhere('target_name', $targetType)
                    ->get();
            }

            if ($pts->isNotEmpty()) {
                $keywords = [];
                foreach ($pts as $pt) {
                    if (!empty($pt->product_keywords)) {
                        $kwArr = array_filter(array_map('trim', explode(',', $pt->product_keywords)));
                        foreach ($kwArr as $kw) {
                            $keywords[] = $kw;
                            $tokens = preg_split('/[\s\-_,]+/', $kw);
                            foreach ($tokens as $t) {
                                $tClean = trim($t);
                                if (strlen($tClean) >= 3 && !in_array(strtolower($tClean), ['otx', 'ipos', 'otomax'], true)) {
                                    $keywords[] = $tClean;
                                }
                            }
                        }
                    }
                }
                $keywords = array_unique(array_filter($keywords));

                if (!empty($keywords)) {
                    $q->where(function($sub) use ($keywords) {
                        foreach ($keywords as $kw) {
                            if (preg_match('/^\[.*?\]\s*(.*)$/', $kw, $m)) {
                                $cleanKw = trim($m[1]);
                            } else {
                                $cleanKw = $kw;
                            }
                            $sub->orWhere('daily_sales_items.item_name', 'like', '%' . $cleanKw . '%');
                        }
                    });
                } else {
                    $q->whereRaw('1 = 0');
                }
            } elseif ($opts->isNotEmpty()) {
                $itemsArr = [];
                $dataSources = [];
                foreach ($opts as $opt) {
                    $dataSources[] = $opt->data_source;
                    $itms = !empty($opt->items_json) && is_array($opt->items_json)
                        ? $opt->items_json
                        : array_filter(array_map('trim', explode(',', $opt->target_name)));
                    $itemsArr = array_merge($itemsArr, $itms);
                }
                $itemsArr = array_unique($itemsArr);
                $dataSources = array_unique($dataSources);

                if (in_array('otomax', $dataSources, true) && !in_array('all', $dataSources, true)) {
                    $q->where('daily_sales_items.type', 'TRXX');
                } elseif (in_array('ipos', $dataSources, true) && !in_array('all', $dataSources, true)) {
                    $q->where('daily_sales_items.type', 'IPOS_DETAIL');
                }

                if (!empty($itemsArr)) {
                    $q->where(function($sub) use ($itemsArr) {
                        foreach ($itemsArr as $itemName) {
                            $itemName = trim($itemName);
                            if (empty($itemName)) continue;

                            $sub->orWhere('daily_sales_items.item_name', 'like', '%' . $itemName . '%')
                               ->orWhere('daily_sales_items.category', 'like', '%' . $itemName . '%');
                        }
                    });
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        }

        $salesData = $q->select(
                'daily_sales_items.sales_code',
                'daily_sales_reports.date',
                DB::raw('SUM(daily_sales_items.amount) as total_amount'),
                DB::raw('SUM(daily_sales_items.quantity) as total_qty')
            )
            ->groupBy('daily_sales_items.sales_code', 'daily_sales_reports.date')
            ->get();

        $map = [];
        foreach ($salesData as $item) {
            $map[$item->sales_code][$item->date] = [
                'amount' => (float) $item->total_amount,
                'qty'    => (int) $item->total_qty,
            ];
        }

        return $map;
    }

    /**
     * Build backup outlet map for TIM BACKUP TOKO employees.
     * Groups Otomax (TRXX) transactions by sales_code, date, outlet_id
     * to determine which branch(es) the backup employee worked at each day.
     *
     * @return array<string, array<string, array<int, array{outlet_id: int, total_amount: float, total_qty: int}>>>
     */
    public function buildBackupOutletMap(Carbon $startDate, Carbon $endDate, array $employeeCodes, string $targetType = 'all'): array
    {
        if (empty($employeeCodes)) {
            return [];
        }

        $query = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('daily_sales_items.sales_code', $employeeCodes)
            ->whereNotNull('daily_sales_items.outlet_id');

        // Filter tipe transaksi presisi: HANYA IPOS_DETAIL dan Otomax (TRXX) saja
        if ($targetType === 'otomax') {
            $query->where('daily_sales_items.type', 'TRXX');
        } elseif ($targetType === 'ipos') {
            $query->where('daily_sales_items.type', 'IPOS_DETAIL');
        } else {
            // mode 'all' atau target spesifik: murni HANYA IPOS_DETAIL + Otomax TRXX
            $query->whereIn('daily_sales_items.type', ['TRXX', 'IPOS_DETAIL']);
        }

        $rows = $query->select(
                'daily_sales_items.sales_code',
                'daily_sales_reports.date',
                'daily_sales_items.outlet_id',
                DB::raw('SUM(daily_sales_items.amount) as total_amount'),
                DB::raw('SUM(daily_sales_items.quantity) as total_qty')
            )
            ->groupBy('daily_sales_items.sales_code', 'daily_sales_reports.date', 'daily_sales_items.outlet_id')
            ->orderBy('daily_sales_reports.date')
            ->orderByDesc(DB::raw('SUM(daily_sales_items.amount)'))
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->sales_code][$row->date][] = [
                'outlet_id'    => (int) $row->outlet_id,
                'total_amount' => (float) $row->total_amount,
                'total_qty'    => (int) $row->total_qty,
            ];
        }

        return $map;
    }

    public function calcDailyKpiNominal(
        ?object $target,
        string  $date,
        string  $targetType,
        int     $guardsCount,
        ?object $outlet = null
    ): float {
        if ($guardsCount <= 0) {
            return 0.0;
        }

        $daysInMonth  = Carbon::parse($date)->daysInMonth;

        // Cek jika targetType merupakan target produk dinamis
        if (str_starts_with($targetType, 'pt_')) {
            $targetId = (int) str_replace('pt_', '', $targetType);
            $pt = $this->findPtCached($targetId); // Cache — tidak query DB berulang dalam loop
            if ($pt) {
                return ((float)$pt->target_amount / $daysInMonth);
            }
            return 0.0;
        }

        // opt_ target: target nominal diambil dari flatKpiNominal di computeRecapData, tidak perlu harian
        if (str_starts_with($targetType, 'opt_')) {
            return 0.0; // handled via flatKpiNominal
        }

        if ($targetType === 'wook' && $outlet) {
            return ((float)$outlet->kpi_target_wook / $daysInMonth) / $guardsCount;
        }
        if ($targetType === 'anti_gores' && $outlet) {
            return ((float)$outlet->kpi_target_anti_gores / $daysInMonth) / $guardsCount;
        }

        if (!$target) {
            return 0.0;
        }

        $targetAmount = 0.0;

        if ($targetType === 'otomax' || $targetType === 'source_otomax') {
            $targetAmount = ($target->target_otomax * (1 + $target->growth_otomax / 100)) / $daysInMonth;
        } elseif ($targetType === 'ipos' || $targetType === 'source_ipos') {
            $targetAmount = ($target->target_ipos * (1 + $target->growth_ipos / 100)) / $daysInMonth;
        } else { // 'all' (IPOS Detail Produk & Otomax)
            $targetAmount = 0.0;
            if ($target) {
                $targetAmount = (
                    ($target->target_otomax * (1 + $target->growth_otomax / 100)) +
                    ($target->target_ipos   * (1 + $target->growth_ipos   / 100))
                ) / $daysInMonth;
            }
            if ($outlet) {
                $targetAmount += ((float)$outlet->kpi_target_wook / $daysInMonth) + ((float)$outlet->kpi_target_anti_gores / $daysInMonth);
            }
        }

        return $targetAmount / $guardsCount;
    }

    public function calcDailyKpiQty(
        string  $date,
        string  $targetType,
        int     $guardsCount
    ): float {
        if ($guardsCount <= 0) {
            return 0.0;
        }

        $daysInMonth  = Carbon::parse($date)->daysInMonth;

        // Target QTY hanya berlaku untuk target produk dinamis
        if (str_starts_with($targetType, 'pt_')) {
            $targetId = (int) str_replace('pt_', '', $targetType);
            $pt = $this->findPtCached($targetId); // Cache — tidak query DB berulang dalam loop
            if ($pt) {
                // Target QTY bulanan per orang karyawan dibagi jumlah hari sebulan
                return ((float)$pt->target_qty / $daysInMonth);
            }
        }

        return 0.0;
    }

    /**
     * Compute monthly KPI recap for all employees.
     *
     * @return array[] list of recap rows: employee, outlet_code, outlet_name, total_kpi, total_sales, achievement_pct, result_diff
     */
    public function computeRecapData(
        $employees,
        array $dates,
        Carbon $endDate,
        array $salesMap,
        array $activeOutletMap,
        array $guardsCountMap,
        array $targetMap,
        $outletsById,
        string $targetType,
        ?int $selectedOutletId = null
    ): array {
        $recapData = [];

        // ─── Temuan #2: Pre-load target records SEKALI sebelum loop karyawan (eliminasi N queries per employee) ───
        if (str_starts_with($targetType, 'pt_')) {
            $ptId = (int) str_replace('pt_', '', $targetType);
            $preloadedRawPts  = \App\Models\KpiProductTarget::where('id', $ptId)->get();
            $preloadedRawOpts = collect();
        } elseif (str_starts_with($targetType, 'opt_')) {
            $optId = (int) str_replace('opt_', '', $targetType);
            $preloadedRawOpts = \App\Models\OutletProductTarget::where('id', $optId)->get();
            $preloadedRawPts  = collect();
        } else {
            $preloadedRawPts  = \App\Models\KpiProductTarget::where('target_name', $targetType)->get();
            $preloadedRawOpts = \App\Models\OutletProductTarget::where('title_target', $targetType)
                ->orWhere('target_name', $targetType)
                ->get();
        }

        foreach ($employees as $emp) {
            $totalKpiNominal  = 0.0;
            $totalSalesAmount = 0.0;
            $totalKpiQty      = 0.0;
            $totalSalesQty    = 0.0;

            $flatKpiQty = 0.0;
            $flatKpiNominal = 0.0;
            $pt = null;
            $opt = null;
            $staticTypes = ['all', 'otomax', 'ipos', 'wook', 'anti_gores', 'source_ipos', 'source_otomax'];
            $isDynamicTarget = (!in_array($targetType, $staticTypes, true));
            $matchedTarget = false;

            // Gunakan data pre-loaded di atas — zero DB query di dalam loop karyawan ini
            $rawPts  = $preloadedRawPts;
            $rawOpts = $preloadedRawOpts;

            foreach ($rawPts as $rawPt) {
                $hasScope = false;

                $otList  = is_array($rawPt->outlets_json) ? array_map('intval', array_filter($rawPt->outlets_json)) : ($rawPt->scope_outlet_id ? [(int)$rawPt->scope_outlet_id] : []);
                $posList = is_array($rawPt->positions_json) ? array_map('intval', array_filter($rawPt->positions_json)) : ($rawPt->scope_position_id ? [(int)$rawPt->scope_position_id] : []);
                $empList = is_array($rawPt->employees_json) ? array_map('intval', array_filter($rawPt->employees_json)) : ($rawPt->scope_employee_id ? [(int)$rawPt->scope_employee_id] : []);

                // 1. Cek Filter Staf / Karyawan (jika ada)
                $matchEmp = empty($empList) || in_array((int)$emp->id, $empList, true);

                // 2. Cek Filter Jabatan (jika ada)
                $matchPos = empty($posList) || in_array((int)$emp->position_id, $posList, true);

                // 3. Cek Filter Cabang / Outlet (jika ada)
                $matchOt = true;
                if (!empty($otList)) {
                    $empOutletIds = array_filter(array_map(fn($d) => $activeOutletMap[$emp->id][$d] ?? null, $dates));
                    if ($emp->outlet_id) $empOutletIds[] = (int)$emp->outlet_id;
                    $matchOt = count(array_intersect($otList, array_map('intval', array_unique($empOutletIds)))) > 0;
                }

                // Wajib memenuhi SEMUA penyaring yang terisi (Kombinasi Presisi)
                if ($matchEmp && $matchPos && $matchOt) {
                    $hasScope = true;
                }

                if ($hasScope) {
                    $matchedTarget = true;
                    $pt = $rawPt;
                    $flatKpiQty = (float) $pt->target_qty;
                    $rawNominal = (float) $pt->target_amount;

                    if ($pt->scope_type === 'employee') {
                        $flatKpiNominal = $rawNominal;
                    } else {
                        $empOutletId = $emp->getOutletIdForDate($endDate->toDateString());
                        $posList = is_array($pt->positions_json) ? array_map('intval', $pt->positions_json) : ($pt->scope_position_id ? [(int)$pt->scope_position_id] : []);
                        $eligibleCount = $employees->filter(function($e) use ($empOutletId, $posList, $endDate) {
                            if ($e->getOutletIdForDate($endDate->toDateString()) != $empOutletId) return false;
                            if (!empty($posList) && !in_array((int)$e->position_id, $posList, true)) return false;
                            return true;
                        })->count();

                        $divisor = max(1, $eligibleCount);
                        $flatKpiNominal = $rawNominal > 0 ? ($rawNominal / $divisor) : 0.0;
                    }
                    break;
                }
            }

            if (!$matchedTarget) {
                $empOutletId = (int) $emp->getOutletIdForDate($endDate->toDateString());

                foreach ($rawOpts as $rawOpt) {
                    $hasScope = true;
                    $outletList = is_array($rawOpt->outlets_json) ? array_map('intval', $rawOpt->outlets_json) : ($rawOpt->outlet_id ? [(int)$rawOpt->outlet_id] : []);
                    if (!empty($outletList)) {
                        $hasScope = in_array($empOutletId, $outletList, true);
                    }
                    $positionList = is_array($rawOpt->positions_json) ? array_map('intval', $rawOpt->positions_json) : ($rawOpt->position_id ? [(int)$rawOpt->position_id] : []);
                    if ($hasScope && !empty($positionList)) {
                        $hasScope = in_array((int)$emp->position_id, $positionList, true);
                    }

                    if ($hasScope) {
                        $matchedTarget = true;
                        $opt = $rawOpt;
                        $flatKpiQty = (float) $opt->target_qty;
                        $rawNominal = (float) $opt->target_amount;

                        $positionListInt = !empty($positionList) ? array_map('intval', $positionList) : [];
                        $eligibleCount = $employees->filter(function($e) use ($empOutletId, $positionListInt, $endDate) {
                            if ((int)$e->getOutletIdForDate($endDate->toDateString()) !== $empOutletId) return false;
                            if (!empty($positionListInt) && !in_array((int)$e->position_id, $positionListInt, true)) return false;
                            return true;
                        })->count();

                        $divisor = max(1, $eligibleCount);
                        $flatKpiNominal = $rawNominal > 0 ? ($rawNominal / $divisor) : 0.0;
                        break;
                    }
                }
            }

            $salesInfo        = $salesMap[$emp->employee_code] ?? ['amount' => 0.0, 'qty' => 0];
            $totalSalesAmount = (float) $salesInfo['amount'];
            $totalSalesQty    = (int) $salesInfo['qty'];

            if (!$isDynamicTarget) {
                foreach ($dates as $date) {
                    $activeOutletId = $activeOutletMap[$emp->id][$date] ?? null;
                    if ($activeOutletId) {
                        $monthKey   = Carbon::parse($date)->startOfMonth()->toDateString();
                        $target     = $targetMap[$activeOutletId][$monthKey] ?? null;
                        $guardsCount = $guardsCountMap[$date][$activeOutletId] ?? 0;

                        $totalKpiNominal += $this->calcDailyKpiNominal($target, $date, $targetType, $guardsCount, $outletsById->get($activeOutletId));
                    }
                }
            }

            if ($isDynamicTarget) {
                if (!$matchedTarget) {
                    continue; // PENTING: Jika target produk spesifik dipilih dan karyawan TIDAK masuk scope, langsung SKIP! Data 100% CLEAN!
                }
                $totalKpiQty = $flatKpiQty;
                $totalKpiNominal = $flatKpiNominal;
            }

            // Hitung Estimasi Cashback / Bonus
            $estimatedCashback = 0.00;
            if ($pt !== null && $pt->cashback_type !== 'none') {
                $isQtyMet = ($pt->target_qty <= 0 || $totalSalesQty >= $pt->target_qty);
                $isAmountMet = ($pt->target_amount <= 0 || $totalSalesAmount >= $pt->target_amount);

                if ($isQtyMet && $isAmountMet) {
                    if ($pt->cashback_type === 'flat_per_qty') {
                        $estimatedCashback = $totalSalesQty * (float)$pt->cashback_flat_value;
                    } elseif ($pt->cashback_type === 'pct_of_amount') {
                        $estimatedCashback = ($totalSalesAmount * (float)$pt->cashback_pct_value) / 100;
                    }

                    // LEAST() semantics: capping ke batas maksimum cashback
                    if ((float)$pt->cashback_limit > 0) {
                        $estimatedCashback = min($estimatedCashback, (float)$pt->cashback_limit);
                    }
                }
            } elseif ($opt !== null) {
                // Hitung bonus dari OutletProductTarget (Pcs & Nominal %)
                $isQtyMet = ($opt->target_qty <= 0 || $totalSalesQty >= $opt->target_qty);
                $isAmountMet = ($opt->target_amount <= 0 || $totalSalesAmount >= $opt->target_amount);

                if ($isQtyMet && $isAmountMet) {
                    // Bonus Pcs
                    $bonusQty = 0.0;
                    if ((float)$opt->bonus_per_qty > 0) {
                        $bonusQty = $totalSalesQty * (float)$opt->bonus_per_qty;
                        if ((float)$opt->max_bonus_qty_amount > 0) {
                            $bonusQty = min($bonusQty, (float)$opt->max_bonus_qty_amount); // LEAST() semantics
                        }
                    }

                    // Bonus Nominal %
                    $bonusPct = 0.0;
                    if ((float)$opt->bonus_pct_amount > 0) {
                        $bonusPct = ($totalSalesAmount * (float)$opt->bonus_pct_amount) / 100;
                        if ((float)$opt->max_bonus_pct_amount > 0) {
                            $bonusPct = min($bonusPct, (float)$opt->max_bonus_pct_amount); // LEAST() semantics
                        }
                    }

                    $estimatedCashback = $bonusQty + $bonusPct;
                }
            }

            $achievementPct    = $totalKpiNominal > 0 ? ($totalSalesAmount / $totalKpiNominal) * 100 : 0;
            $achievementQtyPct = $totalKpiQty > 0 ? ($totalSalesQty / $totalKpiQty) * 100 : 0;
            $resultDiff        = $totalSalesAmount - $totalKpiNominal;

            $evalDate      = $endDate->toDateString();
            $monthOutletId = $emp->getOutletIdForDate($evalDate);

            if ($selectedOutletId && $monthOutletId != $selectedOutletId) {
                continue;
            }

            // POINT 1.3: Eliminate/Hide employees without any KPI target for dynamic/specific target selection
            if ((str_starts_with($targetType, 'pt_') || str_starts_with($targetType, 'opt_')) && $totalKpiNominal <= 0 && $totalKpiQty <= 0) {
                continue;
            }

            $monthOutlet     = $outletsById->get($monthOutletId);
            $monthOutletCode = $monthOutlet->code ?? '-';
            $monthOutletName = $monthOutlet->name ?? '-';

            $resultQtyDiff     = $totalSalesQty - $totalKpiQty;

            if (!in_array($targetType, $staticTypes, true)) {
                if ($flatKpiQty <= 0.0 && $flatKpiNominal <= 0.0) {
                    continue; // Skip karyawan yang tidak termasuk dalam scope target (Rp 0 & 0 pcs)
                }
            }

            $recapData[] = [
                'employee'           => $emp,
                'outlet_code'        => $monthOutletCode,
                'outlet_name'        => $monthOutletName,
                'total_kpi'          => $totalKpiNominal,
                'total_sales'        => $totalSalesAmount,
                'achievement_pct'    => $achievementPct,
                'total_kpi_qty'      => $totalKpiQty,
                'total_sales_qty'    => $totalSalesQty,
                'achievement_qty_pct'=> $achievementQtyPct,
                'result_qty_diff'    => $resultQtyDiff,
                'result_diff'        => $resultDiff,
                'estimated_cashback' => $estimatedCashback,
            ];
        }

        return $recapData;
    }

    /**
     * Compute daily detail data for a specific employee.
     *
     * @return array[] list of daily rows: date, day_name, attendance, outlet_id, guards_count, kpi_nominal, sales_amount, ach_pct, diff
     */
    public function computeDailyData(
        ?Employee $employee,
        array $dates,
        array $salesMap,
        array $activeOutletMap,
        array $guardsCountMap,
        array $attendanceMap,
        array $targetMap,
        string $targetType,
        array $backupOutletMap = []
    ): array {
        $dailyData = [];

        if (!$employee) {
            return $dailyData;
        }

        $outletsById = Outlet::all()->keyBy('id');

        // Deteksi apakah karyawan adalah TIM BACKUP TOKO
        $isBackupToko = $employee->position &&
            str_contains(strtoupper($employee->position->title ?? ''), 'BACKUP TOKO');

        foreach ($dates as $date) {
            $att          = $attendanceMap[$employee->id][$date] ?? null;
            $salesInfo    = $salesMap[$employee->employee_code][$date] ?? ['amount' => 0.0, 'qty' => 0];
            $salesAmount  = (float) $salesInfo['amount'];
            $salesQty     = (int) $salesInfo['qty'];

            $kpiNominal   = 0.0;
            $kpiQty       = 0.0;

            $activeOutletId  = $activeOutletMap[$employee->id][$date] ?? null;

            // ──────────────────────────────────────────────────────────────
            // LOGIKA BACKUP TOKO: Jika tidak ada mutasi di tanggal ini,
            // ambil cabang dari data Otomax (outlet_id per transaksi)
            // ──────────────────────────────────────────────────────────────
            $backupBranches = []; // Array [{outlet_id, total_amount, total_qty, outlet}] per hari
            $rawBranches = $backupOutletMap[$employee->employee_code][$date] ?? [];

            if (!empty($rawBranches)) {
                $totalBranchAmount = 0.0;
                $totalBranchQty = 0;

                foreach ($rawBranches as $branch) {
                    $outletObj = $outletsById->get($branch['outlet_id']);
                    $totalBranchAmount += (float) $branch['total_amount'];
                    $totalBranchQty += (int) $branch['total_qty'];

                    $backupBranches[] = [
                        'outlet_id'    => $branch['outlet_id'],
                        'outlet_code'  => $outletObj ? $outletObj->code : '?',
                        'outlet_name'  => $outletObj ? $outletObj->name : 'Tidak Diketahui',
                        'total_amount' => $branch['total_amount'],
                        'total_qty'    => $branch['total_qty'],
                        'show_amount'  => true,
                    ];

                    if ($isBackupToko) {
                        $monthKey   = Carbon::parse($date)->startOfMonth()->toDateString();
                        $target     = $targetMap[$branch['outlet_id']][$monthKey] ?? null;
                        $guardsCnt  = $guardsCountMap[$date][$branch['outlet_id']] ?? 0;
                        $kpiNominal += $this->calcDailyKpiNominal($target, $date, $targetType, $guardsCnt, $outletObj);
                        $kpiQty     += $this->calcDailyKpiQty($date, $targetType, $guardsCnt);
                    }
                }

                if (!$activeOutletId && !empty($backupBranches)) {
                    $activeOutletId = $backupBranches[0]['outlet_id'];
                }

                // Sinkronkan Penjualan Harian dengan Total Kontribusi Cabang untuk Menjamin Konsistensi 100%
                $salesAmount = $totalBranchAmount;
                $salesQty    = $totalBranchQty;
            }

            $displayOutletId = $activeOutletId ?: $employee->getOutletIdForDate($date);
            $guardsCount     = $displayOutletId ? ($guardsCountMap[$date][$displayOutletId] ?? 0) : 0;

            // Hitung KPI normal jika bukan backup toko (atau backup toko tanpa data Otomax)
            if (!$isBackupToko && $activeOutletId) {
                $monthKey   = Carbon::parse($date)->startOfMonth()->toDateString();
                $target     = $targetMap[$activeOutletId][$monthKey] ?? null;
                $kpiNominal = $this->calcDailyKpiNominal($target, $date, $targetType, $guardsCount, $outletsById->get($activeOutletId));
                $kpiQty     = $this->calcDailyKpiQty($date, $targetType, $guardsCount);
            } elseif ($isBackupToko && empty($backupBranches) && $activeOutletId) {
                // Backup toko tapi tidak ada data Otomax, gunakan mutasi jika ada
                $monthKey   = Carbon::parse($date)->startOfMonth()->toDateString();
                $target     = $targetMap[$activeOutletId][$monthKey] ?? null;
                $kpiNominal = $this->calcDailyKpiNominal($target, $date, $targetType, $guardsCount, $outletsById->get($activeOutletId));
                $kpiQty     = $this->calcDailyKpiQty($date, $targetType, $guardsCount);
            }

            $achPct    = $kpiNominal > 0 ? ($salesAmount / $kpiNominal) * 100 : 0;
            $achQtyPct = $kpiQty > 0 ? ($salesQty / $kpiQty) * 100 : 0;
            $diff      = $salesAmount - $kpiNominal;

            $dailyData[] = [
                'date'            => $date,
                'day_name'        => Carbon::parse($date)->translatedFormat('l'),
                'attendance'      => $att,
                'outlet_id'       => $activeOutletId,
                'guards_count'    => $guardsCount,
                'kpi_nominal'     => $kpiNominal,
                'sales_amount'    => $salesAmount,
                'ach_pct'         => $achPct,
                'kpi_qty'         => $kpiQty,
                'sales_qty'       => $salesQty,
                'ach_qty_pct'     => $achQtyPct,
                'diff'            => $diff,
                'is_backup_toko'  => $isBackupToko,
                'backup_branches' => $backupBranches,
            ];
        }

        return $dailyData;
    }

    /**
     * Materialize (save/update) recap data into kpi_results table for SQL-centric querying.
     *
     * @return void
     */
    public function materializeResults(
        array $recapData,
        Carbon $startDate,
        Carbon $endDate,
        string $targetType,
        ?int $selectedOutletId = null
    ): void {
        $pStart = $startDate->toDateString();
        $pEnd   = $endDate->toDateString();
        $now    = Carbon::now()->toDateTimeString();

        // Cek defensif: Apakah tabel kpi_results di DB memiliki kolom legacy metric_id?
        $hasMetricId = \Illuminate\Support\Facades\Schema::hasColumn('kpi_results', 'metric_id');

        // Clean up data lama kpi_results untuk target_type & periode ini agar tidak ada data sampah di luar scope
        DB::table('kpi_results')
            ->where('period_start', $pStart)
            ->where('period_end', $pEnd)
            ->where('target_type', $targetType)
            ->where('outlet_filter_id', $selectedOutletId)
            ->delete();

        foreach ($recapData as $row) {
            /** @var Employee $emp */
            $emp = $row['employee'];

            // Safely cap percentage values to fit decimal(10,4) column limit (max 999999.9999)
            $achPct    = min(999999.9999, max(-999999.9999, (float)($row['achievement_pct'] ?? 0)));
            $achQtyPct = min(999999.9999, max(-999999.9999, (float)($row['achievement_qty_pct'] ?? 0)));

            $values = [
                'employee_name'       => $emp->user->name ?? '',
                'employee_code'       => $emp->employee_code ?? '',
                'outlet_code'         => $row['outlet_code'] ?? '',
                'outlet_name'         => $row['outlet_name'] ?? '',
                'total_kpi'           => $row['total_kpi'] ?? 0,
                'total_sales'         => $row['total_sales'] ?? 0,
                'achievement_pct'     => $achPct,
                'total_kpi_qty'       => $row['total_kpi_qty'] ?? 0,
                'total_sales_qty'     => $row['total_sales_qty'] ?? 0,
                'achievement_qty_pct' => $achQtyPct,
                'result_diff'         => $row['result_diff'] ?? 0,
                'result_qty_diff'     => $row['result_qty_diff'] ?? 0,
                'estimated_cashback'  => $row['estimated_cashback'] ?? 0,
                'updated_at'          => $now,
            ];

            // Jika tabel di server produksi masih memiliki kolom metric_id (NOT NULL), beri nilai 0/null secara eksplisit
            if ($hasMetricId) {
                $values['metric_id'] = 0;
            }

            DB::table('kpi_results')->updateOrInsert(
                [
                    'employee_id'      => $emp->id,
                    'period_start'     => $pStart,
                    'period_end'       => $pEnd,
                    'target_type'      => $targetType,
                    'outlet_filter_id' => $selectedOutletId,
                ],
                $values
            );
        }
    }

    /**
     * Query materialized kpi_results with SQL-level search, sort, and pagination.
     * Preserves exact return contract structure with eager-loaded Employee model.
     *
     * @return array{data: array, totalPages: int, totalItems: int}
     */
    public function queryMaterializedResults(
        Carbon $startDate,
        Carbon $endDate,
        string $targetType,
        ?int $selectedOutletId,
        string $search,
        string $sortField,
        string $sortDirection,
        int $page,
        int $perPage
    ): array {
        $pStart = $startDate->toDateString();
        $pEnd   = $endDate->toDateString();

        $query = DB::table('kpi_results')
            ->where('period_start', $pStart)
            ->where('period_end', $pEnd)
            ->where('target_type', $targetType)
            ->where('outlet_filter_id', $selectedOutletId);

        // 1. SQL Search (WHERE)
        if (!empty(trim($search))) {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('employee_name', 'like', $term)
                  ->orWhere('employee_code', 'like', $term)
                  ->orWhere('outlet_name', 'like', $term)
                  ->orWhere('outlet_code', 'like', $term);
            });
        }

        $totalItems = $query->count();
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page       = min(max(1, $page), $totalPages);
        $offset     = ($page - 1) * $perPage;

        // 2. SQL Sorting (ORDER BY)
        $columnMap = [
            'name'                => 'employee_name',
            'outlet'              => 'outlet_name',
            'total_kpi'           => 'total_kpi',
            'total_sales'         => 'total_sales',
            'achievement_pct'     => 'achievement_pct',
            'total_kpi_qty'       => 'total_kpi_qty',
            'total_sales_qty'     => 'total_sales_qty',
            'achievement_qty_pct' => 'achievement_qty_pct',
            'result_diff'         => 'result_diff',
            'result_qty_diff'     => 'result_qty_diff',
            'estimated_cashback'  => 'estimated_cashback',
        ];

        $dbSortColumn = $columnMap[$sortField] ?? 'employee_name';
        $dir          = strtolower($sortDirection) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($dbSortColumn, $dir);

        // 3. SQL Pagination (LIMIT / OFFSET)
        $kpiResults = $query->skip($offset)->take($perPage)->get();

        // 4. Batch-load Employee models (Eager Loading to prevent N+1 and preserve contract)
        $employeeIds = $kpiResults->pluck('employee_id')->filter()->unique();
        $employees   = Employee::with(['user', 'outlet', 'position'])
            ->whereIn('id', $employeeIds)
            ->get()
            ->keyBy('id');

        $data = [];
        foreach ($kpiResults as $res) {
            $emp = $employees->get($res->employee_id);
            if (!$emp) continue;

            $data[] = [
                'employee'            => $emp,
                'outlet_code'         => $res->outlet_code,
                'outlet_name'         => $res->outlet_name,
                'total_kpi'           => (float) $res->total_kpi,
                'total_sales'         => (float) $res->total_sales,
                'achievement_pct'     => (float) $res->achievement_pct,
                'total_kpi_qty'       => (int) $res->total_kpi_qty,
                'total_sales_qty'     => (int) $res->total_sales_qty,
                'achievement_qty_pct' => (float) $res->achievement_qty_pct,
                'result_qty_diff'     => (float) $res->result_qty_diff,
                'result_diff'         => (float) $res->result_diff,
                'estimated_cashback'  => (float) $res->estimated_cashback,
            ];
        }

        return [
            'data'       => $data,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
        ];
    }

    /**
     * Apply search filter to recap data array (Legacy / Fallback).
     */
    public function applySearch(array $recapData, string $search): array
    {
        if (empty(trim($search))) {
            return $recapData;
        }

        $term = strtolower(trim($search));

        return array_values(array_filter($recapData, function ($item) use ($term) {
            $empName    = strtolower($item['employee']->user->name ?? '');
            $empCode    = strtolower($item['employee']->employee_code ?? '');
            $outletName = strtolower($item['outlet_name'] ?? '');
            $outletCode = strtolower($item['outlet_code'] ?? '');

            return str_contains($empName, $term)
                || str_contains($empCode, $term)
                || str_contains($outletName, $term)
                || str_contains($outletCode, $term);
        }));
    }

    /**
     * Sort recap data by the given field and direction (Legacy / Fallback).
     */
    public function applySort(array $recapData, string $sortField, string $sortDirection): array
    {
        usort($recapData, function ($a, $b) use ($sortField, $sortDirection) {
            $dir = $sortDirection === 'asc' ? 1 : -1;

            if ($sortField === 'name') {
                return strcmp($a['employee']->user->name ?? '', $b['employee']->user->name ?? '') * $dir;
            }

            if ($sortField === 'outlet') {
                return strcmp($a['outlet_name'] ?? '', $b['outlet_name'] ?? '') * $dir;
            }

            $valA = $a[$sortField] ?? 0;
            $valB = $b[$sortField] ?? 0;

            if ($valA == $valB) return 0;
            return ($valA < $valB ? -1 : 1) * $dir;
        });

        return $recapData;
    }

    /**
     * Paginate an array in memory (Legacy / Fallback).
     *
     * @return array{data: array, totalPages: int, totalItems: int}
     */
    public function paginate(array $data, int $page, int $perPage): array
    {
        $totalItems = count($data);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page       = min(max(1, $page), $totalPages);
        $offset     = ($page - 1) * $perPage;

        return [
            'data'       => array_slice($data, $offset, $perPage),
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
        ];
    }
}
