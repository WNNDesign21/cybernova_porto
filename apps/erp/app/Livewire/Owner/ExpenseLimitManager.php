<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Outlet;
use App\Models\Department;
use App\Models\OutletDepartmentLimit;
use App\Exports\ExpenseLimitTemplateExport;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExpenseLimitManager extends Component
{
    use WithPagination, WithFileUploads;

    // Form inputs
    public $selectedOutletId;
    public $limitAmount;
    public $limitAmountDisplay;
    public $period;

    // Filters
    public $filterOutletId;
    public $filterPeriod;

    // Upload & Import
    public $limitExcelFile;
    public $previewData = [];
    public $showUploadModal = false;

    // Modal
    public $showCreateModal = false;
    public $editingLimitId = null;

    protected $rules = [
        'selectedOutletId' => 'required|exists:outlets,id',
        'limitAmount' => 'required|numeric|min:0',
        'period' => 'required|string|regex:/^\d{4}-\d{2}$/', // YYYY-MM
    ];

    public function mount()
    {
        $this->period = now()->format('Y-m');
        $this->filterPeriod = now()->format('Y-m');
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
        return (new ExpenseLimitTemplateExport())->download();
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
                $limitVal = $sheet->getCellByColumnAndRow(2, $rowIdx)->getCalculatedValue();
                
                $periodCell = $sheet->getCellByColumnAndRow(3, $rowIdx);
                $periodVal = '';

                if (empty($code) && empty($limitVal)) {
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

                // Cari cabang
                $outlet = Outlet::where('code', $code)->first();

                $status = 'Valid';
                $note = '';

                if (!$outlet) {
                    $status = 'Error';
                    $note .= 'Cabang "' . $code . '" tidak terdaftar. ';
                }
                if (!preg_match('/^\d{4}-\d{2}$/', $periodVal)) {
                    $status = 'Error';
                    $note .= 'Format periode harus MM-YYYY. ';
                }

                $this->previewData[] = [
                    'outlet_code' => $code,
                    'outlet_name' => $outlet ? $outlet->name : '-',
                    'outlet_id' => $outlet ? $outlet->id : null,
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
                // Cari apakah limit cabang-periode tersebut sudah ada
                $existing = OutletDepartmentLimit::where('outlet_id', $row['outlet_id'])
                    ->where('period', $row['period'])
                    ->first();

                if ($existing) {
                    // Update limit nominalnya
                    $existing->update([
                        'limit_amount' => $row['limit_amount'],
                    ]);
                } else {
                    // Buat baru
                    OutletDepartmentLimit::create([
                        'outlet_id' => $row['outlet_id'],
                        'limit_amount' => $row['limit_amount'],
                        'spent_amount' => 0,
                        'period' => $row['period'],
                    ]);
                }
            }

            \Illuminate\Support\Facades\DB::commit();
            session()->flash('success', 'Import limit anggaran beban berhasil diproses!');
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
        $limit = OutletDepartmentLimit::findOrFail($id);
        $this->editingLimitId = $limit->id;
        $this->selectedOutletId = $limit->outlet_id;
        $this->limitAmount = $limit->limit_amount;
        $this->limitAmountDisplay = number_format((int)$limit->limit_amount, 0, ',', '.');
        $this->period = $limit->period;
        $this->showCreateModal = true;
    }

    public function save()
    {
        $this->validate();

        if ($this->editingLimitId) {
            $limit = OutletDepartmentLimit::findOrFail($this->editingLimitId);
            
            // Check unique constraint manually on update if changed
            if ($limit->outlet_id != $this->selectedOutletId || $limit->period != $this->period) {
                $exists = OutletDepartmentLimit::where('outlet_id', $this->selectedOutletId)
                    ->where('period', $this->period)
                    ->exists();
                if ($exists) {
                    session()->flash('error', 'Limit untuk cabang dan periode tersebut sudah ada.');
                    return;
                }
            }

            $limit->update([
                'outlet_id' => $this->selectedOutletId,
                'limit_amount' => $this->limitAmount,
                'period' => $this->period,
            ]);
            session()->flash('success', 'Limit anggaran berhasil diperbarui.');
        } else {
            // Check unique constraint
            $exists = OutletDepartmentLimit::where('outlet_id', $this->selectedOutletId)
                ->where('period', $this->period)
                ->exists();
            if ($exists) {
                session()->flash('error', 'Limit untuk cabang dan periode tersebut sudah ada.');
                return;
            }

            OutletDepartmentLimit::create([
                'outlet_id' => $this->selectedOutletId,
                'limit_amount' => $this->limitAmount,
                'spent_amount' => 0,
                'period' => $this->period,
            ]);
            session()->flash('success', 'Limit anggaran berhasil dibuat.');
        }

        $this->resetForm();
        $this->showCreateModal = false;
    }

    public function deleteLimit($id)
    {
        OutletDepartmentLimit::destroy($id);
        session()->flash('success', 'Limit anggaran berhasil dihapus.');
    }

    private function resetForm()
    {
        $this->reset(['selectedOutletId', 'limitAmount', 'limitAmountDisplay', 'editingLimitId']);
        $this->period = now()->format('Y-m');
    }

    public function render()
    {
        $outlets = Outlet::all();

        $limits = OutletDepartmentLimit::with(['outlet'])
            ->when($this->filterOutletId, function ($q) {
                $q->where('outlet_id', $this->filterOutletId);
            })
            ->when($this->filterPeriod, function ($q) {
                $q->where('period', $this->filterPeriod);
            })
            ->latest()
            ->paginate(15);

        return view('livewire.owner.expense-limit-manager', [
            'limits' => $limits,
            'outlets' => $outlets,
        ]);
    }
}
