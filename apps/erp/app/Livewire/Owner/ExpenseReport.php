<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Expense;
use App\Models\ExpensePaymentMethod;
use App\Models\Outlet;
use App\Models\ExpenseCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;

class ExpenseReport extends Component
{
    use WithPagination, WithFileUploads;

    public $startDate;
    public $endDate;
    public $outletId = '';
    public $categoryCode = '';
    public $brandCode = '';
    public $costCenterFilter = '';
    public $search = '';
    public $statusFilter = '';
    public $paymentSourceFilter = ''; // Filter Sumber Kas Beban dinamis
    public int $perPage = 15;

    // Setting states
    public $isSettingModalOpen = false;
    public $allowedRoles = []; // array map role (departemen) => ['view', 'create', 'edit', 'delete']
    public $allRoles = [];
    public $allowedPositions = []; // array map position ID => ['view', 'create', 'edit', 'delete']
    public $allPositions = [];

    public $excelFile;
    public array $importPreview = [];
    public bool $showImportSetupModal = false;
    public bool $showImportModal = false;
    public bool $showImportRollbackModal = false;

    // Edit Modal states
    public bool $showEditModal = false;
    public $editExpenseId;
    public $editIposNo;
    public $editAmount;
    public $editDate;
    public $editDescription;
    public $editPaymentMethod;
    public $editCostCenter;
    public $editBrandCode;
    public $editCategoryCode;
    public $editStatus;
    public $editPaymentNotes;
    public $editRejectNotes;
    public $editRollbackNotes;

    // Detail Modal States
    public bool $showDetailModal = false;
    public $selectedExpenseId;

    public $importMonth;
    public $importYear;

    public function viewDetail($id)
    {
        $this->selectedExpenseId = $id;
        $this->showDetailModal = true;
    }

    public function getExpenseLogsProperty()
    {
        if (!$this->selectedExpenseId) {
            return collect();
        }

        $logs = \DB::table('audit_logs')
            ->where('target_table', 'expenses')
            ->orderBy('timestamp', 'desc')
            ->get();

        return $logs->filter(function($log) {
            $old = json_decode($log->old_json, true) ?: [];
            $new = json_decode($log->new_json, true) ?: [];
            return ($old['id'] ?? null) == $this->selectedExpenseId || ($new['id'] ?? null) == $this->selectedExpenseId;
        })->map(function($log) {
            $user = \App\Models\User::find($log->user_id);
            $log->user_name = $user ? $user->name : 'System';
            $log->changes = [];
            
            $old = json_decode($log->old_json, true) ?: [];
            $new = json_decode($log->new_json, true) ?: [];
            
            $keysToCompare = [
                'ipos_transaction_no', 'amount', 'date', 'description', 
                'payment_method', 'payment_proof_img', 'payment_notes', 
                'status', 'rollback_notes', 'reject_notes'
            ];

            foreach ($keysToCompare as $key) {
                $oldVal = $old[$key] ?? null;
                $newVal = $new[$key] ?? null;
                if ($oldVal != $newVal) {
                    $log->changes[$key] = [
                        'old' => $oldVal,
                        'new' => $newVal
                    ];
                }
            }
            return $log;
        });
    }

    protected $queryString = [
        'outletId' => ['except' => ''],
        'categoryCode' => ['except' => ''],
        'brandCode' => ['except' => ''],
        'costCenterFilter' => ['except' => ''],
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'paymentSourceFilter' => ['except' => ''],
        'perPage' => ['except' => 15],
    ];

    public function mount()
    {
        // Default to current month
        $this->startDate = request('startDate', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $this->endDate = request('endDate', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $this->importMonth = (int) date('m');
        $this->importYear = (int) date('Y');
    }

    public function updating()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->outletId = '';
        $this->categoryCode = '';
        $this->brandCode = '';
        $this->costCenterFilter = '';
        $this->search = '';
        $this->statusFilter = '';
        $this->paymentSourceFilter = '';
        $this->resetPage();
    }

    public function setStatusFilter(string $status)
    {
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function exportExcel()
    {
        $query = Expense::query()
            ->with(['outlet', 'employee.user'])
            ->whereBetween('date', [$this->startDate, $this->endDate]);

        if ($this->outletId) {
            $query->where('outlet_id', $this->outletId);
        }

        if ($this->categoryCode) {
            $query->where('category_code', 'like', $this->categoryCode . '%');
        }

        if ($this->brandCode) {
            $parsedCode = trim(explode(' - ', $this->brandCode)[0]);
            $query->where(function($q) use ($parsedCode) {
                $q->where('brand_code', $parsedCode)
                  ->orWhere('brand_code', 'like', $parsedCode . ' %')
                  ->orWhere('brand_code', 'like', $parsedCode . '%');
            });
        }

        if ($this->costCenterFilter) {
            $query->where('cost_center', $this->costCenterFilter);
        }

        if ($this->paymentSourceFilter) {
            if ($this->paymentSourceFilter === 'company_cash') {
                $query->where(function($q) {
                    $q->where('payment_source', 'Kas Beban Perusahaan')
                      ->orWhere(fn($sq) => $sq->whereNull('payment_source')->where('payment_method', 'like', 'TKCAB%'));
                });
            } elseif ($this->paymentSourceFilter === 'bank_cash_all') {
                $bankNames = ExpensePaymentMethod::banks()->pluck('name')->toArray();
                $query->where(function($q) use ($bankNames) {
                    $q->where('payment_source', 'like', 'Kas Bank %')
                      ->orWhereIn('payment_method', $bankNames);
                });
            } else {
                $rawVal = $this->paymentSourceFilter; // contoh: "TF BCA"
                $bankName = trim(str_replace('TF', '', $rawVal)); // contoh: "BCA"
                
                $query->where(function($q) use ($rawVal, $bankName) {
                    $q->where('payment_source', $rawVal)
                      ->orWhere('payment_source', 'Kas Bank ' . $bankName)
                      ->orWhere('payment_method', $rawVal)
                      ->orWhere('payment_method', 'Kas Bank ' . $bankName);
                });
            }
        }

        if ($this->statusFilter) {
            if ($this->statusFilter === 'pending_all') {
                $query->whereIn('status', ['pending', 'manager_approved']);
            } else {
                $query->where('status', $this->statusFilter);
            }
        }

        if ($this->search) {
            $query->where(function($q) {
                $q->where('description', 'like', '%' . $this->search . '%')
                  ->orWhere('ipos_transaction_no', 'like', '%' . $this->search . '%')
                  ->orWhere('brand_code', 'like', '%' . $this->search . '%')
                  ->orWhere('category_code', 'like', '%' . $this->search . '%')
                  ->orWhereHas('employee.user', function($userQuery) {
                      $userQuery->where('name', 'like', '%' . $this->search . '%');
                  });
            });
        }

        $expenses = $query->latest('date')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Mutasi Kas & Beban');

        // Headers
        $headers = [
            'A1' => 'TANGGAL',
            'B1' => 'OUTLET',
            'C1' => 'PEMBAYARAN (SUMBER KAS)',
            'D1' => 'JENIS SUMBER KAS',
            'E1' => 'NOMINAL BEBAN',
            'F1' => 'MEREK BEBAN',
            'G1' => 'KATEGORI BEBAN',
            'H1' => 'NO TRANSAKSI IPOS',
            'I1' => 'PENGUKUHAN (ALOKASI BEBAN/UNIT)',
            'J1' => 'KETERANGAN',
            'K1' => 'STATUS',
            'L1' => 'DIAJUKAN OLEH',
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
        foreach ($expenses as $expense) {
            $pmReal = $expense->payment_source ?: ($expense->payment_method ?: '');
            $jenisSumberKas = 'Lainnya';
            if (str_starts_with($pmReal, 'TKCAB') || str_starts_with($pmReal, 'TK') || str_contains(strtolower($pmReal), 'kas beban perusahaan')) {
                $jenisSumberKas = 'Kas Beban Perusahaan';
            } else {
                $paymentMethodData = \App\Models\ExpensePaymentMethod::where('name', $pmReal)->first();
                if (!$paymentMethodData && str_starts_with($pmReal, 'Kas Bank ')) {
                    $pureName = str_replace('Kas Bank ', 'TF ', $pmReal);
                    $paymentMethodData = \App\Models\ExpensePaymentMethod::where('name', $pureName)->first();
                }

                if ($paymentMethodData) {
                    if ($paymentMethodData->type === 'bank') {
                        $jenisSumberKas = 'Kas Bank';
                    } elseif ($paymentMethodData->type === 'company_cash') {
                        $jenisSumberKas = 'Kas Beban Perusahaan';
                    } else {
                        $jenisSumberKas = 'Lainnya';
                    }
                } elseif (str_contains(strtolower($pmReal), 'bank') || str_starts_with($pmReal, 'TF')) {
                    $jenisSumberKas = 'Kas Bank';
                }
            }

            $sheet->setCellValue('A' . $row, Carbon::parse($expense->date)->format('d/m/Y'));
            $sheet->setCellValue('B' . $row, $expense->outlet ? $expense->outlet->name : '-');
            $sheet->setCellValue('C' . $row, $expense->payment_source ?: ($expense->payment_method ?: '-'));
            $sheet->setCellValue('D' . $row, $jenisSumberKas);
            $sheet->setCellValue('E' . $row, (float) $expense->amount);
            $sheet->setCellValue('F' . $row, $expense->brand_name ?: '-');
            $sheet->setCellValue('G' . $row, $expense->category_name ?: '-');
            $sheet->setCellValue('H' . $row, $expense->ipos_transaction_no ?: '-');
            $sheet->setCellValue('I' . $row, $expense->cost_center ?: ($expense->outlet ? $expense->outlet->name : '-'));
            $sheet->setCellValue('J' . $row, $expense->description);
            $sheet->setCellValue('K' . $row, strtoupper($expense->status));
            $sheet->setCellValue('L' . $row, $expense->employee ? ($expense->employee->employee_code . ' - ' . ($expense->employee->user->name ?? '')) : '-');
            
            // Format nominal as IDR Currency
            $sheet->getStyle('E' . $row)->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $row++;
        }

        $lastRow = $row - 1;
        $totalRange = 'A1:L' . $lastRow;

        // Apply grid border
        $sheet->getStyle($totalRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Enable Wrap Text for descriptive columns in Excel
        $sheet->getStyle('J2:J' . $lastRow)->getAlignment()->setWrapText(true);

        // Set explicit proportional widths
        $widths = [
            'A' => 12, // Tanggal
            'B' => 18, // Outlet
            'C' => 25, // Pembayaran (Sumber Kas)
            'D' => 22, // Jenis Sumber Kas (Kolom baru)
            'E' => 18, // Nominal
            'F' => 15, // Merek
            'G' => 18, // Kategori
            'H' => 15, // No IPOS
            'I' => 25, // Pengukuhan
            'J' => 35, // Keterangan (Lebih lebar & wrap)
            'K' => 15, // Status
            'L' => 25, // Diajukan Oleh
        ];

        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Mutasi_Kas_Beban_' . $this->startDate . '_to_' . $this->endDate . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function editExpense($id)
    {
        $expense = Expense::findOrFail($id);
        $this->editExpenseId = $expense->id;
        $this->editIposNo = $expense->ipos_transaction_no;
        $this->editAmount = $expense->amount;
        $this->editDate = $expense->date;
        $this->editDescription = $expense->description;
        $this->editPaymentMethod = $expense->payment_method;
        $this->editCostCenter = $expense->cost_center;
        $this->editBrandCode = $expense->brand_code ? trim(explode(' ', $expense->brand_code)[0]) : null;
        $this->editCategoryCode = $expense->category_code ? trim(explode(' ', $expense->category_code)[0]) : null;
        $this->editStatus = $expense->status;
        $this->editPaymentNotes = $expense->payment_notes;
        $this->editRejectNotes = $expense->reject_notes;
        $this->editRollbackNotes = $expense->rollback_notes;

        $this->showEditModal = true;
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->reset([
            'editExpenseId', 'editIposNo', 'editAmount', 'editDate', 
            'editDescription', 'editPaymentMethod', 'editCostCenter', 
            'editBrandCode', 'editCategoryCode', 'editStatus', 
            'editPaymentNotes', 'editRejectNotes', 'editRollbackNotes'
        ]);
    }

    public function saveEdit()
    {
        $this->validate([
            'editIposNo' => 'required|string|max:100',
            'editAmount' => 'required|numeric|min:1',
            'editDate' => 'required|date',
            'editDescription' => 'required|string|max:1000',
            'editPaymentMethod' => 'required|string',
            'editCostCenter' => 'required|string',
            'editBrandCode' => 'nullable|string',
            'editStatus' => 'required|string|in:pending,manager_approved,approved,rejected',
        ]);

        if ($this->editExpenseId) {
            $expense = Expense::findOrFail($this->editExpenseId);
            
            // Resolve category_code automatically from brand if selected
            $categoryCode = $this->editCategoryCode;
            if ($this->editBrandCode) {
                $cleanBrandCode = trim(explode(' - ', $this->editBrandCode)[0]);
                $brand = \App\Models\ExpenseBrand::where('code', $cleanBrandCode)->first();
                if ($brand) {
                    $categoryCode = $brand->category_code;
                }
            }

            $oldBrandCode = $expense->brand_code;
            $oldDate = $expense->date;

            $expense->update([
                'ipos_transaction_no' => $this->editIposNo,
                'amount' => $this->editAmount,
                'date' => $this->editDate,
                'description' => $this->editDescription,
                'payment_method' => $this->editPaymentMethod,
                'cost_center' => $this->editCostCenter,
                'brand_code' => $this->editBrandCode,
                'category_code' => $categoryCode,
                'status' => $this->editStatus,
                'payment_notes' => $this->editPaymentNotes,
                'reject_notes' => $this->editRejectNotes,
                'rollback_notes' => $this->editRollbackNotes,
            ]);

            // Recalculate brand limits
            if ($oldBrandCode) {
                Expense::recalculateBrandLimit($oldBrandCode, $oldDate);
            }
            if ($expense->brand_code) {
                Expense::recalculateBrandLimit($expense->brand_code, $expense->date);
            }

            $this->closeEditModal();
            session()->flash('success', 'Data pengeluaran berhasil diperbarui.');
        }
    }

    public function render()
    {
        // 1. Build Query for listing
        $query = Expense::query()
            ->with(['outlet', 'employee.user'])
            ->whereBetween('date', [$this->startDate, $this->endDate]);

        if ($this->outletId) {
            $query->where('outlet_id', $this->outletId);
        }

        if ($this->categoryCode) {
            $query->where('category_code', 'like', $this->categoryCode . '%');
        }

        if ($this->brandCode) {
            $parsedCode = trim(explode(' - ', $this->brandCode)[0]);
            $query->where(function($q) use ($parsedCode) {
                $q->where('brand_code', $parsedCode)
                  ->orWhere('brand_code', 'like', $parsedCode . ' %')
                  ->orWhere('brand_code', 'like', $parsedCode . '%');
            });
        }

        if ($this->costCenterFilter) {
            $query->where('cost_center', $this->costCenterFilter);
        }

        if ($this->search) {
            $query->where(function($q) {
                $q->where('description', 'like', '%' . $this->search . '%')
                  ->orWhere('ipos_transaction_no', 'like', '%' . $this->search . '%')
                  ->orWhere('brand_code', 'like', '%' . $this->search . '%')
                  ->orWhere('category_code', 'like', '%' . $this->search . '%')
                  ->orWhereHas('employee.user', function($userQuery) {
                      $userQuery->where('name', 'like', '%' . $this->search . '%');
                  });
            });
        }

        // Filter Sumber Kas Beban Dinamis
        if ($this->paymentSourceFilter) {
            if ($this->paymentSourceFilter === 'company_cash') {
                $query->where(function($q) {
                    $q->where('payment_source', 'Kas Beban Perusahaan')
                      ->orWhere(fn($sq) => $sq->whereNull('payment_source')->where('payment_method', 'like', 'TKCAB%'));
                });
            } elseif ($this->paymentSourceFilter === 'bank_cash_all') {
                $bankNames = ExpensePaymentMethod::banks()->pluck('name')->toArray();
                $query->where(function($q) use ($bankNames) {
                    $q->where('payment_source', 'like', 'Kas Bank %')
                      ->orWhereIn('payment_method', $bankNames);
                });
            } else {
                $rawVal = $this->paymentSourceFilter; // contoh: "TF BCA"
                $bankName = trim(str_replace('TF', '', $rawVal)); // contoh: "BCA"
                
                $query->where(function($q) use ($rawVal, $bankName) {
                    $q->where('payment_source', $rawVal)
                      ->orWhere('payment_source', 'Kas Bank ' . $bankName)
                      ->orWhere('payment_method', $rawVal)
                      ->orWhere('payment_method', 'Kas Bank ' . $bankName);
                });
            }
        }

        // 2. Fetch Aggregations (Optimized to a single query)
        $aggregates = (clone $query)->selectRaw("
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_approved,
            SUM(CASE WHEN status IN ('pending', 'manager_approved', 'approved') THEN amount ELSE 0 END) as total_pending,
            SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) as total_rejected,
            COUNT(*) as total_count
        ")->first();

        $totalApproved = $aggregates->total_approved ?? 0;
        $totalPending = $aggregates->total_pending ?? 0;
        $totalRejected = $aggregates->total_rejected ?? 0;
        $totalCount = $aggregates->total_count ?? 0;

        if ($this->statusFilter) {
            if ($this->statusFilter === 'pending_all') {
                $query->whereIn('status', ['pending', 'manager_approved', 'approved']);
            } else {
                $query->where('status', $this->statusFilter);
            }
        }

        // 3. Paginated list
        $expenses = $query->latest('date')->paginate($this->perPage);

        // 4. Lookups
        $outlets = Outlet::orderBy('code')->get();
        $categories = ExpenseCategory::orderBy('code')->get();
        $brands = \App\Models\ExpenseBrand::orderBy('code')->get();
        $costCenters = Expense::whereNotNull('cost_center')
            ->where('cost_center', '!=', '')
            ->distinct()
            ->orderBy('cost_center')
            ->pluck('cost_center');
        $dbOutletCodes = Outlet::where('code', 'like', 'TK%')
            ->orderBy('code')
            ->pluck('code')
            ->map(fn($c) => strtoupper($c))
            ->toArray();
        $extraMethods = ExpensePaymentMethod::active()->orderBy('sort_order')->orderBy('name')->pluck('name')->toArray();
        $paymentMethods = array_merge($dbOutletCodes, $extraMethods);

        $selectedExpense = $this->selectedExpenseId ? Expense::with(['employee.user', 'outlet', 'approver'])->find($this->selectedExpenseId) : null;

        return view('livewire.owner.expense-report', [
            'expenses' => $expenses,
            'outlets' => $outlets,
            'categories' => $categories,
            'brands' => $brands,
            'costCenters' => $costCenters,
            'paymentMethods' => $paymentMethods,
            'totalApproved' => $totalApproved,
            'totalPending' => $totalPending,
            'totalRejected' => $totalRejected,
            'totalCount' => $totalCount,
            'selectedExpense' => $selectedExpense,
        ]);
    }

    public function openImportSetup()
    {
        $this->excelFile = null;
        $this->importPreview = [];
        $this->importMonth = (int) date('m');
        $this->importYear = (int) date('Y');
        $this->showImportSetupModal = true;
    }

    public function updatedExcelFile()
    {
        $this->validate([
            'importMonth' => 'required|numeric|between:1,12',
            'importYear' => 'required|numeric|between:2020,2035',
            'excelFile' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $filePath = $this->excelFile->getRealPath();
        $selectedPeriod = sprintf('%04d-%02d', $this->importYear, $this->importMonth);
        $selectedMonthYearSuffix = sprintf('%02d%02d', $this->importMonth, substr($this->importYear, -2));
        
        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();
            
            // Baca baris pertama sebagai Header untuk pemetaan dinamis
            $headerRow = $sheet->rangeToArray('A1:' . $highestColumn . '1', NULL, TRUE, FALSE)[0];
            $headerMap = [];
            foreach ($headerRow as $idx => $val) {
                if ($val !== null) {
                    $headerMap[strtoupper(trim($val))] = $idx;
                }
            }

            // Definisikan map pencarian header
            $keyMap = [
                'brand_code'   => ['KODE MEREK', 'KODE', 'KODE_MEREK'],
                'brand_name'   => ['NAMA MEREK', 'NAMA_MEREK'],
                'nominal'      => ['NOMINAL', 'JUMLAH', 'AMOUNT'],
                'description'  => ['KETERANGAN', 'DESKRIPSI'],
                'tanggal'      => ['TANGGAL', 'DATE'],
                'no_transaksi' => ['NO. IPOS', 'NO TRANSAKSI', 'NO_TRANSAKSI', 'NO IPOS'],
                'outlet_code'  => ['DEP', 'OUTLET', 'CABANG'],
                'payment_method'=> ['NAMA KAS BANK', 'NAMA_KAS_BANK', 'KAS BANK']
            ];

            $colIndex = [];
            foreach ($keyMap as $key => $headers) {
                $colIndex[$key] = null;
                foreach ($headers as $headerName) {
                    if (isset($headerMap[$headerName])) {
                        $colIndex[$key] = $headerMap[$headerName];
                        break;
                    }
                }
            }

            // Fallback ke index default (template lama 7 kolom) jika header dinamis tidak ditemukan
            if ($colIndex['brand_code'] === null) {
                $colIndex = [
                    'brand_code'    => 0,
                    'brand_name'    => 1,
                    'nominal'       => 2,
                    'description'   => 3,
                    'tanggal'       => 4,
                    'no_transaksi'  => 5,
                    'outlet_code'   => 6,
                    'payment_method'=> null,
                ];
            }

            $preview = [];
            
            for ($row = 2; $row <= $highestRow; $row++) {
                $rowData = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, NULL, TRUE, FALSE)[0];
                
                $brandCodeRaw = $colIndex['brand_code'] !== null ? ($rowData[$colIndex['brand_code']] ?? null) : null;
                $brandNameRaw = $colIndex['brand_name'] !== null ? ($rowData[$colIndex['brand_name']] ?? null) : null;
                $nominalRaw = $colIndex['nominal'] !== null ? ($rowData[$colIndex['nominal']] ?? null) : null;
                $descriptionRaw = $colIndex['description'] !== null ? ($rowData[$colIndex['description']] ?? null) : null;
                $tanggalRaw = $colIndex['tanggal'] !== null ? ($rowData[$colIndex['tanggal']] ?? null) : null;
                $noTransaksi = $colIndex['no_transaksi'] !== null ? ($rowData[$colIndex['no_transaksi']] ?? null) : null;
                $outletCodeRaw = $colIndex['outlet_code'] !== null ? ($rowData[$colIndex['outlet_code']] ?? null) : null;
                $payMethodRaw = $colIndex['payment_method'] !== null ? ($rowData[$colIndex['payment_method']] ?? null) : null;
                
                if (empty($brandCodeRaw) && empty($noTransaksi)) {
                    continue;
                }
                
                $merekStr = trim(($brandCodeRaw ? $brandCodeRaw . ' ' : '') . ($brandNameRaw ?? ''));
                
                $dateStr = null;
                if ($tanggalRaw) {
                    if (is_numeric($tanggalRaw)) {
                        $dateObj = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalRaw);
                        $dateStr = $dateObj->format('Y-m-d');
                    } else {
                        try {
                            $dateStr = Carbon::parse($tanggalRaw)->format('Y-m-d');
                        } catch (\Exception $e) {
                            $dateStr = date('Y-m-d');
                        }
                    }
                } else {
                    $dateStr = date('Y-m-d');
                }
                
                $amount = 0;
                if ($nominalRaw) {
                    $amount = (float) filter_var($nominalRaw, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                }
                
                $brandCode = null;
                $categoryCode = null;
                $brandName = null;
                
                if ($brandCodeRaw) {
                    $brandCode = trim($brandCodeRaw);
                    $brand = \App\Models\ExpenseBrand::where('code', $brandCode)->first();
                    if ($brand) {
                        $categoryCode = $brand->category_code;
                        $brandName = $brand->name;
                    } else {
                        $catPotential = substr($brandCode, 0, 4) . '00';
                        $categoryCode = $catPotential;
                        $brandName = $brandNameRaw ?: trim(substr($merekStr, strlen($brandCode)));
                    }
                } else {
                    $brandName = $brandNameRaw ?: $merekStr;
                }
                
                $outletId = null;
                $outletName = 'Unknown';
                
                if ($outletCodeRaw) {
                    $outletCodeRaw = trim($outletCodeRaw);
                    $searchCode = $outletCodeRaw;
                    if (str_starts_with(strtoupper($outletCodeRaw), 'MSB')) {
                        $searchCode = 'TKCAB' . substr($outletCodeRaw, 3);
                    }
                    
                    if (str_starts_with(strtoupper($outletCodeRaw), 'GND')) {
                        $outlet = \App\Models\Outlet::where('code', 'OFFICE')
                            ->orWhere('name', 'like', '%Office%')
                            ->orWhere('name', 'like', '%Head Office%')
                            ->orWhere('code', 'OUT001')
                            ->first();
                    } else {
                        $outlet = \App\Models\Outlet::where('code', $searchCode)->first();
                    }
                    
                    if ($outlet) {
                        $outletId = $outlet->id;
                        $outletName = $outlet->name;
                    }
                }
                
                $alreadyExists = false;
                if ($noTransaksi) {
                    $alreadyExists = Expense::where('ipos_transaction_no', $noTransaksi)
                        ->where('brand_code', $brandCode)
                        ->where('amount', $amount)
                        ->exists();
                }

                $periodMismatch = false;
                $warningMessage = '';
                if (substr($dateStr, 0, 7) !== $selectedPeriod) {
                    $periodMismatch = true;
                    $warningMessage .= "Tanggal ($dateStr) beda periode ($selectedPeriod). ";
                }
                if ($noTransaksi && !str_ends_with(trim($noTransaksi), '/' . $selectedMonthYearSuffix)) {
                    $periodMismatch = true;
                    $warningMessage .= "No Transaksi beda akhiran (/$selectedMonthYearSuffix). ";
                }
                
                $preview[] = [
                    'merek' => $merekStr,
                    'tanggal' => $dateStr,
                    'nominal' => $amount,
                    'no_transaksi' => $noTransaksi,
                    'brand_code' => $brandCode,
                    'category_code' => $categoryCode,
                    'brand_name' => $brandName,
                    'outlet_id' => $outletId,
                    'outlet_code' => $outletCodeRaw,
                    'outlet_name' => $outletName,
                    'description' => $descriptionRaw ?: $merekStr,
                    'already_exists' => $alreadyExists,
                    'period_mismatch' => $periodMismatch,
                    'warning_message' => trim($warningMessage),
                    'payment_method' => $payMethodRaw ? trim($payMethodRaw) : 'Kas Operasional',
                ];
            }
            
            $this->importPreview = $preview;
            $this->showImportSetupModal = false;
            $this->showImportModal = true;
            
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }
        
        $this->excelFile = null;
    }

    public function saveImport()
    {
        if (empty($this->importPreview)) {
            $this->showImportModal = false;
            return;
        }
        
        $userId = auth()->id();
        
        $importLog = \App\Models\ExpenseImport::create([
            'filename' => $this->excelFile ? $this->excelFile->getClientOriginalName() : 'Laporan_Beban_Manual.xlsx',
            'period' => sprintf('%04d-%02d', $this->importYear, $this->importMonth),
            'record_count' => count($this->importPreview),
            'imported_by' => $userId,
        ]);

        $importedCount = 0;
        
        foreach ($this->importPreview as $row) {
            $categoryCode = $row['category_code'] ?? '8-1000';
            
            $employeeId = null;
            $ownerEmployee = \App\Models\Employee::where('user_id', $userId)->first();
            if ($ownerEmployee) {
                $employeeId = $ownerEmployee->id;
            }
            
            $rawPayMethod = $row['payment_method'] ?? 'Kas Operasional';
            $mappedSource = 'Kas Beban Perusahaan';
            if (preg_match('/bca|mandiri|bni/i', $rawPayMethod)) {
                $mappedSource = 'Kas Bank ' . strtoupper($rawPayMethod);
            }
            
            $targetOutletId = $row['outlet_id'] ?? \App\Models\Outlet::first()->id;
            $amountVal = (float)$row['nominal'];

            // Overwrite jika no transaksi sudah ada (menggunakan updateOrCreate)
            \Illuminate\Support\Facades\DB::transaction(function() use ($row, $employeeId, $categoryCode, $rawPayMethod, $mappedSource, $userId, $importLog, $targetOutletId, $amountVal) {
                // Cari data lama jika ada
                $oldExpense = Expense::where('ipos_transaction_no', $row['no_transaksi'])->first();
                $oldAmount = $oldExpense ? $oldExpense->amount : 0;
                $oldStatus = $oldExpense ? $oldExpense->status : null;
                $oldOutletId = $oldExpense ? $oldExpense->outlet_id : null;
                $oldPeriod = $oldExpense ? \Carbon\Carbon::parse($oldExpense->date)->format('Y-m') : null;

                $expense = Expense::create(
                    [
                        'outlet_id' => $targetOutletId,
                        'employee_id' => $employeeId,
                        'category_id' => $categoryCode,
                        'amount' => $amountVal,
                        'description' => $row['description'] ?? $row['merek'] ?: ('Pengeluaran Kas: ' . $row['no_transaksi']),
                        'evidence_img' => null,
                        'approved_by' => $userId,
                        'paid_by' => $userId,
                        'paid_at' => $row['tanggal'] . ' ' . date('H:i:s'),
                        'status' => 'paid',
                        'date' => $row['tanggal'],
                        'payment_method' => $rawPayMethod,
                        'payment_source' => $mappedSource,
                        'cost_center' => $row['outlet_name'] ?: 'Unknown',
                        'brand_code' => $row['brand_code'],
                        'category_code' => $categoryCode,
                        'ipos_transaction_no' => $row['no_transaksi'],
                        'expense_import_id' => $importLog->id,
                    ]
                );

                // Sinkronisasi limit outlet (spent_amount)
                $newPeriod = \Carbon\Carbon::parse($row['tanggal'])->format('Y-m');

                // 1. Jika data lama berstatus paid/approved dan mengurangi limit, puluhkan limit lama terlebih dahulu
                if ($oldExpense && in_array($oldStatus, ['approved', 'paid'])) {
                    $oldLimit = \App\Models\OutletDepartmentLimit::where('outlet_id', $oldOutletId)
                        ->where('period', $oldPeriod)
                        ->first();
                    if ($oldLimit) {
                        $oldLimit->decrement('spent_amount', $oldAmount);
                    }
                }

                // 2. Tambahkan pemakaian limit baru
                $newLimit = \App\Models\OutletDepartmentLimit::where('outlet_id', $targetOutletId)
                    ->where('period', $newPeriod)
                    ->first();
                if ($newLimit) {
                    $newLimit->increment('spent_amount', $amountVal);
                }
            });
            
            $importedCount++;
        }
        
        $this->showImportModal = false;
        $this->importPreview = [];
        
        session()->flash('success', "$importedCount data beban operasional berhasil diimpor.");
        $this->resetPage();
    }

    /**
     * Download template Excel resmi untuk import beban operasional.
     */
    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import Beban');

        // Header Kolom
        $headers = [
            'A1' => 'KODE MEREK',
            'B1' => 'NAMA MEREK',
            'C1' => 'NOMINAL',
            'D1' => 'KETERANGAN',
            'E1' => 'TANGGAL',
            'F1' => 'NO. IPOS',
            'G1' => 'DEP',
            'H1' => 'NAMA KAS BANK'
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        // Contoh Data (Row 2)
        $sheet->setCellValue('A2', '100101');
        $sheet->setCellValue('B2', 'Kertas A4');
        $sheet->setCellValue('C2', '75000');
        $sheet->setCellValue('D2', 'Pembelian Kertas Print Kantor');
        $sheet->setCellValue('E2', date('Y-m-d'));
        $sheet->setCellValue('F2', 'IPOS/20260718/001');
        $sheet->setCellValue('G2', 'TKCAB01');
        $sheet->setCellValue('H2', 'Kas Beban Perusahaan');

        // Auto-fit column width
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        $filename = 'template_import_beban_' . date('Ymd_His') . '.xlsx';
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function rollbackImport(int $importId)
    {
        $importLog = \App\Models\ExpenseImport::findOrFail($importId);
        
        \Illuminate\Support\Facades\DB::transaction(function() use ($importId, $importLog) {
            $expenses = Expense::where('expense_import_id', $importId)->get();
            
            foreach ($expenses as $expense) {
                if (in_array($expense->status, ['approved', 'paid'])) {
                    $period = \Carbon\Carbon::parse($expense->date)->format('Y-m');
                    $limitObj = \App\Models\OutletDepartmentLimit::where('outlet_id', $expense->outlet_id)
                        ->where('period', $period)
                        ->first();
                    if ($limitObj) {
                        $limitObj->decrement('spent_amount', $expense->amount);
                    }
                }
                $expense->delete();
            }
            
            $importLog->delete();
        });
        
        session()->flash('success', "Rollback berhasil. Data beban operasional dari file '{$importLog->filename}' telah dihapus.");
        $this->showImportRollbackModal = false;
        $this->resetPage();
    }

    public function deleteExpense(int $id)
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();
        session()->flash('success', "Data pengeluaran berhasil dihapus.");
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

        $permission = \App\Models\Permission::where('menu_key', 'finance_report')->first();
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
        $permission = \App\Models\Permission::where('menu_key', 'finance_report')->first();
        if ($permission) {
            $rolesToSave = array_filter($this->allowedRoles, function($val) {
                return $val !== 'none';
            });
            $positionsToSave = array_filter($this->allowedPositions, function($val) {
                return $val !== 'none';
            });

            $permission->update([
                'allowed_roles' => $rolesToSave,
                'allowed_positions' => $positionsToSave
            ]);
        }

        $this->isSettingModalOpen = false;
        session()->flash('success', 'Konfigurasi hak akses laporan mutasi berhasil diperbarui.');
    }
}
