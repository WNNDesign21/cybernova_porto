<?php
// bootstrap Laravel
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use App\Models\SalesSummary;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

$files = [
    'd:/MitraSubur/Kelengkapan Data/Tarik Tunai/TARIK TUNAI MEI 2026.xlsx' => 'TARIK TUNAI MEI 2026.xlsx',
    'd:/MitraSubur/Kelengkapan Data/Tarik Tunai/TARIK TUNAI JUNI 2026.xlsx' => 'TARIK TUNAI JUNI 2026.xlsx',
];

foreach ($files as $filePath => $fileName) {
    if (!file_exists($filePath)) {
        // Fallback to relative path in project directory in case it's run on server with different drive mapping
        $relativeDir = __DIR__ . '/../Kelengkapan Data/Tarik Tunai/' . $fileName;
        if (file_exists($relativeDir)) {
            $filePath = $relativeDir;
        } else {
            echo "File not found: $filePath (and fallback: $relativeDir)\n";
            continue;
        }
    }

    echo "\nProcessing file: $fileName\n";
    
    // Delete existing report to overwrite the old incorrect data (e.g. from June 28 18:08)
    $existingReports = DailySalesReport::where('filename', $fileName)->get();
    foreach ($existingReports as $oldReport) {
        echo "Deleting old report data for file $fileName (Date: {$oldReport->date})...\n";
        DB::beginTransaction();
        try {
            DailySalesItem::where('daily_sales_report_id', $oldReport->id)->delete();
            $oldReport->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            echo "Error deleting old report: " . $e->getMessage() . "\n";
        }
    }

    DB::beginTransaction();
    try {
        ini_set('memory_limit', '1536M');
        echo "Loading Excel spreadsheet to memory...\n";
        $reader = IOFactory::createReaderForFile($filePath);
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
        echo "Parsed " . count($dataRows) . " data rows.\n";
        
        $outletsList = Outlet::all()->keyBy(function($o) {
            return strtolower($o->code);
        });
        
        $position = Position::first();
        if (!$position) {
            $position = Position::create([
                'title' => 'Staff Toko',
                'base_salary' => '3000000',
            ]);
        }
        
        $fallbackUser = User::where('email', 'system@mitrasubur.com')->first();
        if (!$fallbackUser) {
            $fallbackUser = User::create([
                'name' => 'Mantan Karyawan / Sistem',
                'email' => 'system@mitrasubur.com',
                'password' => bcrypt('MitraSuburSystemFallbackPassword2026'),
                'role' => 'Staff',
            ]);
        }

        $transactionsByDate = [];
        
        foreach ($dataRows as $r) {
            $amountNeg = isset($r[4]) ? (float)$r[4] : 0.0;
            if ($amountNeg >= 0) continue;
            
            // Fix parsing logic based on template (price on D/index 3, laba on G/index 6)
            $price = isset($r[3]) ? (float)$r[3] : 0.0;
            $laba = (isset($r[6]) && $r[6] !== '' && $r[6] !== null) ? (float)$r[6] : 3000.0;
            
            $rawDate = isset($r[1]) ? $r[1] : null;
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
            
            $desc = isset($r[7]) ? $r[7] : '';
            $outletCode = null;
            if (preg_match('/(TKCAB\d+|Office|BACKUP|GND01)/i', $desc, $m)) {
                $outletCode = strtolower($m[1]);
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
        
        $totalSavedRows = 0;
        $affectedDates = [];
        
        foreach ($transactionsByDate as $rowDate => $txs) {
            $dateQty = count($txs);
            $dateAmount = array_sum(array_column($txs, 'price'));
            
            $report = DailySalesReport::updateOrCreate([
                'date' => $rowDate,
                'filename' => $fileName,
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
                
                $emp = Employee::where('employee_code', $outCode)->first();
                if (!$emp) {
                    $emp = Employee::create([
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
            $affectedDates[] = $rowDate;
            
            $affectedCodes = array_unique(array_column($items, 'sales_code'));
            SalesSummary::whereDate('date', $rowDate)->whereIn('employee_id', function($sub) use ($affectedCodes) {
                $sub->select('id')->from('employees')->whereIn('employee_code', $affectedCodes);
            })->delete();
            
            $recalculated = DailySalesItem::whereIn('sales_code', $affectedCodes)
                ->where('daily_sales_report_id', $report->id)
                ->select('sales_code', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                ->groupBy('sales_code')
                ->get();
                
            $employeesList = Employee::whereIn('employee_code', $affectedCodes)->get()->keyBy(function($emp) {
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
        }
        
        DB::commit();
        echo "SUCCESS: Saved $totalSavedRows rows for " . count($affectedDates) . " dates in file $fileName.\n";
        
    } catch (\Exception $e) {
        DB::rollBack();
        echo "ERROR processing $fileName: " . $e->getMessage() . "\n";
    }
}
