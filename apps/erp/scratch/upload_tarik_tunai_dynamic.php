<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

ini_set('memory_limit', '2048M');
set_time_limit(0);

if ($argc < 2) {
    die("Usage: php scratch/upload_tarik_tunai_dynamic.php <path_to_excel_file>\n");
}

$filePath = $argv[1];
$filename = basename($filePath);

echo "Memulai import file Tarik Tunai: {$filePath}\n";

if (!file_exists($filePath)) {
    die("Error: File tidak ditemukan di {$filePath}\n");
}

// Check if already imported
$existingReport = DailySalesReport::where('filename', $filename)->first();
if ($existingReport) {
    echo "File {$filename} sudah pernah di-import sebelumnya. Membatalkan import.\n";
    exit(0);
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

    $dataRows = array_slice($rows, 1);
    echo "Total baris data dibaca: " . count($dataRows) . "\n";

    // Detect format: check if column 4 has negative values
    $isOldFormat = false;
    $sampleCount = 0;
    foreach ($dataRows as $r) {
        $val = isset($r[4]) ? (float)$r[4] : 0;
        if ($val < 0) {
            $isOldFormat = true;
            break;
        }
        $sampleCount++;
        if ($sampleCount > 50) break;
    }

    echo "Format terdeteksi: " . ($isOldFormat ? "FORMAT LAMA (Kredit Negatif, Regex)" : "FORMAT BARU (Kredit Positif, Toko di Kolom 5)") . "\n";
    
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
    
    $fallbackUser = \App\Models\User::where('email', 'system@mitrasubur.com')->first();
    if (!$fallbackUser) {
        $fallbackUser = \App\Models\User::create([
            'name' => 'Mantan Karyawan / Sistem',
            'email' => 'system@mitrasubur.com',
            'password' => bcrypt('MitraSuburSystemFallbackPassword2026'),
            'role' => 'Staff',
        ]);
    }

    $targetYear = null;
    if (preg_match('/(20\d{2})/i', $filename, $my)) {
        $targetYear = (int)$my[1];
    }

    $transactionsByDate = [];
    
    foreach ($dataRows as $r) {
        // Tanggal selalu di indeks 0
        $rawDate = isset($r[0]) ? $r[0] : null;
        if (!$rawDate) continue;
        
        try {
            if (is_numeric($rawDate)) {
                $parsedCarbonDate = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate));
            } else {
                $parsedCarbonDate = Carbon::parse($rawDate);
            }
            if ($targetYear) {
                $parsedCarbonDate->year = $targetYear;
            }
            $rowDate = $parsedCarbonDate->format('Y-m-d');
        } catch (\Exception $e) {
            continue;
        }

        if ($isOldFormat) {
            $amountNeg = isset($r[4]) ? (float)$r[4] : 0.0;
            if ($amountNeg >= 0) continue;
            
            $price = abs($amountNeg);
            
            $laba = 3000.0;
            if (isset($r[9]) && $r[9] !== null && $r[9] !== '') {
                $laba = (float)$r[9];
            } elseif (isset($r[11]) && $r[11] !== null && $r[11] !== '') {
                $laba = (float)$r[11];
            }
            
            $desc = isset($r[7]) ? $r[7] : '';
            $outletCode = null;
            if (preg_match('/(TKCAB\d+|Office|BACKUP|GND01)/i', $desc, $m)) {
                $outletCode = strtolower($m[1]);
            }
        } else {
            // New Format: Column 4 has the positive amount, Column 5 has outlet code, Column 6 has Laba Toko
            $price = isset($r[4]) ? (float)$r[4] : 0.0;
            if ($price <= 0) continue;
            
            $laba = (isset($r[6]) && $r[6] !== null && $r[6] !== '') ? (float)$r[6] : 3000.0;
            
            $outletCode = isset($r[5]) ? strtolower(trim($r[5])) : 'office';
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
            
            DailySalesItem::insert($items);
            $totalSavedRows += count($items);
            
            $affectedCodes = array_unique(array_column($items, 'sales_code'));
            \App\Models\SalesSummary::whereDate('date', $rowDate)->whereIn('employee_id', function($sub) use ($affectedCodes) {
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
                \App\Models\SalesSummary::insert($summaryData);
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
