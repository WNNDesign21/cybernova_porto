<?php

namespace App\Services;

use App\Models\SalesSummary;
use App\Models\Expense;

use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialLedgerService
{
    public function __construct(protected FinancialReportService $report) {}

    /**
     * Build ledger (buku besar) entries and compute running balance.
     *
     * @return array{entries: array, beginningBalance: float, currentBalance: float, totalOutflow: float, totalIpos: float, totalOtomax: float, totalTarikTunai: float, totalLain: float, count: int}
     */
    public function getLedgerData(
        string $period,
        int    $year,
        Carbon $startDate,
        Carbon $endDate,
        int    $filterFromMonth,
        int    $filterFromYear,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null,
        string $ledgerSearch = '',
        string $ledgerType = 'all',
        int    $ledgerPage = 1,
        int    $perPage = 50
    ): array {
        $ledgerEntries = [];

        // 1. Sales inflows (Optimized with manual joins to get lightweight stdClass objects)
        $qRawSales = DB::table('sales_summaries')
            ->join('outlets', 'sales_summaries.outlet_id', '=', 'outlets.id')
            ->leftJoin('employees', 'sales_summaries.employee_id', '=', 'employees.id')
            ->leftJoin('users', 'employees.user_id', '=', 'users.id')
            ->whereBetween('sales_summaries.date', [$startDate->toDateString(), $endDate->toDateString()]);

        if ($outletId) {
            if (is_array($outletId)) {
                $qRawSales->whereIn('sales_summaries.outlet_id', $outletId);
            } else {
                $qRawSales->where('sales_summaries.outlet_id', $outletId);
            }
        }
        if ($departmentId) {
            $qRawSales->whereExists(function ($query) use ($departmentId) {
                $query->select(DB::raw(1))
                    ->from('positions')
                    ->whereColumn('positions.id', 'employees.position_id')
                    ->where('positions.department_id', $departmentId);
            });
        }
        if ($positionId) {
            $qRawSales->where('employees.position_id', $positionId);
        }

        $rawSales = $qRawSales->select([
            'sales_summaries.id',
            'sales_summaries.date',
            'sales_summaries.total_laba',
            'outlets.code as outlet_code',
            'outlets.name as outlet_name',
            'sales_summaries.outlet_id',
            'employees.employee_code',
            'users.name as user_name'
        ])->get();

        // Ambil semua detail breakdown penjualan langsung dari tabel item berdasarkan filter tanggal laporannya
        $rawItems = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select([
                'daily_sales_reports.date as report_date',
                'daily_sales_items.outlet_id',
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.laba ELSE 0.0 END) as ipos_laba"),
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.laba ELSE 0.0 END) as otomax_laba"),
                DB::raw("SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.laba ELSE 0.0 END) as tarik_tunai_laba")
            ])
            ->groupBy('daily_sales_reports.date', 'daily_sales_items.outlet_id')
            ->get();

        $outletBreakdowns = [];
        foreach ($rawItems as $item) {
            $dateStr = $item->report_date instanceof Carbon ? $item->report_date->toDateString() : Carbon::parse($item->report_date)->toDateString();
            $key = $dateStr . '_' . $item->outlet_id;

            $outletBreakdowns[$key] = [
                'ipos_laba' => (float) $item->ipos_laba,
                'otomax_laba' => (float) $item->otomax_laba,
                'tarik_tunai_laba' => (float) $item->tarik_tunai_laba,
            ];
        }

        // Hitung jumlah karyawan per outlet per tanggal untuk pembagian rata
        $outletEmpCounts = [];
        foreach ($rawSales as $sale) {
            $dateStr = $sale->date instanceof Carbon ? $sale->date->toDateString() : Carbon::parse($sale->date)->toDateString();
            $key = $dateStr . '_' . $sale->outlet_id;
            $outletEmpCounts[$key] = ($outletEmpCounts[$key] ?? 0) + 1;
        }

        foreach ($rawSales as $sale) {
            $empCode  = strtolower(trim($sale->employee_code ?? ''));
            $dateStr  = $sale->date instanceof Carbon ? $sale->date->toDateString() : Carbon::parse($sale->date)->toDateString();
            
            $outletKey = $dateStr . '_' . $sale->outlet_id;
            $bd = $outletBreakdowns[$outletKey] ?? null;
            $empCount = $outletEmpCounts[$outletKey] ?? 1;

            // Bagi rata porsi laba per outlet kepada setiap karyawan aktif yang terdaftar di SalesSummary
            $iposVal       = $bd ? (float) ($bd['ipos_laba'] / $empCount) : 0.0;
            $otomaxVal     = $bd ? (float) ($bd['otomax_laba'] / $empCount) : 0.0;
            $tarikTunaiVal = $bd ? (float) ($bd['tarik_tunai_laba'] / $empCount) : 0.0;
            
            // Laba lain terisi jika breakdown penunjang lainnya kosong
            $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

            $ledgerEntries[] = [
                'date'               => $dateStr,
                'type'               => 'inflow',
                'category'           => 'Penerimaan Penjualan',
                'reference'          => 'SALES-' . $sale->outlet_code,
                'description'        => 'Omzet Harian Outlet ' . $sale->outlet_name,
                'amount'             => $iposVal + $otomaxVal + $tarikTunaiVal + $lainVal,
                'ipos_amount'        => $iposVal,
                'otomax_amount'      => $otomaxVal,
                'tarik_tunai_amount' => $tarikTunaiVal,
                'lain_amount'        => $lainVal,
                'requester_name'     => $sale->user_name ?? $sale->employee_code ?? '-',
                'brand_and_category' => 'OMSET',
                'allocation'         => $sale->outlet_name,
                'sale_summary_id'    => $sale->id,
                'outlet_id'          => $sale->outlet_id,
                'outlet_code'        => $sale->outlet_code,
            ];
        }

        // 2. Expense outflows (Optimized with manual joins for lightweight stdClass objects)
        $qRawExpenses = DB::table('expenses')
            ->leftJoin('outlets', 'expenses.outlet_id', '=', 'outlets.id')
            ->leftJoin('employees', 'expenses.employee_id', '=', 'employees.id')
            ->leftJoin('users', 'employees.user_id', '=', 'users.id')
            ->where('expenses.status', 'paid')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween(DB::raw('DATE(COALESCE(expenses.paid_at, expenses.date))'), [$startDate->toDateString(), $endDate->toDateString()]);
            });

        if ($outletId) {
            if (is_array($outletId)) {
                $qRawExpenses->whereIn('expenses.outlet_id', $outletId);
            } else {
                $qRawExpenses->where('expenses.outlet_id', $outletId);
            }
        }
        if ($departmentId) {
            $qRawExpenses->whereExists(function ($query) use ($departmentId) {
                $query->select(DB::raw(1))
                    ->from('positions')
                    ->whereColumn('positions.id', 'employees.position_id')
                    ->where('positions.department_id', $departmentId);
            });
        }
        if ($positionId) {
            $qRawExpenses->where('employees.position_id', $positionId);
        }

        $rawExpenses = $qRawExpenses->select([
            'expenses.id',
            'expenses.date',
            'expenses.category_id',
            'expenses.ipos_transaction_no',
            'expenses.description',
            'expenses.amount',
            'expenses.evidence_img',
            'expenses.payment_method',
            'expenses.brand_code',
            'expenses.category_code',
            'expenses.cost_center',
            'outlets.name as outlet_name',
            'users.name as user_name'
        ])->get();

        foreach ($rawExpenses as $expense) {
            $brandCat = [];
            if ($expense->brand_code) $brandCat[] = $expense->brand_code;
            if ($expense->category_code) $brandCat[] = $expense->category_code;
            $brandCatStr = !empty($brandCat) ? implode(' - ', $brandCat) : str_replace('_', ' ', $expense->category_id);

            $dateStr = $expense->date instanceof Carbon ? $expense->date->toDateString() : Carbon::parse($expense->date)->toDateString();

            $ledgerEntries[] = [
                'date'               => $dateStr,
                'type'               => 'outflow',
                'category'           => str_replace('_', ' ', $expense->category_id),
                'reference'          => $expense->ipos_transaction_no ?: 'EXP-' . $expense->id,
                'description'        => $expense->description ?: 'Pengeluaran operasional',
                'amount'             => (float) $expense->amount,
                'evidence_img'       => $expense->evidence_img,
                'payment_method'     => $expense->payment_method,
                'ipos_amount'        => 0.0,
                'otomax_amount'      => 0.0,
                'tarik_tunai_amount' => 0.0,
                'lain_amount'        => 0.0,
                'requester_name'     => $expense->user_name ?? '-',
                'brand_and_category' => $brandCatStr,
                'allocation'         => $expense->cost_center ?: ($expense->outlet_name ?? '-'),
            ];
        }

        // [Payroll diisolasi: tidak masuk ke Buku Besar. Pencatatan gaji dilakukan via modul Expense/Beban Merek.]

        // Sort chronologically
        usort($ledgerEntries, fn ($a, $b) => strcmp($a['date'], $b['date']));

        // Calculate beginning balance
        $histInflow = SalesSummary::where('date', '<', $startDate->toDateString());
        if ($outletId) {
            if (is_array($outletId)) {
                $histInflow->whereIn('outlet_id', $outletId);
            } else {
                $histInflow->where('outlet_id', $outletId);
            }
        }
        if ($departmentId) { $histInflow->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId)); }
        if ($positionId)   { $histInflow->whereHas('employee', fn ($q) => $q->where('position_id', $positionId)); }
        $totalHistInflow = (float) $histInflow->sum('total_laba');

        $histExpenses = Expense::where('status', 'paid')->where('date', '<', $startDate->toDateString());
        if ($outletId) {
            if (is_array($outletId)) {
                $histExpenses->whereIn('outlet_id', $outletId);
            } else {
                $histExpenses->where('outlet_id', $outletId);
            }
        }
        if ($departmentId) { $histExpenses->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId)); }
        if ($positionId)   { $histExpenses->whereHas('employee', fn ($q) => $q->where('position_id', $positionId)); }
        $totalHistExpenses = (float) $histExpenses->sum('amount');

        // [Payroll diisolasi: tidak dikurangi dari saldo awal kas]
        $beginningBalance = $totalHistInflow - $totalHistExpenses;

        // Compute running balance
        $currentBalance = $beginningBalance;
        foreach ($ledgerEntries as &$entry) {
            $currentBalance += $entry['type'] === 'inflow' ? $entry['amount'] : -$entry['amount'];
            $entry['balance'] = $currentBalance;
        }
        unset($entry);

        // Apply search / type filters
        $search         = strtolower(trim($ledgerSearch));
        $filteredLedger = [];
        foreach ($ledgerEntries as $entry) {
            if (!empty($search)) {
                $match = str_contains(strtolower($entry['reference']), $search)
                      || str_contains(strtolower($entry['description']), $search)
                      || str_contains(strtolower($entry['category']), $search);
                if (!$match) continue;
            }
            if ($ledgerType !== 'all' && $entry['type'] !== $ledgerType) continue;
            $filteredLedger[] = $entry;
        }

        // Totals
        $totalOutflow = $totalIpos = $totalOtomax = $totalTarikTunai = $totalLain = 0.0;
        foreach ($filteredLedger as $entry) {
            if ($entry['type'] === 'outflow') $totalOutflow += $entry['amount'];
            $totalIpos       += $entry['ipos_amount']        ?? 0.0;
            $totalOtomax     += $entry['otomax_amount']      ?? 0.0;
            $totalTarikTunai += $entry['tarik_tunai_amount'] ?? 0.0;
            $totalLain       += $entry['lain_amount']        ?? 0.0;
        }

        // Newest-first + paginate in memory
        $filteredLedger = array_reverse($filteredLedger);
        $total          = count($filteredLedger);
        $maxPage        = max(1, (int) ceil($total / $perPage));
        $page           = min($ledgerPage, $maxPage);
        $filteredLedger = array_slice($filteredLedger, ($page - 1) * $perPage, $perPage);

        return [
            'entries'          => $filteredLedger,
            'beginningBalance' => $beginningBalance,
            'histInflow'       => $totalHistInflow,
            'histExpenses'     => $totalHistExpenses,
            'histPayroll'      => 0.0,
            'currentBalance'   => $currentBalance,
            'totalOutflow'     => $totalOutflow,
            'totalIpos'        => $totalIpos,
            'totalOtomax'      => $totalOtomax,
            'totalTarikTunai'  => $totalTarikTunai,
            'totalLain'        => $totalLain,
            'count'            => $total,
            'maxPage'          => $maxPage,
        ];
    }

    /**
     * Get detailed historical records for beginning balance modal (On-Demand).
     */
    public function getBeginningBalanceHistoryDetails(
        string $period,
        int    $year,
        Carbon $startDate,
        int    $filterFromMonth,
        int    $filterFromYear,
        $outletId = null,
        ?int   $departmentId = null,
        ?int   $positionId = null
    ): array {
        // Registered codes lookup
        $registeredCodes = \App\Models\Employee::whereNotNull('employee_code')
            ->pluck('employee_code')
            ->map(fn ($c) => strtolower(trim($c)))
            ->flip()
            ->toArray();

        // 1. Sales Records
        $histSalesQuery = SalesSummary::where('date', '<', $startDate->toDateString())
            ->with(['outlet', 'employee.user'])
            ->orderBy('date', 'desc');

        if ($outletId) {
            if (is_array($outletId)) {
                $histSalesQuery->whereIn('outlet_id', $outletId);
            } else {
                $histSalesQuery->where('outlet_id', $outletId);
            }
        }
        if ($departmentId) { $histSalesQuery->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId)); }
        if ($positionId)   { $histSalesQuery->whereHas('employee', fn ($q) => $q->where('position_id', $positionId)); }
        $histSalesRecords = $histSalesQuery->limit(50)->get();

        // Breakdowns
        $histSalesDates = $histSalesRecords->pluck('date')->map(fn($d) => $d->toDateString())->unique()->toArray();
        $histBreakdowns = [];
        $histFilenames = [];

        if (!empty($histSalesDates)) {
            $rawFilenames = \DB::table('daily_sales_reports')
                ->whereIn('date', $histSalesDates)
                ->select('date', 'filename')
                ->get()
                ->groupBy(function($r) {
                    return $r->date instanceof Carbon ? $r->date->toDateString() : Carbon::parse($r->date)->toDateString();
                });
            
            foreach ($rawFilenames as $dateKey => $reports) {
                $histFilenames[$dateKey] = $reports->pluck('filename')->unique()->implode(', ');
            }

            $histReports = \DB::table('daily_sales_reports')
                ->whereIn('date', $histSalesDates)
                ->select('id', 'date')
                ->get();
            $histReportIds = $histReports->pluck('id')->toArray();
            $histReportDates = $histReports->pluck('date', 'id')->map(function($d) {
                return $d instanceof Carbon ? $d->toDateString() : Carbon::parse($d)->toDateString();
            })->toArray();

            if (!empty($histReportIds)) {
                $histMissingReportIds = [];
                $histCachedBreakdowns = [];

                foreach ($histReportIds as $id) {
                    $cached = \Illuminate\Support\Facades\Cache::get("ledger_breakdown_rep_{$id}");
                    if ($cached !== null) {
                        $histCachedBreakdowns[$id] = $cached;
                    } else {
                        $histMissingReportIds[] = $id;
                    }
                }

                if (!empty($histMissingReportIds)) {
                    $histRawBreakdowns = DailySalesItem::whereIn('daily_sales_report_id', $histMissingReportIds)
                        ->select(
                            'daily_sales_report_id',
                            'sales_code',
                            DB::raw("SUM(CASE WHEN type = 'IPOS_FINANCE' THEN laba ELSE 0.0 END) as ipos_laba"),
                            DB::raw("SUM(CASE WHEN type = 'TRXX' THEN laba ELSE 0.0 END) as otomax_laba"),
                            DB::raw("SUM(CASE WHEN type = 'TARIK_TUNAI' THEN laba ELSE 0.0 END) as tarik_tunai_laba")
                        )
                        ->groupBy('daily_sales_report_id', 'sales_code')
                        ->get()
                        ->groupBy('daily_sales_report_id');

                    foreach ($histMissingReportIds as $id) {
                        $items = $histRawBreakdowns->get($id) ? $histRawBreakdowns->get($id)->toArray() : [];
                        \Illuminate\Support\Facades\Cache::put("ledger_breakdown_rep_{$id}", $items, now()->addDays(30));
                        $histCachedBreakdowns[$id] = $items;
                    }
                }

                foreach ($histCachedBreakdowns as $id => $items) {
                    $dateStr = $histReportDates[$id] ?? null;
                    if (!$dateStr) continue;

                    foreach ($items as $item) {
                        $origCode = strtolower(trim($item['sales_code']));
                        $empCode = isset($registeredCodes[$origCode]) ? $origCode : 'ms000';
                        $key = $dateStr . '_' . $empCode;

                        if (!isset($histBreakdowns[$key])) {
                            $histBreakdowns[$key] = ['ipos_laba' => 0.0, 'otomax_laba' => 0.0, 'tarik_tunai_laba' => 0.0];
                        }
                        $histBreakdowns[$key]['ipos_laba']       += (float) $item['ipos_laba'];
                        $histBreakdowns[$key]['otomax_laba']      += (float) $item['otomax_laba'];
                        $histBreakdowns[$key]['tarik_tunai_laba'] += (float) $item['tarik_tunai_laba'];
                    }
                }
            }
        }

        $histInflowDetails = [];
        foreach ($histSalesRecords as $sale) {
            $empCode  = strtolower(trim($sale->employee->employee_code ?? ''));
            $key      = $sale->date->toDateString() . '_' . $empCode;
            $bd       = $histBreakdowns[$key] ?? null;

            $iposVal       = $bd ? (float) $bd['ipos_laba']        : 0.0;
            $otomaxVal     = $bd ? (float) $bd['otomax_laba']      : 0.0;
            $tarikTunaiVal = $bd ? (float) $bd['tarik_tunai_laba'] : 0.0;
            $lainVal       = ($iposVal == 0 && $otomaxVal == 0 && $tarikTunaiVal == 0) ? (float) $sale->total_laba : 0.0;

            $dateStr = $sale->date->toDateString();
            $filenames = $histFilenames[$dateStr] ?? 'Input Manual/Lainnya';

            $histInflowDetails[] = [
                'date'        => $dateStr,
                'outlet_name' => $sale->outlet->name ?? 'Cabang',
                'ipos'        => $iposVal,
                'otomax'      => $otomaxVal,
                'tarik_tunai' => $tarikTunaiVal,
                'lain'        => $lainVal,
                'total'       => $sale->total_laba,
                'filenames'   => $filenames,
            ];
        }

        // 2. Expenses Records
        $histExpensesQuery = Expense::where('status', 'approved')->where('date', '<', $startDate->toDateString())
            ->with(['outlet', 'employee.user'])
            ->orderBy('date', 'desc');

        if ($outletId) {
            if (is_array($outletId)) {
                $histExpensesQuery->whereIn('outlet_id', $outletId);
            } else {
                $histExpensesQuery->where('outlet_id', $outletId);
            }
        }
        if ($departmentId) { $histExpensesQuery->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId)); }
        if ($positionId)   { $histExpensesQuery->whereHas('employee', fn ($q) => $q->where('position_id', $positionId)); }
        $histExpensesList = $histExpensesQuery->limit(50)->get();

        $histExpenseDetails = [];
        foreach ($histExpensesList as $exp) {
            $histExpenseDetails[] = [
                'date'        => $exp->date,
                'outlet_name' => $exp->outlet->name ?? 'Cabang',
                'notes'       => $exp->description ?? 'Pengeluaran',
                'amount'      => $exp->amount,
            ];
        }

        // 3. Payroll Records
        $histPayroll = Payroll::query();
        if ($period === 'date') {
            $histPayroll->where('created_at', '<', $startDate->toDateString());
        } elseif ($period === 'monthly') {
            $histPayroll->where(function ($q) use ($year, $filterFromMonth) {
                $q->where('year', '<', $year)
                  ->orWhere(function ($sub) use ($year, $filterFromMonth) {
                      $sub->where('year', $year)->where('month', '<', $filterFromMonth);
                  });
            });
        } elseif ($period === 'yearly') {
            $histPayroll->where('year', '<', $filterFromYear);
        }

        if ($outletId) {
            if (is_array($outletId)) {
                $histPayroll->whereHas('employee', fn ($q) => $q->whereIn('outlet_id', $outletId));
            } else {
                $histPayroll->whereHas('employee', fn ($q) => $q->where('outlet_id', $outletId));
            }
        }
        if ($departmentId) { $histPayroll->whereHas('employee.position', fn ($q) => $q->where('department_id', $departmentId)); }
        if ($positionId)   { $histPayroll->whereHas('employee', fn ($q) => $q->where('position_id', $positionId)); }

        $histPayrollList = $histPayroll->with('employee.user')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(50)
            ->get();

        $histPayrollDetails = [];
        foreach ($histPayrollList as $pay) {
            $histPayrollDetails[] = [
                'date'        => "{$pay->year}-" . str_pad($pay->month, 2, '0', STR_PAD_LEFT) . "-01",
                'emp_name'    => $pay->employee->user->name ?? 'Staff',
                'net_pay'     => $pay->net_pay,
            ];
        }

        return [
            'histInflowDetails'  => $histInflowDetails,
            'histExpenseDetails' => $histExpenseDetails,
            'histPayrollDetails' => $histPayrollDetails,
        ];
    }
}
