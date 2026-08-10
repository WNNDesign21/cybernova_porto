<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Outlet;
use App\Models\OutletTarget;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OutletTargetManagement extends Component
{
    use WithFileUploads;

    public $month;
    public $year;
    public $selectedOutletId = '';
    public $excelFile;
    
    // Form Edit/Create States
    public $targets = []; // outlet_id => [target_otomax, growth_otomax, target_ipos, growth_ipos, target_tarik_tunai, growth_tarik_tunai, employee_count]

    // Target Produk / Jenis / Merek Modal State
    public $showProductTargetModal = false;
    public $selectedTargetOutletId;
    public $productTargetType = 'category'; // 'category' | 'brand'
    public $productTargetName = '';
    public $productTargetAmount = 0;
    public $productTargetQty = 0;
    public $productTargetGrowth = 0;
    public $editingProductTargetId = null;

    public function openProductTargetModal($outletId)
    {
        $this->selectedTargetOutletId = $outletId;
        $this->resetProductTargetForm();
        $this->showProductTargetModal = true;
    }

    public function resetProductTargetForm()
    {
        $this->editingProductTargetId = null;
        $this->productTargetType = 'category';
        $this->productTargetName = '';
        $this->productTargetAmount = 0;
        $this->productTargetQty = 0;
        $this->productTargetGrowth = 0;
    }

    public function editProductTarget($id)
    {
        $pt = \App\Models\OutletProductTarget::findOrFail($id);
        $this->editingProductTargetId = $pt->id;
        $this->selectedTargetOutletId = $pt->outlet_id;
        $this->productTargetType = $pt->target_type;
        $this->productTargetName = $pt->target_name;
        $this->productTargetAmount = (float)$pt->target_amount;
        $this->productTargetQty = (int)$pt->target_qty;
        $this->productTargetGrowth = (float)$pt->growth_pct;
        $this->showProductTargetModal = true;
    }

    public function saveProductTarget()
    {
        $this->validate([
            'selectedTargetOutletId' => 'required|exists:outlets,id',
            'productTargetType' => 'required|in:category,brand',
            'productTargetName' => 'required|string|max:100',
            'productTargetAmount' => 'required|numeric|min:0',
            'productTargetQty' => 'required|integer|min:0',
            'productTargetGrowth' => 'required|numeric|min:0',
        ]);

        $targetDate = Carbon::create($this->year, (int)$this->month, 1)->toDateString();

        \App\Models\OutletProductTarget::updateOrCreate(
            ['id' => $this->editingProductTargetId],
            [
                'outlet_id' => $this->selectedTargetOutletId,
                'target_month' => $targetDate,
                'target_type' => $this->productTargetType,
                'target_name' => $this->productTargetName,
                'target_amount' => $this->productTargetAmount,
                'target_qty' => $this->productTargetQty,
                'growth_pct' => $this->productTargetGrowth,
            ]
        );

        $this->showProductTargetModal = false;
        $this->resetProductTargetForm();
        session()->flash('message', 'Target jenis/merek barang berhasil disimpan.');
    }

    public function deleteProductTarget($id)
    {
        \App\Models\OutletProductTarget::destroy($id);
        session()->flash('message', 'Target jenis/merek barang berhasil dihapus.');
    }

    public function mount()
    {
        $this->month = sprintf('%02d', Carbon::now()->month);
        $this->year = Carbon::now()->year;
        $this->loadTargets();
    }

    public function updatedMonth()
    {
        $this->loadTargets();
    }

    public function updatedYear()
    {
        $this->loadTargets();
    }

    public function loadTargets()
    {
        $outlets = Outlet::all();
        $targetDate = Carbon::create($this->year, (int)$this->month, 1)->toDateString();
        
        $existingTargets = OutletTarget::where('target_month', $targetDate)
            ->get()
            ->keyBy('outlet_id');

        $this->targets = [];
        foreach ($outlets as $outlet) {
            if (isset($existingTargets[$outlet->id])) {
                $target = $existingTargets[$outlet->id];
                $this->targets[$outlet->id] = [
                    'target_otomax' => (float)$target->target_otomax,
                    'growth_otomax' => (float)$target->growth_otomax,
                    'target_ipos' => (float)$target->target_ipos,
                    'growth_ipos' => (float)$target->growth_ipos,
                    'target_tarik_tunai' => (float)$target->target_tarik_tunai,
                    'growth_tarik_tunai' => (float)$target->growth_tarik_tunai,
                    'employee_count' => (int)$target->employee_count,
                ];
            } else {
                // Default employee count dynamically from current active employees
                $empCount = Employee::where('outlet_id', $outlet->id)->where('is_active', true)->count();

                $this->targets[$outlet->id] = [
                    'target_otomax' => 0.0,
                    'growth_otomax' => 0.0,
                    'target_ipos' => 0.0,
                    'growth_ipos' => 0.0,
                    'target_tarik_tunai' => 0.0,
                    'growth_tarik_tunai' => 0.0,
                    'employee_count' => $empCount,
                ];
            }
        }
    }

    public function recommendBaseline()
    {
        $targetMonthDate = Carbon::create($this->year, (int)$this->month, 1);
        $threeMonthsAgo = $targetMonthDate->copy()->subMonths(3);
        $startDateStr = $threeMonthsAgo->startOfMonth()->toDateString();
        $endDateStr = $targetMonthDate->copy()->subMonth()->endOfMonth()->toDateString();

        // 1. Ambil pemetaan kode sales ke outlet_id untuk grouping di memory
        $employees = Employee::whereNotNull('employee_code')->get(['employee_code', 'outlet_id']);
        $salesCodeToOutlet = $employees->pluck('outlet_id', 'employee_code')->toArray();
        $allActiveCodes = $employees->pluck('employee_code')->toArray();

        // Jaga-jaga jika belum ada kode sales terdaftar
        if (empty($allActiveCodes)) {
            foreach ($this->targets as $outletId => $t) {
                $this->targets[$outletId]['target_otomax'] = 0.0;
                $this->targets[$outletId]['target_ipos'] = 0.0;
                $this->targets[$outletId]['target_tarik_tunai'] = 0.0;
            }
            session()->flash('message', 'Rekomendasi target dasar bernilai 0 karena tidak ada data kode sales karyawan.');
            return;
        }

        // 2. Satu query tunggal (Single Query) untuk menghitung total penjualan per kode sales & per type
        $salesRaw = DB::table('daily_sales_items')
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->whereIn('daily_sales_items.sales_code', $allActiveCodes)
            ->whereBetween('daily_sales_reports.date', [$startDateStr, $endDateStr])
            ->whereIn('daily_sales_items.type', ['TRXX', 'IPOS_FINANCE', 'TARIK_TUNAI'])
            ->select('daily_sales_items.sales_code', 'daily_sales_items.type', DB::raw('SUM(daily_sales_items.amount) as total_amount'))
            ->groupBy('daily_sales_items.sales_code', 'daily_sales_items.type')
            ->get();

        // 3. Kelompokkan data hasil query berdasarkan outlet_id & jenis penjualan di PHP Memory
        $outletTotals = []; // [outlet_id][type] => total_amount
        foreach ($salesRaw as $row) {
            $outletId = $salesCodeToOutlet[$row->sales_code] ?? null;
            if ($outletId) {
                $outletTotals[$outletId][$row->type] = ($outletTotals[$outletId][$row->type] ?? 0.0) + (float)$row->total_amount;
            }
        }

        // 4. Masukkan hasil rata-rata 3 bulan ke array state targets
        $outlets = Outlet::all();
        foreach ($outlets as $outlet) {
            $otomaxTotal = $outletTotals[$outlet->id]['TRXX'] ?? 0.0;
            $iposTotal = $outletTotals[$outlet->id]['IPOS_FINANCE'] ?? 0.0;
            $tarikTunaiTotal = $outletTotals[$outlet->id]['TARIK_TUNAI'] ?? 0.0;

            $this->targets[$outlet->id]['target_otomax'] = round($otomaxTotal / 3, 2);
            $this->targets[$outlet->id]['target_ipos'] = round($iposTotal / 3, 2);
            $this->targets[$outlet->id]['target_tarik_tunai'] = round($tarikTunaiTotal / 3, 2);
        }

        session()->flash('message', 'Rekomendasi target dasar (baseline) berhasil dihitung dari rata-rata penjualan 3 bulan ke belakang.');
    }

    public function copyFromLastMonth()
    {
        $currentTargetMonth = Carbon::create($this->year, (int)$this->month, 1);
        $lastMonth = $currentTargetMonth->copy()->subMonth();

        $lastMonthTargets = OutletTarget::where('target_month', $lastMonth->toDateString())
            ->get()
            ->keyBy('outlet_id');

        if ($lastMonthTargets->isEmpty()) {
            session()->flash('error', 'Data target bulan sebelumnya tidak ditemukan.');
            return;
        }

        foreach ($this->targets as $outletId => $values) {
            if (isset($lastMonthTargets[$outletId])) {
                $lastTarget = $lastMonthTargets[$outletId];
                $this->targets[$outletId] = [
                    'target_otomax' => (float)$lastTarget->target_otomax,
                    'growth_otomax' => (float)$lastTarget->growth_otomax,
                    'target_ipos' => (float)$lastTarget->target_ipos,
                    'growth_ipos' => (float)$lastTarget->growth_ipos,
                    'target_tarik_tunai' => (float)$lastTarget->target_tarik_tunai,
                    'growth_tarik_tunai' => (float)$lastTarget->growth_tarik_tunai,
                    'employee_count' => (int)$lastTarget->employee_count,
                ];
            }
        }

        session()->flash('message', 'Data target berhasil disalin dari bulan ' . $lastMonth->translatedFormat('F Y') . '.');
    }

    public function save()
    {
        $targetDate = Carbon::create($this->year, (int)$this->month, 1)->toDateString();

        foreach ($this->targets as $outletId => $targetData) {
            // Validasi sederhana: target & growth harus non-negatif
            if ($targetData['target_otomax'] < 0 || $targetData['growth_otomax'] < 0 ||
                $targetData['target_ipos'] < 0 || $targetData['growth_ipos'] < 0 ||
                $targetData['target_tarik_tunai'] < 0 || $targetData['growth_tarik_tunai'] < 0 ||
                $targetData['employee_count'] < 0) {
                
                session()->flash('error', 'Semua nominal target dan pertumbuhan harus bernilai positif.');
                return;
            }

            OutletTarget::updateOrCreate(
                [
                    'outlet_id' => $outletId,
                    'target_month' => $targetDate,
                ],
                [
                    'target_otomax' => $targetData['target_otomax'],
                    'growth_otomax' => $targetData['growth_otomax'],
                    'target_ipos' => $targetData['target_ipos'],
                    'growth_ipos' => $targetData['growth_ipos'],
                    'target_tarik_tunai' => $targetData['target_tarik_tunai'],
                    'growth_tarik_tunai' => $targetData['growth_tarik_tunai'],
                    'employee_count' => $targetData['employee_count'],
                ]
            );
        }

        session()->flash('message', 'Data target cabang berhasil disimpan untuk bulan ' . Carbon::parse($targetDate)->translatedFormat('F Y') . '.');
    }

    public function exportExcel()
    {
        $targetDate = Carbon::create($this->year, (int)$this->month, 1)->toDateString();
        $outlets = Outlet::orderBy('code')->get();
        
        $existingTargets = OutletTarget::where('target_month', $targetDate)
            ->get()
            ->keyBy('outlet_id');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Target ' . $this->month . '-' . $this->year);

        $headers = [
            'A1' => 'KODE OUTLET',
            'B1' => 'NAMA OUTLET',
            'C1' => 'TARGET OTOMAX',
            'D1' => 'GROWTH OTOMAX',
            'E1' => 'TARGET IPOS',
            'F1' => 'GROWTH IPOS',
            'G1' => 'TARGET TARIK TUNAI',
            'H1' => 'GROWTH TARIK TUNAI',
            'I1' => 'JUMLAH KARYAWAN',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $row = 2;
        foreach ($outlets as $ot) {
            $target = $existingTargets->get($ot->id);
            $targetOtomax = $target ? (float)$target->target_otomax : 0.0;
            $growthOtomax = $target ? (float)$target->growth_otomax : 0.0;
            $targetIpos = $target ? (float)$target->target_ipos : 0.0;
            $growthIpos = $target ? (float)$target->growth_ipos : 0.0;
            $targetTarikTunai = $target ? (float)$target->target_tarik_tunai : 0.0;
            $growthTarikTunai = $target ? (float)$target->growth_tarik_tunai : 0.0;
            $empCount = $target ? (int)$target->employee_count : Employee::where('outlet_id', $ot->id)->where('is_active', true)->count();

            $sheet->setCellValue('A' . $row, $ot->code);
            $sheet->setCellValue('B' . $row, $ot->name);
            $sheet->setCellValue('C' . $row, $targetOtomax);
            $sheet->setCellValue('D' . $row, $growthOtomax);
            $sheet->setCellValue('E' . $row, $targetIpos);
            $sheet->setCellValue('F' . $row, $growthIpos);
            $sheet->setCellValue('G' . $row, $targetTarikTunai);
            $sheet->setCellValue('H' . $row, $growthTarikTunai);
            $sheet->setCellValue('I' . $row, $empCount);
            $row++;
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Target_Outlet_' . $this->month . '_' . $this->year . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function importExcel()
    {
        $this->validate([
            'excelFile' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $filePath = $this->excelFile->getRealPath();

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $importedCount = 0;
            $outletsByCode = Outlet::all()->keyBy('code');

            for ($row = 2; $row <= $highestRow; $row++) {
                $code = trim($sheet->getCell('A' . $row)->getValue() ?? '');
                if (empty($code)) continue;

                $outlet = $outletsByCode->get($code);
                if (!$outlet) continue;

                $targetOtomax = (float) $sheet->getCell('C' . $row)->getValue();
                $growthOtomax = (float) $sheet->getCell('D' . $row)->getValue();
                $targetIpos = (float) $sheet->getCell('E' . $row)->getValue();
                $growthIpos = (float) $sheet->getCell('F' . $row)->getValue();
                $targetTarikTunai = (float) $sheet->getCell('G' . $row)->getValue();
                $growthTarikTunai = (float) $sheet->getCell('H' . $row)->getValue();
                $empCount = (int) $sheet->getCell('I' . $row)->getValue();

                $this->targets[$outlet->id] = [
                    'target_otomax' => $targetOtomax,
                    'growth_otomax' => $growthOtomax,
                    'target_ipos' => $targetIpos,
                    'growth_ipos' => $growthIpos,
                    'target_tarik_tunai' => $targetTarikTunai,
                    'growth_tarik_tunai' => $growthTarikTunai,
                    'employee_count' => $empCount,
                ];
                $importedCount++;
            }

            session()->flash('message', "Pratinjau Impor Berhasil: $importedCount data target dimuat ke form. Klik 'Simpan Target Bulanan' untuk menyimpan permanen.");
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }

        $this->excelFile = null;
    }

    public function render()
    {
        $query = Outlet::query();
        if ($this->selectedOutletId) {
            $query->where('id', $this->selectedOutletId);
        }
        $targetDate = Carbon::create($this->year, (int)$this->month, 1)->toDateString();
        $productTargets = \App\Models\OutletProductTarget::where('target_month', $targetDate)->get()->groupBy('outlet_id');

        return view('livewire.owner.outlet-target-management', [
            'outlets' => $query->orderBy('code')->get(),
            'allOutlets' => Outlet::orderBy('code')->get(),
            'productTargets' => $productTargets,
        ]);
    }
}
