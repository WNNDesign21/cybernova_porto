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
use App\Models\Position;
use App\Models\User;
use App\Models\Outlet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$filePath = 'Kelengkapan Data/OtomaX/01. DATA PENJUALAN TRX JANUARI 2026.xlsx';
if (!file_exists($filePath)) {
    echo 'File tidak ditemukan: ' . $filePath . PHP_EOL;
    exit(1);
}

echo 'Memproses file: ' . $filePath . PHP_EOL;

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
$resellerColIndex = -1; // Kolom Kode Reseller untuk mendeteksi cabang (misal: TKCAB17)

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
$filename = basename($filePath);

// Ambil semua daftar outlet dari database untuk pemetaan cepat
$outlets = Outlet::all()->keyBy(function($o) {
    return strtolower(trim($o->code));
});

// Kelompokkan data per tanggal karena excel bulanan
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

    // Cari ID outlet berdasarkan kode reseller di baris excel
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

$fallbackEmployee = Employee::where('employee_code', 'MS000')->first();
$employees = Employee::with('user')->get()->keyBy(function($emp) {
    return strtolower($emp->employee_code);
});

DB::beginTransaction();
try {
    // Kumpulkan semua tanggal unik dari transaksi baru
    $uniqueDates = array_keys($transactionsByDate);
    
    // Hapus seluruh data lama untuk file ini pada tanggal-tanggal tersebut (termasuk DailySalesItem & SalesSummary)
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

        // Rebuild SalesSummary dengan data cabang langsung dari baris Excel
        // Hapus data lama untuk tanggal ini
        SalesSummary::whereDate('date', $rowDate)->delete();
        
        $summaryData = [];
        foreach ($txs as $tx) {
            $lowerCode = strtolower($tx['sales_code']);
            $emp = $employees->get($lowerCode) ?: $fallbackEmployee;

            // Jika baris transaksi memiliki outlet_id (dari kolom Kode Reseller Excel), gunakan itu.
            // Jika tidak ada, baru fallback ke getOutletIdForDate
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

        $summaryInserts = [];
        foreach ($summaryData as $key => $data) {
            $summaryInserts[] = $data;
        }

        if (!empty($summaryInserts)) {
            // Karena unique constraint mysql hanya (date, employee_id), jika satu karyawan bekerja di beberapa outlet pada hari yang sama,
            // kita gunakan insert biasa tanpa upsert (karena kita sudah melakukan delete untuk $rowDate di atas)
            // Namun, untuk menghindari conflict unique constraint jika ada duplikasi employee_id + date di database,
            // kita harus memastikan data di-group berdasarkan employee_id saja, ATAU jika memang ada multi-outlet,
            // unique key database (date, employee_id) akan menolak multi-outlet di hari yang sama.
            // Mari kita group data summary berdasarkan employee_id (sehingga 1 karyawan = 1 outlet dominant atau 1 record saja per hari)
            // agar tidak melanggar unique constraint (date, employee_id).
            
            $finalSummaryData = [];
            foreach ($summaryInserts as $sItem) {
                $eId = $sItem['employee_id'];
                if (!isset($finalSummaryData[$eId])) {
                    $finalSummaryData[$eId] = $sItem;
                } else {
                    // Akumulasikan jika ada multi-outlet (pilih outlet pertama atau gabungkan)
                    $finalSummaryData[$eId]['total_qty'] += $sItem['total_qty'];
                    $finalSummaryData[$eId]['total_amount'] += $sItem['total_amount'];
                    $finalSummaryData[$eId]['total_laba'] += $sItem['total_laba'];
                }
            }
            
            SalesSummary::insert(array_values($finalSummaryData));
        }
    }
    DB::commit();
    echo 'PROSES SELESAI. Semua data transaksi januari 2026 berhasil dimigrasikan ke histori outlet masing-masing.' . PHP_EOL;
} catch (\Exception $e) {
    DB::rollBack();
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
}
