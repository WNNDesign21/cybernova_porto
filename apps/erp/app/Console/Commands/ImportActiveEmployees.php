<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\Employee;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Carbon\Carbon;

class ImportActiveEmployees extends Command
{
    protected $signature = 'app:import-active-employees';
    protected $description = 'Import active employees from Excel file';

    public function handle()
    {
        $filePath = base_path('Kelengkapan Data/DATA KARYAWAN AKTIF.xlsx');
        if (!file_exists($filePath)) {
            $this->error('File not found: ' . $filePath);
            return;
        }

        $this->info('Reading Excel file...');
        $data = Excel::toArray(new class implements ToArray {
            public function array(array $array) { return $array; }
        }, $filePath);

        $rows = $data[0] ?? [];
        if (count($rows) < 2) {
            $this->error('File is empty or invalid.');
            return;
        }

        // The first row is the header, let's skip it
        $headers = array_shift($rows);

        $this->info('Importing ' . count($rows) . ' employees...');

        foreach ($rows as $index => $row) {
            // Mapping based on index
            $employeeCode = $row[0] ?? null;
            $nama = $row[1] ?? null;
            $status = $row[2] ?? null; // PKWT dll
            $on = $row[3] ?? null; // ON/OFF
            $site = $row[4] ?? null;
            $jabatan = $row[5] ?? null;
            $jk = $row[6] ?? null; // Laki-Laki
            $noRek = $row[7] ?? null;
            $email = $row[8] ?? null;
            $nik = $row[9] ?? null;
            $npwp = $row[10] ?? null;
            $noHp = $row[11] ?? null;
            $golDarah = $row[12] ?? null;
            
            // Address parts
            $dusun = $row[13] ?? '';
            $rt = $row[14] ?? '';
            $desa = $row[15] ?? '';
            $kec = $row[16] ?? '';
            $kab = $row[17] ?? '';
            $prov = $row[18] ?? '';
            $kodePos = $row[19] ?? '';
            $fullAddress = trim("$dusun, RT/RW: $rt, Ds: $desa, Kec: $kec, Kab: $kab, $prov $kodePos", ", ");

            $kotaLahir = $row[21] ?? null;
            $tglLahirRaw = $row[22] ?? null;
            $joinDateRaw = $row[23] ?? null;
            $pkwt1Raw = $row[24] ?? null;
            $pkwtAkhirRaw = $row[25] ?? null;

            $noDarurat = $row[26] ?? null;
            $namaDarurat = $row[27] ?? null;
            $hubDarurat = $row[28] ?? null;

            if (empty($nama)) continue;

            $email = $email ?: strtolower(str_replace(' ', '.', $nama)) . '@mitrasubur.com';

            // Dates handling (Excel might return serialized numbers or formatted dates)
            $tglLahir = $this->parseDate($tglLahirRaw);
            $joinDate = $this->parseDate($joinDateRaw);
            $pkwt1 = $this->parseDate($pkwt1Raw);
            $pkwtAkhir = $this->parseDate($pkwtAkhirRaw);

            // Find or create Position
            $positionId = null;
            $deptName = 'DEP CREW STORE';
            if ($jabatan) {
                $position = Position::firstOrCreate(
                    ['title' => $jabatan],
                    ['base_salary' => 0]
                );
                $positionId = $position->id;
                
                $position->load('department');
                if ($position->department) {
                    $deptName = $position->department->name;
                }
            } else {
                $position = Position::firstOrCreate(['title' => 'Staff'], ['base_salary' => 0]);
                $positionId = $position->id;
            }

            // Create or update User
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'password' => Hash::make('password'),
                    'role' => (stripos($nama, 'owner') !== false || stripos($email, 'owner') !== false) ? 'owner' : $deptName,
                ]
            );

            // Find or create Outlet
            $outletId = null;
            if ($site) {
                $outlet = Outlet::firstOrCreate(
                    ['code' => $site],
                    ['name' => $site]
                );
                $outletId = $outlet->id;
            } else {
                // Assign to a default outlet if none
                $outlet = Outlet::firstOrCreate(['code' => 'HQ'], ['name' => 'Headquarters']);
                $outletId = $outlet->id;
            }

            // Convert gender
            $gender = null;
            if ($jk) {
                $gender = strtolower($jk) == 'laki-laki' ? 'male' : 'female';
            }

            // Create Employee
            Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'outlet_id' => $outletId,
                    'position_id' => $positionId,
                    'employee_code' => $employeeCode,
                    'nik' => (string) $nik,
                    'npwp' => (string) $npwp,
                    'bank_acc' => (string) $noRek,
                    'phone_number' => (string) $noHp,
                    'gender' => $gender,
                    'blood_type' => $golDarah,
                    'full_address' => $fullAddress,
                    'place_of_birth' => $kotaLahir,
                    'date_of_birth' => $tglLahir,
                    'join_date' => $joinDate,
                    'contract_pkwt_1' => $pkwt1,
                    'contract_end' => $pkwtAkhir,
                    'employment_status' => $status,
                    'is_active' => strtoupper(trim($on ?? '')) === 'ON',
                    'emergency_contact' => (string) $noDarurat,
                    'emergency_contact_name' => $namaDarurat,
                    'emergency_contact_relation' => $hubDarurat,
                ]
            );
        }

        $this->info('Import completed successfully!');
    }

    private function parseDate($value)
    {
        if (empty($value)) return null;
        if (is_numeric($value)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
        }
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
}
