<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use App\Models\SalesSummary;
use App\Models\Outlet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

ini_set('memory_limit', '2048M');
set_time_limit(0);

$files = [
    'Kelengkapan Data/Tarik Tunai/TARIK TUNAI MARET 2026.xlsx' => 'TARIK TUNAI MARET 2026.xlsx',
    'Kelengkapan Data/Tarik Tunai/TARIK TUNAI APRIL 2026.xlsx' => 'TARIK TUNAI APRIL 2026.xlsx',
    'Kelengkapan Data/Tarik Tunai/TARIK TUNAI MEI 2026.xlsx' => 'TARIK TUNAI MEI 2026.xlsx',
    'Kelengkapan Data/Tarik Tunai/TARIK TUNAI JUNI 2026.xlsx' => 'TARIK TUNAI JUNI 2026.xlsx',
];

foreach ($files as $filePath => $filename) {
    echo "\n=========================================\n";
    echo "Memulai import file: {$filePath}\n";

    if (!file_exists($filePath)) {
        echo "Error: File tidak ditemukan di {$filePath}. Skip...\n";
        continue;
    }

    // HAPUS DATA LAMA JIKA SUDAH ADA DI SERVER
    $existingReports = DailySalesReport::where('filename', $filename)->get();
    foreach ($existingReports as $oldReport) {
        echo "Menghapus data laporan lama untuk file $filename (Tanggal: {$oldReport->date})...\n";
        DB::beginTransaction();
        try {
            DailySalesItem::where('daily_sales_report_id', $oldReport->id)->delete();
            
            // Delete associated SalesSummary
            $affectedSalesCodes = DailySalesItem::where('daily_sales_report_id', $oldReport->id)
                ->pluck('sales_code')
                ->unique();
            if ($affectedSalesCodes->isNotEmpty()) {
                SalesSummary::whereDate('date', $oldReport->date)->whereIn('employee_id', function($sub) use ($affectedSalesCodes) {
                    $sub->select('id')->from('employees')->whereIn('employee_code', $affectedSalesCodes);
                })->delete();
            }

            $oldReport->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            echo "Gagal menghapus data lama: " . $e->getMessage() . "\n";
        }
    }

    try {
        echo "Membaca file Excel...\n";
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
        $dataRows = array_slice($rows, 1);
        echo "Total baris data dibaca: " . count($dataRows) . "\n";
        
        // Deteksi index kolom laba secara dinamis
        $labaColIndex = 6; 
        foreach ($header as $idx => $colName) {
            $colClean = strtolower(trim($colName));
            if ($colClean === 'laba' || $colClean === 'laba toko') {
                $labaColIndex = $idx;
                break;
            }
        }
        
        $outletsList = Outlet::all()->keyBy(function($o) {
            return strtolower($o->code);
        });
        
        $position = \App\Models\Position::first() ?: \App\Models\Position::create([
            'title' => 'Staff Toko',
            'base_salary' => '3000000',
        ]);
        
        $fallbackUser = \App\Models\User::where('email', 'system@mitrasubur.com')->first() ?: \App\Models\User::create([
            'name' => 'Mantan Karyawan / Sistem',
            'email' => 'system@mitrasubur.com',
            'password' => bcrypt('MitraSuburSystemFallbackPassword2026'),
            'role' => 'Staff',
        ]);

        $transactionsByDate = [];
        
        foreach ($dataRows as $r) {
            $price = isset($r[3]) ? (float)$r[3] : 0.0;
            if ($price == 0 && empty($r[1])) continue;
            
            $laba = (isset($r[$labaColIndex]) && $r[$labaColIndex] !== '' && $r[$labaColIndex] !== null) ? (float)$r[$labaColIndex] : 3000.0;
            
            $rawDate = isset($r[0]) ? $r[0] : null;
            if (!$rawDate) continue;
            
            try {
                if (is_numeric($rawDate)) {
                    $rowDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                } else {
                    if (strpos($rawDate, '/') !== false) {
                        $rowDate = Carbon::createFromFormat('d/m/Y', trim($rawDate))->format('Y-m-d');
                    } else {
                        $rowDate = Carbon::parse($rawDate)->format('Y-m-d');
                    }
                }
                
                $carbonDate = Carbon::parse($rowDate);
                if ($carbonDate->year !== 2026) {
                    $rowDate = $carbonDate->year(2026)->format('Y-m-d');
                }
            } catch (\Exception $e) {
                continue;
            }
            
            // Prioritas Column F untuk kode cabang
            $outletCode = null;
            if (isset($r[5]) && preg_match('/(TKCAB\d+)/i', (string)$r[5], $m)) {
                $outletCode = strtolower($m[1]);
            } else {
                foreach ($r as $val) {
                    if (!empty($val) && preg_match('/(TKCAB\d+)/i', (string)$val, $m)) {
                        $outletCode = strtolower($m[1]);
                        break;
                    }
                }
            }
            
            if (!$outletCode || !$outletsList->has($outletCode)) {
                $outletCode = 'office';
            }
            
            $transactionsByDate[$rowDate][] = [
                'outlet_code' => strtoupper($outletCode),
                'outlet_id' => $outletsList->get($outletCode)->id,
                'outlet_name' => $outletsList->get($outletCode)->name,
                'price' => $price,
                'laba' => $laba,
            ];
        }
        
        echo "Data terkelompokkan ke dalam " . count($transactionsByDate) . " tanggal.\n";
        
        $totalSavedRows = 0;
        
        foreach ($transactionsByDate as $rowDate => $txs) {
            echo "Menyimpan data tanggal {$rowDate} (" . count($txs) . " transaksi)...\n";
            DB::beginTransaction();
            try {
                $dateQty = count($txs);
                $dateAmount = array_sum(array_column($txs, 'price'));
                
                $report = DailySalesReport::updateOrCreate([
                    'date' => $rowDate,
                    'filename' => $filename,
                ], [
                    'total_qty' => $dateQty,
                    'total_amount' => $dateAmount,
                    'status' => 'uploaded',
                ]);
                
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
                        'sales_code' => $outCode,
                        'sales_name' => 'Tarik Tunai ' . $tx['outlet_name'],
                        'item_name' => 'Jasa Tarik Tunai',
                        'type' => 'TARIK_TUNAI',
                        'category' => 'TARIK_TUNAI',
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
                
                $affectedCodes = array_unique(array_column($items, 'sales_code'));
                SalesSummary::whereDate('date', $rowDate)->whereIn('employee_id', function($sub) use ($affectedCodes) {
                    $sub->select('id')->from('employees')->whereIn('employee_code', $affectedCodes);
                })->delete();
                
                $recalculated = DailySalesItem::whereIn('sales_code', $affectedCodes)
                    ->where('daily_sales_report_id', $report->id)
                    ->select('sales_code', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                    ->groupBy('sales_code')
                    ->get();
                    
                $employeesList = \App\Models\Employee::whereIn('employee_code', $affectedCodes)->get()->keyBy(function($emp) {
                    return strtolower($emp->employee_code);
                });
                
                $summaryData = [];
                foreach ($recalculated as $rowRec) {
                    $lowerCode = strtolower($rowRec->sales_code);
                    $empModel = $employeesList->get($lowerCode);
                    if ($empModel) {
                        $summaryData[] = [
                            'date' => $rowDate,
                            'employee_id' => $empModel->id,
                            'outlet_id' => $empModel->outlet_id,
                            'total_qty' => (int) $rowRec->total_qty,
                            'total_amount' => (float) $rowRec->total_amount,
                            'total_laba' => (float) $rowRec->total_laba,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
                
                if (!empty($summaryData)) {
                    SalesSummary::insert($summaryData);
                }
                
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                echo "ERROR pada tanggal {$rowDate}: " . $e->getMessage() . "\n";
                throw $e;
            }
        }
        
        echo "IMPORT SELESAI! Total data tersimpan: {$totalSavedRows} baris.\n";
        
    } catch (\Exception $e) {
        echo "CRITICAL ERROR: " . $e->getMessage() . "\n";
    }
}
