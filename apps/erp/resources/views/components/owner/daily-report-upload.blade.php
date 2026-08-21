<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\Computed;

new class extends Component {
    use WithFileUploads;

    public $reportFile;
    public $reportFiles = [];
    public array $importQueue = [];
    public int $currentQueueIndex = 0;
    public bool $isBulkMode = false;
    public bool $isBulkProcessing = false;
    public $reportDate;
    public $previewData = [];
    public $totalAmount = 0;
    public $totalQty = 0;
    public $totalLaba = 0;
    public $unregisteredEmployees = [];
    public $isProcessing = false;
    public bool $isIposOnly = false;
    public bool $isTarikTunai = false;
    public string $iposMode = 'laba'; // 'laba' or 'detail'
    public array $expandedMonths = [];
    public array $selectedReports = [];
    public ?int $selectedReportId = null;
    public string $detailSearch = '';
    public string $detailSortField = 'sales_code';
    public string $detailSortDirection = 'asc';

    public function selectReport($reportId)
    {
        $this->selectedReportId = $reportId;
        $this->detailSearch = '';
        $this->detailSortField = 'sales_code';
        $this->detailSortDirection = 'asc';
    }

    public function closeDetail()
    {
        $this->selectedReportId = null;
    }

    public function updatedReportFiles()
    {
        $this->validate([
            'reportFiles.*' => 'required|file|max:20480',
        ]);

        if (count($this->reportFiles) === 1) {
            $this->isBulkMode = false;
            $this->reportFile = $this->reportFiles[0];
            $this->parsePreview();
        } else {
            $this->isBulkMode = true;
            $this->isBulkProcessing = false;
            $this->currentQueueIndex = 0;
            $this->importQueue = [];

            foreach ($this->reportFiles as $idx => $file) {
                $filename = $file->getClientOriginalName();
                $detectedDate = $this->detectDateFromFile($file);

                $storedPath = $file->storeAs('temp_imports', time() . '_' . $idx . '_' . $filename, 'public');

                $this->importQueue[] = [
                    'id' => $idx,
                    'filename' => $filename,
                    'temp_path' => $storedPath,
                    'date' => $detectedDate ?: now()->format('Y-m-d'),
                    'status' => 'pending',
                    'error' => null,
                ];
            }
        }
    }

    public function detectDateFromFile($file)
    {
        $filename = $file->getClientOriginalName();
        $nameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);
        
        $indonesianMonths = [
            'januari' => 'january', 'februari' => 'february', 'maret' => 'march',
            'april' => 'april', 'mei' => 'may', 'juni' => 'june',
            'juli' => 'july', 'agustus' => 'august', 'september' => 'september',
            'oktober' => 'october', 'november' => 'november', 'desember' => 'december',
            'jan' => 'january', 'feb' => 'february', 'mar' => 'march',
            'apr' => 'april', 'jun' => 'june', 'jul' => 'july',
            'agu' => 'august', 'sep' => 'september', 'okt' => 'october',
            'nov' => 'november', 'des' => 'december'
        ];

        // 1. Pattern dd-mm-yyyy or dd_mm_yyyy or dd mm yyyy
        if (preg_match('/(\d{1,2})[ \-_](\d{1,2})[ \-_](\d{4})/', $nameWithoutExt, $matches)) {
            try {
                return Carbon::createFromFormat('d-m-Y', str_pad($matches[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($matches[2], 2, '0', STR_PAD_LEFT) . '-' . $matches[3])->format('Y-m-d');
            } catch (\Exception $e) {}
        }
        
        // 2. Pattern dd monthName (e.g. 1 JAN, 1 JANUARI)
        if (preg_match('/(\d{1,2})[ \-_]([a-zA-Z]+)(?:[ \-_](\d{4}))?/', $nameWithoutExt, $matches)) {
            try {
                $day = $matches[1];
                $monthStr = strtolower($matches[2]);
                if (isset($indonesianMonths[$monthStr])) {
                    $monthStr = $indonesianMonths[$monthStr];
                    $yearStr = !empty($matches[3]) ? $matches[3] : date('Y');
                    return Carbon::parse("$day $monthStr $yearStr")->format('Y-m-d');
                }
            } catch (\Exception $e) {}
        }

        // 3. Pattern TGL dd-mm-yyyy
        if (preg_match('/TGL (\d{2}-\d{2}-\d{4})/i', $filename, $matches)) {
            try {
                return Carbon::createFromFormat('d-m-Y', $matches[1])->format('Y-m-d');
            } catch (\Exception $e) {}
        }

        // 4. Pattern TRXX 1 JANUARI etc
        if (preg_match('/TRXX?\s+(\d{1,2})\s+([a-zA-Z]+)(?:\s+(\d{4}))?/i', $filename, $matches)) {
            try {
                $day = $matches[1];
                $monthStr = strtolower($matches[2]);
                if (isset($indonesianMonths[$monthStr])) {
                    $monthStr = $indonesianMonths[$monthStr];
                }
                $yearStr = !empty($matches[3]) ? $matches[3] : date('Y');
                return Carbon::parse("$day $monthStr $yearStr")->format('Y-m-d');
            } catch (\Exception $e) {}
        }

        return null;
    }

    public function normalizeOutletCode(?string $code): string
    {
        if (empty($code)) {
            return '';
        }
        $normalized = strtolower(trim($code));
        
        // 1. Ganti 'msb' dengan 'tkcab'
        if (str_starts_with($normalized, 'msb')) {
            $normalized = str_replace('msb', 'tkcab', $normalized);
        }
        
        // 2. Jika formatnya tkcab[angka] dan angka tersebut 1 digit, beri padding 0 di depannya
        if (preg_match('/^tkcab(\d)$/i', $normalized, $matches)) {
            $normalized = 'tkcab' . str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        }
        
        // 3. Tambahkan prefix 'tk' jika tidak diawali 'tk' dan bukan 'office' / 'backup'
        if (!str_starts_with($normalized, 'tk') && !str_starts_with($normalized, 'tkcab') && $normalized !== 'office' && $normalized !== 'backup') {
            $normalized = 'tk' . $normalized;
        }
        
        return $normalized;
    }

    public function startBulkImport()
    {
        if (empty($this->importQueue)) return;
        $this->isBulkProcessing = true;
        $this->currentQueueIndex = 0;
        
        $this->dispatch('process-next-bulk-item');
    }

    public function processNextQueueItem()
    {
        if ($this->currentQueueIndex >= count($this->importQueue)) {
            $this->isBulkProcessing = false;
            $this->reportFiles = [];
            session()->flash('success', 'Semua file dalam antrean berhasil diproses.');
            return;
        }

        $item = &$this->importQueue[$this->currentQueueIndex];
        $item['status'] = 'processing';

        try {
            $tempPath = $item['temp_path'];

            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($tempPath)) {
                throw new \Exception("File temp tidak ditemukan.");
            }

            $originalName = preg_replace('/^\d+_\d+_/', '', basename($tempPath));
            $existingFile = DailySalesReport::where('filename', $originalName)->first();
            if ($existingFile) {
                throw new \Exception("File sudah pernah berhasil di-upload sebelumnya.");
            }

            session()->forget('success');
            session()->forget('error');

            $this->reportFile = $tempPath;
            $this->reportDate = $item['date'];
            
            $this->saveReport();

            if (session()->has('error')) {
                throw new \Exception(session('error'));
            }
            
            $item['status'] = 'success';

            try {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($tempPath);
            } catch (\Exception $e) {}
        } catch (\Exception $e) {
            $item['status'] = 'failed';
            $item['error'] = $e->getMessage();
        }

        $this->currentQueueIndex++;
        
        $this->dispatch('process-next-bulk-item');
    }

    public function sortByDetail($field)
    {
        if ($this->detailSortField === $field) {
            $this->detailSortDirection = $this->detailSortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->detailSortField = $field;
            $this->detailSortDirection = 'asc';
        }
    }

    public function setIposMode($mode)
    {
        $this->iposMode = $mode;
        $this->reset(['reportFile', 'previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees']);
    }

    public function toggleMonth($month)
    {
        if (in_array($month, $this->expandedMonths)) {
            $this->expandedMonths = array_diff($this->expandedMonths, [$month]);
        } else {
            $this->expandedMonths[] = $month;
        }
    }

    public function mount()
    {
        $this->reportDate = now()->format('Y-m-d');
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($this->isTarikTunai) {
            $sheet->setTitle('Template Tarik Tunai');
            $headers = [
                'A1' => 'Tanggal',
                'B1' => 'Kode Cabang',
                'C1' => 'Nama Cabang',
                'D1' => 'Jenis Tarik Tunai',
                'E1' => 'Harga Jual/Omset',
                'F1' => 'Laba',
            ];
            foreach ($headers as $cell => $val) {
                $sheet->setCellValue($cell, $val);
            }
            $sheet->setCellValue('A2', date('Y-m-d'));
            $sheet->setCellValue('B2', 'TKCAB02');
            $sheet->setCellValue('C2', 'Cabang A');
            $sheet->setCellValue('D2', 'Tarik Tunai');
            $sheet->setCellValue('E2', 50000);
            $sheet->setCellValue('F2', 3000);
            $fileName = 'Template_Tarik_Tunai.xlsx';
        } elseif ($this->isIposOnly) {
            $sheet->setTitle('Template Otomax');
            $headers = [
                'A1' => 'No',
                'B1' => 'Tgl. Entri',
                'C1' => 'Produk',
                'D1' => 'Tujuan',
                'E1' => 'Kode Reseller',
                'F1' => 'Nama Reseller',
                'G1' => 'Hrg. Jual',
                'H1' => 'Laba',
                'I1' => 'Pesan Inbox',
                'J1' => 'Id Karyawan',
            ];
            foreach ($headers as $cell => $val) {
                $sheet->setCellValue($cell, $val);
            }
            $sheet->setCellValue('A2', 1);
            $sheet->setCellValue('B2', date('Y-m-d H:i:s'));
            $sheet->setCellValue('C2', 'FI13');
            $sheet->setCellValue('D2', '85810803177');
            $sheet->setCellValue('E2', 'TKCAB02');
            $sheet->setCellValue('F2', 'MS - PEDES (R2)');
            $sheet->setCellValue('G2', 49500);
            $sheet->setCellValue('H2', 5697);
            $sheet->setCellValue('I2', 'r.fi13.085810803177.ms392');
            $sheet->setCellValue('J2', 'MS392');
            $fileName = 'Template_Otomax.xlsx';
        } else {
            if ($this->iposMode === 'laba') {
                $sheet->setTitle('Template IPOS Laba');
                $headers = [
                    'A1' => 'No. IDE',
                    'B1' => 'TANGGAL',
                    'C1' => 'KODE TOKO',
                    'D1' => 'KODE SALES',
                    'E1' => 'JUAL',
                    'F1' => 'LABA',
                ];
                foreach ($headers as $cell => $val) {
                    $sheet->setCellValue($cell, $val);
                }
                $sheet->setCellValue('A2', '8948/KSR/MSB02/0626');
                $sheet->setCellValue('B2', date('Y-m-d'));
                $sheet->setCellValue('C2', 'MSB02');
                $sheet->setCellValue('D2', 'MS392');
                $sheet->setCellValue('E2', 30000);
                $sheet->setCellValue('F2', 15600);
                $fileName = 'Template_IPOS_Laba.xlsx';
            } else {
                $sheet->setTitle('Template IPOS Detail');
                $headers = [
                    'A1' => 'ID SALES',
                    'B1' => 'NAMA SALES',
                    'C1' => 'NAMA ITEM',
                    'D1' => 'JENIS',
                    'E1' => 'MEREK',
                    'F1' => 'JUMLAH',
                    'G1' => 'TOTAL',
                ];
                foreach ($headers as $cell => $val) {
                    $sheet->setCellValue($cell, $val);
                }
                $sheet->setCellValue('A2', 'MS001');
                $sheet->setCellValue('B2', 'Sales A');
                $sheet->setCellValue('C2', 'Voucher XL 5GB');
                $sheet->setCellValue('D2', 'OPERATOR');
                $sheet->setCellValue('E2', 'OP XL');
                $sheet->setCellValue('F2', 2);
                $sheet->setCellValue('G2', 50000);
                $fileName = 'Template_IPOS_Detail.xlsx';
            }
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function updatedReportFile()
    {
        $this->validate([
            'reportFile' => 'required|file|max:20480',
        ]);

        $this->parsePreview();
    }

    public function parsePreview()
    {
        $this->isProcessing = true;
        
        $filename = $this->reportFile->getClientOriginalName();
        
        // Cek apakah file dengan nama yang sama sudah pernah diupload
        $existingFile = DailySalesReport::where('filename', $filename)->first();
        if ($existingFile) {
            session()->flash('error', "File '{$filename}' sudah pernah berhasil di-upload sebelumnya untuk Laporan Tanggal " . \Carbon\Carbon::parse($existingFile->date)->format('d F Y') . ".");
            $this->reset(['previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees', 'reportFile']);
            $this->isProcessing = false;
            return;
        }
        
        try {
            ini_set('memory_limit', '1536M');
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($this->reportFile->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($this->reportFile->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            
            $rows = [];
            $rowCount = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);
                $cells = [];
                foreach ($cellIterator as $cell) {
                    $cells[] = $cell->getCalculatedValue();
                }
                $rows[] = $cells;
                $rowCount++;
            }
            
            if ($this->isTarikTunai) {
                $dataRows = array_slice($rows, 1);
                $this->totalQty = 0;
                $this->totalAmount = 0;
                $this->totalLaba = 0;
                $this->previewData = [];
                $this->unregisteredEmployees = [];
                
                $inferredDate = null;
                foreach ($dataRows as $r) {
                    if (isset($r[0]) && !empty($r[0])) {
                        try {
                            $rawDate = $r[0];
                            if (is_numeric($rawDate)) {
                                $inferredDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                            } else {
                                $inferredDate = Carbon::parse($rawDate)->format('Y-m-d');
                            }
                            if ($inferredDate) break;
                        } catch (\Exception $e) {}
                    }
                }
                if ($inferredDate) {
                    $this->reportDate = $inferredDate;
                }
                
                $outletsList = \App\Models\Outlet::all()->keyBy(function($o) {
                    return strtolower($o->code);
                });
                
                $previewCount = 0;
                foreach ($dataRows as $r) {
                    if (empty($r[0])) continue;
                    
                    $price = isset($r[4]) ? (float)$r[4] : 0.0;
                    $laba = isset($r[5]) ? (float)$r[5] : 0.0;
                    
                    $desc = isset($r[3]) ? $r[3] : '';
                    // Clean whitespace from outlet code input
                    $rawOutletCode = isset($r[1]) ? trim($r[1]) : '';
                    $outletCode = !empty($rawOutletCode) ? $this->normalizeOutletCode($rawOutletCode) : null;
                    
                    $outletName = 'Tidak Diketahui';
                    if ($outletCode && $outletsList->has($outletCode)) {
                        $outletName = $outletsList->get($outletCode)->name;
                    }
                    
                    $this->totalQty += 1;
                    $this->totalAmount += $price;
                    $this->totalLaba += $laba;
                    
                    if ($previewCount < 50) {
                        $this->previewData[] = [
                            0 => 'TARIK_TUNAI',
                            1 => 'Tarik Tunai',
                            2 => !empty($desc) ? $desc : 'Tarik Tunai',
                            3 => 'TARIK_TUNAI',
                            4 => 'TARIK_TUNAI',
                            5 => 1,
                            6 => $price,
                            7 => $laba,
                            8 => $outletName,
                        ];
                        $previewCount++;
                    }
                }
                $this->isProcessing = false;
                return;
            }

            if (!$this->isTarikTunai && !$this->isIposOnly && $this->iposMode === 'laba') {
                $header = $rows[0] ?? [];
                $empColIndex = -1;
                $priceColIndex = -1;
                $dateColIndex = -1;
                $labaColIndex = -1;
                $invoiceColIndex = -1;
                $outletColIndex = -1;
                
                foreach ($header as $idx => $colName) {
                    $colClean = strtolower(trim($colName));
                    if ($colClean === 'kode sales') {
                        $empColIndex = $idx;
                    } elseif ($colClean === 'jual') {
                        $priceColIndex = $idx;
                    } elseif ($colClean === 'tanggal') {
                        $dateColIndex = $idx;
                    } elseif ($colClean === 'laba asli' || $colClean === 'laba 1' || $colClean === 'laba') {
                        if ($labaColIndex === -1 || $colClean === 'laba asli' || $colClean === 'laba') {
                            $labaColIndex = $idx;
                        }
                    } elseif ($colClean === 'no. ide ipos' || $colClean === 'no. ide') {
                        $invoiceColIndex = $idx;
                    } elseif ($colClean === 'kode toko' || $colClean === 'kode cabang' || $colClean === 'cabang') {
                        $outletColIndex = $idx;
                    }
                }
                
                $dataRows = array_slice($rows, 1);
                $this->totalQty = 0;
                $this->totalAmount = 0;
                $this->totalLaba = 0;
                $this->previewData = [];
                $this->unregisteredEmployees = [];
                
                $inferredDate = null;
                foreach ($dataRows as $r) {
                    if ($dateColIndex !== -1 && isset($r[$dateColIndex]) && !empty($r[$dateColIndex])) {
                        try {
                            $rawDate = $r[$dateColIndex];
                            if (is_numeric($rawDate)) {
                                $inferredDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                            } else {
                                $inferredDate = Carbon::parse($rawDate)->format('Y-m-d');
                            }
                            if ($inferredDate) break;
                        } catch (\Exception $e) {}
                    }
                }
                if ($inferredDate) {
                    $this->reportDate = $inferredDate;
                }
                
                $employees = \App\Models\Employee::withTrashed()->with(['user' => fn($q) => $q->withTrashed()])->get()->keyBy(function($emp) {
                    return strtolower($emp->employee_code);
                });
                $outlets = \App\Models\Outlet::all()->keyBy(function($o) {
                    return strtolower(trim($o->code));
                });
                
                $missingEmps = [];
                $previewCount = 0;
                
                foreach ($dataRows as $row) {
                    $empText = $empColIndex !== -1 ? ($row[$empColIndex] ?? '') : '';
                    $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
                    $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
                    $outletExcelCode = $outletColIndex !== -1 ? trim($row[$outletColIndex] ?? '') : '';
                    
                    if (empty($empText) && $price == 0 && $laba == 0) {
                        continue;
                    }
                    
                    $empCode = null;
                    if (!empty($empText) && strtolower($empText) !== '<null>') {
                        if (preg_match('/(?:ms|mst|mz|tkcab)(\d+)/i', $empText, $m)) {
                            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        } else {
                            $empCode = strtoupper(trim($empText));
                        }
                    }
                    if (!$empCode) {
                        $empCode = 'MS000';
                    }
                    
                    $lowerCode = strtolower($empCode);
                    if ($empCode !== 'MS000' && !$employees->has($lowerCode)) {
                        $missingEmps[$empCode] = ($missingEmps[$empCode] ?? 0) + 1;
                    }
                    
                    $this->totalQty += 1;
                    $this->totalAmount += $price;
                    $this->totalLaba += $laba;
                    
                    $outletName = '-';
                    if (!empty($outletExcelCode)) {
                        $lowerReseller = $this->normalizeOutletCode($outletExcelCode);
                        $mappedOutlet = $outlets->get($lowerReseller);
                        if (!$mappedOutlet) {
                            foreach ($outlets as $o) {
                                if (str_contains(strtolower($o->name), strtolower(trim($outletExcelCode))) || str_contains(strtolower($o->code), $lowerReseller)) {
                                    $mappedOutlet = $o;
                                    break;
                                }
                            }
                        }
                        if ($mappedOutlet) {
                            $outletName = $mappedOutlet->code . ' - ' . $mappedOutlet->name;
                        } else {
                            $outletName = $outletExcelCode;
                        }
                    }
                    
                    if ($previewCount < 50) {
                        $empModel = $employees->get($lowerCode);
                        $salesName = $empModel && $empModel->user ? $empModel->user->name : ($empCode === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $empCode . ' (Belum Terdaftar)');
                        $this->previewData[] = [
                            0 => $empCode,
                            1 => $salesName,
                            2 => $invoiceColIndex !== -1 ? ($row[$invoiceColIndex] ?? '-') : '-',
                            3 => 'IPOS_FINANCE',
                            4 => 'IPOS_FINANCE',
                            5 => 1,
                            6 => $price,
                            7 => $laba,
                            8 => $outletName,
                        ];
                        $previewCount++;
                    }
                }
                
                $this->unregisteredEmployees = $missingEmps;
                $this->isProcessing = false;
                return;
            }

            $header = $rows[0] ?? [];
            
            // Detect format
            $isTrxx = false;
            $inboxColIndex = -1;
            $ketColIndex = -1;
            $empColIndex = -1;
            $priceColIndex = -1;
            $produkColIndex = -1;
            $dateColIndex = -1;
            $labaColIndex = -1;
            $resellerColIndex = -1;
            
            foreach ($header as $idx => $colName) {
                $colClean = strtolower(trim($colName));
                if ($colClean === 'pesan inbox') {
                    $isTrxx = true;
                    $inboxColIndex = $idx;
                } elseif ($colClean === 'keterangan') {
                    $ketColIndex = $idx;
                } elseif ($colClean === 'id karyawan') {
                    $empColIndex = $idx;
                    $isTrxx = true;
                } elseif ($colClean === 'hrg. jual' || $colClean === 'harga jual') {
                    $priceColIndex = $idx;
                } elseif ($colClean === 'produk') {
                    $produkColIndex = $idx;
                } elseif ($colClean === 'tgl. entri' || $colClean === 'tanggal') {
                    $dateColIndex = $idx;
                } elseif ($colClean === 'laba') {
                    $labaColIndex = $idx;
                } elseif ($colClean === 'kode reseller') {
                    $resellerColIndex = $idx;
                }
            }
            
            $dataRows = array_slice($rows, 1);
            
            $this->totalQty = 0;
            $this->totalAmount = 0;
            $this->totalLaba = 0;
            $this->previewData = [];
            $this->unregisteredEmployees = [];
            
            $inferredDate = null;
            if ($isTrxx && $dateColIndex !== -1 && isset($dataRows[0][$dateColIndex])) {
                try {
                    $rawDate = $dataRows[0][$dateColIndex];
                    if (is_numeric($rawDate)) {
                        $inferredDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                    } else {
                        $inferredDate = Carbon::parse($rawDate)->format('Y-m-d');
                    }
                } catch (\Exception $e) {}
            }
            
            // Try filename pattern
            if (preg_match('/TGL (\d{2}-\d{2}-\d{4})/i', $filename, $matches)) {
                $this->reportDate = Carbon::createFromFormat('d-m-Y', $matches[1])->format('Y-m-d');
            } elseif (preg_match('/TRXX?\s+(\d{1,2})\s+([a-zA-Z]+)(?:\s+(\d{4}))?/i', $filename, $matches)) {
                try {
                    $day = $matches[1];
                    $monthStr = strtolower($matches[2]);
                    $indonesianMonths = [
                        'januari' => 'january', 'februari' => 'february', 'maret' => 'march',
                        'april' => 'april', 'mei' => 'may', 'juni' => 'june',
                        'juli' => 'july', 'agustus' => 'august', 'september' => 'september',
                        'oktober' => 'october', 'november' => 'november', 'desember' => 'december',
                        'jan' => 'january', 'feb' => 'february', 'mar' => 'march',
                        'apr' => 'april', 'jun' => 'june', 'jul' => 'july',
                        'agu' => 'august', 'sep' => 'september', 'okt' => 'october',
                        'nov' => 'november', 'des' => 'december'
                    ];
                    if (isset($indonesianMonths[$monthStr])) {
                        $monthStr = $indonesianMonths[$monthStr];
                    }
                    $yearStr = !empty($matches[3]) ? $matches[3] : date('Y');
                    $inferredDate = Carbon::parse("$day $monthStr $yearStr")->format('Y-m-d');
                } catch (\Exception $e) {}
            }
            
            if ($inferredDate) {
                $this->reportDate = $inferredDate;
            }
            
            $employees = \App\Models\Employee::withTrashed()->with(['user' => fn($q) => $q->withTrashed()])->get()->keyBy(function($emp) {
                return strtolower($emp->employee_code);
            });
            $outlets = \App\Models\Outlet::all()->keyBy(function($o) {
                return strtolower(trim($o->code));
            });
            
            $missingEmps = [];
            $previewCount = 0;
            
            foreach ($dataRows as $row) {
                if ($isTrxx) {
                    $inboxText = $inboxColIndex !== -1 ? ($row[$inboxColIndex] ?? '') : '';
                    $ketText = $ketColIndex !== -1 ? ($row[$ketColIndex] ?? '') : '';
                    
                    $empText = '';
                    if ($empColIndex !== -1) {
                        $empText = $row[$empColIndex] ?? '';
                    } elseif (isset($row[9]) && !empty($row[9])) {
                        $empText = $row[9];
                    }
                    
                    $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
                    $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
                    
                    $resellerCode = '';
                    if ($resellerColIndex !== -1) {
                        $resellerCode = trim($row[$resellerColIndex] ?? '');
                    } elseif (isset($row[4]) && !empty($row[4])) {
                        $resellerCode = trim($row[4]);
                    }
                    
                    if ($price == 0 && $laba == 0) {
                        continue;
                    }
                    
                    $empCode = null;
                    if (!empty($empText) && strtolower($empText) !== '<null>') {
                        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $empText, $m)) {
                            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        }
                    }
                    if (!$empCode && !empty($ketText) && strtolower($ketText) !== '<null>') {
                        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $ketText, $m)) {
                            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        }
                    }
                    
                    if (!$empCode) {
                        if ($price > 0 || $laba > 0) {
                            $empCode = 'MS000';
                        }
                    }

                    $outletName = '-';
                    if (!empty($resellerCode)) {
                        $lowerReseller = $this->normalizeOutletCode($resellerCode);
                        $mappedOutlet = $outlets->get($lowerReseller);
                        if (!$mappedOutlet) {
                            foreach ($outlets as $o) {
                                if (str_contains(strtolower($o->name), $lowerReseller) || str_contains(strtolower($o->code), $lowerReseller)) {
                                    $mappedOutlet = $o;
                                    break;
                                }
                            }
                        }
                        if ($mappedOutlet) {
                            $outletName = $mappedOutlet->code . ' - ' . $mappedOutlet->name;
                        } else {
                            $outletName = $resellerCode;
                        }
                    }
                    
                    if ($empCode) {
                        $lowerCode = strtolower($empCode);
                        if ($empCode !== 'MS000' && !$employees->has($lowerCode)) {
                            $missingEmps[$empCode] = ($missingEmps[$empCode] ?? 0) + 1;
                        }
                        
                        $this->totalQty += 1;
                        $this->totalAmount += $price;
                        $this->totalLaba += $laba;
                        
                        if ($previewCount < 50) {
                            $empModel = $employees->get($lowerCode);
                            $salesName = $empModel && $empModel->user ? $empModel->user->name : ($empCode === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $empCode . ' (Belum Terdaftar)');
                            $this->previewData[] = [
                                0 => $empCode,
                                1 => $salesName,
                                2 => $row[$produkColIndex] ?? '-',
                                3 => 'TRXX',
                                4 => 'TRXX',
                                5 => 1,
                                6 => $price,
                                7 => $laba,
                                8 => $outletName,
                            ];
                            $previewCount++;
                        }
                    }
                } else {
                    if (count($row) >= 8 && !empty($row[0])) {
                        // Hilangkan format ribuan/titik agar bisa di-cast ke float
                        $cleanPrice = str_replace(['.', ','], '', $row[7]);
                        $price = (float) $cleanPrice;
                        if ($price == 0) {
                            continue;
                        }
                        $qty = (int) $row[6];
                        $this->totalQty += $qty;
                        $this->totalAmount += $price;
                        
                        if ($previewCount < 50) {
                            $this->previewData[] = [
                                0 => $row[0], // ID Sales (A)
                                1 => $row[1], // Nama Sales (B)
                                2 => $row[3], // Nama Item (D)
                                3 => 'IPOS_DETAIL', // Type
                                4 => $row[4], // Jenis / Category (E)
                                5 => $qty, // Qty (G)
                                6 => $price, // Total Jual (H)
                                7 => 0, // Laba
                                8 => $row[5] ?? '-', // Merek (F)
                                9 => $row[2] ?? '-', // Kode Item (C)
                            ];
                            $previewCount++;
                        }
                    }
                }
            }
            
            $this->unregisteredEmployees = $missingEmps;
            
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal membaca file Excel. Pastikan format sesuai: ' . $e->getMessage());
            $this->reset(['previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees', 'reportFile']);
        }
        
        $this->isProcessing = false;
    }

    public function saveReport()
    {
        if (is_string($this->reportFile)) {
            $this->validate([
                'reportDate' => 'required|date',
                'reportFile' => 'required|string',
            ]);
        } else {
            $this->validate([
                'reportDate' => 'required|date',
                'reportFile' => 'required|file',
            ]);
        }

        $filePath = is_string($this->reportFile) 
            ? \Illuminate\Support\Facades\Storage::disk('public')->path($this->reportFile) 
            : $this->reportFile->getRealPath();

        $originalFilename = is_string($this->reportFile)
            ? preg_replace('/^\d+_\d+_/', '', basename($this->reportFile))
            : $this->reportFile->getClientOriginalName();

        // Check if report with the same filename already exists
        $existing = DailySalesReport::where('filename', $originalFilename)->first();
        if ($existing) {
            session()->flash('error', 'Laporan dengan nama file ini sudah diupload!');
            return;
        }

        if ($this->isTarikTunai) {
            DB::beginTransaction();
            try {
                ini_set('memory_limit', '1536M');
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($filePath);
                $sheet = $spreadsheet->getActiveSheet();
                
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $cellIterator = $row->getCellIterator();
                    $cellIterator->setIterateOnlyExistingCells(false);
                    $cells = [];
                    foreach ($cellIterator as $cell) {
                        $cells[] = $cell->getCalculatedValue();
                    }
                    $rows[] = $cells;
                }

                $dataRows = array_slice($rows, 1);
                
                $outletsList = \App\Models\Outlet::all()->keyBy(function($o) {
                    return strtolower($o->code);
                });
                
                $position = \App\Models\Position::first();
                if (!$position) {
                    $position = \App\Models\Position::create([
                        'title' => 'Staff Toko',
                        'base_salary' => '3000000',
                    ]);
                }
                
                $fallbackUser = \App\Models\User::withTrashed()->where('email', 'system@mitrasubur.com')->first();
                if (!$fallbackUser) {
                    $fallbackUser = \App\Models\User::create([
                        'name' => 'Mantan Karyawan / Sistem',
                        'email' => 'system@mitrasubur.com',
                        'password' => bcrypt('MitraSuburSystemFallbackPassword2026'),
                        'role' => 'Staff',
                    ]);
                }

                $transactionsByDate = [];
                
                foreach ($dataRows as $r) {
                    if (empty($r[0])) continue;
                    
                    $price = isset($r[4]) ? (float)$r[4] : 0.0;
                    $laba = isset($r[5]) ? (float)$r[5] : 0.0;
                    
                    $rawDate = isset($r[0]) ? $r[0] : null;
                    if (!$rawDate) continue;
                    
                    try {
                        if (is_numeric($rawDate)) {
                            $rowDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                        } else {
                            $rowDate = Carbon::parse($rawDate)->format('Y-m-d');
                        }
                    } catch (\Exception $e) {
                        continue;
                    }
                    
                    $desc = isset($r[3]) ? $r[3] : '';
                    $rawOutletCode = isset($r[1]) ? trim($r[1]) : '';
                    $outletCode = !empty($rawOutletCode) ? $this->normalizeOutletCode($rawOutletCode) : 'office';
                    
                    if (!$outletCode || !$outletsList->has($outletCode)) {
                        $outletCode = 'office';
                    }
                    
                    $transactionsByDate[$rowDate][] = [
                        'outlet_code' => strtoupper($outletCode),
                        'outlet_id' => $outletsList->get($outletCode)->id,
                        'outlet_name' => $outletsList->get($outletCode)->name,
                        'price' => $price,
                        'laba' => $laba,
                        'desc' => $desc,
                    ];
                }
                
                $totalSavedRows = 0;
                $affectedDates = [];
                
                foreach ($transactionsByDate as $rowDate => $txs) {
                    $dateQty = count($txs);
                    $dateAmount = array_sum(array_column($txs, 'price'));
                    
                    $report = DailySalesReport::updateOrCreate([
                        'date' => $rowDate,
                        'filename' => $originalFilename,
                    ], [
                        'total_qty' => $dateQty,
                        'total_amount' => $dateAmount,
                        'status' => 'uploaded',
                    ]);
                    
                    // Clear cached breakdown for this report ID to force recalculation on ledger load
                    \Illuminate\Support\Facades\Cache::forget("ledger_breakdown_rep_{$report->id}");
                    
                    DailySalesItem::where('daily_sales_report_id', $report->id)->delete();
                    
                    $items = [];
                    foreach ($txs as $tx) {
                        $outletId = $tx['outlet_id'];
                        $outCode = $tx['outlet_code'];
                        
                        $emp = \App\Models\Employee::where('employee_code', $outCode)->first();
                        if (!$emp) {
                            $emp = \App\Models\Employee::create([
                                'user_id' => $fallbackUser->id,
                                'outlet_id' => $outletId,
                                'position_id' => $position->id,
                                'nik' => 'TT-' . $outCode,
                                'join_date' => now(),
                                'employment_status' => 'permanent',
                                'is_active' => true,
                                'employee_code' => $outCode,
                            ]);
                        }
                        
                        $items[] = [
                            'daily_sales_report_id' => $report->id,
                            'outlet_id' => $outletId,
                            'sales_code' => $outCode,
                            'sales_name' => 'Tarik Tunai ' . $tx['outlet_name'],
                            'item_name' => !empty($tx['desc']) ? $tx['desc'] : 'Jasa Tarik Tunai',
                            'type' => 'TARIK_TUNAI',
                            'category' => 'TARIK_TUNAI',
                            'quantity' => 1,
                            'amount' => $tx['price'],
                            'laba' => $tx['laba'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    
                    DailySalesItem::insert($items);
                    $totalSavedRows += count($items);
                    $affectedDates[] = $rowDate;

                    // Hapus SalesSummary lama untuk outlet dan tanggal terkait
                    $uniqueOutletIds = array_unique(array_column($txs, 'outlet_id'));
                    \App\Models\SalesSummary::whereDate('date', $rowDate)
                        ->whereIn('outlet_id', $uniqueOutletIds)
                        ->delete();

                    // Distribusikan omset Tarik Tunai per outlet ke semua karyawan aktif di outlet tersebut
                    $summaryData = [];
                    foreach ($uniqueOutletIds as $outId) {
                        // Cari karyawan aktif di outlet ini
                        $activeEmployees = \App\Models\Employee::where('outlet_id', $outId)
                            ->where('is_active', true)
                            ->get();

                        if ($activeEmployees->isEmpty()) {
                            continue;
                        }

                        // Hitung total omset Tarik Tunai untuk outlet ini pada tanggal ini
                        $outletTxs = array_filter($txs, fn($t) => $t['outlet_id'] == $outId);
                        $totalOutletOmset = array_sum(array_column($outletTxs, 'price'));
                        $totalOutletLaba = array_sum(array_column($outletTxs, 'laba'));
                        $totalOutletQty = count($outletTxs);

                        // Bagikan rata kepada semua karyawan aktif
                        $empCount = count($activeEmployees);
                        $splitOmset = (float) ($totalOutletOmset / $empCount);
                        $splitLaba = (float) ($totalOutletLaba / $empCount);
                        $splitQty = (float) ($totalOutletQty / $empCount);

                        foreach ($activeEmployees as $activeEmp) {
                            $summaryData[] = [
                                'date' => $rowDate,
                                'employee_id' => $activeEmp->id,
                                'outlet_id' => $outId,
                                'total_qty' => $splitQty,
                                'total_amount' => $splitOmset,
                                'total_laba' => $splitLaba,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }

                    if (!empty($summaryData)) {
                        \App\Models\SalesSummary::insert($summaryData);
                    }
                }
                
                DB::commit();
                \Illuminate\Support\Facades\Cache::increment('perf_prod_version');
                session()->flash('success', 'Laporan Tarik Tunai berhasil disimpan! (' . $totalSavedRows . ' baris data tersimpan untuk ' . count($affectedDates) . ' tanggal)');
                $this->reset(['reportFile', 'previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees']);
                $this->reportDate = now()->format('Y-m-d');
                
            } catch (\Exception $e) {
                DB::rollBack();
                session()->flash('error', 'Terjadi kesalahan saat menyimpan: ' . $e->getMessage());
            }
            return;
        }

        if (!$this->isTarikTunai && !$this->isIposOnly && $this->iposMode === 'laba') {
            DB::beginTransaction();
            try {
                ini_set('memory_limit', '1536M');
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($filePath);
                $sheet = $spreadsheet->getActiveSheet();
                
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $cellIterator = $row->getCellIterator();
                    $cellIterator->setIterateOnlyExistingCells(false);
                    $cells = [];
                    foreach ($cellIterator as $cell) {
                        $cells[] = $cell->getCalculatedValue();
                    }
                    $rows[] = $cells;
                }

                $header = $rows[0] ?? [];
                $empColIndex = -1;
                $priceColIndex = -1;
                $dateColIndex = -1;
                $labaColIndex = -1;
                $invoiceColIndex = -1;
                $outletColIndex = -1;
                
                foreach ($header as $idx => $colName) {
                    $colClean = strtolower(trim($colName));
                    if ($colClean === 'kode sales') {
                        $empColIndex = $idx;
                    } elseif ($colClean === 'jual') {
                        $priceColIndex = $idx;
                    } elseif ($colClean === 'tanggal') {
                        $dateColIndex = $idx;
                    } elseif ($colClean === 'laba asli' || $colClean === 'laba 1' || $colClean === 'laba') {
                        if ($labaColIndex === -1 || $colClean === 'laba asli' || $colClean === 'laba') {
                            $labaColIndex = $idx;
                        }
                    } elseif ($colClean === 'no. ide ipos' || $colClean === 'no. ide') {
                        $invoiceColIndex = $idx;
                    } elseif ($colClean === 'kode toko' || $colClean === 'kode cabang' || $colClean === 'cabang') {
                        $outletColIndex = $idx;
                    }
                }

                $dataRows = array_slice($rows, 1);
                
                $fallbackEmployee = \App\Models\Employee::where('employee_code', 'MS000')->first();
                if (!$fallbackEmployee) {
                    $fallbackUser = \App\Models\User::withTrashed()->where('email', 'system@mitrasubur.com')->first();
                    if (!$fallbackUser) {
                        $fallbackUser = \App\Models\User::create([
                            'name' => 'Mantan Karyawan / Sistem',
                            'email' => 'system@mitrasubur.com',
                            'password' => bcrypt('MitraSuburSystemFallbackPassword2026'),
                            'role' => 'Staff',
                        ]);
                    }
                    
                    $position = \App\Models\Position::first();
                    if (!$position) {
                        $position = \App\Models\Position::create([
                            'title' => 'Staff Toko',
                            'base_salary' => '3000000',
                        ]);
                    }
                    
                    $outlet = \App\Models\Outlet::first();
                    if (!$outlet) {
                        $outlet = \App\Models\Outlet::create([
                            'code' => 'OUT001',
                            'name' => 'Head Office',
                        ]);
                    }

                    $fallbackEmployee = \App\Models\Employee::create([
                        'user_id' => $fallbackUser->id,
                        'outlet_id' => $outlet->id,
                        'position_id' => $position->id,
                        'nik' => '0000000000',
                        'join_date' => now(),
                        'employment_status' => 'permanent',
                        'is_active' => false,
                        'employee_code' => 'MS000',
                    ]);
                }
                
                // Map all outlets for lookup
                $outlets = \App\Models\Outlet::all()->keyBy(function($o) {
                    return strtolower(trim($o->code));
                });

                $transactionsByDate = [];
                foreach ($dataRows as $row) {
                    $empText = $empColIndex !== -1 ? ($row[$empColIndex] ?? '') : '';
                    $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
                    $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
                    $rawDate = $dateColIndex !== -1 ? $row[$dateColIndex] : null;
                    $outletExcelCode = $outletColIndex !== -1 ? trim($row[$outletColIndex] ?? '') : '';
                    
                    if (empty($empText) && $price == 0 && $laba == 0) {
                        continue;
                    }
                    if (!$rawDate) continue;
                    
                    try {
                        if (is_numeric($rawDate)) {
                            $rowDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                        } else {
                            $rowDate = Carbon::parse($rawDate)->format('Y-m-d');
                        }
                    } catch (\Exception $e) {
                        continue;
                    }
                    
                    $empCode = null;
                    if (!empty($empText) && strtolower($empText) !== '<null>') {
                        if (preg_match('/(?:ms|mst|mz|tkcab)(\d+)/i', $empText, $m)) {
                            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        } else {
                            $empCode = strtoupper(trim($empText));
                        }
                    }
                    if (!$empCode) {
                        $empCode = 'MS000';
                    }
                    
                    $outletId = null;
                    if (!empty($outletExcelCode)) {
                        $lowerReseller = $this->normalizeOutletCode($outletExcelCode);
                        $mappedOutlet = $outlets->get($lowerReseller);
                        if (!$mappedOutlet) {
                            foreach ($outlets as $o) {
                                if (str_contains(strtolower($o->name), strtolower(trim($outletExcelCode))) || str_contains(strtolower($o->code), $lowerReseller)) {
                                    $mappedOutlet = $o;
                                    break;
                                }
                            }
                        }
                        if ($mappedOutlet) {
                            $outletId = $mappedOutlet->id;
                        }
                    }
                    
                    $transactionsByDate[$rowDate][] = [
                        'sales_code' => $empCode,
                        'price' => $price,
                        'laba' => $laba,
                        'item_name' => $invoiceColIndex !== -1 ? ($row[$invoiceColIndex] ?? '-') : '-',
                        'outlet_id' => $outletId,
                    ];
                }
                
                $totalSavedRows = 0;
                $affectedDates = [];
                $employees = \App\Models\Employee::with('user')->get()->keyBy(function($emp) {
                    return strtolower($emp->employee_code);
                });
                
                foreach ($transactionsByDate as $rowDate => $txs) {
                    $dateQty = count($txs);
                    $dateAmount = array_sum(array_column($txs, 'price'));
                    
                    $report = DailySalesReport::updateOrCreate([
                        'date' => $rowDate,
                        'filename' => $originalFilename,
                    ], [
                        'total_qty' => $dateQty,
                        'total_amount' => $dateAmount,
                        'status' => 'uploaded',
                    ]);
                    
                    // Clear cached breakdown for this report ID to force recalculation on ledger load
                    \Illuminate\Support\Facades\Cache::forget("ledger_breakdown_rep_{$report->id}");
                    
                    // Clear existing IPOS_FINANCE items for this date and report
                    DailySalesItem::where('daily_sales_report_id', $report->id)->where('type', 'IPOS_FINANCE')->delete();
                    
                    $items = [];
                    foreach ($txs as $tx) {
                        $lowerCode = strtolower($tx['sales_code']);
                        $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                        $salesName = $emp && $emp->user && $emp->employee_code !== 'MS000' ? $emp->user->name : ($tx['sales_code'] === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $tx['sales_code'] . ' (Belum Terdaftar)');
                        
                        $items[] = [
                            'daily_sales_report_id' => $report->id,
                            'outlet_id' => $tx['outlet_id'] ?? $emp->outlet_id,
                            'sales_code' => $tx['sales_code'],
                            'sales_name' => $salesName,
                            'item_name' => $tx['item_name'],
                            'type' => 'IPOS_FINANCE',
                            'category' => 'IPOS_FINANCE',
                            'quantity' => 1,
                            'amount' => $tx['price'],
                            'laba' => $tx['laba'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    
                    foreach (array_chunk($items, 500) as $chunk) {
                        DailySalesItem::insert($chunk);
                    }
                    $totalSavedRows += count($items);
                    $affectedDates[] = $rowDate;
                    
                    // Rebuild SalesSummary for this date
                    \App\Models\SalesSummary::whereDate('date', $rowDate)->delete();
                    
                    $recalculated = DailySalesItem::whereHas('report', function($q) use ($rowDate) {
                            $q->whereDate('date', $rowDate);
                        })
                        ->select('sales_code', 'outlet_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                        ->groupBy('sales_code', 'outlet_id')
                        ->get();
                        
                    $summaryData = [];
                    foreach ($recalculated as $rowRec) {
                        $lowerCode = strtolower($rowRec->sales_code);
                        $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                        
                        $actualOutletId = $rowRec->outlet_id ?? $emp->outlet_id;
                        $key = $emp->id . '_' . $actualOutletId;
                        if (!isset($summaryData[$key])) {
                            $summaryData[$key] = [
                                'date' => $rowDate,
                                'employee_id' => $emp->id,
                                'outlet_id' => $actualOutletId,
                                'total_qty' => 0,
                                'total_amount' => 0,
                                'total_laba' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                        $summaryData[$key]['total_qty'] += (int) $rowRec->total_qty;
                        $summaryData[$key]['total_amount'] += (float) $rowRec->total_amount;
                        $summaryData[$key]['total_laba'] += (float) $rowRec->total_laba;
                    }
                    
                    $summaryInserts = array_values($summaryData);
                    if (!empty($summaryInserts)) {
                        \App\Models\SalesSummary::insert($summaryInserts);
                    }
                }
                
                DB::commit();
                session()->flash('success', 'Laporan Keuangan IPOS berhasil disimpan! (' . $totalSavedRows . ' baris data tersimpan untuk ' . count($affectedDates) . ' tanggal)');
                $this->reset(['reportFile', 'previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees']);
                $this->reportDate = now()->format('Y-m-d');
            } catch (\Exception $e) {
                DB::rollBack();
                session()->flash('error', 'Terjadi kesalahan saat menyimpan: ' . $e->getMessage());
            }
            return;
        }

        DB::beginTransaction();
        try {
            ini_set('memory_limit', '1536M');
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            
            $rows = [];
            $rowCount = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);
                $cells = [];
                foreach ($cellIterator as $cell) {
                    $cells[] = $cell->getCalculatedValue();
                }
                $rows[] = $cells;
                $rowCount++;
            }

            $header = $rows[0] ?? [];
            
            // Detect format
            $isTrxx = false;
            $inboxColIndex = -1;
            $ketColIndex = -1;
            $empColIndex = -1;
            $priceColIndex = -1;
            $produkColIndex = -1;
            $dateColIndex = -1;
            $labaColIndex = -1;
            
            foreach ($header as $idx => $colName) {
                $colClean = strtolower(trim($colName));
                if ($colClean === 'pesan inbox') {
                    $isTrxx = true;
                    $inboxColIndex = $idx;
                } elseif ($colClean === 'keterangan') {
                    $ketColIndex = $idx;
                } elseif ($colClean === 'id karyawan') {
                    $empColIndex = $idx;
                    $isTrxx = true;
                } elseif ($colClean === 'hrg. jual' || $colClean === 'harga jual') {
                    $priceColIndex = $idx;
                } elseif ($colClean === 'produk') {
                    $produkColIndex = $idx;
                } elseif ($colClean === 'tgl. entri' || $colClean === 'tanggal') {
                    $dateColIndex = $idx;
                } elseif ($colClean === 'laba') {
                    $labaColIndex = $idx;
                }
            }
            
            $dataRows = array_slice($rows, 1);
            
            // Ensure fallback employee exists
            $fallbackEmployee = \App\Models\Employee::where('employee_code', 'MS000')->first();
            if (!$fallbackEmployee) {
                $fallbackUser = \App\Models\User::withTrashed()->where('email', 'system@mitrasubur.com')->first();
                if (!$fallbackUser) {
                    $fallbackUser = \App\Models\User::create([
                        'name' => 'Mantan Karyawan / Sistem',
                        'email' => 'system@mitrasubur.com',
                        'password' => bcrypt('MitraSuburSystemFallbackPassword2026'),
                        'role' => 'Staff',
                    ]);
                }
                
                $position = \App\Models\Position::first();
                if (!$position) {
                    $position = \App\Models\Position::create([
                        'title' => 'Staff Toko',
                        'base_salary' => '3000000',
                    ]);
                }
                
                $outlet = \App\Models\Outlet::first();
                if (!$outlet) {
                    $outlet = \App\Models\Outlet::create([
                        'code' => 'OUT001',
                        'name' => 'Head Office',
                    ]);
                }

                $fallbackEmployee = \App\Models\Employee::create([
                    'user_id' => $fallbackUser->id,
                    'outlet_id' => $outlet->id,
                    'position_id' => $position->id,
                    'nik' => '0000000000',
                    'join_date' => now(),
                    'employment_status' => 'permanent',
                    'is_active' => false,
                    'employee_code' => 'MS000',
                ]);
            }

            $employees = \App\Models\Employee::withTrashed()->with(['user' => fn($q) => $q->withTrashed()])->get()->keyBy(function($emp) {
                return strtolower($emp->employee_code);
            });

            // Map all outlets for lookup
            $outlets = \App\Models\Outlet::all()->keyBy(function($o) {
                return strtolower(trim($o->code));
            });

            // Get Reseller Code column index if exists
            $resellerColIndex = -1;
            foreach ($header as $idx => $colName) {
                if (strtolower(trim($colName)) === 'kode reseller') {
                    $resellerColIndex = $idx;
                }
            }

            if ($isTrxx) {
                $transactionsByDate = [];
                foreach ($dataRows as $row) {
                    $ketText = $ketColIndex !== -1 ? ($row[$ketColIndex] ?? '') : '';
                    $empText = '';
                    if ($empColIndex !== -1) {
                        $empText = $row[$empColIndex] ?? '';
                    } elseif (isset($row[9]) && !empty($row[9])) {
                        $empText = $row[9];
                    }
                    $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
                    $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
                    
                    $resellerCode = '';
                    if ($resellerColIndex !== -1) {
                        $resellerCode = trim($row[$resellerColIndex] ?? '');
                    } elseif (isset($row[4]) && !empty($row[4])) {
                        $resellerCode = trim($row[4]);
                    }
                    
                    if ($price == 0 && $laba == 0) {
                        continue;
                    }
                    
                    $empCode = null;
                    if (!empty($empText) && strtolower($empText) !== '<null>') {
                        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $empText, $m)) {
                            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        }
                    }
                    if (!$empCode && !empty($ketText) && strtolower($ketText) !== '<null>') {
                        if (preg_match('/(?:ms|mst|mz)(\d+)/i', $ketText, $m)) {
                            $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        }
                    }
                    
                    if (!$empCode) {
                        if ($price > 0 || $laba > 0) {
                            $empCode = 'MS000';
                        }
                    }

                    $lowerCode = strtolower($empCode);
                    $emp = $employees->get($lowerCode);
                    if (!$emp && $empCode !== 'MS000') {
                        $pelayanPos = \App\Models\Position::where('title', 'LIKE', '%pelayan toko%')->first() ?: \App\Models\Position::first();
                        $lowerOut = strtolower(trim($resellerCode));
                        $targetOt = $outlets->get($lowerOut) ?: \App\Models\Outlet::first();

                        $newUser = \App\Models\User::create([
                            'name' => 'Mantan Karyawan ' . strtoupper($empCode),
                            'email' => strtolower($empCode) . '_former@mitrasubur.com',
                            'password' => bcrypt('MitraSuburFormerEmployeePassword2026'),
                            'role' => 'Employee',
                        ]);

                        $emp = \App\Models\Employee::create([
                            'user_id' => $newUser->id,
                            'outlet_id' => $targetOt ? $targetOt->id : null,
                            'position_id' => $pelayanPos ? $pelayanPos->id : null,
                            'nik' => '999' . str_replace('MS', '', strtoupper($empCode)),
                            'join_date' => now(),
                            'employment_status' => 'contract',
                            'is_active' => false,
                            'employee_code' => strtoupper($empCode),
                        ]);

                        $employees->put($lowerCode, $emp);
                    }

                    $outletId = null;
                    if (!empty($resellerCode)) {
                        $lowerReseller = $this->normalizeOutletCode($resellerCode);
                        $mappedOutlet = $outlets->get($lowerReseller);
                        if (!$mappedOutlet) {
                            foreach ($outlets as $o) {
                                if (str_contains(strtolower($o->name), $lowerReseller) || str_contains(strtolower($o->code), $lowerReseller)) {
                                    $mappedOutlet = $o;
                                    break;
                                }
                            }
                        }
                        if ($mappedOutlet) {
                            $outletId = $mappedOutlet->id;
                        }
                    }

                    $rowDate = null;
                    if ($dateColIndex !== -1 && isset($row[$dateColIndex])) {
                        try {
                            $rawDate = $row[$dateColIndex];
                            if (is_numeric($rawDate)) {
                                $rowDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                            } else {
                                $rowDate = Carbon::parse($rawDate)->format('Y-m-d');
                            }
                        } catch (\Exception $e) {}
                    }
                    if (!$rowDate) {
                        $rowDate = $this->reportDate;
                    }

                    $transactionsByDate[$rowDate][] = [
                        'outlet_id' => $outletId,
                        'sales_code' => $empCode,
                        'item_name' => $row[$produkColIndex] ?? '-',
                        'price' => $price,
                        'laba' => $laba,
                    ];
                }

                $totalSavedRows = 0;
                $affectedDates = [];

                foreach ($transactionsByDate as $rowDate => $txs) {
                    $dateQty = count($txs);
                    $dateAmount = array_sum(array_column($txs, 'price'));

                    $report = DailySalesReport::updateOrCreate([
                        'date' => $rowDate,
                        'filename' => $originalFilename,
                    ], [
                        'total_qty' => $dateQty,
                        'total_amount' => $dateAmount,
                        'status' => 'uploaded',
                    ]);
                    
                    // Clear cached breakdown for this report ID to force recalculation on ledger load
                    \Illuminate\Support\Facades\Cache::forget("ledger_breakdown_rep_{$report->id}");
                    
                    // Clear existing TRXX items for this date and report
                    DailySalesItem::where('daily_sales_report_id', $report->id)->where('type', 'TRXX')->delete();

                    $items = [];
                    $itemOutlets = [];
                    $idxCounter = 0;

                    foreach ($txs as $tx) {
                        $lowerCode = strtolower($tx['sales_code']);
                        $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                        $salesName = $emp && $emp->user && $emp->employee_code !== 'MS000' ? $emp->user->name : ($tx['sales_code'] === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $tx['sales_code'] . ' (Belum Terdaftar)');

                        $items[] = [
                            'daily_sales_report_id' => $report->id,
                            'outlet_id' => $tx['outlet_id'] ?? $emp->outlet_id,
                            'sales_code' => $tx['sales_code'],
                            'sales_name' => $salesName,
                            'item_name' => $tx['item_name'],
                            'type' => 'TRXX',
                            'category' => 'TRXX',
                            'quantity' => 1,
                            'amount' => $tx['price'],
                            'laba' => $tx['laba'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        $itemOutlets[$idxCounter] = [
                            'emp_id' => $emp->id,
                            'emp_code' => $tx['sales_code'],
                            'outlet_id' => $tx['outlet_id'],
                            'price' => $tx['price'],
                            'laba' => $tx['laba']
                        ];
                        $idxCounter++;
                    }

                    foreach (array_chunk($items, 500) as $chunk) {
                        DailySalesItem::insert($chunk);
                    }

                    $totalSavedRows += count($items);
                    $affectedDates[] = $rowDate;

                    // Rebuild SalesSummary for this date from all active DailySalesItems
                    \App\Models\SalesSummary::whereDate('date', $rowDate)->delete();

                    $recalculated = DailySalesItem::whereHas('report', function($q) use ($rowDate) {
                        $q->whereDate('date', $rowDate);
                    })
                    ->where('type', '!=', 'IPOS_DETAIL')
                    ->select('sales_code', 'outlet_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                    ->groupBy('sales_code', 'outlet_id')
                    ->get();

                    $summaryData = [];
                    foreach ($recalculated as $rowRec) {
                        $lowerCode = strtolower($rowRec->sales_code);
                        $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                        
                        $actualOutletId = $rowRec->outlet_id ?? $emp->getOutletIdForDate($rowDate);
                        
                        $key = $emp->id . '_' . $actualOutletId;
                        if (!isset($summaryData[$key])) {
                            $summaryData[$key] = [
                                'date' => $rowDate,
                                'employee_id' => $emp->id,
                                'outlet_id' => $actualOutletId,
                                'total_qty' => 0,
                                'total_amount' => 0,
                                'total_laba' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                        $summaryData[$key]['total_qty'] += (int) $rowRec->total_qty;
                        $summaryData[$key]['total_amount'] += (float) $rowRec->total_amount;
                        $summaryData[$key]['total_laba'] += (float) $rowRec->total_laba;
                    }

                    $summaryInserts = array_values($summaryData);
                    if (!empty($summaryInserts)) {
                        \App\Models\SalesSummary::insert($summaryInserts);
                    }
                }

                DB::commit();
                \Illuminate\Support\Facades\Cache::increment('perf_prod_version');
                session()->flash('success', 'Laporan Penjualan Otomax berhasil disimpan! (' . $totalSavedRows . ' baris data tersimpan untuk ' . count($affectedDates) . ' tanggal)');
                $this->reset(['reportFile', 'previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees']);
                $this->reportDate = now()->format('Y-m-d');
                return;
            }

            $items = [];
            $calcTotalQty = 0;
            $calcTotalAmount = 0.0;
            foreach ($dataRows as $row) {
                if (count($row) >= 8 && !empty($row[0])) {
                    $cleanPrice = str_replace(['.', ','], '', $row[7]);
                    $price = (float) $cleanPrice;
                    if ($price == 0) {
                        continue;
                    }
                    $qty = (int) $row[6];
                    $calcTotalQty += $qty;
                    $calcTotalAmount += $price;
                    $items[] = [
                        'daily_sales_report_id' => null, // Will set below
                        'sales_code' => $row[0],
                        'sales_name' => $row[1],
                        'item_name' => $row[3],
                        'type' => 'IPOS_DETAIL',
                        'category' => $row[4],
                        'quantity' => $qty,
                        'amount' => $price,
                        'laba' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            // Create report with calculated totals
            $report = DailySalesReport::create([
                'date' => $this->reportDate,
                'filename' => $originalFilename,
                'total_qty' => $calcTotalQty,
                'total_amount' => $calcTotalAmount,
                'status' => 'uploaded',
            ]);

            foreach ($items as &$item) {
                $item['daily_sales_report_id'] = $report->id;
            }
            unset($item);
            
            // Chunk inserts for large data
            foreach (array_chunk($items, 500) as $chunk) {
                DailySalesItem::insert($chunk);
            }

            // Sync ke ProductCatalog (Upsert nama produk terbaru berdasarkan item_code)
            $catalogs = [];
            $seenCodes = [];
            foreach ($dataRows as $row) {
                if (count($row) >= 8 && !empty($row[0])) {
                    $itemCode = trim($row[2]);
                    if (empty($itemCode) || isset($seenCodes[$itemCode])) {
                        continue;
                    }
                    $seenCodes[$itemCode] = true;
                    $catalogs[] = [
                        'item_code' => $itemCode,
                        'item_name' => trim($row[3]),
                        'category'  => trim($row[4]) ?: null,
                        'brand'     => trim($row[5]) ?: null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            
            if (!empty($catalogs)) {
                foreach (array_chunk($catalogs, 200) as $catalogChunk) {
                    \App\Models\ProductCatalog::upsert(
                        $catalogChunk,
                        ['item_code'],
                        ['item_name', 'category', 'brand', 'updated_at']
                    );
                }
            }
            
            $formattedDate = Carbon::parse($this->reportDate)->format('Y-m-d');
            $affectedCodes = array_unique(array_column($items, 'sales_code'));
            $recalculated = DailySalesItem::whereIn('sales_code', $affectedCodes)
                ->where('type', '!=', 'IPOS_DETAIL')
                ->whereHas('report', function($q) {
                    $q->whereDate('date', $this->reportDate);
                })
                ->select('sales_code', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                ->groupBy('sales_code')
                ->get();
                
            $employeesList = \App\Models\Employee::whereIn('employee_code', $affectedCodes)->get()->keyBy(function($emp) {
                return strtolower($emp->employee_code);
            });
            
            $summaryData = [];
            foreach ($recalculated as $rowRec) {
                $lowerCode = strtolower($rowRec->sales_code);
                $emp = $employeesList->get($lowerCode) ?: $fallbackEmployee;
                
                $actualOutletId = $emp->getOutletIdForDate($formattedDate);
                $key = $emp->id . '_' . $actualOutletId;
                if (!isset($summaryData[$key])) {
                    $summaryData[$key] = [
                        'date' => $formattedDate,
                        'employee_id' => $emp->id,
                        'outlet_id' => $actualOutletId,
                        'total_qty' => 0,
                        'total_amount' => 0,
                        'total_laba' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $summaryData[$key]['total_qty'] += (int) $rowRec->total_qty;
                $summaryData[$key]['total_amount'] += (float) $rowRec->total_amount;
                $summaryData[$key]['total_laba'] += (float) $rowRec->total_laba;
            }
            
            $summaryInserts = array_values($summaryData);
            if (!empty($summaryInserts)) {
                \App\Models\SalesSummary::upsert(
                    $summaryInserts,
                    ['date', 'employee_id', 'outlet_id'],
                    ['total_qty', 'total_amount', 'total_laba', 'updated_at']
                );
            }
            
            DB::commit();
            \Illuminate\Support\Facades\Cache::increment('perf_prod_version');
            session()->flash('success', 'Laporan berhasil disimpan! ('.count($items).' baris data tersimpan, '.count($summaryInserts).' ringkasan diperbarui)');
            $this->reset(['reportFile', 'previewData', 'totalAmount', 'totalQty', 'totalLaba', 'unregisteredEmployees']);
            $this->reportDate = now()->format('Y-m-d');
            
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan saat menyimpan: ' . $e->getMessage());
        }
    }

    public function deleteSelected()
    {
        if (empty($this->selectedReports)) {
            session()->flash('error', 'Pilih minimal satu laporan untuk di-rollback.');
            return;
        }

        $count = 0;
        foreach ($this->selectedReports as $reportId) {
            $report = DailySalesReport::find($reportId);
            if ($report) {
                $this->deleteReport($reportId);
                $count++;
            }
        }

        $this->selectedReports = [];
        session()->flash('success', $count . ' laporan berhasil di-rollback.');
    }

    public function deleteReport($id)
    {
        $report = DailySalesReport::find($id);
        if (!$report) return;

        DB::beginTransaction();
        try {
            $reportDate = Carbon::parse($report->date)->format('Y-m-d');
            $filename = $report->filename;

            if (str_contains(strtoupper($filename), 'TARIK TUNAI')) {
                $affectedReports = DailySalesReport::where('filename', $filename)->get();
                foreach ($affectedReports as $rep) {
                    DailySalesItem::where('daily_sales_report_id', $rep->id)->delete();
                    
                    $repDate = Carbon::parse($rep->date)->format('Y-m-d');
                    \App\Models\SalesSummary::whereDate('date', $repDate)->whereIn('employee_id', function($sub) {
                        $sub->select('id')->from('employees')->where('nik', 'like', 'TT-%');
                    })->delete();
                    
                    $rep->delete();
                }
            } else {
                DailySalesItem::where('daily_sales_report_id', $report->id)->delete();
                
                $report->delete();

                $recalculated = DailySalesItem::where('type', '!=', 'IPOS_DETAIL')
                    ->whereHas('report', function($q) use ($reportDate) {
                        $q->whereDate('date', $reportDate);
                    })
                    ->select('sales_code', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                    ->groupBy('sales_code')
                    ->get();
                    
                \App\Models\SalesSummary::whereDate('date', $reportDate)->delete();

                if ($recalculated->isNotEmpty()) {
                    $affectedCodes = $recalculated->pluck('sales_code')->toArray();
                    $employeesList = \App\Models\Employee::whereIn('employee_code', $affectedCodes)->get()->keyBy(function($emp) {
                        return strtolower($emp->employee_code);
                    });
                    
                    $summaryInserts = [];
                    foreach ($recalculated as $rowRec) {
                        $lowerCode = strtolower($rowRec->sales_code);
                        $emp = $employeesList->get($lowerCode);
                        if ($emp) {
                            $summaryInserts[] = [
                                'date' => $reportDate,
                                'employee_id' => $emp->id,
                                'outlet_id' => $emp->outlet_id,
                                'total_qty' => (int) $rowRec->total_qty,
                                'total_amount' => (float) $rowRec->total_amount,
                                'total_laba' => (float) $rowRec->total_laba,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                    
                    if (!empty($summaryInserts)) {
                        \App\Models\SalesSummary::upsert(
                            $summaryInserts,
                            ['date', 'employee_id'],
                            ['total_qty', 'total_amount', 'total_laba', 'updated_at']
                        );
                    }
                }
            }

            DB::commit();
            \Illuminate\Support\Facades\Cache::increment('perf_prod_version');
            session()->flash('success', 'Riwayat Laporan berhasil di-rollback dan data dihapus bersih.');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal melakukan rollback: ' . $e->getMessage());
        }
    }

    #[Computed]
    public function selectedReport()
    {
        if (!$this->selectedReportId) return null;
        return DailySalesReport::find($this->selectedReportId);
    }

    #[Computed]
    public function detailItems()
    {
        if (!$this->selectedReportId) return collect();
        
        $query = DailySalesItem::where('daily_sales_report_id', $this->selectedReportId);
        
        if (!empty($this->detailSearch)) {
            $search = '%' . $this->detailSearch . '%';
            $query->where(function($q) use ($search) {
                $q->where('sales_code', 'like', $search)
                  ->orWhere('sales_name', 'like', $search)
                  ->orWhere('item_name', 'like', $search)
                  ->orWhere('category', 'like', $search)
                  ->orWhere('type', 'like', $search)
                  ->orWhereHas('outlet', function($qOutlet) use ($search) {
                      $qOutlet->where('name', 'like', $search)
                              ->orWhere('code', 'like', $search);
                  });
            });
        }
        
        return $query->orderBy($this->detailSortField, $this->detailSortDirection)->get();
    }

    #[Computed]
    public function uploadHistory()
    {
        $query = DailySalesReport::withSum('items as total_laba', 'laba');
        if ($this->isTarikTunai) {
            $query->whereHas('items', function($q) {
                $q->where('type', 'TARIK_TUNAI');
            });
        } elseif ($this->isIposOnly) {
            $query->whereHas('items', function($q) {
                $q->where('type', 'TRXX');
            });
        } else {
            $query->whereHas('items', function($q) {
                if ($this->iposMode === 'laba') {
                    $q->where('type', 'IPOS_FINANCE');
                } else {
                    $q->whereNotIn('type', ['TARIK_TUNAI', 'TRXX', 'IPOS_FINANCE']);
                }
            });
        }
        return $query->orderBy('date', 'desc')->get();
    }
};
?>

<div style="font-family: 'Instrument Sans', sans-serif; color: #1e293b;" x-on:process-next-bulk-item.window="setTimeout(() => $wire.processNextQueueItem(), 100)">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h2 style="font-size: 1.5rem; font-weight: 800; margin: 0; color: #0f172a;">
                {{ $isTarikTunai ? 'Upload Report Tarik Tunai' : ($isIposOnly ? 'Upload Laporan Penjualan Otomax' : ($iposMode === 'laba' ? 'Upload Laporan Keuangan IPOS (Laba)' : 'Upload Detail Produk IPOS (Detail)')) }}
            </h2>
            <p style="color: #64748b; font-size: 0.9rem; margin-top: 0.25rem;">
                {{ $isTarikTunai ? 'Unggah berkas Excel transaksi penarikan tunai.' : ($isIposOnly ? 'Unggah berkas Excel transaksi penjualan dari aplikasi Otomax.' : ($iposMode === 'laba' ? 'Unggah berkas Excel transaksi penjualan IPOS yang memiliki info Laba (Bulanan).' : 'Unggah berkas Excel detail produk terjual IPOS.')) }}
            </p>
        </div>
    </div>

    <!-- Alert / Messages -->
    @if (session()->has('success'))
        <div style="background: #ecfdf5; color: #065f46; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.85rem; border: 1px solid #10b981; display: flex; align-items: center; gap: 0.5rem;">
            <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div style="background: #fef2f2; color: #991b1b; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.85rem; border: 1px solid #ef4444; display: flex; align-items: center; gap: 0.5rem;">
            <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background: #fef2f2; color: #991b1b; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.85rem; border: 1px solid #ef4444; display: flex; flex-direction: column; gap: 0.25rem;">
            @foreach ($errors->all() as $error)
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    {{ $error }}
                </div>
            @endforeach
        </div>
    @endif

    <!-- Warning / Missing Employees -->
    @if (!empty($unregisteredEmployees))
        <div style="background: #fffbeb; color: #b45309; padding: 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; border: 1px solid #f59e0b;">
            <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 0.95rem; margin-bottom: 0.5rem;">
                <svg style="width: 1.5rem; height: 1.5rem; color: #d97706;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                Peringatan: Karyawan Belum Terdaftar
            </div>
            <p style="font-size: 0.85rem; margin: 0 0 0.75rem 0; line-height: 1.4;">
                Ditemukan beberapa kode karyawan pada file yang belum terdaftar di sistem. Anda tetap dapat menyimpan laporan ini (data transaksi akan terhubung ke <strong>Karyawan Belum Terdaftar / SYSTEM</strong>), namun disarankan untuk mendaftarkan mereka terlebih dahulu agar performa KPI terhitung dengan benar.
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                @foreach ($unregisteredEmployees as $empCode => $count)
                    <span style="background: #fef3c7; border: 1px solid #fcd34d; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700; color: #92400e;">
                        {{ $empCode }} ({{ $count }} baris)
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    @if($isBulkMode)
        @include('livewire.owner.daily-report.bulk-progress')
    @else
        <div style="display: grid; grid-template-columns: 1fr 300px; gap: 2rem;">
            <!-- Left Column: Upload Zone & Preview -->
            <div>
                @include('livewire.owner.daily-report.upload-form')
                @include('livewire.owner.daily-report.preview-table')
            </div>

            <!-- Right Column: Verification & Action -->
            <div>
                @include('livewire.owner.daily-report.summary-cards')
            </div>
        </div>
    @endif

    @if($this->selectedReport)
        @include('livewire.owner.daily-report.detail-table')
    @endif

    <!-- Upload History -->
    @include('livewire.owner.daily-report.upload-history')
</div>