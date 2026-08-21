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

class ImportIposMonthly extends Command
{
    protected $signature = 'app:import-ipos-monthly {file? : Path to the IPOS Excel file}';
    protected $description = 'Import monthly IPOS sales transactions from Excel file efficiently and map to sales and outlets';

    public function handle()
    {
        ini_set('memory_limit', '2048M');
        set_time_limit(600);

        $fileParam = $this->argument('file');
        $filePath = $fileParam ? base_path($fileParam) : base_path('Kelengkapan Data/01. DATA PENJUALAN TRX JANUARI 2026.xlsx');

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

        $employees = Employee::withTrashed()->with(['user' => fn($q) => $q->withTrashed()])->get()->keyBy(function($emp) {
            return strtolower($emp->employee_code);
        });

        $outlets = Outlet::all()->keyBy(function($o) {
            return strtolower($o->code);
        });

        $this->info("Parsing rows...");

        $header = [];
        $rowCount = 0;
        
        $inboxColIndex = -1;
        $ketColIndex = -1;
        $empColIndex = -1;
        $priceColIndex = -1;
        $produkColIndex = -1;
        $dateColIndex = -1;
        $labaColIndex = -1;
        $resellerCodeIndex = -1;

        $itemsGroupedByDate = [];
        $totalSkipped = 0;

        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $cells = [];
            foreach ($cellIterator as $cell) {
                $cells[] = $cell->getValue();
            }

            if ($rowCount === 0) {
                $header = $cells;
                foreach ($header as $idx => $colName) {
                    $colClean = strtolower(trim($colName));
                    if ($colClean === 'pesan inbox') {
                        $inboxColIndex = $idx;
                    } elseif ($colClean === 'keterangan') {
                        $ketColIndex = $idx;
                    } elseif ($colClean === 'id karyawan') {
                        $empColIndex = $idx;
                    } elseif ($colClean === 'hrg. jual' || $colClean === 'harga jual') {
                        $priceColIndex = $idx;
                    } elseif ($colClean === 'produk') {
                        $produkColIndex = $idx;
                    } elseif ($colClean === 'tgl. entri' || $colClean === 'tanggal') {
                        $dateColIndex = $idx;
                    } elseif ($colClean === 'laba') {
                        $labaColIndex = $idx;
                    } elseif ($colClean === 'kode reseller') {
                        $resellerCodeIndex = $idx;
                    }
                }
                $rowCount++;
                continue;
            }

            $price = $priceColIndex !== -1 ? (float)($cells[$priceColIndex] ?? 0) : 0;
            $laba = $labaColIndex !== -1 ? (float)($cells[$labaColIndex] ?? 0) : 0;

            if ($price == 0 && $laba == 0) {
                $totalSkipped++;
                $rowCount++;
                continue;
            }

            // Extract date
            $rawDate = $dateColIndex !== -1 ? ($cells[$dateColIndex] ?? null) : null;
            $itemDate = null;
            if ($rawDate) {
                try {
                    if (is_numeric($rawDate)) {
                        $itemDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
                    } else {
                        $itemDate = Carbon::parse($rawDate)->format('Y-m-d');
                    }
                } catch (\Exception $e) {}
            }
            if (!$itemDate) {
                $itemDate = now()->format('Y-m-d');
            }

            // Extract employee (Strictly ONLY from Keterangan column, ignore Pesan Inbox)
            $ketText = $ketColIndex !== -1 ? ($cells[$ketColIndex] ?? '') : '';
            $empText = $empColIndex !== -1 ? ($cells[$empColIndex] ?? '') : '';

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
                $empCode = 'MS000';
            }

            $lowerCode = strtolower($empCode);
            $emp = $employees->get($lowerCode);
            if (!$emp && $empCode !== 'MS000') {
                // Auto-Create Karyawan Tidak Aktif agar terikat dengan nama Mantan Karyawan [KODE]
                $pelayanPos = Position::where('title', 'LIKE', '%pelayan toko%')->first() ?: Position::first();
                $targetOutletCode = $resellerCodeIndex !== -1 ? trim($cells[$resellerCodeIndex] ?? '') : '';
                $lowerOut = strtolower($targetOutletCode);
                $targetOt = $outlets->get($lowerOut) ?: Outlet::first();

                $newUser = User::create([
                    'name' => 'Mantan Karyawan ' . strtoupper($empCode),
                    'email' => strtolower($empCode) . '_former@mitrasubur.com',
                    'password' => bcrypt('MitraSuburFormerEmployeePassword2026'),
                    'role' => 'Employee',
                ]);

                $emp = Employee::create([
                    'user_id' => $newUser->id,
                    'outlet_id' => $targetOt ? $targetOt->id : null,
                    'position_id' => $pelayanPos ? $pelayanPos->id : null,
                    'nik' => '999' . str_replace('MS', '', strtoupper($empCode)),
                    'join_date' => now(),
                    'employment_status' => 'contract',
                    'is_active' => false, // Dibuat Tidak Aktif agar tidak tampil di daftar karyawan aktif (Employee Management)
                    'employee_code' => strtoupper($empCode),
                ]);

                // Simpan ke memori agar baris berikutnya langsung memakai model yang sama
                $employees->put($lowerCode, $emp);
            }

            if (!$emp) {
                $emp = $fallbackEmployee;
            }

            $salesName = $emp && $emp->user && $emp->employee_code !== 'MS000' ? $emp->user->name : ($empCode === 'MS000' ? 'Transaksi Tanpa Karyawan' : 'Karyawan ' . $empCode . ' (Belum Terdaftar)');

            // Extract outlet
            $resellerCode = $resellerCodeIndex !== -1 ? ($cells[$resellerCodeIndex] ?? '') : '';
            $lowerOutletCode = strtolower(trim($resellerCode));
            $targetOutlet = $outlets->get($lowerOutletCode);
            
            $outletId = $targetOutlet ? $targetOutlet->id : null;

            $itemsGroupedByDate[$itemDate][] = [
                'sales_code' => $empCode,
                'sales_name' => $salesName,
                'item_name' => $cells[$produkColIndex] ?? '-',
                'type' => 'TRXX',
                'category' => 'TRXX',
                'quantity' => 1,
                'amount' => $price,
                'laba' => $laba,
                'outlet_id' => $outletId, // temp storage to map summaries
                'employee_id' => $emp->id, // temp storage to map summaries
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $rowCount++;
            if ($rowCount % 10000 === 0) {
                $this->info("Processed {$rowCount} rows...");
            }
        }

        $this->info("Saving transactions to database grouped by date...");

        foreach ($itemsGroupedByDate as $date => $items) {
            $this->info("Processing date: {$date} (" . count($items) . " items)...");

            DB::beginTransaction();
            try {
                // Find or create DailySalesReport for this date
                $report = DailySalesReport::firstOrCreate(
                    ['date' => $date, 'filename' => $filename],
                    ['status' => 'uploaded', 'total_qty' => 0, 'total_amount' => 0]
                );

                // Add daily_sales_report_id and clean temp fields
                $insertItems = [];
                $totalQty = 0;
                $totalAmount = 0;

                foreach ($items as $item) {
                    $insertItems[] = [
                         'daily_sales_report_id' => $report->id,
                         'outlet_id' => $item['outlet_id'],
                         'sales_code' => $item['sales_code'],
                         'sales_name' => $item['sales_name'],
                         'item_name' => $item['item_name'],
                         'type' => $item['type'],
                         'category' => $item['category'],
                         'quantity' => $item['quantity'],
                         'amount' => $item['amount'],
                         'laba' => $item['laba'],
                         'created_at' => $item['created_at'],
                         'updated_at' => $item['updated_at'],
                    ];
                    $totalQty += $item['quantity'];
                    $totalAmount += $item['amount'];
                }

                // Delete old items for this report to prevent duplicates if re-run
                DailySalesItem::where('daily_sales_report_id', $report->id)->delete();

                // Chunk inserts
                foreach (array_chunk($insertItems, 500) as $chunk) {
                    DailySalesItem::insert($chunk);
                }

                // Simpan nama produk baru yang unik ke tabel products secara otomatis
                $distinctNames = array_unique(array_column($insertItems, 'item_name'));
                foreach ($distinctNames as $name) {
                    if (!empty($name) && $name !== '-') {
                        \App\Models\Product::firstOrCreate(['item_name' => $name]);
                    }
                }

                // Update report totals
                $report->update([
                    'total_qty' => $totalQty,
                    'total_amount' => $totalAmount,
                ]);

                // Recalculate daily SalesSummary for this date
                $recalculated = DailySalesItem::where('daily_sales_report_id', $report->id)
                    ->select('sales_code', 'outlet_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(amount) as total_amount'), DB::raw('SUM(laba) as total_laba'))
                    ->groupBy('sales_code', 'outlet_id')
                    ->get();

                // Delete existing summaries for this date first to ensure fresh rollup
                SalesSummary::whereDate('date', $date)->delete();

                $officeOutlet = \App\Models\Outlet::where('code', 'Office')->first();
                $officeId = $officeOutlet ? $officeOutlet->id : null;

                $summaryData = [];
                foreach ($recalculated as $rowRec) {
                    $lowerCode = strtolower($rowRec->sales_code);
                    $emp = $employees->get($lowerCode) ?: $fallbackEmployee;
                    $outletId = $rowRec->outlet_id;

                    if (!$outletId || ($officeId && (int)$outletId === (int)$officeId)) {
                        continue;
                    }

                    $key = $emp->id . '_' . $outletId;
                    if (!isset($summaryData[$key])) {
                        $summaryData[$key] = [
                            'date' => $date,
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

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Failed saving data for date {$date}: " . $e->getMessage());
                return Command::FAILURE;
            }
        }

        $this->info("Import completed successfully!");
        $this->info("Total processed rows: {$rowCount}");
        $this->info("Total skipped rows (cek saldo/Rp 0): {$totalSkipped}");
        return Command::SUCCESS;
    }
}
