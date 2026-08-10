<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\Employee;
use App\Models\ExpenseCategory;
use App\Models\ExpenseBrand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExpenseMasterSeeder extends Seeder
{
    public function run(): void
    {
        ini_set('memory_limit', '1024M');

        // 1. Seed Expense Categories & Brands from MEREK DAN JENIS BEBAN new.xlsx
        $merekFilePath = base_path('Kelengkapan Data/MEREK DAN JENIS BEBAN new.xlsx');
        if (file_exists($merekFilePath)) {
            // Truncate old data safely
            \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
            ExpenseBrand::truncate();
            ExpenseCategory::truncate();
            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

            $reader = IOFactory::createReaderForFile($merekFilePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($merekFilePath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            // We skip row 1 (headers) and iterate
            for ($row = 2; $row <= $highestRow; $row++) {
                $merekVal = trim($sheet->getCell('C' . $row)->getValue() ?? '');
                $jenisVal = trim($sheet->getCell('D' . $row)->getValue() ?? '');

                if (empty($merekVal) || empty($jenisVal)) {
                    continue;
                }

                // Parse Jenis Beban (e.g. "8-1000 01.BIAYA INTERNET")
                $jenisParts = explode(' ', $jenisVal, 2);
                $jenisCode = $jenisParts[0];
                $jenisName = $jenisParts[1] ?? $jenisVal;

                // Parse Merek Beban (e.g. "8-1001 INTERNET OFFICE" or "8-1003 INTERNET CAB03")
                $merekParts = explode(' ', $merekVal, 2);
                $merekCode = $merekParts[0];
                $merekName = $merekParts[1] ?? $merekVal;

                // Create or find category
                $category = ExpenseCategory::firstOrCreate(
                    ['code' => $jenisCode],
                    ['name' => $jenisName]
                );

                // Create or find brand
                ExpenseBrand::firstOrCreate(
                    ['code' => $merekCode],
                    [
                        'name' => $merekName,
                        'category_code' => $jenisCode
                    ]
                );
            }
            $this->command->info("Seeded Expense Categories and Brands from MEREK DAN JENIS BEBAN new.xlsx");
        } else {
            $this->command->error("File MEREK DAN JENIS BEBAN new.xlsx not found!");
        }

        // 2. Sync Employees and WA Numbers from RUMUS DATA sheet of BEBAN OPRASIONAL PT.MSB TH 2026 (Jawaban).xlsx
        $bebanFilePath = base_path('Kelengkapan Data/BEBAN OPRASIONAL PT.MSB TH 2026 (Jawaban).xlsx');
        if (file_exists($bebanFilePath)) {
            $reader = IOFactory::createReaderForFile($bebanFilePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($bebanFilePath);
            $sheet = $spreadsheet->getSheetByName('RUMUS DATA');

            if ($sheet) {
                $highestRow = $sheet->getHighestRow();
                
                // Get default outlet and position to assign new employees
                $defaultOutlet = Outlet::first() ?: Outlet::create([
                    'code' => 'TKCAB02',
                    'name' => 'MS - PEDES (R2)',
                    'status' => 'active'
                ]);

                $defaultPosition = Position::first() ?: Position::create([
                    'title' => 'Staff',
                    'base_salary' => 4500000,
                ]);

                // Columns: E is NAMA KARIYAWAN, F is NO HP
                for ($row = 2; $row <= $highestRow; $row++) {
                    $employeeVal = trim($sheet->getCell('E' . $row)->getValue());
                    $phoneVal = trim($sheet->getCell('F' . $row)->getValue());

                    if (empty($employeeVal) || empty($phoneVal)) {
                        continue;
                    }

                    // Parse Employee Code and Name (e.g. "MS311 NURUL BADRIANI")
                    $empParts = explode(' ', $employeeVal, 2);
                    $empCode = $empParts[0];
                    $empName = $empParts[1] ?? $employeeVal;

                    // Search for employee by employee_code
                    $employee = Employee::where('employee_code', $empCode)->first();

                    if ($employee) {
                        // Update phone number
                        $employee->update(['phone_number' => $phoneVal]);
                    } else {
                        // Create User and Employee
                        $email = strtolower($empCode) . '@mitrasubur.com';
                        $user = User::firstOrCreate(
                            ['email' => $email],
                            [
                                'name' => $empName,
                                'password' => Hash::make('password'),
                                'role' => 'employee'
                            ]
                        );

                        Employee::create([
                            'user_id' => $user->id,
                            'employee_code' => $empCode,
                            'outlet_id' => $defaultOutlet->id,
                            'position_id' => $defaultPosition->id,
                            'nik' => '3215' . rand(1000, 9999) . rand(1000, 9999) . rand(1000, 9999), // Dummy NIK
                            'join_date' => now(),
                            'phone_number' => $phoneVal,
                            'is_active' => true,
                        ]);
                    }
                }
                $this->command->info("Synced and created employees from RUMUS DATA sheet.");
            } else {
                $this->command->error("RUMUS DATA sheet not found in the file!");
            }
        } else {
            $this->command->error("File BEBAN OPRASIONAL PT.MSB TH 2026 (Jawaban).xlsx not found!");
        }
    }
}
