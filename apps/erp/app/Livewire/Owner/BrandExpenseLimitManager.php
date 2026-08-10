<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\ExpenseBrand;
use App\Models\BrandExpenseLimit;
use App\Models\Expense;

use Livewire\WithFileUploads;
use App\Exports\BrandLimitTemplateExport;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BrandExpenseLimitManager extends Component
{
    use WithPagination, WithFileUploads;

    // Form inputs
    public $selectedBrandCode;
    public $limitAmount;
    public $limitAmountDisplay;
    public $period;

    // Filters
    public $filterBrandCode;
    public $filterCategoryCode = '';
    public $filterPeriod;
    public $searchFilterBrand = '';

    // Upload & Import
    public $limitExcelFile;
    public $previewData = [];
    public $showUploadModal = false;

    // Modal states
    public $showCreateModal = false;
    public $editingLimitId = null;

    // Bulk Select States
    public $selectedLimits = [];
    public $selectAll = false;

    // Per page
    public $perPage = 15;

    protected $rules = [
        'selectedBrandCode' => 'required|exists:expense_brands,code',
        'limitAmount' => 'required|numeric|min:0',
        'period' => 'required|string|regex:/^\d{4}-\d{2}$/', // YYYY-MM
    ];

    public function mount()
    {
        $this->period = now()->format('Y-m');
        $this->filterPeriod = now()->format('Y-m');
    }

    public function updatedFilterCategoryCode()
    {
        $this->resetPage();
        $this->filterBrandCode = '';
        $this->searchFilterBrand = '';
    }

    public function updatedFilterBrandCode()
    {
        $this->resetPage();
        if ($this->filterBrandCode) {
            $brand = ExpenseBrand::where('code', $this->filterBrandCode)->first();
            if ($brand) {
                $this->searchFilterBrand = $brand->code . ' - ' . $brand->name;
            }
        } else {
            $this->searchFilterBrand = '';
        }
    }

    public function updatedFilterPeriod()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public function updatedLimitAmountDisplay($value)
    {
        $raw = preg_replace('/[^0-9]/', '', $value);
        if ($raw !== '') {
            $this->limitAmount = (float)$raw;
            $this->limitAmountDisplay = number_format((int)$raw, 0, ',', '.');
        } else {
            $this->limitAmount = 0;
            $this->limitAmountDisplay = '';
        }
    }
    public function downloadTemplate()
    {
        return (new BrandLimitTemplateExport())->download();
    }

    public function exportExcel()
    {
        return (new \App\Exports\BrandExpenseLimitDetailsExport(
            $this->filterBrandCode,
            $this->filterCategoryCode,
            $this->filterPeriod
        ))->download();
    }

    public function updatedLimitExcelFile()
    {
        $this->validate([
            'limitExcelFile' => 'required|file|max:5120|mimes:xlsx,xls',
        ]);

        $this->parsePreview();
    }

    private function parsePreview()
    {
        $this->previewData = [];
        try {
            $path = $this->limitExcelFile->getRealPath();
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            
            $rowIdx = 2; // Mulai dari baris ke-2 (di bawah header)
            while (true) {
                $codeCell = $sheet->getCellByColumnAndRow(1, $rowIdx);
                $code = trim($codeCell->getValue() ?? '');
                $limitVal = $sheet->getCellByColumnAndRow(3, $rowIdx)->getCalculatedValue();
                
                $periodCell = $sheet->getCellByColumnAndRow(4, $rowIdx);
                $periodVal = '';

                if (empty($code) && $limitVal === null) {
                    break;
                }

                // Robust date parsing (including MM-YYYY)
                if (\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($periodCell)) {
                    try {
                        $dateTime = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($periodCell->getValue());
                        $periodVal = $dateTime->format('Y-m');
                    } catch (\Exception $ex) {
                        $periodVal = trim($periodCell->getValue() ?? '');
                    }
                } else {
                    $rawPeriod = trim($periodCell->getValue() ?? '');
                    if (preg_match('/^(\d{2})-(\d{4})$/', $rawPeriod, $matches)) {
                        $periodVal = $matches[2] . '-' . $matches[1];
                    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawPeriod)) {
                        $periodVal = substr($rawPeriod, 0, 7);
                    } elseif (preg_match('/^\d{4}-\d{2}$/', $rawPeriod)) {
                        $periodVal = $rawPeriod;
                    } elseif (is_numeric($rawPeriod)) {
                        try {
                            $dateTime = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawPeriod);
                            $periodVal = $dateTime->format('Y-m');
                        } catch (\Exception $ex) {
                            $periodVal = $rawPeriod;
                        }
                    } else {
                        try {
                            $periodVal = \Carbon\Carbon::parse($rawPeriod)->format('Y-m');
                        } catch (\Exception $e) {
                            $periodVal = $rawPeriod;
                        }
                    }
                }

                // Cari brand
                $brand = ExpenseBrand::where('code', $code)->first();

                $status = 'Valid';
                $note = '';

                if (!$brand) {
                    $status = 'Error';
                    $note .= 'Merek "' . $code . '" tidak terdaftar. ';
                }
                if (!preg_match('/^\d{4}-\d{2}$/', $periodVal)) {
                    $status = 'Error';
                    $note .= 'Format periode harus YYYY-MM. ';
                }

                $this->previewData[] = [
                    'brand_code' => $code,
                    'brand_name' => $brand ? $brand->name : '-',
                    'limit_amount' => is_numeric($limitVal) ? (float)$limitVal : 0,
                    'period' => $periodVal,
                    'status' => $status,
                    'note' => rtrim($note, ' '),
                ];

                $rowIdx++;
            }

            if (empty($this->previewData)) {
                session()->flash('error', 'Tidak ada data baris yang valid ditemukan di file Excel.');
                $this->reset(['limitExcelFile']);
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
            $this->reset(['limitExcelFile']);
        }
    }

    public function cancelUpload()
    {
        $this->limitExcelFile = null;
        $this->previewData = [];
        $this->showUploadModal = false;
    }

    public function closeCreateModal()
    {
        $this->showCreateModal = false;
        $this->resetForm();
    }

    public function importLimits()
    {
        if (empty($this->previewData)) {
            session()->flash('error', 'Tidak ada data untuk diimpor.');
            return;
        }

        // Cek jika ada yang berstatus Error
        foreach ($this->previewData as $p) {
            if ($p['status'] === 'Error') {
                session()->flash('error', 'Harap perbaiki baris data yang Error terlebih dahulu sebelum menyimpan.');
                return;
            }
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            foreach ($this->previewData as $row) {
                // Calculate spent
                $rawBrandCode = trim(explode(' ', $row['brand_code'])[0]);
                $spent = (float) Expense::where(function($q) use ($rawBrandCode) {
                        $q->where('brand_code', $rawBrandCode)
                          ->orWhere('brand_code', 'like', $rawBrandCode . ' %')
                          ->orWhere('brand_code', 'like', $rawBrandCode . '%');
                    })
                    ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$row['period']])
                    ->where('status', '!=', 'rejected')
                    ->sum('amount');

                $existing = BrandExpenseLimit::where('brand_code', $row['brand_code'])
                    ->where('period', $row['period'])
                    ->first();

                if ($existing) {
                    $existing->update([
                        'limit_amount' => $row['limit_amount'],
                        'spent_amount' => $spent,
                    ]);
                } else {
                    BrandExpenseLimit::create([
                        'brand_code' => $row['brand_code'],
                        'limit_amount' => $row['limit_amount'],
                        'spent_amount' => $spent,
                        'period' => $row['period'],
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();
            session()->flash('success', 'Import limit anggaran merek berhasil diproses!');
            $this->reset(['limitExcelFile', 'previewData', 'showUploadModal']);
            $this->resetPage();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            session()->flash('error', 'Gagal menyimpan data import: ' . $e->getMessage());
        }
    }
    public function openCreate()
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function editLimit($id)
    {
        $this->resetForm();
        $limit = BrandExpenseLimit::findOrFail($id);
        $this->editingLimitId = $limit->id;
        $this->selectedBrandCode = $limit->brand_code;
        $this->limitAmount = $limit->limit_amount;
        $this->limitAmountDisplay = number_format((int)$limit->limit_amount, 0, ',', '.');
        $this->period = $limit->period;
        $this->showCreateModal = true;
    }

    public function save()
    {
        $this->validate();

        // Calculate spent amount from expenses table for this brand and period
        $rawBrandCode = trim(explode(' ', $this->selectedBrandCode)[0]);
        $spent = (float) Expense::where(function($q) use ($rawBrandCode) {
                $q->where('brand_code', $rawBrandCode)
                  ->orWhere('brand_code', 'like', $rawBrandCode . ' %')
                  ->orWhere('brand_code', 'like', $rawBrandCode . '%');
            })
            ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$this->period])
            ->where('status', '!=', 'rejected')
            ->sum('amount');

        if ($this->editingLimitId) {
            $limit = BrandExpenseLimit::findOrFail($this->editingLimitId);
            
            // Check unique constraint manually on update if changed
            if ($limit->brand_code != $this->selectedBrandCode || $limit->period != $this->period) {
                $exists = BrandExpenseLimit::where('brand_code', $this->selectedBrandCode)
                    ->where('period', $this->period)
                    ->exists();
                if ($exists) {
                    session()->flash('error', 'Limit untuk merek dan periode tersebut sudah ada.');
                    return;
                }
            }

            $limit->update([
                'brand_code' => $this->selectedBrandCode,
                'limit_amount' => $this->limitAmount,
                'spent_amount' => $spent,
                'period' => $this->period,
            ]);
            session()->flash('success', 'Limit anggaran merek berhasil diperbarui.');
        } else {
            // Check unique constraint
            $exists = BrandExpenseLimit::where('brand_code', $this->selectedBrandCode)
                ->where('period', $this->period)
                ->exists();
            if ($exists) {
                session()->flash('error', 'Limit untuk merek dan periode tersebut sudah ada.');
                return;
            }

            BrandExpenseLimit::create([
                'brand_code' => $this->selectedBrandCode,
                'limit_amount' => $this->limitAmount,
                'spent_amount' => $spent,
                'period' => $this->period,
            ]);
            session()->flash('success', 'Limit anggaran merek berhasil dibuat.');
        }

        $this->resetForm();
        $this->showCreateModal = false;
    }

    public function deleteLimit($id)
    {
        BrandExpenseLimit::destroy($id);
        // Hapus dari selection list jika ada
        $this->selectedLimits = array_diff($this->selectedLimits, [$id]);
        session()->flash('success', 'Limit anggaran merek berhasil dihapus.');
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $limits = BrandExpenseLimit::when($this->filterBrandCode, function ($q) {
                    $q->where('brand_code', $this->filterBrandCode);
                })
                ->when($this->filterPeriod, function ($q) {
                    $q->where('period', $this->filterPeriod);
                })
                ->pluck('id')
                ->map(fn($id) => (string)$id)
                ->toArray();
            $this->selectedLimits = $limits;
        } else {
            $this->selectedLimits = [];
        }
    }

    public function deleteSelected()
    {
        if (empty($this->selectedLimits)) {
            session()->flash('error', 'Tidak ada data limit anggaran terpilih yang akan dihapus.');
            return;
        }

        BrandExpenseLimit::whereIn('id', $this->selectedLimits)->delete();
        $this->selectedLimits = [];
        $this->selectAll = false;
        session()->flash('success', 'Limit anggaran merek terpilih berhasil dihapus.');
    }

    private function resetForm()
    {
        $this->reset(['selectedBrandCode', 'limitAmount', 'limitAmountDisplay', 'editingLimitId']);
        $this->period = now()->format('Y-m');
    }

    public function render()
    {
        $categories = \App\Models\ExpenseCategory::orderBy('code')->get();

        $brands = ExpenseBrand::orderBy('code')
            ->when($this->filterCategoryCode, function ($q) {
                $q->where('category_code', $this->filterCategoryCode);
            })
            ->get();

        $limits = BrandExpenseLimit::with(['brand.category'])
            ->when($this->filterBrandCode, function ($q) {
                $q->where('brand_code', $this->filterBrandCode);
            })
            ->when($this->filterCategoryCode, function ($q) {
                $q->whereHas('brand', function($b) {
                    $b->where('category_code', $this->filterCategoryCode);
                });
            })
            ->when($this->filterPeriod, function ($q) {
                $q->where('period', $this->filterPeriod);
            })
            ->orderBy('brand_code', 'asc')
            ->paginate((int) $this->perPage);

        // Recalculate spent dynamically in list view for correctness
        foreach ($limits as $limit) {
            $rawBrandCode = trim(explode(' ', $limit->brand_code)[0]);
            $spent = (float) Expense::where(function($q) use ($rawBrandCode) {
                    $q->where('brand_code', $rawBrandCode)
                      ->orWhere('brand_code', 'like', $rawBrandCode . ' %')
                      ->orWhere('brand_code', 'like', $rawBrandCode . '%');
                })
                ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$limit->period])
                ->where('status', '!=', 'rejected')
                ->sum('amount');
            if ($limit->spent_amount != $spent) {
                $limit->update(['spent_amount' => $spent]);
            }
        }

        return view('livewire.owner.brand-expense-limit-manager', [
            'limits' => $limits,
            'brands' => $brands,
            'categories' => $categories,
        ]);
    }
}
