<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

ini_set('memory_limit', '2048M');

use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use App\Models\Employee;
use App\Models\SalesSummary;
use App\Models\Outlet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$folders = [
    'Kelengkapan Data/OtomaX/FEBRUARI',
    'Kelengkapan Data/OtomaX/MARET',
    'Kelengkapan Data/OtomaX/APRIL',
    'Kelengkapan Data/OtomaX/MEI',
    'Kelengkapan Data/OtomaX/JUNI'
];

$fallbackEmployee = Employee::where('employee_code', 'MS000')->first();
$employees = Employee::with('user')->get()->keyBy(function($emp) {
    return strtolower($emp->employee_code);
});
$outlets = Outlet::all()->keyBy(function($o) {
    return strtolower(trim($o->code));
});

foreach ($folders as $folderPath) {
    if (!is_dir($folderPath)) {
        echo 'Folder tidak ditemukan: ' . $folderPath . PHP_EOL;
        continue;
    }

    $files = glob($folderPath . '/*.xlsx');
    echo 'Menemukan ' . count($files) . ' file di folder ' . $folderPath . PHP_EOL;

    foreach ($files as $filePath) {
        echo 'Memproses file: ' . $filePath . PHP_EOL;
        
        $filename = basename($filePath);
        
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
            } elseif ($colClean === 'tgl. entri' || $colClean === 'tanggal' || $colClean === 'tgl.entri') {
                $dateColIndex = $idx;
            } elseif ($colClean === 'laba') {
                $labaColIndex = $idx;
            } elseif ($colClean === 'kode reseller') {
                $resellerColIndex = $idx;
            }
        }
        
        $dataRows = array_slice($rows, 1);
        $transactionsByDate = [];
        
        foreach ($dataRows as $row) {
            $inboxText = $inboxColIndex !== -1 ? ($row[$inboxColIndex] ?? '') : '';
            $ketText = $ketColIndex !== -1 ? ($row[$ketColIndex] ?? '') : '';
            $empText = $empColIndex !== -1 ? ($row[$empColIndex] ?? '') : '';
            $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
            $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
            $rawDate = $dateColIndex !== -1 ? $row[$dateColIndex] : null;
            $resellerCode = $resellerColIndex !== -1 ? trim($row[$resellerColIndex] ?? '') : '';
            
            if ($price == 0 && $laba == 0) {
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
                if (preg_match('/(?:ms|mst|mz)(\d+)/i', $empText, $m)) {
                    $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                }
            }
            if (!$empCode && !empty($inboxText)) {
                if (preg_match('/(?:ms|mst|mz)(\d+)/i', $inboxText, $m)) {
                    $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                }
            }
            if (!$empCode && !empty($ketText)) {
                if (preg_match('/(?:ms|mst|mz)(\d+)/i', $ketText, $m)) {
                    $empCode = 'MS' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                }
            }
            
            if (!$empCode) {
                if ($price > 0 || $laba > 0) {
                    $empCode = 'MS000';
                }
            }
            
            $outletId = null;
            if (!empty($resellerCode)) {
                $mappedOutlet = $outlets->get(strtolower($resellerCode));
                if ($mappedOutlet) {
                    $outletId = $mappedOutlet->id;
                }
            }
            
            if ($empCode) {
                $transactionsByDate[$rowDate][] = [
                    'sales_code' => $empCode,
                    'price' => $price,
                    'laba' => $laba,
                    'item_name' => $row[$produkColIndex] ?? '-',
                    'outlet_id' => $outletId,
                ];
            }
        }
        
        DB::beginTransaction();
        try {
            $uniqueDates = array_keys($transactionsByDate);
            
            foreach ($uniqueDates as $targetDate) {
                $oldReports = DailySalesReport::whereDate('date', $targetDate)->where('filename', $filename)->get();
                foreach ($oldReports as $oldReport) {
                    DailySalesItem::where('daily_sales_report_id', $oldReport->id)->delete();
                    $oldReport->delete();
                }
                SalesSummary::whereDate('date', $targetDate)->delete();
            }
            
            foreach ($transactionsByDate as $rowDate => $txs) {
                $dateQty = count($txs);
                $dateAmount = array_sum(array_column($txs, 'price'));
                
                $report = DailySalesReport::create([
                    'date' => $rowDate,
                    'filename' => $filename,
                    'total_qty' => $dateQty,
                    'total_amount' => $dateAmount,
                    'status' => 'uploaded',
                ]);
                
                $items = [];
                foreach ($txs as $tx) {
                    $lowerCode = strtolower($tx['sales_code']);
                    $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                    $salesName = $emp && $emp->user && $emp->employee_code !== 'MS000' ? $emp->user->name : ($tx['sales_code'] === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $tx['sales_code'] . ' (Belum Terdaftar)');
                    
                    $items[] = [
                        'daily_sales_report_id' => $report->id,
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
                }
                
                foreach (array_chunk($items, 500) as $chunk) {
                    DailySalesItem::insert($chunk);
                }
                
                $summaryData = [];
                foreach ($txs as $tx) {
                    $lowerCode = strtolower($tx['sales_code']);
                    $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                    $actualOutletId = $tx['outlet_id'] ?? $emp->getOutletIdForDate($rowDate);
                    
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
                    $summaryData[$key]['total_qty'] += 1;
                    $summaryData[$key]['total_amount'] += (float) $tx['price'];
                    $summaryData[$key]['total_laba'] += (float) $tx['laba'];
                }
                
                $finalSummaryData = [];
                foreach ($summaryData as $sItem) {
                    $eId = $sItem['employee_id'];
                    if (!isset($finalSummaryData[$eId])) {
                        $finalSummaryData[$eId] = $sItem;
                    } else {
                        $finalSummaryData[$eId]['total_qty'] += $sItem['total_qty'];
                        $finalSummaryData[$eId]['total_amount'] += $sItem['total_amount'];
                        $finalSummaryData[$eId]['total_laba'] += $sItem['total_laba'];
                    }
                }
                
                SalesSummary::insert(array_values($finalSummaryData));
            }
            DB::commit();
            echo 'File ' . $filename . ' BERHASIL di-import!' . PHP_EOL;
        } catch (\Exception $e) {
            DB::rollBack();
            echo 'ERROR pada file ' . $filename . ': ' . $e->getMessage() . PHP_EOL;
        }
    }
}
echo 'SELESAI MEMPROSES SELURUH FOLDER POS.' . PHP_EOL;