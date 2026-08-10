<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\Employee;
use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use App\Models\SalesSummary;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ImportIposFinance extends Command
{
    protected $signature = 'app:import-ipos-finance {file? : Path to the IPOS Finance Excel file}';
    protected $description = 'Import monthly IPOS Finance sales transactions from Excel file and map to sales and outlets';

    public function handle()
    {
        ini_set('memory_limit', '2048M');
        set_time_limit(600);

        $fileParam = $this->argument('file');
        $filePath = $fileParam ? base_path($fileParam) : base_path('Kelengkapan Data/IPOS/IPOS JAN 2026.xlsx');

        if (!file_exists($filePath)) {
            $this->error("File not found at: {$filePath}");
            return Command::FAILURE;
        }

        $filename = basename($filePath);
        $this->info("Loading file: {$filename}...");

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
        } catch (\Exception $e) {
            $this->error("Error loading Excel file: " . $e->getMessage());
            return Command::FAILURE;
        }

        $this->info("Database preparation...");

        // Ensure fallback employee exists
        $fallbackEmployee = Employee::where('employee_code', 'MS000')->first();
        if (!$fallbackEmployee) {
            $this->info("Creating fallback employee MS000...");
            $fallbackUser = User::withTrashed()->where('email', 'system@mitrasubur.com')->first();
            if (!$fallbackUser) {
                $fallbackUser = new User();
                $fallbackUser->name = 'Mantan Karyawan / Sistem';
                $fallbackUser->email = 'system@mitrasubur.com';
                $fallbackUser->password = bcrypt('MitraSuburSystemFallbackPassword2026');
                $fallbackUser->role = 'Staff';
                $fallbackUser->save();
            }
            
            $position = Position::first();
            if (!$position) {
                $position = new Position();
                $position->title = 'Staff Toko';
                $position->base_salary = '3000000';
                $position->save();
            }
            
            $outlet = Outlet::first();
            if (!$outlet) {
                $outlet = new Outlet();
                $outlet->code = 'OUT001';
                $outlet->name = 'Head Office';
                $outlet->save();
            }

            $fallbackEmployee = new Employee();
            $fallbackEmployee->user_id = $fallbackUser->id;
            $fallbackEmployee->outlet_id = $outlet->id;
            $fallbackEmployee->position_id = $position->id;
            $fallbackEmployee->nik = '0000000000';
            $fallbackEmployee->join_date = now();
            $fallbackEmployee->employment_status = 'permanent';
            $fallbackEmployee->is_active = false;
            $fallbackEmployee->employee_code = 'MS000';
            $fallbackEmployee->save();
        } else {
            // Ensure existing system fallback employee is always set to inactive
            if ($fallbackEmployee->is_active) {
                $fallbackEmployee->update(['is_active' => false]);
            }
        }

        $employees = Employee::with('user')->get()->keyBy(function($emp) {
            return strtolower($emp->employee_code);
        });

        $outlets = Outlet::all()->keyBy(function($o) {
            return strtolower($o->code);
        });

        $rows = [];
        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $cells = [];
            foreach ($cellIterator as $cell) {
                $cells[] = $cell->getValue();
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
            } elseif ($colClean === 'jual' || $colClean === 'sub total') {
                $priceColIndex = $idx;
            } elseif ($colClean === 'tanggal') {
                $dateColIndex = $idx;
            } elseif ($colClean === 'laba asli' || $colClean === 'laba 1' || $colClean === 'laba jual' || $colClean === 'laba kotor') {
                if ($labaColIndex === -1 || $colClean === 'laba asli' || $colClean === 'laba jual') {
                    $labaColIndex = $idx;
                }
            } elseif ($colClean === 'no. ide ipos' || $colClean === 'no transaksi') {
                $invoiceColIndex = $idx;
            } elseif ($colClean === 'kode toko' || $colClean === 'outlet' || $colClean === 'toko' || $colClean === 'dep' || $colClean === 'nama dep') {
                if ($outletColIndex === -1 || $colClean === 'dep' || $colClean === 'kode toko') {
                    $outletColIndex = $idx;
                }
            }
        }

        if ($empColIndex === -1 || $priceColIndex === -1 || $dateColIndex === -1 || $labaColIndex === -1) {
            $this->error("Header columns mismatch. Expected at least 'KODE SALES', 'JUAL'/'SUB TOTAL', 'TANGGAL', and 'LABA ASLI'/'LABA JUAL'");
            return Command::FAILURE;
        }

        $dataRows = array_slice($rows, 1);
        $transactionsByDate = [];
        $rowCount = 0;
        $totalSkipped = 0;

        foreach ($dataRows as $row) {
            $empText = $empColIndex !== -1 ? ($row[$empColIndex] ?? '') : '';
            $price = $priceColIndex !== -1 ? (float)($row[$priceColIndex] ?? 0) : 0;
            $laba = $labaColIndex !== -1 ? (float)($row[$labaColIndex] ?? 0) : 0;
            $rawDate = $dateColIndex !== -1 ? $row[$dateColIndex] : null;
            
            if (empty($empText) && $price == 0 && $laba == 0) {
                $totalSkipped++;
                continue;
            }
            if (!$rawDate) {
                $totalSkipped++;
                continue;
            }
            
            try {
                if (is_numeric($rawDate)) {
                    $rowDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                } else {
                    $rowDate = Carbon::parse($rawDate)->format('Y-m-d');
                }
            } catch (\Exception $e) {
                $totalSkipped++;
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
            
            $outletCode = null;
            if ($outletColIndex !== -1 && isset($row[$outletColIndex])) {
                $outletCode = strtoupper(trim($row[$outletColIndex]));
            }

            $transactionsByDate[$rowDate][] = [
                'sales_code' => $empCode,
                'price' => $price,
                'laba' => $laba,
                'item_name' => $invoiceColIndex !== -1 ? ($row[$invoiceColIndex] ?? '-') : '-',
                'outlet_code' => $outletCode,
            ];
            $rowCount++;
        }

        $this->info("Grouped transactions by date, starting database insertion...");

        $totalSavedRows = 0;
        $affectedDates = [];

        foreach ($transactionsByDate as $rowDate => $txs) {
            $this->info("Processing date: {$rowDate} (" . count($txs) . " items)...");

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
                
                // Clear existing IPOS_FINANCE items for this date and report
                DailySalesItem::where('daily_sales_report_id', $report->id)->where('type', 'IPOS_FINANCE')->delete();
                
                $items = [];
                foreach ($txs as $tx) {
                    $lowerCode = strtolower($tx['sales_code']);
                    $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                    $salesName = $emp && $emp->user && $emp->employee_code !== 'MS000' ? $emp->user->name : ($tx['sales_code'] === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $tx['sales_code'] . ' (Belum Terdaftar)');
                    
                    // Resolve outlet_id from excel code, fallback to employee's outlet
                    $targetOutlet = null;
                    if (!empty($tx['outlet_code'])) {
                        $normalizedCode = strtolower(trim($tx['outlet_code']));
                        // Convert MSBXX prefix into TKCABXX format if matching
                        if (preg_match('/^msb(\d+)$/i', $normalizedCode, $m)) {
                            $normalizedCode = 'tkcab' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
                        }
                        $targetOutlet = $outlets->get($normalizedCode);
                    }
                    $outletId = $targetOutlet ? $targetOutlet->id : null;

                    $items[] = [
                        'daily_sales_report_id' => $report->id,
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
                        'outlet_id' => $outletId,
                    ];
                }
                
                foreach (array_chunk($items, 1000) as $chunk) {
                    DailySalesItem::insert($chunk);
                }
                $totalSavedRows += count($items);
                $affectedDates[] = $rowDate;
                
                // Rebuild SalesSummary for this date
                SalesSummary::whereDate('date', $rowDate)->delete();
                
                $recalculated = DailySalesItem::whereHas('report', function($q) use ($rowDate) {
                        $q->whereDate('date', $rowDate);
                    })
                    ->select('sales_code', 'outlet_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                    ->groupBy('sales_code', 'outlet_id')
                    ->get();
                    
                $officeOutlet = \App\Models\Outlet::where('code', 'Office')->first();
                $officeId = $officeOutlet ? $officeOutlet->id : null;

                $summaryData = [];
                foreach ($recalculated as $rowRec) {
                    $lowerCode = strtolower($rowRec->sales_code);
                    $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                    $outletId = $rowRec->outlet_id;
                    
                    // Abaikan jika tidak ada outlet dari excel atau jika outlet adalah Office
                    if (!$outletId || ($officeId && (int)$outletId === (int)$officeId)) {
                        continue;
                    }
                    
                    $key = $emp->id . '_' . $outletId;
                    if (!isset($summaryData[$key])) {
                        $summaryData[$key] = [
                            'date' => $rowDate,
                            'employee_id' => $emp->id,
                            'outlet_id' => $outletId,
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
                    SalesSummary::upsert(
                        $summaryInserts,
                        ['date', 'employee_id', 'outlet_id'],
                        ['total_qty', 'total_amount', 'total_laba', 'updated_at']
                    );
                }

                // Delete any empty/zero rollup summaries for this date to prevent ghost records in ledger
                SalesSummary::whereDate('date', $rowDate)
                    ->where('total_qty', 0)
                    ->where('total_amount', 0)
                    ->delete();

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Failed saving data for date {$rowDate}: " . $e->getMessage());
                return Command::FAILURE;
            }
        }

        $this->info("Import completed successfully!");
        $this->info("Total processed rows: {$rowCount}");
        $this->info("Total skipped rows: {$totalSkipped}");
        return Command::SUCCESS;
    }
}
