<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Outlet;
use App\Models\SalesSummary;
use App\Models\Expense;
use App\Models\Department;
use App\Models\Position;
use Carbon\Carbon;

new class extends Component
{
    public $selectedOutletId = null;
    public $showLabaDetail = false;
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

    // Filters for outlet list
    public $outletSearch = '';
    public $outletSort = 'code_asc';
    public $outletFilterStatus = 'all';
    public $outletAchievementFilter = 'all';

    // Data Awal untuk grafik
    public $initialPulseDates = [];
    public $initialPulseSales = [];
    public $initialPulseExpenses = [];
    public $top5Names = [];
    public $top5Sales = [];

    public function mount()
    {
        $this->selectedMonth = (int) Carbon::now()->month;
        $this->selectedYear = (int) Carbon::now()->year;
        $maxSalesDate = SalesSummary::max('date');
        $this->selectedDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->format('Y-m-d') : Carbon::today()->format('Y-m-d');

        $this->filterFromDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->startOfMonth()->format('Y-m-d') : Carbon::today()->startOfMonth()->format('Y-m-d');
        $this->filterToDate = $this->selectedDate;
        $this->filterFromMonth = (int) ($maxSalesDate ? Carbon::parse($maxSalesDate)->month : Carbon::now()->month);
        $this->filterToMonth = (int) ($maxSalesDate ? Carbon::parse($maxSalesDate)->month : Carbon::now()->month);
        $this->filterFromYear = (int) ($maxSalesDate ? Carbon::parse($maxSalesDate)->year : Carbon::now()->year) - 2;
        $this->filterToYear = (int) ($maxSalesDate ? Carbon::parse($maxSalesDate)->year : Carbon::now()->year);

        $this->selectedOutletId = null;
        $this->calculateInitialData();
    }

    public function calculateInitialData()
    {
        $this->updateTop5Chart();
        $this->updatePulseChart();
    }

    public function updatedPeriod() { $this->updateTop5Chart(); $this->updatePulseChart(); }
    public function updatedSelectedMonth() { $this->updateTop5Chart(); $this->updatePulseChart(); }
    public function updatedSelectedYear() { $this->updateTop5Chart(); $this->updatePulseChart(); }
    public function updatedFilterFromDate() { $this->calculateInitialData(); }
    public function updatedFilterToDate() { $this->calculateInitialData(); }
    public function updatedFilterFromMonth() { $this->calculateInitialData(); }
    public function updatedFilterToMonth() { $this->calculateInitialData(); }
    public function updatedFilterFromYear() { $this->calculateInitialData(); }
    public function updatedFilterToYear() { $this->calculateInitialData(); }
    public function updatedSelectedDepartmentId() { $this->selectedPositionId = null; $this->calculateInitialData(); }
    public function updatedSelectedPositionId() { $this->calculateInitialData(); }
    public function updatedSelectedDate() { $this->calculateInitialData(); }
    public function updatedSelectedOutletId() { $this->calculateInitialData(); }
    public function updatedOutletAchievementFilter() { $this->updateTop5Chart(); $this->updatePulseChart(); }

    public function updateTop5Chart()
    {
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

            if ($this->outletAchievementFilter === 'ipos') {
                $qSales->where('daily_sales_items.type', 'IPOS_FINANCE');
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $qSales->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $qSales->where('daily_sales_items.type', 'TARIK_TUNAI');
            }

            $salesByOutlet = $qSales->selectRaw("daily_sales_items.outlet_id as actual_outlet_id, SUM(daily_sales_items.amount) as total")
                ->groupBy('actual_outlet_id')
                ->pluck('total', 'actual_outlet_id')
                ->toArray();

            $salesData = [];
            foreach ($salesByOutlet as $outId => $total) {
                if ($outId) {
                    $salesData[$outId] = (float) $total;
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
            $qSales->when($this->selectedDepartmentId, fn($q) => $q->whereIn('employee_id', fn($sub) => $sub->select('id')->from('employees')->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId))))
                   ->when($this->selectedPositionId, fn($q) => $q->whereIn('employee_id', fn($sub) => $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId)));
            
            $salesData = $qSales->select('outlet_id')->selectRaw('SUM(total_amount) as total_sales')->groupBy('outlet_id')->pluck('total_sales', 'outlet_id')->toArray();
        }

        $outlets = Outlet::all()->map(function ($outlet) use ($salesData) {
            $outlet->monthly_sales = (float) ($salesData[$outlet->id] ?? 0.0);
            return $outlet;
        });

        $top5 = $outlets->sortByDesc('monthly_sales')->take(5)->values();
        $this->top5Names = $top5->pluck('name')->toArray();
        $this->top5Sales = $top5->pluck('monthly_sales')->toArray();
        $this->dispatch('update-top5', names: $this->top5Names, sales: $this->top5Sales);
    }

    public function updatePulseChart()
    {
        $chartDates = []; $chartSales = []; $chartExpenses = [];

        $applyFilter = function($q) {
            $q->when($this->selectedDepartmentId, fn($q) => $q->whereIn('employee_id', fn($sub) => $sub->select('id')->from('employees')->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId))))
              ->when($this->selectedPositionId, fn($q) => $q->whereIn('employee_id', fn($sub) => $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId)));
        };

        $getSalesForRange = function($startDateStr, $endDateStr) use ($applyFilter) {
            if ($this->outletAchievementFilter !== 'all') {
                $salesQuery = \App\Models\DailySalesItem::query()
                    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                    ->whereBetween('daily_sales_reports.date', [$startDateStr, $endDateStr]);

                if ($this->outletAchievementFilter === 'ipos') {
                    $salesQuery->where('daily_sales_items.type', 'IPOS_FINANCE');
                } elseif ($this->outletAchievementFilter === 'otomax') {
                    $salesQuery->where('daily_sales_items.type', 'TRXX');
                } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                    $salesQuery->where('daily_sales_items.type', 'TARIK_TUNAI');
                }

                if ($this->selectedOutletId) {
                    $allowedCodes = \App\Models\Employee::where('outlet_id', $this->selectedOutletId)
                        ->whereNotNull('employee_code')
                        ->pluck('employee_code')
                        ->toArray();
                    $salesQuery->whereIn('daily_sales_items.sales_code', $allowedCodes);
                }

                if ($this->selectedDepartmentId || $this->selectedPositionId) {
                    $allowedCodes2 = \App\Models\Employee::whereNotNull('employee_code')
                        ->when($this->selectedDepartmentId, fn($sub) => $sub->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)))
                        ->when($this->selectedPositionId, fn($sub) => $sub->where('position_id', $this->selectedPositionId))
                        ->pluck('employee_code')
                        ->toArray();
                    $salesQuery->whereIn('daily_sales_items.sales_code', $allowedCodes2);
                }

                return $salesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->toDateString())->map(fn($g) => $g->sum('amount'));
            } else {
                $salesQuery = SalesSummary::whereBetween('date', [$startDateStr, $endDateStr]);
                if ($this->selectedOutletId) {
                    $salesQuery->where('outlet_id', $this->selectedOutletId);
                }
                $applyFilter($salesQuery);
                return $salesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->toDateString())->map(fn($g) => $g->sum('total_amount'));
            }
        };

        if ($this->period === 'monthly') {
            $startDate = Carbon::create((int)$this->selectedYear, (int)$this->filterFromMonth, 1)->startOfMonth();
            $endDate = Carbon::create((int)$this->selectedYear, (int)$this->filterToMonth, 1)->endOfMonth();
            if ($startDate->isCurrentMonth()) { $endDate = now(); }

            $expensesQuery = Expense::where('status', 'approved')->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
            if ($this->selectedOutletId) {
                $expensesQuery->where('outlet_id', $this->selectedOutletId);
            }
            $applyFilter($expensesQuery);

            $sales = $getSalesForRange($startDate->toDateString(), $endDate->toDateString());
            $expenses = $expensesQuery->get()->groupBy(fn($item) => Carbon::parse($item->date)->toDateString())->map(fn($g) => $g->sum('amount'));

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();
                $chartDates[] = $date->format('d M');
                $chartSales[] = (float) ($sales->get($dateStr) ?? 0);
                $chartExpenses[] = (float) ($expenses->get($dateStr) ?? 0);
            }
        } elseif ($this->period === 'yearly') {
            $expensesQuery = Expense::where('status', 'approved')->whereBetween('date', [Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString(), Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString()]);
            if ($this->selectedOutletId) {
                $expensesQuery->where('outlet_id', $this->selectedOutletId);
            }
            $applyFilter($expensesQuery);

            $sales = $getSalesForRange(Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString(), Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString());
            $salesByYear = $sales->groupBy(fn($val, $key) => Carbon::parse($key)->year)->map(fn($g) => $g->sum());
            $expensesByYear = $expensesQuery->get()->groupBy(fn($i) => Carbon::parse($i->date)->year)->map(fn($g) => $g->sum('amount'));

            for ($y = (int)$this->filterFromYear; $y <= (int)$this->filterToYear; $y++) {
                $chartDates[] = (string) $y;
                $chartSales[] = (float) ($salesByYear->get($y) ?? 0);
                $chartExpenses[] = (float) ($expensesByYear->get($y) ?? 0);
            }
        } elseif ($this->period === 'date') {
            $startDate = Carbon::parse($this->filterFromDate);
            $endDate = Carbon::parse($this->filterToDate);
            $expensesQuery = Expense::where('status', 'approved')->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
            if ($this->selectedOutletId) {
                $expensesQuery->where('outlet_id', $this->selectedOutletId);
            }
            $applyFilter($expensesQuery);

            $sales = $getSalesForRange($startDate->toDateString(), $endDate->toDateString());
            $expenses = $expensesQuery->get()->groupBy(fn($i) => Carbon::parse($i->date)->toDateString())->map(fn($g) => $g->sum('amount'));

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $chartDates[] = $date->format('d M');
                $chartSales[] = (float) ($sales->get($date->toDateString()) ?? 0);
                $chartExpenses[] = (float) ($expenses->get($date->toDateString()) ?? 0);
            }
        } else {
            $expensesQuery = Expense::where('status', 'approved');
            if ($this->selectedOutletId) {
                $expensesQuery->where('outlet_id', $this->selectedOutletId);
            }
            $applyFilter($expensesQuery);

            $sales = $getSalesForRange(now()->subYears(4)->startOfYear()->toDateString(), now()->endOfYear()->toDateString());
            $salesByYear = $sales->groupBy(fn($val, $key) => Carbon::parse($key)->year)->map(fn($g) => $g->sum());
            $expensesByYear = $expensesQuery->get()->groupBy(fn($i) => Carbon::parse($i->date)->year)->map(fn($g) => $g->sum('amount'));

            for ($y = now()->year - 4; $y <= now()->year; $y++) {
                $chartDates[] = (string) $y;
                $chartSales[] = (float) ($salesByYear->get($y) ?? 0);
                $chartExpenses[] = (float) ($expensesByYear->get($y) ?? 0);
            }
        }

        $this->initialPulseDates = $chartDates;
        $this->initialPulseSales = $chartSales;
        $this->initialPulseExpenses = $chartExpenses;
        $this->dispatch('update-pulse', dates: $chartDates, sales: $chartSales, expenses: $chartExpenses);
    }

    public function selectOutlet($id)
    {
        $this->selectedOutletId = $id;
        $this->updatePulseChart();
    }

    public function downloadExcel()
    {
        $data = $this->with();
        $performance = $data['outletPerformance'];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Performance Outlet');

        // Headers
        $headers = [
            'A1' => 'Kode Outlet',
            'B1' => 'Nama Outlet',
            'C1' => 'Omset IPOS',
            'D1' => 'Omset OTOMAX',
            'E1' => 'Omset TARIK TUNAI',
            'F1' => 'Total Omset',
            'G1' => 'Target',
            'H1' => 'Selisih',
        ];
        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Style header row
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'], // Indigo
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A1:H1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $rowNum = 2;
        $totalIpos = 0;
        $totalOtomax = 0;
        $totalTarikTunai = 0;
        $totalTotal = 0;
        $totalTarget = 0;
        $totalDiff = 0;

        foreach ($performance as $perf) {
            $sheet->setCellValue('A' . $rowNum, $perf['outlet']->code);
            $sheet->setCellValue('B' . $rowNum, $perf['outlet']->name);
            $sheet->setCellValue('C' . $rowNum, $perf['ipos']);
            $sheet->setCellValue('D' . $rowNum, $perf['otomax']);
            $sheet->setCellValue('E' . $rowNum, $perf['tarik_tunai']);
            $sheet->setCellValue('F' . $rowNum, $perf['total']);
            $sheet->setCellValue('G' . $rowNum, $perf['target']);
            $sheet->setCellValue('H' . $rowNum, $perf['diff']);

            $totalIpos += $perf['ipos'];
            $totalOtomax += $perf['otomax'];
            $totalTarikTunai += $perf['tarik_tunai'];
            $totalTotal += $perf['total'];
            $totalTarget += $perf['target'];
            $totalDiff += $perf['diff'];

            $rowNum++;
        }

        // Write Total row
        $sheet->setCellValue('A' . $rowNum, 'TOTAL');
        $sheet->setCellValue('B' . $rowNum, '');
        $sheet->setCellValue('C' . $rowNum, $totalIpos);
        $sheet->setCellValue('D' . $rowNum, $totalOtomax);
        $sheet->setCellValue('E' . $rowNum, $totalTarikTunai);
        $sheet->setCellValue('F' . $rowNum, $totalTotal);
        $sheet->setCellValue('G' . $rowNum, $totalTarget);
        $sheet->setCellValue('H' . $rowNum, $totalDiff);

        // Style data cells & format numbers
        $sheet->getStyle('C2:H' . $rowNum)->getNumberFormat()->setFormatCode('"Rp"#,##0');
        
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
        $sheet->getStyle('A2:H' . $rowNum)->applyFromArray($borderStyle);

        // Style Total row
        $totalStyle = [
            'font' => [
                'bold' => true,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F1F5F9'], // Light Gray
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
                'bottom' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DOUBLE,
                    'color' => ['rgb' => '94A3B8'],
                ],
            ],
        ];
        $sheet->getStyle('A' . $rowNum . ':H' . $rowNum)->applyFromArray($totalStyle);
        $sheet->getRowDimension($rowNum)->setRowHeight(24);

        // Auto-fit columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Performance_Report_' . now()->format('Y-m-d') . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function with()
    {
        $today = Carbon::today();
        $y = (int) $this->selectedYear;

        $officeOutlet = \App\Models\Outlet::where('code', 'Office')->orWhere('name', 'like', '%office%')->first();
        $officeOutletId = $officeOutlet ? $officeOutlet->id : 49;

        $queryRevenue = SalesSummary::query();
        $queryExpenses = Expense::where('status', 'approved');

        if ($this->selectedOutletId) {
            if ((int)$this->selectedOutletId === (int)$officeOutletId) {
                // Office tidak boleh memiliki omset penjualan fisik
                $queryRevenue->whereRaw('1 = 0');
            } else {
                $queryRevenue->where('outlet_id', $this->selectedOutletId);
            }
            $queryExpenses->where('outlet_id', $this->selectedOutletId);
        } else {
            // Jika memilih Semua Cabang, kecualikan omset bawaan Office agar tidak terjadi double counting/omset buatan
            $queryRevenue->where('outlet_id', '!=', $officeOutletId);
        }

        if ($this->period === 'monthly') {
            $startDate = Carbon::create($y, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($y, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
            $queryRevenue->whereBetween('date', [$startDate, $endDate]);
            $queryExpenses->whereBetween('date', [$startDate, $endDate]);
        } elseif ($this->period === 'yearly') {
            $startDate = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
            $endDate = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
            $queryRevenue->whereBetween('date', [$startDate, $endDate]);
            $queryExpenses->whereBetween('date', [$startDate, $endDate]);
        } elseif ($this->period === 'date') {
            $queryRevenue->whereBetween('date', [$this->filterFromDate, $this->filterToDate]);
            $queryExpenses->whereBetween('date', [$this->filterFromDate, $this->filterToDate]);
        }

        $applyFilter = function($q) {
            $q->when($this->selectedDepartmentId, fn($q) => $q->whereIn('employee_id', fn($sub) => $sub->select('id')->from('employees')->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId))))
              ->when($this->selectedPositionId, fn($q) => $q->whereIn('employee_id', fn($sub) => $sub->select('id')->from('employees')->where('position_id', $this->selectedPositionId)));
        };

        $applyFilter($queryRevenue);
        $applyFilter($queryExpenses);

        $globalRevenue = $queryRevenue->sum('total_amount');
        $globalExpenses = $queryExpenses->sum('amount');
        $activeOutletsCount = Outlet::where('status', 'active')->count();

        // Calculate Laba Kotor (IPOS, OTOMAX, TARIK TUNAI) dynamically
        if ($this->period === 'monthly') {
            $qStart = Carbon::create($y, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString();
            $qEnd = Carbon::create($y, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString();
        } elseif ($this->period === 'yearly') {
            $qStart = Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString();
            $qEnd = Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString();
        } elseif ($this->period === 'date') {
            $qStart = $this->filterFromDate;
            $qEnd = $this->filterToDate;
        } else {
            $qStart = '2000-01-01';
            $qEnd = '2100-12-31';
        }

        $qDailySales = \App\Models\DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$qStart, $qEnd]);

        if ($this->selectedOutletId) {
            if ((int)$this->selectedOutletId === (int)$officeOutletId) {
                $qDailySales->whereRaw('1 = 0');
            } else {
                $qDailySales->where('daily_sales_items.outlet_id', $this->selectedOutletId);
            }
        }

        if ($this->selectedDepartmentId || $this->selectedPositionId) {
            $qDailySales->whereIn('daily_sales_items.sales_code', function($sub) {
                $sub->select('employee_code')
                    ->from('employees')
                    ->whereNotNull('employee_code');
                if ($this->selectedDepartmentId) {
                    $sub->join('positions', 'employees.position_id', '=', 'positions.id')
                        ->where('positions.department_id', $this->selectedDepartmentId);
                }
                if ($this->selectedPositionId) {
                    $sub->where('position_id', $this->selectedPositionId);
                }
            });
        }

        $aggregates = $qDailySales->selectRaw("
            SUM(CASE WHEN daily_sales_items.type = 'TARIK_TUNAI' THEN daily_sales_items.amount ELSE 0.0 END) as omset_tarik_tunai,
            SUM(CASE WHEN daily_sales_items.type = 'TRXX' THEN daily_sales_items.amount ELSE 0.0 END) as omset_otomax,
            SUM(CASE WHEN daily_sales_items.type = 'IPOS_FINANCE' THEN daily_sales_items.amount ELSE 0.0 END) as omset_ipos
        ")->first();

        $omsetTarikTunai = (float) ($aggregates->omset_tarik_tunai ?? 0.0);
        $omsetIpos = (float) ($aggregates->omset_ipos ?? 0.0);
        $omsetOtomax = (float) ($aggregates->omset_otomax ?? 0.0);
        $totalOmsetDetail = $omsetOtomax + $omsetIpos + $omsetTarikTunai;

        // Outlet sales data (for tiles and calculations)
        if ($this->outletAchievementFilter !== 'all') {
            $qDailySalesGroup = \App\Models\DailySalesItem::query()
                ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                ->whereBetween('daily_sales_reports.date', [$qStart, $qEnd]);

            if ($this->outletAchievementFilter === 'ipos') {
                $qDailySalesGroup->where('daily_sales_items.type', 'IPOS_FINANCE');
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $qDailySalesGroup->where('daily_sales_items.type', 'TRXX');
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $qDailySalesGroup->where('daily_sales_items.type', 'TARIK_TUNAI');
            }

            if ($this->selectedDepartmentId || $this->selectedPositionId) {
                $allowedCodes = \App\Models\Employee::whereNotNull('employee_code')
                    ->when($this->selectedDepartmentId, fn($sub) => $sub->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)))
                    ->when($this->selectedPositionId, fn($sub) => $sub->where('position_id', $this->selectedPositionId))
                    ->pluck('employee_code')
                    ->toArray();
                $qDailySalesGroup->whereIn('daily_sales_items.sales_code', $allowedCodes);
            }

            $salesByOutletData = $qDailySalesGroup->selectRaw("daily_sales_items.outlet_id as actual_outlet_id, SUM(daily_sales_items.amount) as total")
                ->groupBy('actual_outlet_id')
                ->pluck('total', 'actual_outlet_id')
                ->toArray();

            $outletSalesData = [];
            foreach ($salesByOutletData as $outId => $total) {
                if ($outId) {
                    $outletSalesData[$outId] = (float) $total;
                }
            }
        } else {
            $qSalesGroup = SalesSummary::query();
            if ($this->period === 'monthly') { $qSalesGroup->whereBetween('date', [Carbon::create($y, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString(), Carbon::create($y, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString()]); }
            elseif ($this->period === 'yearly') { $qSalesGroup->whereBetween('date', [Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString(), Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString()]); }
            elseif ($this->period === 'date') { $qSalesGroup->whereBetween('date', [$this->filterFromDate, $this->filterToDate]); }
            $applyFilter($qSalesGroup);

            $outletSalesData = $qSalesGroup->select('outlet_id')->selectRaw('SUM(total_amount) as total_sales')->groupBy('outlet_id')->pluck('total_sales', 'outlet_id')->toArray();
        }

        $startMonthString = Carbon::parse($qStart)->startOfMonth()->toDateString();
        $endMonthString = Carbon::parse($qEnd)->startOfMonth()->toDateString();
        $dbTargetsRaw = \App\Models\OutletTarget::whereBetween('target_month', [$startMonthString, $endMonthString])->get();

        $dbTargets = [];
        foreach ($dbTargetsRaw as $t) {
            if ($this->outletAchievementFilter === 'ipos') {
                $nominal = $t->target_ipos * (1 + $t->growth_ipos / 100);
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $nominal = $t->target_otomax * (1 + $t->growth_otomax / 100);
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $nominal = $t->target_tarik_tunai * (1 + $t->growth_tarik_tunai / 100);
            } else {
                $nominal = (($t->target_otomax * (1 + $t->growth_otomax / 100)) +
                            ($t->target_ipos * (1 + $t->growth_ipos / 100)) +
                            ($t->target_tarik_tunai * (1 + $t->growth_tarik_tunai / 100)));
            }
            $dbTargets[$t->outlet_id] = ($dbTargets[$t->outlet_id] ?? 0.0) + $nominal;
        }

        $outlets = Outlet::query()
            ->when($this->outletFilterStatus !== 'all', fn($q) => $q->where('status', $this->outletFilterStatus))
            ->when($this->outletSearch, fn($q) => $q->where(fn($q) => $q->where('code', 'like', '%' . $this->outletSearch . '%')->orWhere('name', 'like', '%' . $this->outletSearch . '%')))
            ->get()
            ->map(function ($outlet) use ($outletSalesData, $dbTargets, $qStart, $qEnd) {
                $sales = (float) ($outletSalesData[$outlet->id] ?? 0.0);
                
                $targetVal = $dbTargets[$outlet->id] ?? 0.0;

                $target = $targetVal > 0 ? $targetVal : 1;
                if ($this->period === 'yearly') $target *= 12;
                elseif ($this->period === 'all') $target = 1;
                $outlet->monthly_sales = $sales;
                $outlet->achievement_pct = $this->period === 'all' ? 100 : min(500, round(($sales / $target) * 100));
                return $outlet;
            });

        $sortMap = ['code_asc' => ['code','asc'], 'code_desc' => ['code','desc'], 'achievement_desc' => ['achievement_pct','desc'], 'achievement_asc' => ['achievement_pct','asc'], 'sales_desc' => ['monthly_sales','desc'], 'sales_asc' => ['monthly_sales','asc']];
        if (isset($sortMap[$this->outletSort])) {
            [$col, $dir] = $sortMap[$this->outletSort];
            $outlets = $dir === 'desc' ? $outlets->sortByDesc($col)->values() : $outlets->sortBy($col)->values();
        }

        // Calculate detailed performance per outlet
        $qDailySalesGroupDetail = \App\Models\DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereBetween('daily_sales_reports.date', [$qStart, $qEnd]);

        if ($this->selectedDepartmentId || $this->selectedPositionId) {
            $allowedCodes = \App\Models\Employee::whereNotNull('employee_code')
                ->when($this->selectedDepartmentId, fn($sub) => $sub->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)))
                ->when($this->selectedPositionId, fn($sub) => $sub->where('position_id', $this->selectedPositionId))
                ->pluck('employee_code')
                ->toArray();
            $qDailySalesGroupDetail->whereIn('daily_sales_items.sales_code', $allowedCodes);
        }

        $salesByCodeAndType = $qDailySalesGroupDetail->select('daily_sales_items.sales_code', 'daily_sales_items.type')
            ->selectRaw('SUM(daily_sales_items.amount) as total')
            ->groupBy('daily_sales_items.sales_code', 'daily_sales_items.type')
            ->get();

        $employeeOutletMap = \App\Models\Employee::whereNotNull('employee_code')
            ->pluck('outlet_id', 'employee_code')
            ->toArray();

        $outletPerformance = [];
        $activeOutletsQuery = Outlet::where('status', 'active');
        if ($this->selectedOutletId) {
            $activeOutletsQuery->where('id', $this->selectedOutletId);
        }
        foreach ($activeOutletsQuery->get() as $ot) {
            $outletPerformance[$ot->id] = [
                'outlet' => $ot,
                'ipos' => 0.0,
                'otomax' => 0.0,
                'tarik_tunai' => 0.0,
                'total' => 0.0,
                'target' => 0.0,
                'diff' => 0.0,
            ];
        }

        $officeOutletId = Outlet::where('code', 'OFFICE')->value('id') ?? array_key_first($outletPerformance);

        foreach ($salesByCodeAndType as $row) {
            $code = $row->sales_code;
            $type = $row->type;
            $total = (float)$row->total;
            $outletId = $employeeOutletMap[$code] ?? $officeOutletId;

            if (!isset($outletPerformance[$outletId])) {
                $outletId = $officeOutletId;
            }

            if (isset($outletPerformance[$outletId])) {
                if ($type === 'IPOS_FINANCE') {
                    $outletPerformance[$outletId]['ipos'] += $total;
                } elseif ($type === 'TRXX') {
                    $outletPerformance[$outletId]['otomax'] += $total;
                } elseif ($type === 'TARIK_TUNAI') {
                    $outletPerformance[$outletId]['tarik_tunai'] += $total;
                }
                $outletPerformance[$outletId]['total'] += $total;
            }
        }

        foreach ($outletPerformance as $outletId => &$perf) {
            $targetVal = $dbTargets[$outletId] ?? 0.0;
            if ($this->period === 'yearly') {
                $targetVal *= 12;
            }
            $perf['target'] = $targetVal;
            $perf['diff'] = $perf['total'] - $targetVal;
        }
        unset($perf);

        $selectedOutlet = null; $outletEmployees = []; $outletTodaySales = 0; $outletExpensesToday = 0; $outletSalesPeriod = 0; $outletExpensesPeriod = 0;

        if ($this->selectedOutletId) {
            $selectedOutlet = Outlet::with(['employees' => function($q) {
                $q->with(['user', 'position'])
                  ->when($this->selectedDepartmentId, fn($q) => $q->whereIn('position_id', fn($sp) => $sp->select('id')->from('positions')->where('department_id', $this->selectedDepartmentId)))
                  ->when($this->selectedPositionId, fn($q) => $q->where('position_id', $this->selectedPositionId));
            }])->find($this->selectedOutletId);

            if ($selectedOutlet) {
                $outletEmployees = $selectedOutlet->employees;

                $todayExpQ = Expense::where('status', 'approved')->where('outlet_id', $selectedOutlet->id);
                $this->period === 'date' ? $todayExpQ->whereDate('date', $this->selectedDate) : $todayExpQ->whereDate('date', $today);
                $outletExpensesToday = $todayExpQ->sum('amount');

                if ($this->outletAchievementFilter !== 'all') {
                    $todayStart = $this->period === 'date' ? Carbon::parse($this->selectedDate)->toDateString() : Carbon::today()->toDateString();
                    $allowedCodes = \App\Models\Employee::where('outlet_id', $selectedOutlet->id)
                        ->whereNotNull('employee_code')
                        ->pluck('employee_code')
                        ->toArray();

                    $qTodaySales = \App\Models\DailySalesItem::query()
                        ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                        ->whereDate('daily_sales_reports.date', $todayStart)
                        ->whereIn('daily_sales_items.sales_code', $allowedCodes);

                    if ($this->outletAchievementFilter === 'ipos') {
                        $qTodaySales->where('daily_sales_items.type', 'IPOS_FINANCE');
                    } elseif ($this->outletAchievementFilter === 'otomax') {
                        $qTodaySales->where('daily_sales_items.type', 'TRXX');
                    } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                        $qTodaySales->where('daily_sales_items.type', 'TARIK_TUNAI');
                    }
                    $outletTodaySales = (float) $qTodaySales->sum('daily_sales_items.amount');
                    $outletSalesPeriod = (float) ($outletSalesData[$selectedOutlet->id] ?? 0.0);
                } else {
                    if ((int)$selectedOutlet->id === (int)$officeOutletId) {
                        $outletTodaySales = 0.0;
                        $outletSalesPeriod = 0.0;
                    } else {
                        $todaySalesQ = SalesSummary::where('outlet_id', $selectedOutlet->id);
                        $this->period === 'date' ? $todaySalesQ->whereDate('date', $this->selectedDate) : $todaySalesQ->whereDate('date', $today);
                        $applyFilter($todaySalesQ);
                        $outletTodaySales = $todaySalesQ->sum('total_amount');

                        $qSales = SalesSummary::where('outlet_id', $selectedOutlet->id);
                        if ($this->period === 'monthly') { $qSales->whereBetween('date', [Carbon::create($y, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString(), Carbon::create($y, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString()]); }
                        elseif ($this->period === 'yearly') { $qSales->whereBetween('date', [Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString(), Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString()]); }
                        elseif ($this->period === 'date') { $qSales->whereBetween('date', [$this->filterFromDate, $this->filterToDate]); }
                        $applyFilter($qSales);
                        $outletSalesPeriod = $qSales->sum('total_amount');
                    }
                }

                $qExp = Expense::where('status', 'approved')->where('outlet_id', $selectedOutlet->id);
                if ($this->period === 'monthly') { $qExp->whereBetween('date', [Carbon::create($y, (int)$this->filterFromMonth, 1)->startOfMonth()->toDateString(), Carbon::create($y, (int)$this->filterToMonth, 1)->endOfMonth()->toDateString()]); }
                elseif ($this->period === 'yearly') { $qExp->whereBetween('date', [Carbon::create((int)$this->filterFromYear, 1, 1)->startOfYear()->toDateString(), Carbon::create((int)$this->filterToYear, 12, 31)->endOfYear()->toDateString()]); }
                elseif ($this->period === 'date') { $qExp->whereBetween('date', [$this->filterFromDate, $this->filterToDate]); }
                $outletExpensesPeriod = $qExp->sum('amount');
            }
        } else {
            $todayExpQ = Expense::where('status', 'approved');
            $this->period === 'date' ? $todayExpQ->whereDate('date', $this->selectedDate) : $todayExpQ->whereDate('date', $today);
            $outletExpensesToday = $todayExpQ->sum('amount');

            $globalRevenue = $queryRevenue->sum('total_amount');
            if ($this->outletAchievementFilter === 'ipos') {
                $globalRevenue = $omsetIpos;
            } elseif ($this->outletAchievementFilter === 'otomax') {
                $globalRevenue = $omsetOtomax;
            } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                $globalRevenue = $omsetTarikTunai;
            }

            if ($this->outletAchievementFilter !== 'all') {
                $todayStart = $this->period === 'date' ? Carbon::parse($this->selectedDate)->toDateString() : Carbon::today()->toDateString();
                $qTodaySales = \App\Models\DailySalesItem::query()
                    ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
                    ->whereDate('daily_sales_reports.date', $todayStart);
                if ($this->outletAchievementFilter === 'ipos') {
                    $qTodaySales->where('daily_sales_items.type', 'IPOS_FINANCE');
                } elseif ($this->outletAchievementFilter === 'otomax') {
                    $qTodaySales->where('daily_sales_items.type', 'TRXX');
                } elseif ($this->outletAchievementFilter === 'tarik_tunai') {
                    $qTodaySales->where('daily_sales_items.type', 'TARIK_TUNAI');
                }
                $outletTodaySales = (float) $qTodaySales->sum('daily_sales_items.amount');
            } else {
                $todaySalesQ = SalesSummary::query();
                $this->period === 'date' ? $todaySalesQ->whereDate('date', $this->selectedDate) : $todaySalesQ->whereDate('date', $today);
                $applyFilter($todaySalesQ);
                $outletTodaySales = $todaySalesQ->sum('total_amount');
            }

            $outletSalesPeriod = $globalRevenue;
            $outletExpensesPeriod = $globalExpenses;
        }

        if ($selectedOutlet) {
            $targetPeriod = $dbTargets[$selectedOutlet->id] ?? 0.0;
        } else {
            $targetPeriod = 0;
            foreach (Outlet::where('status', 'active')->get() as $ot) {
                $targetPeriod += $dbTargets[$ot->id] ?? 0.0;
            }
        }
        $daysInPeriodMonth = Carbon::parse($qStart)->daysInMonth;
        $dailyTarget = $targetPeriod / ($daysInPeriodMonth > 0 ? $daysInPeriodMonth : 30);
        if ($this->period === 'yearly') $targetPeriod *= 12;

        $departments = Department::orderBy('name')->get();
        $filteredPositions = Position::when($this->selectedDepartmentId, fn($q) => $q->where('department_id', $this->selectedDepartmentId))->orderBy('title')->get();
        $outletsDropdown = Outlet::where('status', 'active')
            ->orderBy('code', 'asc')
            ->get()
            ->map(function ($outlet) use ($outletSalesData, $dbTargets) {
                $sales = (float) ($outletSalesData[$outlet->id] ?? 0.0);
                $targetVal = $dbTargets[$outlet->id] ?? 0.0;
                $target = $targetVal > 0 ? $targetVal : 1;
                if ($this->period === 'yearly') $target *= 12;
                elseif ($this->period === 'all') $target = 1;
                $outlet->achievement_pct = $this->period === 'all' ? 100 : min(500, round(($sales / $target) * 100));
                return $outlet;
            });

        return [
            'globalRevenue'       => $globalRevenue,
            'globalExpenses'      => $globalExpenses,
            'activeOutletsCount'  => $activeOutletsCount,
            'totalOmsetDetail'    => $totalOmsetDetail,
            'omsetIpos'           => $omsetIpos,
            'omsetOtomax'         => $omsetOtomax,
            'omsetTarikTunai'     => $omsetTarikTunai,
            'outlets'             => $outlets,
            'selectedOutlet'      => $selectedOutlet,
            'outletEmployees'     => $outletEmployees,
            'outletTodaySales'    => $outletTodaySales,
            'outletSalesMTD'      => $outletSalesPeriod,
            'outletExpensesToday' => $outletExpensesToday,
            'outletExpensesMTD'   => $outletExpensesPeriod,
            'mtdPct'              => $targetPeriod > 0 ? min(500, ($outletSalesPeriod / $targetPeriod) * 100) : 0,
            'departments'         => $departments,
            'filteredPositions'   => $filteredPositions,
            'outletsDropdown'     => $outletsDropdown,
            'targetPeriod'        => $targetPeriod,
            'dailyTarget'         => $dailyTarget,
            'outletPerformance'   => $outletPerformance,
        ];
    }
};
?>

<div class="space-y-6">
    @include('components.owner.partials.dashboard._header')
    @include('components.owner.partials.dashboard._hud-cards')

    {{-- Main Command Layout --}}
    <div class="grid grid-cols-1 gap-6 items-start">
        @include('components.owner.partials.dashboard._master-card')
        {{-- @include('components.owner.partials.dashboard._outlet-tiles') --}}
    </div>

    {{-- Tabel Detail Performance Outlet --}}
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-5">
            <div>
                <span class="text-[9px] font-black text-indigo-600 uppercase tracking-widest bg-indigo-50 px-2 py-1 rounded-md border border-indigo-100 mb-1.5 inline-block">Performance Report</span>
                <h3 class="text-sm font-black text-slate-800 tracking-tight">Daftar Detail Performance Outlet</h3>
            </div>
            <button wire:click="downloadExcel" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-sm transition-all cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Unduh Excel</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 font-bold">
                        <th class="py-3 px-4 font-black">Outlet</th>
                        <th class="py-3 px-4 text-right font-black">Omset IPOS</th>
                        <th class="py-3 px-4 text-right font-black">Omset OTOMAX</th>
                        <th class="py-3 px-4 text-right font-black">Omset TARIK TUNAI</th>
                        <th class="py-3 px-4 text-right font-black bg-indigo-50/30 text-indigo-900">Total Omset</th>
                        <th class="py-3 px-4 text-right font-black">Target</th>
                        <th class="py-3 px-4 text-right font-black">Selisih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @foreach($outletPerformance as $perf)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800">{{ $perf['outlet']->name }}</div>
                                <div class="text-[10px] text-slate-400 font-semibold uppercase">{{ $perf['outlet']->code }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-700">
                                Rp {{ number_format($perf['ipos'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-700">
                                Rp {{ number_format($perf['otomax'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-700">
                                Rp {{ number_format($perf['tarik_tunai'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right bg-indigo-50/20 font-bold text-indigo-700">
                                Rp {{ number_format($perf['total'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right text-slate-500 font-bold">
                                Rp {{ number_format($perf['target'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold {{ $perf['diff'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $perf['diff'] >= 0 ? '+' : '' }}Rp {{ number_format($perf['diff'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@script
<script>
    window.addEventListener('update-pulse', event => {
        const payload = event.detail.dates ? event.detail : (event.detail[0] || {});
        if (window.pulseChartInstance && payload.sales) {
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
