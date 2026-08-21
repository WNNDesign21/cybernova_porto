<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Outlet;
use App\Models\Employee;
use App\Models\Attendance;
use App\Services\KpiCalculatorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KpiMatrix extends Component
{
    use WithFileUploads;
    protected KpiCalculatorService $kpiService;

    public function boot(KpiCalculatorService $kpiService): void
    {
        $this->kpiService = $kpiService;
    }

    public $evalMonth;    // Format 'Y-m'
    public $startDate;    // Format 'Y-m-d'
    public $endDate;      // Format 'Y-m-d'
    public $targetType = 'all'; // 'all', 'otomax', 'ipos', 'tarik_tunai'
    public $selectedEmployeeId;
    public $showModal = false;

    // View Mode tab: 'recap' (tabel utama) | 'setting' (pengaturan target produk) | 'outlet_product_target' (target jenis & merek)
    public string $kpiMode = 'recap';

    // Lazy load state untuk performa ultra cepat & responsif
    public bool $isReady = false;

    public function loadKpiData()
    {
        $this->isReady = true;
    }

    // Target Produk / Jenis / Merek Modal State (Outlet Level)
    public $showOutletProductModal = false;
    public $selectedTargetOutletId;
    public array $outletTargetOutletIds = [];
    public array $outletTargetPositionIds = [];
    public array $outletTargetEmployeeIds = [];
    public array $outletTargetItems = [];
    public string $outletDataSource = 'all'; // 'all', 'ipos', 'otomax'
    public $outletProductType = 'category'; // 'category' | 'brand'
    public $outletTitleTarget = '';
    public $outletProductName = '';
    public $outletProductAmount = 0;
    public $outletProductQty = 0;
    public $outletProductGrowth = 0;
    public $outletBonusPerQty = 0;
    public $outletMaxBonusQtyAmount = 0;
    public $outletBonusPctAmount = 0;
    public $outletMaxBonusPctAmount = 0;
    public $outletBonusFlatAmount = 0;
    public $outletBonusLimitAmount = 0;
    public $outletProductPositionId = null;
    public $editingOutletProductId = null;
    public $outletFilterMonth;
    public $outletFilterYear;

    // State Pop-up Rincian Presisi Per Cabang & Karyawan
    public bool $showTargetDetailModal = false;
    public ?int $selectedDetailOutletId = null;

    public function openTargetDetailModal(): void
    {
        $this->selectedDetailOutletId = null;
        $this->showTargetDetailModal = true;
    }

    public function closeTargetDetailModal(): void
    {
        $this->showTargetDetailModal = false;
        $this->selectedDetailOutletId = null;
    }

    public function selectDetailOutlet(?int $outletId): void
    {
        if ($this->selectedDetailOutletId === $outletId) {
            $this->selectedDetailOutletId = null; // toggle close if clicked twice
        } else {
            $this->selectedDetailOutletId = $outletId;
        }
    }

    public function openOutletProductModal($outletId = null)
    {
        $this->selectedTargetOutletId = $outletId;
        $this->resetOutletProductForm();
        if ($outletId) {
            $this->outletTargetOutletIds = [(string)$outletId];
        }
        $this->showOutletProductModal = true;
    }

    public function resetOutletProductForm()
    {
        $this->editingOutletProductId = null;
        $this->outletTargetOutletIds = [];
        $this->outletTargetPositionIds = [];
        $this->outletTargetEmployeeIds = [];
        $this->outletTargetItems = [];
        $this->outletDataSource = 'all';
        $this->outletProductType = 'category';
        $this->outletTitleTarget = '';
        $this->outletProductName = '';
        $this->outletProductAmount = 0;
        $this->outletProductQty = 0;
        $this->outletProductGrowth = 0;
        $this->outletBonusPerQty = 0;
        $this->outletMaxBonusQtyAmount = 0;
        $this->outletBonusPctAmount = 0;
        $this->outletMaxBonusPctAmount = 0;
        $this->outletBonusFlatAmount = 0;
        $this->outletBonusLimitAmount = 0;
        $this->outletProductPositionId = null;
    }

    public function editOutletProductTarget($id)
    {
        $pt = \App\Models\OutletProductTarget::findOrFail($id);
        $this->editingOutletProductId = $pt->id;
        $this->selectedTargetOutletId = $pt->outlet_id;
        $this->outletTargetOutletIds = array_map('strval', $pt->outlets_json ?? ($pt->outlet_id ? [$pt->outlet_id] : []));
        $this->outletTargetPositionIds = array_map('strval', $pt->positions_json ?? ($pt->position_id ? [$pt->position_id] : []));
        $this->outletTargetEmployeeIds = array_map('strval', $pt->employees_json ?? []);
        $this->outletTargetItems = $pt->items_json ?? ($pt->target_name ? array_map('trim', explode(',', $pt->target_name)) : []);
        $this->outletDataSource = $pt->data_source ?? 'all';
        $this->outletProductType = $pt->target_type ?? 'category';
        $this->outletTitleTarget = $pt->title_target ?? '';
        $this->outletProductName = implode(', ', $this->outletTargetItems);
        $this->outletProductAmount = (float)$pt->target_amount;
        $this->outletProductQty = (int)$pt->target_qty;
        $this->outletProductGrowth = (float)$pt->growth_pct;
        $this->outletBonusPerQty = (float)$pt->bonus_per_qty;
        $this->outletMaxBonusQtyAmount = (float)($pt->max_bonus_qty_amount ?? 0);
        $this->outletBonusPctAmount = (float)($pt->bonus_pct_amount ?? 0);
        $this->outletMaxBonusPctAmount = (float)($pt->max_bonus_pct_amount ?? 0);
        $this->outletBonusFlatAmount = (float)$pt->bonus_flat_amount;
        $this->outletBonusLimitAmount = (float)$pt->bonus_limit_amount;
        $this->outletProductPositionId = $pt->position_id;
        $this->showOutletProductModal = true;
    }

    public function saveOutletProductTarget()
    {
        $this->validate([
            'outletProductType' => 'required|in:category,brand',
            'outletTitleTarget' => 'required|string|max:255',
            'outletProductAmount' => 'required|numeric|min:0',
            'outletProductQty' => 'required|integer|min:0',
            'outletProductGrowth' => 'required|numeric|min:0',
            'outletBonusPerQty' => 'required|numeric|min:0',
            'outletMaxBonusQtyAmount' => 'required|numeric|min:0',
            'outletBonusPctAmount' => 'required|numeric|min:0',
            'outletMaxBonusPctAmount' => 'required|numeric|min:0',
            'outletDataSource' => 'required|in:all,ipos,otomax',
        ]);

        $itemsArr = !empty($this->outletTargetItems) 
            ? array_values(array_filter(array_map('trim', $this->outletTargetItems))) 
            : array_values(array_filter(array_map('trim', explode(',', $this->outletProductName))));

        if (empty($itemsArr)) {
            $this->addError('outletTargetItems', 'Pilih minimal 1 jenis/merek barang.');
            return;
        }

        $m = $this->outletFilterMonth ?: now()->month;
        $y = $this->outletFilterYear ?: now()->year;
        $targetDate = Carbon::create($y, (int)$m, 1)->toDateString();

        $outletsArr = !empty($this->outletTargetOutletIds) ? array_map('intval', $this->outletTargetOutletIds) : ($this->selectedTargetOutletId ? [(int)$this->selectedTargetOutletId] : []);
        $positionsArr = !empty($this->outletTargetPositionIds) ? array_map('intval', $this->outletTargetPositionIds) : ($this->outletProductPositionId ? [(int)$this->outletProductPositionId] : []);

        \App\Models\OutletProductTarget::updateOrCreate(
            ['id' => $this->editingOutletProductId],
            [
                'outlet_id' => !empty($outletsArr) ? $outletsArr[0] : null,
                'position_id' => !empty($positionsArr) ? $positionsArr[0] : null,
                'outlets_json' => $outletsArr,
                'positions_json' => $positionsArr,
                'items_json' => $itemsArr,
                'target_month' => $targetDate,
                'title_target' => $this->outletTitleTarget,
                'target_type' => $this->outletProductType,
                'data_source' => $this->outletDataSource,
                'target_name' => implode(', ', $itemsArr),
                'target_amount' => $this->outletProductAmount,
                'target_qty' => $this->outletProductQty,
                'growth_pct' => $this->outletProductGrowth,
                'bonus_per_qty' => $this->outletBonusPerQty,
                'max_bonus_qty_amount' => $this->outletMaxBonusQtyAmount,
                'bonus_pct_amount' => $this->outletBonusPctAmount,
                'max_bonus_pct_amount' => $this->outletMaxBonusPctAmount,
                'bonus_flat_amount' => $this->outletBonusFlatAmount,
                'bonus_limit_amount' => $this->outletBonusLimitAmount,
            ]
        );

        $this->showOutletProductModal = false;
        $this->resetOutletProductForm();
        session()->flash('success', 'Target jenis/merek barang berhasil disimpan.');
    }

    public function deleteOutletProductTarget($id)
    {
        \App\Models\OutletProductTarget::destroy($id);
        session()->flash('success', 'Target jenis/merek barang berhasil dihapus.');
    }

    // Modal Form Pengaturan Target Produk
    public bool $showSettingModal = false;
    public bool $isEditMode = false;
    public ?int $selectedTargetId = null;
    public string $settingTargetName = '';
    public string $settingKeywords = '';
    public string $settingDataSource = 'ipos'; // 'ipos', 'otomax', 'tarik_tunai'
    public string $settingSelectedProductCode = '';
    public int $settingTargetQty = 0;
    public string $settingTargetAmount = '0';
    public string $settingPeriod = '';

    // Scope & Cashback fields
    public string $settingScopeType = 'global'; // 'global', 'outlet', 'employee', 'position'
    public ?int $settingScopeOutletId = null;
    public ?int $settingScopeEmployeeId = null;
    public ?int $settingScopePositionId = null;
    public array $settingScopeOutletIds = [];
    public array $settingScopeEmployeeIds = [];
    public array $settingScopePositionIds = [];
    public string $settingCashbackType = 'none'; // 'none', 'flat_per_qty', 'pct_of_amount'
    public string $settingCashbackFlatValue = '0';
    public string $settingCashbackPctValue = '0';
    public string $settingCashbackLimit = '0';

    // Modal Hak Akses & Scope Visibilitas KPI
    public bool $showAccessModal = false;
    public array $positionAccessScopes = [];

    // Filter & Search Pengaturan Target
    public string $searchTarget = '';
    public $filterTargetMonth = '';
    public $filterTargetYear = '';

    // Auto-suggest product search
    public string $productSearchQuery = '';
    public array $suggestedProducts = [];

    // Period selectors
    public $period = 'monthly';
    public $selectedYear;
    public $filterFromMonth;
    public $filterToMonth;
    public $filterFromYear;
    public $filterToYear;
    public $filterFromDate;
    public $filterToDate;
    public $selectedOutletId = null;
    public $selectedPositionId = null;

    // Guards List Modal
    public $showGuardsModal = false;
    public $guardsListDate = '';
    public $guardsListOutletName = '';
    public $guardsListEmployees = [];

    public string $search = '';
    public string $sortField = 'name';
    public string $sortDirection = 'asc';
    public int $page = 1;
    public int $perPage = 10;

    protected int $filteredTotalCount = 0;

    public function mount()
    {
        $maxSalesDate = \App\Models\SalesSummary::max('date');
        $currentMonth = $maxSalesDate ? Carbon::parse($maxSalesDate)->month : Carbon::now()->month;
        $currentYear = $maxSalesDate ? Carbon::parse($maxSalesDate)->year : Carbon::now()->year;

        $this->selectedYear = (int) $currentYear;
        $this->filterFromMonth = (int) $currentMonth;
        $this->filterToMonth = (int) $currentMonth;
        $this->filterFromYear = (int) $currentYear - 2;
        $this->filterToYear = (int) $currentYear;

        $this->filterFromDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->startOfMonth()->format('Y-m-d') : Carbon::today()->startOfMonth()->format('Y-m-d');
        $this->filterToDate = $maxSalesDate ? Carbon::parse($maxSalesDate)->format('Y-m-d') : Carbon::today()->format('Y-m-d');

        $this->selectedEmployeeId = null;
        $this->selectedOutletId = null;
        $this->selectedPositionId = null;

        // Default filter target kpi produk ke bulan saat ini
        $this->filterTargetMonth = (int) $currentMonth;
        $this->filterTargetYear = (int) $currentYear;

        // Default filter target jenis dan merek barang ke bulan saat ini
        $this->outletFilterMonth = (int) $currentMonth;
        $this->outletFilterYear = (int) $currentYear;

        // Data langsung dikalkulasi penuh sejak mount
        $this->isReady = true;
    }

    public function setTargetType($type)
    {
        $this->targetType = $type;
        $this->page = 1;
    }

    public function updatedSearch() { $this->page = 1; }
    public function updatedTargetType() { $this->page = 1; $this->isReady = true; }
    public function updatedPeriod() { $this->page = 1; $this->isReady = true; }
    public function updatedSelectedYear() { $this->page = 1; $this->isReady = true; }
    public function updatedFilterFromMonth() { $this->page = 1; $this->isReady = true; }
    public function updatedFilterToMonth() { $this->page = 1; $this->isReady = true; }
    public function updatedFilterFromYear() { $this->page = 1; $this->isReady = true; }
    public function updatedFilterToYear() { $this->page = 1; $this->isReady = true; }
    public function updatedFilterFromDate() { $this->page = 1; $this->isReady = true; }
    public function updatedFilterToDate() { $this->page = 1; $this->isReady = true; }
    public function updatedSelectedOutletId() { $this->page = 1; $this->isReady = true; }
    public function updatedSelectedPositionId() { $this->page = 1; $this->isReady = true; }
    public function updatedPerPage() { $this->page = 1; }

    public function sortBy(string $field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->page = 1;
    }

    public function setPage(int $page)
    {
        $this->page = $page;
    }

    public function nextPage(int $totalPages)
    {
        if ($this->page < $totalPages) {
            $this->page++;
        }
    }

    public function previousPage()
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function getBranchKpiTargets()
    {
        return cache()->remember('branch_kpi_targets_data', 3600, function() {
            $outlets = Outlet::all();
            $targets = [];
            foreach ($outlets as $ot) {
                $cleanCode = str_replace('TK', '', $ot->code);
                $targets[$cleanCode] = [
                    'wook' => (float) $ot->kpi_target_wook,
                    'anti_gores' => (float) $ot->kpi_target_anti_gores,
                ];
                $targets[$ot->code] = [
                    'wook' => (float) $ot->kpi_target_wook,
                    'anti_gores' => (float) $ot->kpi_target_anti_gores,
                ];
            }
            return $targets;
        });
    }

    public function updateBranch($dateString, $outletId)
    {
        if (!auth()->user()->hasAccess('kpi_analytics', 'edit')) {
            session()->flash('error', "Anda tidak memiliki hak akses untuk mengubah cabang jaga.");
            return;
        }

        $date = Carbon::parse($dateString);
        
        if ($date->isAfter(Carbon::today())) {
            session()->flash('error', "Tidak dapat menentukan cabang secara manual untuk tanggal di masa depan. Silakan gunakan fitur Mutasi Cabang.");
            return;
        }
        
        // Find all attendances for this specific date by clock_in date first,
        // then fall back to records with null clock_in created on the same date
        $attendances = Attendance::where('employee_id', $this->selectedEmployeeId)
            ->where(function($q) use ($date) {
                $q->whereDate('clock_in', $date->toDateString())
                  ->orWhere(function($inner) use ($date) {
                      $inner->whereNull('clock_in')
                            ->whereDate('created_at', $date->toDateString());
                  });
            })
            ->get();

        if (empty($outletId)) {
            if ($attendances->isNotEmpty()) {
                foreach ($attendances as $attendance) {
                    if (empty($attendance->clock_in)) {
                        $attendance->delete();
                    } else {
                        $attendance->update([
                            'outlet_id' => null,
                            'status' => 'present',
                            'approval_status' => 'tier2_approved'
                        ]);
                    }
                }
            } else {
                Attendance::create([
                    'employee_id' => $this->selectedEmployeeId,
                    'outlet_id' => null,
                    'status' => 'present',
                    'approval_status' => 'tier2_approved',
                    'clock_in' => $date->copy()->setTime(8, 0, 0),
                    'clock_out' => $date->copy()->setTime(17, 0, 0),
                    'notes' => 'Cabang jaga diset manual oleh Owner (Libur)',
                    'created_at' => $date->copy()->setTime(8, 0, 0),
                    'updated_at' => now(),
                ]);
            }
        } else {
            if ($attendances->isNotEmpty()) {
                foreach ($attendances as $attendance) {
                    $attendance->update([
                        'outlet_id' => $outletId,
                        'status' => 'present',
                        'approval_status' => 'tier2_approved'
                    ]);
                }
            } else {
                Attendance::create([
                    'employee_id' => $this->selectedEmployeeId,
                    'outlet_id' => $outletId,
                    'status' => 'present',
                    'approval_status' => 'tier2_approved',
                    'clock_in' => $date->copy()->setTime(8, 0, 0),
                    'clock_out' => $date->copy()->setTime(17, 0, 0),
                    'notes' => 'Cabang jaga diset manual oleh Owner',
                    'created_at' => $date->copy()->setTime(8, 0, 0),
                    'updated_at' => now(),
                ]);
            }
        }

        session()->flash('success', "Cabang jaga tanggal " . $date->translatedFormat('d M Y') . " berhasil diperbarui.");
    }

    public function downloadExcel()
    {
        $y = (int) $this->selectedYear;

        // 1. Resolve date range & dates array
        $dateRange = $this->kpiService->resolveDateRange(
            $this->period,
            $y,
            (int) $this->filterFromMonth,
            (int) $this->filterToMonth,
            (int) $this->filterFromYear,
            (int) $this->filterToYear,
            $this->filterFromDate,
            $this->filterToDate
        );
        
        $dates = $this->kpiService->buildDateArray($dateRange['startDate'], $dateRange['endDate']);

        // 2. Fetch master data
        $outlets     = Outlet::orderBy('code', 'asc')->get();
        $outletsById = $outlets->keyBy('id');
        
        $employeesQuery = Employee::with(['user', 'outlet', 'position'])->where('is_active', true);
        if ($this->selectedPositionId) {
            $employeesQuery->where('position_id', $this->selectedPositionId);
        }

        // Apply Position kpi_view_scope Hierarchy Access Filtering
        $user = auth()->user();
        if ($user && $user->employee) {
            $userEmp = $user->employee;
            $posTitle = strtolower(trim($userEmp->position->title ?? ''));
            $isTopManagement = in_array($posTitle, ['owner', 'direktur utama', 'direktur']);
            $scope = $isTopManagement ? 'all' : ($userEmp->position->kpi_view_scope ?? 'all');

            if ($scope === 'personal') {
                $employeesQuery->where('id', $userEmp->id);
            } elseif ($scope === 'outlet' && $userEmp->outlet_id) {
                $employeesQuery->where('outlet_id', $userEmp->outlet_id);
            }
        }

        $employees = $employeesQuery->get();

        // 3. Build lookup maps
        $attendanceMap = $this->kpiService->buildAttendanceMap($dateRange['startDate'], $dateRange['endDate']);
        $maps          = $this->kpiService->buildOutletAndGuardsMaps($dates, $employees, $attendanceMap, $dateRange['startDate'], $dateRange['endDate']);
        $targetMap     = $this->kpiService->buildTargetMap($dateRange['startDate'], $dateRange['endDate']);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('KPI Detail');

        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '059669'], // Emerald Green
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ];

        $totalStyle = [
            'font' => [
                'bold' => true,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'ECFDF5'],
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => '059669'],
                ],
                'bottom' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DOUBLE,
                    'color' => ['rgb' => '059669'],
                ],
            ],
        ];

        $targetLabels = [
            'all' => 'Semua Data',
            'source_ipos' => 'IPOS Detail Produk',
            'source_otomax' => 'Otomax',
            'source_tarik_tunai' => 'Tarik Tunai',
            'otomax' => 'Otomax',
            'ipos' => 'IPOS',
            'tarik_tunai' => 'Tarik Tunai',
            'wook' => 'WOOK+Olike',
            'anti_gores' => 'Anti Gores',
        ];
        $label = $targetLabels[$this->targetType] ?? 'KPI';

        if ($this->targetType === 'all') {
            // Highly detailed for all products: Target & Real for IPOS, Otomax, Tarik Tunai, Wook, Anti Gores
            $salesIpos = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], 'ipos');
            $salesOtomax = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], 'otomax');
            $salesTarikTunai = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], 'tarik_tunai');
            $salesWook = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], 'wook');
            $salesAntiGores = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], 'anti_gores');

            // Headers
            $headers = [
                'A1' => 'Kode Karyawan',
                'B1' => 'Nama Karyawan',
                'C1' => 'Cabang Jaga',
                'D1' => 'Target IPOS',
                'E1' => 'Realisasi IPOS',
                'F1' => 'Target OTOMAX',
                'G1' => 'Realisasi OTOMAX',
                'H1' => 'Target TARIK TUNAI',
                'I1' => 'Realisasi TARIK TUNAI',
                'J1' => 'Target WOOK+Olike',
                'K1' => 'Realisasi WOOK+Olike',
                'L1' => 'Target Anti Gores',
                'M1' => 'Realisasi Anti Gores',
                'N1' => 'Total Target',
                'O1' => 'Total Penjualan',
                'P1' => 'Pencapaian (%)',
                'Q1' => 'Selisih Hasil',
            ];
            foreach ($headers as $cell => $val) {
                $sheet->setCellValue($cell, $val);
            }
            $sheet->getStyle('A1:Q1')->applyFromArray($headerStyle);
            $sheet->getRowDimension(1)->setRowHeight(28);

            $rowNum = 2;
            $sumTargetIpos = 0;
            $sumRealIpos = 0;
            $sumTargetOto = 0;
            $sumRealOto = 0;
            $sumTargetTt = 0;
            $sumRealTt = 0;
            $sumTargetWook = 0;
            $sumRealWook = 0;
            $sumTargetAg = 0;
            $sumRealAg = 0;
            $sumTotalTarget = 0;
            $sumTotalSales = 0;
            $sumTotalDiff = 0;

            foreach ($employees as $emp) {
                $evalDate      = $dateRange['endDate']->toDateString();
                $monthOutletId = $emp->getOutletIdForDate($evalDate);
                if ($this->selectedOutletId && $monthOutletId != $this->selectedOutletId) {
                    continue;
                }

                $monthOutlet     = $outletsById->get($monthOutletId);
                $monthOutletCode = $monthOutlet->code ?? '-';

                // Search filter
                if (!empty($this->search)) {
                    $term = strtolower(trim($this->search));
                    $empName = strtolower($emp->user->name ?? '');
                    $empCode = strtolower($emp->employee_code ?? '');
                    if (!str_contains($empName, $term) && !str_contains($empCode, $term) && !str_contains(strtolower($monthOutletCode), $term)) {
                        continue;
                    }
                }

                $targetIpos = 0.0;
                $realIpos = 0.0;
                $targetOto = 0.0;
                $realOto = 0.0;
                $targetTt = 0.0;
                $realTt = 0.0;
                $targetWook = 0.0;
                $realWook = 0.0;
                $targetAg = 0.0;
                $realAg = 0.0;

                foreach ($dates as $date) {
                    $activeOutletId = $maps['activeOutletMap'][$emp->id][$date] ?? null;
                    if ($activeOutletId) {
                        $monthKey   = Carbon::parse($date)->startOfMonth()->toDateString();
                        $target     = $targetMap[$activeOutletId][$monthKey] ?? null;
                        $guardsCount = $maps['guardsCountMap'][$date][$activeOutletId] ?? 0;

                        $targetIpos += $this->kpiService->calcDailyKpiNominal($target, $date, 'ipos', $guardsCount, $outletsById->get($activeOutletId));
                        $targetOto  += $this->kpiService->calcDailyKpiNominal($target, $date, 'otomax', $guardsCount, $outletsById->get($activeOutletId));
                        $targetTt   += $this->kpiService->calcDailyKpiNominal($target, $date, 'tarik_tunai', $guardsCount, $outletsById->get($activeOutletId));
                        $targetWook += $this->kpiService->calcDailyKpiNominal($target, $date, 'wook', $guardsCount, $outletsById->get($activeOutletId));
                        $targetAg   += $this->kpiService->calcDailyKpiNominal($target, $date, 'anti_gores', $guardsCount, $outletsById->get($activeOutletId));
                    }

                    $realIpos += (float) ($salesIpos[$emp->employee_code][$date] ?? 0);
                    $realOto  += (float) ($salesOtomax[$emp->employee_code][$date] ?? 0);
                    $realTt   += (float) ($salesTarikTunai[$emp->employee_code][$date] ?? 0);
                    $realWook += (float) ($salesWook[$emp->employee_code][$date] ?? 0);
                    $realAg   += (float) ($salesAntiGores[$emp->employee_code][$date] ?? 0);
                }

                $totalTarget = $targetIpos + $targetOto + $targetTt + $targetWook + $targetAg;
                $totalSales = $realIpos + $realOto + $realTt + $realWook + $realAg;
                $achPct = $totalTarget > 0 ? ($totalSales / $totalTarget) : 0;
                $diff = $totalSales - $totalTarget;

                $sheet->setCellValue('A' . $rowNum, $emp->employee_code);
                $sheet->setCellValue('B' . $rowNum, $emp->user->name ?? '-');
                $sheet->setCellValue('C' . $rowNum, $monthOutletCode);
                $sheet->setCellValue('D' . $rowNum, $targetIpos);
                $sheet->setCellValue('E' . $rowNum, $realIpos);
                $sheet->setCellValue('F' . $rowNum, $targetOto);
                $sheet->setCellValue('G' . $rowNum, $realOto);
                $sheet->setCellValue('H' . $rowNum, $targetTt);
                $sheet->setCellValue('I' . $rowNum, $realTt);
                $sheet->setCellValue('J' . $rowNum, $targetWook);
                $sheet->setCellValue('K' . $rowNum, $realWook);
                $sheet->setCellValue('L' . $rowNum, $targetAg);
                $sheet->setCellValue('M' . $rowNum, $realAg);
                $sheet->setCellValue('N' . $rowNum, $totalTarget);
                $sheet->setCellValue('O' . $rowNum, $totalSales);
                $sheet->setCellValue('P' . $rowNum, $achPct);
                $sheet->setCellValue('Q' . $rowNum, $diff);

                $sumTargetIpos += $targetIpos;
                $sumRealIpos += $realIpos;
                $sumTargetOto += $targetOto;
                $sumRealOto += $realOto;
                $sumTargetTt += $targetTt;
                $sumRealTt += $realTt;
                $sumTargetWook += $targetWook;
                $sumRealWook += $realWook;
                $sumTargetAg += $targetAg;
                $sumRealAg += $realAg;
                $sumTotalTarget += $totalTarget;
                $sumTotalSales += $totalSales;
                $sumTotalDiff += $diff;

                $rowNum++;
            }

            // Total Row
            $sheet->setCellValue('A' . $rowNum, 'TOTAL');
            $sheet->setCellValue('B' . $rowNum, '');
            $sheet->setCellValue('C' . $rowNum, '');
            $sheet->setCellValue('D' . $rowNum, $sumTargetIpos);
            $sheet->setCellValue('E' . $rowNum, $sumRealIpos);
            $sheet->setCellValue('F' . $rowNum, $sumTargetOto);
            $sheet->setCellValue('G' . $rowNum, $sumRealOto);
            $sheet->setCellValue('H' . $rowNum, $sumTargetTt);
            $sheet->setCellValue('I' . $rowNum, $sumRealTt);
            $sheet->setCellValue('J' . $rowNum, $sumTargetWook);
            $sheet->setCellValue('K' . $rowNum, $sumRealWook);
            $sheet->setCellValue('L' . $rowNum, $sumTargetAg);
            $sheet->setCellValue('M' . $rowNum, $sumRealAg);
            $sheet->setCellValue('N' . $rowNum, $sumTotalTarget);
            $sheet->setCellValue('O' . $rowNum, $sumTotalSales);
            $sheet->setCellValue('P' . $rowNum, $sumTotalTarget > 0 ? ($sumTotalSales / $sumTotalTarget) : 0);
            $sheet->setCellValue('Q' . $rowNum, $sumTotalDiff);

            // Styling Formats
            $sheet->getStyle('D2:O' . $rowNum)->getNumberFormat()->setFormatCode('"Rp"#,##0');
            $sheet->getStyle('P2:P' . $rowNum)->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle('Q2:Q' . $rowNum)->getNumberFormat()->setFormatCode('"Rp"#,##0');
            $sheet->getStyle('A2:Q' . $rowNum)->applyFromArray($borderStyle);
            $sheet->getStyle('A' . $rowNum . ':Q' . $rowNum)->applyFromArray($totalStyle);
            $sheet->getRowDimension($rowNum)->setRowHeight(24);

            foreach (range('A', 'Q') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        } else {
            // Selected specific product (IPOS, Otomax, Tarik Tunai, Wook, or Anti Gores)
            $salesMap = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], $this->targetType);
            
            $recapData = $this->kpiService->computeRecapData(
                $employees,
                $dates,
                $dateRange['endDate'],
                $salesMap,
                $maps['activeOutletMap'],
                $maps['guardsCountMap'],
                $targetMap,
                $outletsById,
                $this->targetType,
                $this->selectedOutletId ? (int) $this->selectedOutletId : null
            );

            $recapData = $this->kpiService->applySearch($recapData, $this->search);
            $recapData = $this->kpiService->applySort($recapData, $this->sortField, $this->sortDirection);

            $productLabel = $label;
            $headers = [
                'A1' => 'Kode Karyawan',
                'B1' => 'Nama Karyawan',
                'C1' => 'Cabang Jaga',
                'D1' => 'Target Qty',
                'E1' => 'Realisasi Qty',
                'F1' => 'Capai Qty (%)',
                'G1' => 'Target Nominal (' . $productLabel . ')',
                'H1' => 'Realisasi Nominal (' . $productLabel . ')',
                'I1' => 'Capai Nominal (%)',
                'J1' => 'Selisih Hasil Nominal',
            ];
            foreach ($headers as $cell => $val) {
                $sheet->setCellValue($cell, $val);
            }
            $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);
            $sheet->getRowDimension(1)->setRowHeight(28);

            $rowNum = 2;
            $totalTargetQty = 0;
            $totalSalesQty = 0;
            $totalTarget = 0;
            $totalSales = 0;
            $totalDiff = 0;

            foreach ($recapData as $row) {
                $sheet->setCellValue('A' . $rowNum, $row['employee']->employee_code);
                $sheet->setCellValue('B' . $rowNum, $row['employee']->user->name ?? '-');
                $sheet->setCellValue('C' . $rowNum, $row['outlet_code']);
                $sheet->setCellValue('D' . $rowNum, $row['total_kpi_qty']);
                $sheet->setCellValue('E' . $rowNum, $row['total_sales_qty']);
                $sheet->setCellValue('F' . $rowNum, $row['achievement_qty_pct'] / 100);
                $sheet->setCellValue('G' . $rowNum, $row['total_kpi']);
                $sheet->setCellValue('H' . $rowNum, $row['total_sales']);
                $sheet->setCellValue('I' . $rowNum, $row['achievement_pct'] / 100);
                $sheet->setCellValue('J' . $rowNum, $row['result_diff']);

                $totalTargetQty += $row['total_kpi_qty'];
                $totalSalesQty += $row['total_sales_qty'];
                $totalTarget += $row['total_kpi'];
                $totalSales += $row['total_sales'];
                $totalDiff += $row['result_diff'];

                $rowNum++;
            }

            // Total Row
            $sheet->setCellValue('A' . $rowNum, 'TOTAL');
            $sheet->setCellValue('B' . $rowNum, '');
            $sheet->setCellValue('C' . $rowNum, '');
            $sheet->setCellValue('D' . $rowNum, $totalTargetQty);
            $sheet->setCellValue('E' . $rowNum, $totalSalesQty);
            $totalAchQty = $totalTargetQty > 0 ? ($totalSalesQty / $totalTargetQty) : 0;
            $sheet->setCellValue('F' . $rowNum, $totalAchQty);
            $sheet->setCellValue('G' . $rowNum, $totalTarget);
            $sheet->setCellValue('H' . $rowNum, $totalSales);
            $totalAchievement = $totalTarget > 0 ? ($totalSales / $totalTarget) : 0;
            $sheet->setCellValue('I' . $rowNum, $totalAchievement);
            $sheet->setCellValue('J' . $rowNum, $totalDiff);

            // Style data formats
            $sheet->getStyle('D2:E' . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('F2:F' . $rowNum)->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle('G2:H' . $rowNum)->getNumberFormat()->setFormatCode('"Rp"#,##0');
            $sheet->getStyle('I2:I' . $rowNum)->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle('J2:J' . $rowNum)->getNumberFormat()->setFormatCode('"Rp"#,##0');
            $sheet->getStyle('A2:J' . $rowNum)->applyFromArray($borderStyle);
            $sheet->getStyle('A' . $rowNum . ':J' . $rowNum)->applyFromArray($totalStyle);
            $sheet->getRowDimension($rowNum)->setRowHeight(24);

            foreach (range('A', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $periodString = $dateRange['startDate']->format('Y-m-d') . '_sd_' . $dateRange['endDate']->format('Y-m-d');
        $fileName = 'KPI_' . $label . '_' . $periodString . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function selectEmployee($id)
    {
        $this->selectedEmployeeId = $id;
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    public function showGuardsList($dateString, $outletId)
    {
        if (empty($outletId)) return;

        $date = Carbon::parse($dateString)->format('Y-m-d');
        $this->guardsListDate = $date;

        $outlet = Outlet::find($outletId);
        $this->guardsListOutletName = $outlet ? $outlet->name . ' (' . $outlet->code . ')' : '-';

        // ─── PURE DATABASE OTOMAX: Ambil karyawan unik yang terbukti transaksi Otomax (TRXX) ───
        $otomaxGuards = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->leftJoin('employees', DB::raw('LOWER(TRIM(daily_sales_items.sales_code))'), '=', DB::raw('LOWER(TRIM(employees.employee_code))'))
            ->leftJoin('users', 'employees.user_id', '=', 'users.id')
            ->leftJoin('positions', 'employees.position_id', '=', 'positions.id')
            ->select(
                DB::raw('LOWER(TRIM(daily_sales_items.sales_code)) as sales_code'),
                'users.name as user_name',
                'positions.title as position_title',
                DB::raw('SUM(daily_sales_items.amount) as total_amount'),
                DB::raw('SUM(daily_sales_items.quantity) as total_qty')
            )
            ->where('daily_sales_reports.date', $date)
            ->where('daily_sales_items.outlet_id', $outletId)
            ->where('daily_sales_items.type', 'TRXX')
            ->whereNotNull('daily_sales_items.sales_code')
            ->where('daily_sales_items.sales_code', '!=', '')
            ->whereRaw('LOWER(TRIM(daily_sales_items.sales_code)) != "ms000"')
            ->where('daily_sales_items.amount', '>', 0)
            ->groupBy(DB::raw('LOWER(TRIM(daily_sales_items.sales_code))'), 'users.name', 'positions.title')
            ->get();

        $list = [];
        foreach ($otomaxGuards as $row) {
            $list[] = [
                'name'          => $row->user_name ?: ('Karyawan Kode ' . strtoupper($row->sales_code)),
                'position'      => $row->position_title ?? 'Sales / Kasir',
                'employee_code' => strtoupper($row->sales_code),
                'status'        => 'Transaksi Otomax (Rp ' . number_format($row->total_amount, 0, ',', '.') . ' / ' . $row->total_qty . ' pcs)',
            ];
        }

        $this->guardsListEmployees = $list;
        $this->showGuardsModal = true;
    }

    public function closeGuardsModal()
    {
        $this->showGuardsModal = false;
        $this->guardsListEmployees = [];
    }

    // ─── CRUD Target Produk Dinamis ────────────────────────────────────────

    // State Modal Katalog Produk (Cari & Pilih Barang)
    public bool $showProductSelectorModal = false;
    public string $productSelectorSearch = '';
    public array $selectedProductItems = [];

    public function updatedSettingDataSource()
    {
        // Reset keyword pencarian saat sumber data berubah
        $this->productSelectorSearch = '';
    }

    public function openProductSelectorModal()
    {
        $this->productSelectorSearch = '';
        $this->showProductSelectorModal = true;
    }

    public function closeProductSelectorModal()
    {
        $this->showProductSelectorModal = false;
        $this->productSelectorSearch = '';
    }

    public function chooseProductItem($code, $name, $type = 'Produk', $category = '-')
    {
        // Cek jika produk sudah ada dalam daftar terpilih
        $exists = false;
        foreach ($this->selectedProductItems as $item) {
            if ($item['code'] === $code && $item['name'] === $name) {
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $this->selectedProductItems[] = [
                'code' => $code ?: '-',
                'name' => $name,
                'type' => $type ?: 'Produk',
                'category' => $category ?: '-'
            ];

            // Update settingKeywords untuk kompatibilitas pencarian
            $keywordsArr = array_map(function($i) {
                return '[' . $i['code'] . '] ' . $i['name'];
            }, $this->selectedProductItems);

            $this->settingKeywords = implode(', ', $keywordsArr);

            // Auto-fill nama target jika masih kosong
            if (empty($this->settingTargetName) && !empty($name)) {
                $this->settingTargetName = $name;
            }
        }

        // Otomatis menutup modal pop-up katalog produk
        $this->showProductSelectorModal = false;
    }

    public function removeSelectedProductItem($index)
    {
        if (isset($this->selectedProductItems[$index])) {
            unset($this->selectedProductItems[$index]);
            $this->selectedProductItems = array_values($this->selectedProductItems);

            $keywordsArr = array_map(function($i) {
                return '[' . $i['code'] . '] ' . $i['name'];
            }, $this->selectedProductItems);

            $this->settingKeywords = implode(', ', $keywordsArr);
        }
    }

    public function openAddTargetModal()
    {
        $this->reset([
            'settingTargetName', 'settingKeywords', 'settingTargetQty', 'settingTargetAmount', 
            'selectedTargetId', 'productSearchQuery', 'suggestedProducts', 'settingSelectedProductCode',
            'settingScopeType', 'settingScopeOutletId', 'settingScopeEmployeeId', 'settingScopePositionId',
            'settingScopeOutletIds', 'settingScopeEmployeeIds', 'settingScopePositionIds',
            'settingCashbackType', 'settingCashbackFlatValue', 'settingCashbackPctValue', 'settingCashbackLimit',
            'selectedProductItems', 'productSelectorSearch'
        ]);
        $this->settingDataSource = 'ipos';
        $this->settingPeriod = now()->format('Y-m');
        $this->isEditMode = false;
        $this->showSettingModal = true;
    }

    public function editProductTarget(int $id)
    {
        $target = \App\Models\KpiProductTarget::findOrFail($id);
        $this->selectedTargetId = $target->id;
        $this->settingTargetName = $target->target_name;
        $this->settingKeywords = $target->product_keywords;
        $this->settingTargetQty = $target->target_qty;
        $this->settingTargetAmount = (int) $target->target_amount;
        $this->settingPeriod = $target->period_month;
        
        $this->settingScopeType = $target->scope_type ?? 'global';
        $this->settingScopeOutletId = $target->scope_outlet_id;
        $this->settingScopeEmployeeId = $target->scope_employee_id;
        $this->settingScopePositionId = $target->scope_position_id;
        
        $this->settingScopeOutletIds = array_map('strval', $target->outlets_json ?? ($target->scope_outlet_id ? [$target->scope_outlet_id] : []));
        $this->settingScopePositionIds = array_map('strval', $target->positions_json ?? ($target->scope_position_id ? [$target->scope_position_id] : []));
        $this->settingScopeEmployeeIds = array_map('strval', $target->employees_json ?? ($target->scope_employee_id ? [$target->scope_employee_id] : []));

        $this->settingCashbackType = $target->cashback_type ?? 'none';
        $this->settingCashbackFlatValue = (string) (int) $target->cashback_flat_value;
        $this->settingCashbackPctValue = (string) (float) $target->cashback_pct_value;
        $this->settingCashbackLimit = (string) (int) $target->cashback_limit;

        $this->productSearchQuery = '';
        $this->suggestedProducts = [];

        // Parse keywords ke selectedProductItems
        $this->selectedProductItems = [];
        $rawKw = $target->product_keywords ?? '';

        if (preg_match('/^\[(.*?)\]\s*(.*)$/', $rawKw, $m)) {
            $this->selectedProductItems[] = [
                'code' => $m[1],
                'name' => $m[2],
                'type' => 'Produk',
                'category' => '-'
            ];
        } else {
            $rawKwArr = array_filter(array_map('trim', explode(',', $rawKw)));
            foreach ($rawKwArr as $kw) {
                $code = '-';
                $name = $kw;
                if (preg_match('/^\[(.*?)\]\s*(.*)$/', $kw, $m)) {
                    $code = $m[1];
                    $name = $m[2];
                }
                $this->selectedProductItems[] = [
                    'code' => $code,
                    'name' => $name,
                    'type' => 'Produk',
                    'category' => '-'
                ];
            }
        }

        $this->isEditMode = true;
        $this->showSettingModal = true;
    }

    public function saveProductTarget()
    {
        $this->validate([
            'settingTargetName' => 'required|string|max:100',
            'settingKeywords' => 'required|string',
            'settingTargetQty' => 'required|integer|min:0',
            'settingTargetAmount' => 'required|numeric|min:0',
            'settingPeriod' => 'required|string|max:7',
            'settingCashbackType' => 'required|in:none,flat_per_qty,pct_of_amount',
            'settingCashbackFlatValue' => 'required|numeric|min:0',
            'settingCashbackPctValue' => 'required|numeric|min:0',
            'settingCashbackLimit' => 'required|numeric|min:0',
        ]);

        $outletsArr = !empty($this->settingScopeOutletIds) ? array_map('intval', $this->settingScopeOutletIds) : ($this->settingScopeOutletId ? [(int)$this->settingScopeOutletId] : []);
        $positionsArr = !empty($this->settingScopePositionIds) ? array_map('intval', $this->settingScopePositionIds) : ($this->settingScopePositionId ? [(int)$this->settingScopePositionId] : []);
        $employeesArr = !empty($this->settingScopeEmployeeIds) ? array_map('intval', $this->settingScopeEmployeeIds) : ($this->settingScopeEmployeeId ? [(int)$this->settingScopeEmployeeId] : []);

        // Otomatiskan penentuan scope_type secara cerdas & presisi
        $computedScopeType = 'global';
        if (!empty($employeesArr)) {
            $computedScopeType = 'employee';
        } elseif (!empty($positionsArr) && !empty($outletsArr)) {
            $computedScopeType = 'outlet'; // Cabang & Jabatan Spesifik
        } elseif (!empty($positionsArr)) {
            $computedScopeType = 'position'; // Jabatan Spesifik All Outlet
        } elseif (!empty($outletsArr)) {
            $computedScopeType = 'outlet'; // Cabang Spesifik All Position
        }

        $dataPayload = [
            'target_name' => $this->settingTargetName,
            'product_keywords' => $this->settingKeywords,
            'target_qty' => $this->settingTargetQty,
            'target_amount' => $this->settingTargetAmount,
            'period_month' => $this->settingPeriod,
            'scope_type' => $computedScopeType,
            'scope_outlet_id' => !empty($outletsArr) ? $outletsArr[0] : null,
            'scope_employee_id' => !empty($employeesArr) ? $employeesArr[0] : null,
            'scope_position_id' => !empty($positionsArr) ? $positionsArr[0] : null,
            'outlets_json' => $outletsArr,
            'positions_json' => $positionsArr,
            'employees_json' => $employeesArr,
            'cashback_type' => $this->settingCashbackType,
            'cashback_flat_value' => $this->settingCashbackType === 'flat_per_qty' ? $this->settingCashbackFlatValue : 0,
            'cashback_pct_value' => $this->settingCashbackType === 'pct_of_amount' ? $this->settingCashbackPctValue : 0,
            'cashback_limit' => $this->settingCashbackLimit,
        ];

        if ($this->isEditMode && $this->selectedTargetId) {
            $target = \App\Models\KpiProductTarget::findOrFail($this->selectedTargetId);
            $target->update($dataPayload);
            session()->flash('success', 'Target produk berhasil diperbarui.');
        } else {
            \App\Models\KpiProductTarget::create($dataPayload);
            session()->flash('success', 'Target produk baru berhasil ditambahkan.');
        }

        $this->showSettingModal = false;
        $this->reset([
            'settingTargetName', 'settingKeywords', 'settingTargetQty', 'settingTargetAmount', 
            'selectedTargetId', 'settingScopeType', 'settingScopeOutletId', 'settingScopeEmployeeId', 'settingScopePositionId',
            'settingCashbackType', 'settingCashbackFlatValue', 'settingCashbackPctValue', 'settingCashbackLimit'
        ]);
    }

    public function deleteProductTarget(int $id)
    {
        \App\Models\KpiProductTarget::destroy($id);
        session()->flash('success', 'Target produk berhasil dihapus.');
    }

    public function closeSettingModal()
    {
        $this->showSettingModal = false;
    }

    // === FITUR TEMPLATE & BULK IMPORT TARGET KPI ===
    public bool $showImportKpiModal = false;
    public string $importTargetType = 'product'; // 'product' | 'category_brand'
    public $importTargetMonth;
    public $importTargetYear;
    public $importFile;

    public function openImportKpiModal()
    {
        $this->importTargetMonth = $this->filterTargetMonth ?: now()->month;
        $this->importTargetYear  = $this->filterTargetYear ?: now()->year;
        $this->importFile        = null;
        $this->showImportKpiModal = true;
    }

    public function closeImportKpiModal()
    {
        $this->showImportKpiModal = false;
        $this->importFile         = null;
    }

    public function downloadProductTargetTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KpiProductTargetTemplateExport(),
            'Template_Target_Produk_KPI.xlsx'
        );
    }

    public function exportProductTargetsData()
    {
        $m = (int)($this->filterTargetMonth ?: now()->month);
        $y = (int)($this->filterTargetYear ?: now()->year);
        $fileName = "Data_Target_Produk_KPI_{$m}_{$y}.xlsx";

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KpiProductTargetDataExport($m, $y),
            $fileName
        );
    }

    public function downloadCategoryBrandTargetTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KpiCategoryBrandTargetTemplateExport(),
            'Template_Target_Jenis_Merek_KPI.xlsx'
        );
    }

    public function exportCategoryBrandTargetsData()
    {
        $m = (int)($this->filterTargetMonth ?: now()->month);
        $y = (int)($this->filterTargetYear ?: now()->year);
        $fileName = "Data_Target_Jenis_Merek_KPI_{$m}_{$y}.xlsx";

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KpiCategoryBrandTargetDataExport($m, $y),
            $fileName
        );
    }

    public function processKpiImport()
    {
        $this->validate([
            'importTargetType'  => 'required|in:product,category_brand',
            'importTargetMonth' => 'required|integer|between:1,12',
            'importTargetYear'  => 'required|integer|min:2020|max:2035',
            'importFile'        => 'required|file|max:10240',
        ]);

        try {
            $sheets = \Maatwebsite\Excel\Facades\Excel::toArray(new \stdClass(), $this->importFile);
            $rows = $sheets[0] ?? [];
        } catch (\Exception $e) {
            $this->addError('importFile', 'Gagal membaca file Excel: ' . $e->getMessage());
            return;
        }

        // Hapus baris header (baris pertama)
        if (!empty($rows)) {
            array_shift($rows);
        }

        if (empty($rows)) {
            $this->addError('importFile', 'File Excel kosong atau format tidak valid.');
            return;
        }

        $m = (int)$this->importTargetMonth;
        $y = (int)$this->importTargetYear;
        $targetDateStr = Carbon::create($y, $m, 1)->toDateString();
        $periodMonthStr = Carbon::create($y, $m, 1)->format('Y-m');

        $importedCount = 0;

        if ($this->importTargetType === 'product') {
            $allOutlets   = \App\Models\Outlet::select('id', 'code', 'name')->get();
            $allPositions = \App\Models\Position::select('id', 'title')->get();
            $allEmployees = \App\Models\Employee::select('id', 'employee_code', 'nik')->get();

            foreach ($rows as $row) {
                if (empty($row[0])) continue;

                $targetName = trim($row[0]);
                
                // Deteksi apakah format Smart Template Baru (15 Kolom A-O) atau Format Lama
                if (count($row) >= 15 && (is_numeric($row[7] ?? null) || is_numeric($row[9] ?? null))) {
                    // --- FORMAT SMART TEMPLATE BARU (A - O) ---
                    $codeStr      = trim($row[1] ?? '');
                    $nameStr      = trim($row[2] ?? '');
                    $scopeStr     = strtolower(trim($row[3] ?? 'global'));
                    $outletStr    = trim($row[4] ?? '');
                    $positionStr  = trim($row[5] ?? '');
                    $employeeStr  = trim($row[6] ?? '');
                    $minQty       = (int)($row[7] ?? 0);
                    $minAmount    = (float)str_replace(['Rp', '.', ' '], '', $row[8] ?? '0');
                    $targetQty    = (int)($row[9] ?? 0);
                    $targetAmount = (float)str_replace(['Rp', '.', ' '], '', $row[10] ?? '0');
                    $cashbackTypeStr = strtolower(trim($row[11] ?? 'none'));
                    $flatVal      = (float)str_replace(['Rp', '.', ' '], '', $row[12] ?? '0');
                    $pctVal       = (float)str_replace(['%', ' '], '', $row[13] ?? '0');
                    $limitVal     = (float)str_replace(['Rp', '.', ' '], '', $row[14] ?? '0');

                    // Extract Product Keywords
                    if (!empty($codeStr) && !empty($nameStr)) {
                        $keywords = "[{$codeStr}] {$nameStr}";
                    } elseif (!empty($codeStr)) {
                        $keywords = $codeStr;
                    } else {
                        $keywords = $nameStr;
                    }
                } else {
                    // --- FALLBACK FORMAT LAMA ---
                    $outletStr    = trim($row[1] ?? '');
                    $positionStr  = trim($row[2] ?? '');
                    $employeeStr  = '';
                    $minQty       = 0;
                    $minAmount    = 0;
                    $keywords     = trim($row[4] ?? '');
                    $targetQty    = (int)($row[5] ?? 0);
                    $targetAmount = (float)str_replace(['Rp', '.', ' '], '', $row[6] ?? '0');
                    $cashbackTypeStr = strtolower(trim($row[7] ?? 'none'));
                    $flatVal      = (float)str_replace(['Rp', '.', ' '], '', $row[8] ?? '0');
                    $pctVal       = (float)str_replace(['%', ' '], '', $row[9] ?? '0');
                    $limitVal     = (float)str_replace(['Rp', '.', ' '], '', $row[10] ?? '0');
                }

                // Process multi-select Outlet Codes
                $outletsArr = [];
                if (!empty($outletStr)) {
                    $rawCodes = array_map('trim', explode(',', $outletStr));
                    foreach ($rawCodes as $c) {
                        $cClean = preg_replace('/^\[|\]$/', '', explode(' - ', $c)[0] ?? $c);
                        $match = $allOutlets->first(fn($o) => strcasecmp($o->code, $cClean) === 0 || strcasecmp($o->name, $cClean) === 0);
                        if ($match) {
                            $outletsArr[] = (int)$match->id;
                        }
                    }
                }

                // Process multi-select Positions/Roles
                $positionsArr = [];
                if (!empty($positionStr)) {
                    $rawPos = array_map('trim', explode(',', $positionStr));
                    foreach ($rawPos as $pName) {
                        $match = $allPositions->first(fn($pos) => strcasecmp($pos->title, $pName) === 0);
                        if ($match) {
                            $positionsArr[] = (int)$match->id;
                        }
                    }
                }

                // Process multi-select Employees
                $employeesArr = [];
                if (!empty($employeeStr)) {
                    $rawEmp = array_map('trim', explode(',', $employeeStr));
                    foreach ($rawEmp as $eCode) {
                        $eClean = preg_replace('/^\[|\]$/', '', explode(' - ', $eCode)[0] ?? $eCode);
                        $match = $allEmployees->first(fn($emp) => strcasecmp($emp->employee_code, $eClean) === 0 || strcasecmp($emp->nik, $eClean) === 0);
                        if ($match) {
                            $employeesArr[] = (int)$match->id;
                        }
                    }
                }

                // Compute scope_type (Prioritaskan outlet jika outlet & position keduanya terisi)
                $computedScopeType = 'global';
                if (!empty($employeesArr)) {
                    $computedScopeType = 'employee';
                } elseif (!empty($outletsArr)) {
                    $computedScopeType = 'outlet';
                } elseif (!empty($positionsArr)) {
                    $computedScopeType = 'position';
                }

                // Cashback Type mapping
                $computedCashbackType = 'none';
                if (str_contains($cashbackTypeStr, 'flat') || str_contains($cashbackTypeStr, 'rupiah')) {
                    $computedCashbackType = 'flat_per_qty';
                } elseif (str_contains($cashbackTypeStr, 'persen') || str_contains($cashbackTypeStr, 'pct') || str_contains($cashbackTypeStr, '%')) {
                    $computedCashbackType = 'pct_of_amount';
                }

                \App\Models\KpiProductTarget::create([
                    'period_month'           => $periodMonthStr,
                    'target_name'            => $targetName,
                    'product_keywords'       => $keywords,
                    'min_qty'                => $minQty,
                    'min_amount'             => $minAmount,
                    'target_qty'             => $targetQty,
                    'target_amount'          => $targetAmount,
                    'scope_type'             => $computedScopeType,
                    'scope_outlet_id'        => !empty($outletsArr) ? $outletsArr[0] : null,
                    'scope_position_id'      => !empty($positionsArr) ? $positionsArr[0] : null,
                    'outlets_json'           => array_values(array_unique($outletsArr)),
                    'positions_json'         => array_values(array_unique($positionsArr)),
                    'employees_json'         => array_values(array_unique($employeesArr)),
                    'cashback_type'          => $computedCashbackType,
                    'cashback_flat_value'    => $flatVal,
                    'cashback_pct_value'     => $pctVal,
                    'cashback_limit'         => $limitVal,
                ]);

                $importedCount++;
            }
            session()->flash('success', "Berhasil mengimpor {$importedCount} Target Produk untuk Periode {$m}/{$y}.");
        } else {
            $allOutlets = \App\Models\Outlet::select('id', 'code', 'name')->get();
            $allPositions = \App\Models\Position::select('id', 'title')->get();

            foreach ($rows as $row) {
                if (empty($row[0])) continue;

                $titleTarget  = trim($row[0]);
                $outletStr    = trim($row[1] ?? '');
                $positionStr  = trim($row[2] ?? '');
                $targetTypeStr = strtolower(trim($row[3] ?? 'category'));
                $itemsStr     = trim($row[4] ?? '');
                $targetQty    = (int)($row[5] ?? 0);
                $targetAmount = (float)str_replace(['Rp', '.', ' '], '', $row[6] ?? '0');
                $growthPct    = (float)str_replace(['%', ' '], '', $row[7] ?? '0');
                $bonusPerQty  = (float)str_replace(['Rp', '.', ' '], '', $row[8] ?? '0');
                $maxBonusQty  = (float)str_replace(['Rp', '.', ' '], '', $row[9] ?? '0');
                $bonusPct     = (float)str_replace(['%', ' '], '', $row[10] ?? '0');
                $maxBonusPct  = (float)str_replace(['%', ' '], '', $row[11] ?? '0');

                $itemsArr = array_values(array_filter(array_map('trim', explode(',', $itemsStr))));

                // Determine target_type
                $computedTargetType = (str_contains($targetTypeStr, 'merek') || str_contains($targetTypeStr, 'brand')) ? 'brand' : 'category';

                // Process multi-select Outlet Codes
                $outletsArr = [];
                if (!empty($outletStr)) {
                    $rawCodes = array_map('trim', explode(',', $outletStr));
                    foreach ($rawCodes as $c) {
                        $match = $allOutlets->first(fn($o) => strcasecmp($o->code, $c) === 0 || strcasecmp($o->name, $c) === 0);
                        if ($match) {
                            $outletsArr[] = (int)$match->id;
                        }
                    }
                }

                // Process multi-select Positions/Roles
                $positionsArr = [];
                if (!empty($positionStr)) {
                    $rawPos = array_map('trim', explode(',', $positionStr));
                    foreach ($rawPos as $pName) {
                        $match = $allPositions->first(fn($pos) => strcasecmp($pos->title, $pName) === 0);
                        if ($match) {
                            $positionsArr[] = (int)$match->id;
                        }
                    }
                }

                \App\Models\OutletProductTarget::create([
                    'target_month'          => $targetDateStr,
                    'title_target'          => $titleTarget,
                    'target_type'           => $computedTargetType,
                    'items_json'            => $itemsArr,
                    'target_name'           => !empty($itemsArr) ? implode(', ', $itemsArr) : $titleTarget,
                    'data_source'           => 'all',
                    'outlet_id'             => !empty($outletsArr) ? $outletsArr[0] : null,
                    'position_id'           => !empty($positionsArr) ? $positionsArr[0] : null,
                    'outlets_json'          => array_values(array_unique($outletsArr)),
                    'positions_json'        => array_values(array_unique($positionsArr)),
                    'target_amount'         => $targetAmount,
                    'target_qty'            => $targetQty,
                    'growth_pct'            => $growthPct,
                    'bonus_per_qty'         => $bonusPerQty,
                    'max_bonus_qty_amount'  => $maxBonusQty,
                    'bonus_pct_amount'      => $bonusPct,
                    'max_bonus_pct_amount'  => $maxBonusPct,
                ]);

                $importedCount++;
            }
            session()->flash('success', "Berhasil mengimpor {$importedCount} Target Jenis & Merek Barang untuk Periode {$m}/{$y}.");
        }

        $this->showImportKpiModal = false;
        $this->importFile         = null;
    }

    public function render()
    {
        $y = (int) $this->selectedYear;

        // 1. Resolve date range & dates array
        $dateRange = $this->kpiService->resolveDateRange(
            $this->period,
            $y,
            (int) $this->filterFromMonth,
            (int) $this->filterToMonth,
            (int) $this->filterFromYear,
            (int) $this->filterToYear,
            $this->filterFromDate,
            $this->filterToDate
        );
        $this->startDate = $dateRange['startDate']->toDateString();
        $this->endDate   = $dateRange['endDate']->toDateString();

        $dates = $this->kpiService->buildDateArray($dateRange['startDate'], $dateRange['endDate']);

        // 2. Fetch master data
        $outlets     = Outlet::orderBy('code', 'asc')->get();
        $outletsById = $outlets->keyBy('id');
        
        $employeesQuery = Employee::with(['user', 'outlet', 'position'])->where('employees.is_active', true);
        if ($this->selectedPositionId) {
            $employeesQuery->where('employees.position_id', $this->selectedPositionId);
        }

        // Apply Position kpi_view_scope Hierarchy Access Filtering
        $user = auth()->user();
        if ($user && $user->employee) {
            $userEmp = $user->employee;
            $posTitle = strtolower(trim($userEmp->position->title ?? ''));
            $userRole = strtolower(trim($user->role ?? ''));

            $isTopManagement = $userRole === 'owner' 
                || str_contains($userRole, 'direktur') 
                || str_contains($userRole, 'manager') 
                || str_contains($posTitle, 'owner') 
                || str_contains($posTitle, 'direktur') 
                || str_contains($posTitle, 'manager') 
                || str_contains($posTitle, 'manajer');

            $scope = $isTopManagement ? 'all' : ($userEmp->position->kpi_view_scope ?? 'all');

            if ($scope === 'personal') {
                $employeesQuery->where('employees.id', $userEmp->id);
            } elseif ($scope === 'outlet' && $userEmp->outlet_id) {
                $employeesQuery->where('employees.outlet_id', $userEmp->outlet_id);
            }
        }

        // Temuan #6 partial: SQL ORDER BY untuk sort non-computed (push ke DB engine)
        // Note: Sort by computed fields (total_kpi, achievement_pct) tetap PHP karena
        // nilai ini tidak ada di DB sebelum kalkulasi — memerlukan materialized KPI results table.
        if ($this->sortField === 'name') {
            $employeesQuery->leftJoin('users as e_sort', 'employees.user_id', '=', 'e_sort.id')
                ->select('employees.*')
                ->orderBy('e_sort.name', $this->sortDirection);
        }

        $employees = $employeesQuery->get();

        // 3. Fetch dynamic product targets matching the active period
        $activeMonths = [];
        $tempStart = $dateRange['startDate']->copy()->startOfMonth();
        $tempEnd = $dateRange['endDate']->copy()->startOfMonth();
        while ($tempStart->lte($tempEnd)) {
            $activeMonths[] = $tempStart->format('Y-m');
            $tempStart->addMonth();
        }

        $kpiProductTargets = \App\Models\KpiProductTarget::whereIn('period_month', $activeMonths)
            ->orderBy('target_name', 'asc')
            ->get();

        $activeDates = [];
        foreach ($activeMonths as $am) {
            $activeDates[] = $am . '-01';
        }

        $outletProductTargetsForTabs = \App\Models\OutletProductTarget::where(function($q) use ($activeDates, $activeMonths) {
            $q->whereIn('target_month', $activeDates);
            foreach ($activeMonths as $am) {
                $q->orWhere('target_month', 'like', $am . '%');
            }
        })->orderBy('target_name', 'asc')->get();

        // Gabungkan kedua sumber target produk ke $productTargets (Grouping Unik By Target Name)
        $rawTargets = collect();
        foreach ($kpiProductTargets as $kpt) {
            $rawTargets->push((object)[
                'id' => 'pt_' . $kpt->id,
                'target_name' => trim($kpt->target_name),
            ]);
        }
        foreach ($outletProductTargetsForTabs as $opt) {
            $displayName = !empty($opt->title_target) ? trim($opt->title_target) : trim($opt->target_name);
            $rawTargets->push((object)[
                'id' => 'opt_' . $opt->id,
                'target_name' => $displayName,
            ]);
        }

        // Grouping Unik: Hanya tampilkan 1 opsi nama judul unik pada Dropdown Halaman Utama
        $productTargets = $rawTargets->unique('target_name')->values();

        // 4. Build lookup maps
        $attendanceMap = $this->kpiService->buildAttendanceMap($dateRange['startDate'], $dateRange['endDate']);
        $maps          = $this->kpiService->buildOutletAndGuardsMaps($dates, $employees, $attendanceMap, $dateRange['startDate'], $dateRange['endDate']);
        $targetMap     = $this->kpiService->buildTargetMap($dateRange['startDate'], $dateRange['endDate']);
        $salesMap      = $this->kpiService->buildSalesMap($dateRange['startDate'], $dateRange['endDate'], $this->targetType);

        // 5. Compute Summary Recap & Materialize to Database
        $selectedOutletIdInt = $this->selectedOutletId ? (int) $this->selectedOutletId : null;

        $recapData = $this->kpiService->computeRecapData(
            $employees,
            $dates,
            $dateRange['endDate'],
            $salesMap,
            $maps['activeOutletMap'],
            $maps['guardsCountMap'],
            $targetMap,
            $outletsById,
            $this->targetType,
            $selectedOutletIdInt
        );

        $this->kpiService->materializeResults(
            $recapData,
            $dateRange['startDate'],
            $dateRange['endDate'],
            $this->targetType,
            $selectedOutletIdInt
        );

        // 6. Apply Filter, Sort, Pagination via SQL murni on kpi_results
        $paginationResult = $this->kpiService->queryMaterializedResults(
            $dateRange['startDate'],
            $dateRange['endDate'],
            $this->targetType,
            $selectedOutletIdInt,
            $this->search,
            $this->sortField,
            $this->sortDirection,
            $this->page,
            $this->perPage
        );

        $paginatedRecapData       = $paginationResult['data'];
        $totalPages               = $paginationResult['totalPages'];
        $this->filteredTotalCount = $paginationResult['totalItems'];

        // 7. Compute Daily Details for selected employee
        $selectedEmp = $employees->firstWhere('id', $this->selectedEmployeeId);
        $dailyData   = [];
        if ($selectedEmp) {
            $dailySalesMap   = $this->kpiService->buildDailySalesMap($dateRange['startDate'], $dateRange['endDate'], $this->targetType);
            $backupOutletMap = $this->kpiService->buildBackupOutletMap(
                $dateRange['startDate'],
                $dateRange['endDate'],
                [$selectedEmp->employee_code],
                $this->targetType
            );

            $dailyData = $this->kpiService->computeDailyData(
                $selectedEmp,
                $dates,
                $dailySalesMap,
                $maps['activeOutletMap'],
                $maps['guardsCountMap'],
                $attendanceMap,
                $targetMap,
                $this->targetType,
                $backupOutletMap
            );
        }

        // 8. Query dynamic target list for settings tab with live search & monthly period filters
        $settingPeriodStr = sprintf('%04d-%02d', $this->filterTargetYear, $this->filterTargetMonth);
        $settingTargetsQuery = \App\Models\KpiProductTarget::where('period_month', $settingPeriodStr);

        if (!empty(trim($this->searchTarget))) {
            $term = '%' . trim($this->searchTarget) . '%';
            $settingTargetsQuery->where(function($q) use ($term) {
                $q->where('target_name', 'like', $term)
                  ->orWhere('product_keywords', 'like', $term);
            });
        }

        $settingProductTargets = $settingTargetsQuery->orderBy('target_name', 'asc')->get();

        $m = $this->outletFilterMonth ?: now()->month;
        $y = $this->outletFilterYear ?: now()->year;
        $outletTargetDate = Carbon::create($y, (int)$m, 1)->toDateString();
        $outletProductTargets = \App\Models\OutletProductTarget::where('target_month', $outletTargetDate)->get()->groupBy('outlet_id');

        // Query master Kategori & Brand dari ProductCatalog terintegrasi presisi berdasar source_type ('ipos' vs 'otomax')
        $catQuery = \App\Models\ProductCatalog::whereNotNull('category')->where('category', '!=', '');
        $brandQuery = \App\Models\ProductCatalog::whereNotNull('brand')->where('brand', '!=', '');

        if ($this->outletDataSource === 'otomax') {
            $catQuery->where('source_type', 'otomax');
            $brandQuery->where('source_type', 'otomax');
        } elseif ($this->outletDataSource === 'ipos') {
            $catQuery->where(function($q) {
                $q->where('source_type', 'ipos')->orWhereNull('source_type');
            });
            $brandQuery->where(function($q) {
                $q->where('source_type', 'ipos')->orWhereNull('source_type');
            });
        }

        $catalogCategories = $catQuery->distinct()->orderBy('category', 'asc')->pluck('category');
        $catalogBrands = $brandQuery->distinct()->orderBy('brand', 'asc')->pluck('brand');

        // 9. Build employeeOutletsMap (Cabang Penjualan / Kontribusi)
        $codeToEmployeeMap = [];
        foreach ($employees as $emp) {
            if ($emp->employee_code) {
                $codeToEmployeeMap[strtolower(trim($emp->employee_code))] = $emp->id;
            }
        }

        $outletsAggregated = \App\Models\DailySalesItem::query()
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->leftJoin('outlets', 'daily_sales_items.outlet_id', '=', 'outlets.id')
            ->whereBetween('daily_sales_reports.date', [$dateRange['startDate']->toDateString(), $dateRange['endDate']->toDateString()])
            ->whereIn('daily_sales_items.type', ['TRXX', 'IPOS_DETAIL'])
            ->select(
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

        return view('livewire.owner.kpi-matrix', [
            'outlets'               => $outlets,
            'employees'             => $employees,
            'positions'             => \App\Models\Position::orderBy('title', 'asc')->get(),
            'recapData'             => $paginatedRecapData,
            'employeeOutletsMap'    => $employeeOutletsMap,
            'dailyData'             => $dailyData,
            'selectedEmp'           => $selectedEmp,
            'totalPages'            => $totalPages,
            'totalItems'            => $this->filteredTotalCount,
            'productTargets'        => $productTargets,
            'settingProductTargets' => $settingProductTargets,
            'outletProductTargets'  => $outletProductTargets,
            'catalogCategories'     => $catalogCategories,
            'catalogBrands'         => $catalogBrands,
        ]);
    }

    public array $positionCanManageAccess = [];
    public array $positionCanManageProductTargets = [];
    public array $positionCanManageBrandTargets = [];

    public function openAccessModal()
    {
        $positions = \App\Models\Position::all();
        $this->positionAccessScopes = [];
        $this->positionCanManageAccess = [];
        $this->positionCanManageProductTargets = [];
        $this->positionCanManageBrandTargets = [];

        foreach ($positions as $pos) {
            $this->positionAccessScopes[$pos->id] = $pos->kpi_view_scope ?? 'all';
            $this->positionCanManageAccess[$pos->id] = (bool)($pos->can_manage_access ?? false);
            $this->positionCanManageProductTargets[$pos->id] = (bool)($pos->can_manage_product_targets ?? false);
            $this->positionCanManageBrandTargets[$pos->id] = (bool)($pos->can_manage_brand_targets ?? false);
        }

        $this->showAccessModal = true;
    }

    public function closeAccessModal()
    {
        $this->showAccessModal = false;
    }

    public function saveAccessSettings()
    {
        foreach ($this->positionAccessScopes as $posId => $scope) {
            \App\Models\Position::where('id', $posId)->update([
                'kpi_view_scope'             => $scope,
                'can_manage_access'          => !empty($this->positionCanManageAccess[$posId]),
                'can_manage_product_targets' => !empty($this->positionCanManageProductTargets[$posId]),
                'can_manage_brand_targets'   => !empty($this->positionCanManageBrandTargets[$posId]),
            ]);
        }

        $this->showAccessModal = false;
        session()->flash('success', 'Pengaturan Hak Akses & Scope Visibilitas KPI berhasil diperbarui.');
    }
}

