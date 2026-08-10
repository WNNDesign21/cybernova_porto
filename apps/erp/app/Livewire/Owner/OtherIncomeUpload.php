<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\OtherIncome;
use App\Models\Outlet;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class OtherIncomeUpload extends Component
{
    use WithFileUploads;

    public $reportFile;
    public $selectedMonth;
    public $selectedYear;
    public $previewData = [];
    public $isProcessing = false;
    public $historyIncomes = [];
    public $selectedHistoryDate = null;
    public $historyDetails = [];

    public function mount()
    {
        $this->selectedMonth = (string) now()->month;
        $this->selectedYear = (int) now()->year;
        $this->loadHistory();
    }

    public function showDetails($dateStr)
    {
        $this->selectedHistoryDate = $dateStr;
        $this->historyDetails = OtherIncome::where('date', $dateStr)
            ->orderBy('category')
            ->get()
            ->toArray();
    }

    public function closeDetails()
    {
        $this->selectedHistoryDate = null;
        $this->historyDetails = [];
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Laba Lain');

        $targetDateStr = Carbon::create($this->selectedYear, (int)$this->selectedMonth, 1)->format('Y-m-d');
        
        $sheet->setCellValue('A1', 'Kategori');
        $sheet->setCellValue('B1', 'DEP');
        $sheet->setCellValue('C1', $targetDateStr);

        $sheet->setCellValue('A2', 'Laba Bunga Jasa Giro');
        $sheet->setCellValue('B2', 'GND01');
        $sheet->setCellValue('C2', 150000);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Template_Laba_Lain_' . $this->selectedMonth . '_' . $this->selectedYear . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function loadHistory()
    {
        $this->historyIncomes = OtherIncome::select('date', 'import_filename', DB::raw('SUM(amount) as total_amount'), DB::raw('COUNT(*) as total_rows'))
            ->groupBy('date', 'import_filename')
            ->orderBy('date', 'desc')
            ->get();
    }

    public function updatedReportFile()
    {
        $this->validate([
            'reportFile' => 'required|file|max:10240|mimes:xlsx,xls',
        ]);

        $this->parsePreview();
    }

    public function parsePreview()
    {
        $this->isProcessing = true;
        $this->previewData = [];

        try {
            $path = $this->reportFile->getRealPath();
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $targetDateStr = Carbon::create($this->selectedYear, (int)$this->selectedMonth, 1)->format('Y-m-d');

            // Baris pertama berisi header tanggal serial excel atau string
            $headerRow = [];
            $targetColIdx = -1;

            for ($j = 3; $j <= 50; $j++) {
                $val = $sheet->getCellByColumnAndRow($j, 1)->getValue();
                if ($val) {
                    $dateStr = null;
                    if (is_numeric($val)) {
                        $dateStr = Date::excelToDateTimeObject($val)->format('Y-m-d');
                    } else {
                        try {
                            $dateStr = Carbon::parse($val)->format('Y-m-d');
                        } catch (\Exception $e) {}
                    }

                    if ($dateStr) {
                        // Bandingkan bulan & tahun
                        $carbonDate = Carbon::parse($dateStr);
                        if ($carbonDate->year == $this->selectedYear && $carbonDate->month == (int)$this->selectedMonth) {
                            $targetColIdx = $j;
                            break;
                        }
                    }
                }
            }

            if ($targetColIdx === -1) {
                session()->flash('error', "Kolom untuk bulan terpilih (" . Carbon::create($this->selectedYear, (int)$this->selectedMonth, 1)->format('F Y') . ") tidak ditemukan di file Excel.");
                $this->reset(['reportFile']);
                $this->isProcessing = false;
                return;
            }

            // Mulai baca baris data dari baris ke-2
            $rowIdx = 2;
            while (true) {
                $category = $sheet->getCellByColumnAndRow(1, $rowIdx)->getValue();
                $dep = $sheet->getCellByColumnAndRow(2, $rowIdx)->getValue();
                if (empty($category) && empty($dep)) {
                    break;
                }

                $amount = (float) $sheet->getCellByColumnAndRow($targetColIdx, $rowIdx)->getCalculatedValue();

                if (!empty($category) && !empty($dep)) {
                    $this->previewData[] = [
                        'category' => $category,
                        'department' => $dep,
                        'amount' => $amount
                    ];
                }
                $rowIdx++;
            }

            if (empty($this->previewData)) {
                session()->flash('error', "Tidak ada data baris yang valid ditemukan.");
            }

        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses preview Excel: ' . $e->getMessage());
            $this->reset(['reportFile']);
        }

        $this->isProcessing = false;
    }

    public function saveReport()
    {
        $this->validate([
            'reportFile' => 'required|file',
            'selectedMonth' => 'required',
            'selectedYear' => 'required',
        ]);

        if (empty($this->previewData)) {
            session()->flash('error', 'Data preview kosong. Silakan upload file yang valid.');
            return;
        }

        $filename = $this->reportFile->getClientOriginalName();
        $targetDateStr = Carbon::create($this->selectedYear, (int)$this->selectedMonth, 1)->format('Y-m-d');

        DB::beginTransaction();
        try {
            // Hapus data bulan ini yang pernah diupload sebelumnya agar tidak duplikat
            OtherIncome::where('date', $targetDateStr)->delete();

            $insertData = [];
            foreach ($this->previewData as $row) {
                $insertData[] = [
                    'date' => $targetDateStr,
                    'category' => $row['category'],
                    'department' => $row['department'],
                    'amount' => $row['amount'],
                    'import_filename' => $filename,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            OtherIncome::insert($insertData);
            DB::commit();

            session()->flash('success', 'Laporan Laba Lain-Lain untuk periode ' . Carbon::parse($targetDateStr)->format('F Y') . ' berhasil disimpan!');
            $this->reset(['reportFile', 'previewData']);
            $this->loadHistory();

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage());
        }
    }

    public function deletePeriod($dateStr)
    {
        OtherIncome::where('date', $dateStr)->delete();
        if ($this->selectedHistoryDate === $dateStr) {
            $this->closeDetails();
        }
        session()->flash('success', 'Laporan untuk periode ' . Carbon::parse($dateStr)->format('F Y') . ' berhasil dihapus.');
        $this->loadHistory();
    }

    public function render()
    {
        return view('components.owner.other-income-upload-view');
    }
}
