<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Transaction;
use App\Models\Expense;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Departemen Dummy
        $departments = [
            'Pemilik',
            'Direksi',
            'Operasional & Sales',
            'Keuangan & Akuntansi',
            'Human Resource & GA',
            'Teknologi Informasi',
            'Logistik & Pergudangan'
        ];

        $deptModels = [];
        foreach ($departments as $dName) {
            $deptModels[$dName] = Department::firstOrCreate(['name' => $dName]);
        }

        // 2. Jabatan Dummy
        $positions = [
            'Owner' => ['dept' => 'Pemilik', 'salary' => 30000000],
            'Direktur Utama' => ['dept' => 'Direksi', 'salary' => 20000000],
            'Operations Manager' => ['dept' => 'Operasional & Sales', 'salary' => 12000000],
            'Finance Manager' => ['dept' => 'Keuangan & Akuntansi', 'salary' => 12000000],
            'HR Manager' => ['dept' => 'Human Resource & GA', 'salary' => 10000000],
            'IT Senior Engineer' => ['dept' => 'Teknologi Informasi', 'salary' => 11000000],
            'Area Supervisor' => ['dept' => 'Operasional & Sales', 'salary' => 7500000],
            'Senior Sales Executive' => ['dept' => 'Operasional & Sales', 'salary' => 5500000],
            'Junior Sales Associate' => ['dept' => 'Operasional & Sales', 'salary' => 4500000],
            'Inventory & Warehouse Staff' => ['dept' => 'Logistik & Pergudangan', 'salary' => 4500000],
            'Staff Finance & Pajak' => ['dept' => 'Keuangan & Akuntansi', 'salary' => 5000000],
            'HR Recruitment & Training Officer' => ['dept' => 'Human Resource & GA', 'salary' => 5000000],
        ];

        $posModels = [];
        foreach ($positions as $title => $data) {
            $posModels[$title] = Position::firstOrCreate(
                ['title' => $title],
                [
                    'department_id' => $deptModels[$data['dept']]->id,
                    'base_salary' => $data['salary'],
                    'meal_allw' => $data['salary'] * 0.1,
                    'transport_allw' => $data['salary'] * 0.1,
                ]
            );
        }

        // 3. Outlets Dummy
        $outletsData = [
            ['OUT001', 'CyberNova Central Hub - Jakarta', 'R1', 'Jl. Sudirman No. 101, Jakarta Pusat', '08110001001', 'Bambang Sudirman', 1500000000],
            ['OUT002', 'CyberNova Prime Branch - Bandung', 'R1', 'Jl. Asia Afrika No. 45, Bandung', '08110001002', 'Dedi Hidayat', 1200000000],
            ['OUT003', 'CyberNova Express - Surabaya', 'R1', 'Jl. Pemuda No. 88, Surabaya', '08110001003', 'Surya Wijaya', 1100000000],
            ['OUT004', 'CyberNova Point - Karawang Barat', 'R2', 'Jl. Galuh Mas No. 18, Karawang', '08110001004', 'Rudi Hermawan', 750000000],
            ['OUT005', 'CyberNova Outlet - Bekasi Cyber Park', 'R2', 'Jl. KH Noer Ali No. 2, Bekasi', '08110001005', 'Agus Prasetyo', 800000000],
            ['OUT006', 'CyberNova Hub - Tangerang Gading Serpong', 'R2', 'Gading Serpong Boulevard No. 22, Tangerang', '08110001006', 'Hendra Gunawan', 850000000],
            ['OUT007', 'CyberNova Store - Bogor Pajajaran', 'R2', 'Jl. Pajajaran No. 70, Bogor', '08110001007', 'Irfan Maulana', 700000000],
            ['OUT008', 'CyberNova Hub - Semarang Pandanaran', 'R3', 'Jl. Pandanaran No. 50, Semarang', '08110001008', 'Budi Santoso', 600000000],
            ['OUT009', 'CyberNova Point - Yogyakarta Malioboro', 'R3', 'Jl. Malioboro No. 12, Yogyakarta', '08110001009', 'Aris Purnomo', 650000000],
            ['OUT010', 'CyberNova Outlet - Solo Slamet Riyadi', 'R3', 'Jl. Slamet Riyadi No. 99, Solo', '08110001010', 'Wahyu Pratama', 550000000],
        ];

        $outletModels = [];
        foreach ($outletsData as $idx => $o) {
            $outletModels[] = Outlet::firstOrCreate(
                ['code' => $o[0]],
                [
                    'name' => $o[1],
                    'category' => $o[2],
                    'address' => $o[3],
                    'phone_number' => $o[4],
                    'pic_name' => $o[5],
                    'target_monthly' => $o[6],
                    'opening_time' => '08:00:00',
                    'closing_time' => '22:00:00',
                    'coord_lat' => -6.2000 + ($idx * 0.05),
                    'coord_long' => 106.8166 + ($idx * 0.05),
                    'radius_check' => 50,
                    'status' => 'active',
                ]
            );
        }

        // 4. Data Dummy Karyawan Profesional Fiktif
        $dummyEmployees = [
            [
                'code' => 'EMP001', 'name' => 'Alexander Pratama', 'email' => 'alexander.pratama@cybernova-erp.test',
                'role' => 'owner', 'pos' => 'Owner', 'outlet_idx' => 0,
                'nik' => '3276011204850001', 'phone' => '081211112221', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Senopati Boulevard No. 18, Kebayoran Baru, Jakarta Selatan',
                'dob' => '1985-04-12', 'pob' => 'Jakarta', 'religion' => 'Islam', 'blood' => 'O', 'bank' => 'BCA', 'bank_acc' => '8800112233'
            ],
            [
                'code' => 'EMP002', 'name' => 'Dr. Stephanie Wijaya, M.M.', 'email' => 'stephanie.wijaya@cybernova-erp.test',
                'role' => 'Direksi', 'pos' => 'Direktur Utama', 'outlet_idx' => 0,
                'nik' => '3276012509880002', 'phone' => '081211112222', 'gender' => 'Female', 'status' => 'permanent',
                'address' => 'Jl. Bukit Hijau No. 24, Pondok Indah, Jakarta Selatan',
                'dob' => '1988-09-25', 'pob' => 'Surabaya', 'religion' => 'Kristen', 'blood' => 'A', 'bank' => 'Mandiri', 'bank_acc' => '1370011223344'
            ],
            [
                'code' => 'EMP003', 'name' => 'Budi Hartono Kusuma', 'email' => 'budi.hartono@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Operations Manager', 'outlet_idx' => 0,
                'nik' => '3276011406900003', 'phone' => '081211112223', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Boulevard Raya Blok AA No. 5, Kelapa Gading, Jakarta Utara',
                'dob' => '1990-06-14', 'pob' => 'Bandung', 'religion' => 'Islam', 'blood' => 'B', 'bank' => 'BCA', 'bank_acc' => '7700223344'
            ],
            [
                'code' => 'EMP004', 'name' => 'Clara Cynthia Devi, S.E.', 'email' => 'clara.cynthia@cybernova-erp.test',
                'role' => 'Keuangan & Akuntansi', 'pos' => 'Finance Manager', 'outlet_idx' => 0,
                'nik' => '3276011802920004', 'phone' => '081211112224', 'gender' => 'Female', 'status' => 'permanent',
                'address' => 'Jl. Puri Kencana Raya No. 10, Kembangan, Jakarta Barat',
                'dob' => '1992-02-18', 'pob' => 'Semarang', 'religion' => 'Katolik', 'blood' => 'AB', 'bank' => 'BCA', 'bank_acc' => '6600334455'
            ],
            [
                'code' => 'EMP005', 'name' => 'Dimas Aditya Nugroho', 'email' => 'dimas.aditya@cybernova-erp.test',
                'role' => 'Human Resource & GA', 'pos' => 'HR Manager', 'outlet_idx' => 1,
                'nik' => '3276010508910005', 'phone' => '081211112225', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Dago Asri No. 12, Coblong, Bandung',
                'dob' => '1991-08-05', 'pob' => 'Yogyakarta', 'religion' => 'Islam', 'blood' => 'O', 'bank' => 'BNI', 'bank_acc' => '0234556677'
            ],
            [
                'code' => 'EMP006', 'name' => 'Farhan Maulana Akbar', 'email' => 'farhan.maulana@cybernova-erp.test',
                'role' => 'Teknologi Informasi', 'pos' => 'IT Senior Engineer', 'outlet_idx' => 0,
                'nik' => '3276012111930006', 'phone' => '081211112226', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Bintaro Utama Sektor 9 No. 40, Tangerang Selatan',
                'dob' => '1993-11-21', 'pob' => 'Jakarta', 'religion' => 'Islam', 'blood' => 'A', 'bank' => 'BCA', 'bank_acc' => '5500443322'
            ],
            [
                'code' => 'EMP007', 'name' => 'Gabriella Anggraini', 'email' => 'gabriella.a@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Area Supervisor', 'outlet_idx' => 1,
                'nik' => '3276010303940007', 'phone' => '081211112227', 'gender' => 'Female', 'status' => 'permanent',
                'address' => 'Jl. R.E. Martadinata No. 88, Riau, Bandung',
                'dob' => '1994-03-03', 'pob' => 'Bandung', 'religion' => 'Kristen', 'blood' => 'B', 'bank' => 'Mandiri', 'bank_acc' => '1300099887766'
            ],
            [
                'code' => 'EMP008', 'name' => 'Haikal Rizky Ramadhan', 'email' => 'haikal.rizky@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Senior Sales Executive', 'outlet_idx' => 2,
                'nik' => '3276011907950008', 'phone' => '081211112228', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Raya Darmo Permai No. 15, Sukomanunggal, Surabaya',
                'dob' => '1995-07-19', 'pob' => 'Surabaya', 'religion' => 'Islam', 'blood' => 'O', 'bank' => 'BCA', 'bank_acc' => '4400556677'
            ],
            [
                'code' => 'EMP009', 'name' => 'Indah Permatasari', 'email' => 'indah.permata@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Junior Sales Associate', 'outlet_idx' => 3,
                'nik' => '3276013010960009', 'phone' => '081211112229', 'gender' => 'Female', 'status' => 'contract',
                'address' => 'Jl. Tuparev Raya No. 42, Karawang Timur',
                'dob' => '1996-10-30', 'pob' => 'Karawang', 'religion' => 'Islam', 'blood' => 'A', 'bank' => 'BRI', 'bank_acc' => '001901020304505'
            ],
            [
                'code' => 'EMP010', 'name' => 'Kevin Jonathan Tan', 'email' => 'kevin.jonathan@cybernova-erp.test',
                'role' => 'Keuangan & Akuntansi', 'pos' => 'Staff Finance & Pajak', 'outlet_idx' => 0,
                'nik' => '3276011212950010', 'phone' => '081211112230', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Green Garden Blok C2 No. 8, Kebon Jeruk, Jakarta Barat',
                'dob' => '1995-12-12', 'pob' => 'Jakarta', 'religion' => 'Kristen', 'blood' => 'O', 'bank' => 'BCA', 'bank_acc' => '3300667788'
            ],
            [
                'code' => 'EMP011', 'name' => 'Lestari Dewi Anggraeni', 'email' => 'lestari.dewi@cybernova-erp.test',
                'role' => 'Human Resource & GA', 'pos' => 'HR Recruitment & Training Officer', 'outlet_idx' => 0,
                'nik' => '3276010804970011', 'phone' => '081211112231', 'gender' => 'Female', 'status' => 'contract',
                'address' => 'Jl. Margonda Raya No. 120, Beji, Depok',
                'dob' => '1997-04-08', 'pob' => 'Bogor', 'religion' => 'Islam', 'blood' => 'B', 'bank' => 'Mandiri', 'bank_acc' => '1570022334455'
            ],
            [
                'code' => 'EMP012', 'name' => 'Muhammad Fikri Alamsyah', 'email' => 'fikri.alamsyah@cybernova-erp.test',
                'role' => 'Logistik & Pergudangan', 'pos' => 'Inventory & Warehouse Staff', 'outlet_idx' => 4,
                'nik' => '3276011501960012', 'phone' => '081211112232', 'gender' => 'Male', 'status' => 'permanent',
                'address' => 'Jl. Cut Meutia No. 33, Bekasi Timur',
                'dob' => '1996-01-15', 'pob' => 'Bekasi', 'religion' => 'Islam', 'blood' => 'O', 'bank' => 'BCA', 'bank_acc' => '2200778899'
            ],
            [
                'code' => 'EMP013', 'name' => 'Nadia Syahrini', 'email' => 'nadia.syahrini@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Junior Sales Associate', 'outlet_idx' => 5,
                'nik' => '3276012409980013', 'phone' => '081211112233', 'gender' => 'Female', 'status' => 'contract',
                'address' => 'Jl. Boulevard Gading Serpong No. 16, Tangerang',
                'dob' => '1998-09-24', 'pob' => 'Tangerang', 'religion' => 'Islam', 'blood' => 'A', 'bank' => 'BCA', 'bank_acc' => '1100889900'
            ],
            [
                'code' => 'EMP014', 'name' => 'Oscar Wicaksono', 'email' => 'oscar.wicaksono@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Junior Sales Associate', 'outlet_idx' => 6,
                'nik' => '3276011705970014', 'phone' => '081211112234', 'gender' => 'Male', 'status' => 'contract',
                'address' => 'Jl. Raya Tajur No. 55, Bogor Selatan',
                'dob' => '1997-05-17', 'pob' => 'Bogor', 'religion' => 'Islam', 'blood' => 'B', 'bank' => 'BRI', 'bank_acc' => '002901020304506'
            ],
            [
                'code' => 'EMP015', 'name' => 'Priscillia Putri Maharani', 'email' => 'priscillia.putri@cybernova-erp.test',
                'role' => 'Operasional & Sales', 'pos' => 'Junior Sales Associate', 'outlet_idx' => 7,
                'nik' => '3276012812980015', 'phone' => '081211112235', 'gender' => 'Female', 'status' => 'contract',
                'address' => 'Jl. Gajahmada No. 60, Semarang Tengah',
                'dob' => '1998-12-28', 'pob' => 'Semarang', 'religion' => 'Kristen', 'blood' => 'AB', 'bank' => 'Mandiri', 'bank_acc' => '1350033445566'
            ]
        ];

        // 5. Bersihkan data user / employee lama jika perlu lalu masukkan data dummy murni
        foreach ($dummyEmployees as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role' => $data['role'],
                ]
            );

            Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_code' => $data['code'],
                    'outlet_id' => $outletModels[$data['outlet_idx']]->id,
                    'position_id' => $posModels[$data['pos']]->id,
                    'nik' => $data['nik'],
                    'phone_number' => $data['phone'],
                    'gender' => $data['gender'],
                    'employment_status' => $data['status'],
                    'join_date' => now()->subMonths(rand(6, 36))->format('Y-m-d'),
                    'contract_end' => $data['status'] === 'contract' ? now()->addMonths(rand(3, 12))->format('Y-m-d') : null,
                    'place_of_birth' => $data['pob'],
                    'date_of_birth' => $data['dob'],
                    'marital_status' => 'Single',
                    'religion' => $data['religion'],
                    'blood_type' => $data['blood'],
                    'full_address' => $data['address'],
                    'npwp' => '99.' . rand(100, 999) . '.' . rand(100, 999) . '.' . rand(1, 9) . '-' . rand(100, 999) . '.000',
                    'bank_name' => $data['bank'],
                    'bank_acc' => $data['bank_acc'],
                    'emergency_contact_name' => 'Keluarga (' . $data['name'] . ')',
                    'emergency_contact' => '0819' . rand(10000000, 99999999),
                    'leave_balance' => 12,
                    'is_active' => true,
                    'working_days' => 26,
                ]
            );
        }

        // Demo user logins for quick 1-click login buttons
        $demoOwner = User::firstOrCreate(
            ['email' => 'demo_owner@cybernova-erp.test'],
            ['name' => 'Alexander Pratama (Owner)', 'password' => Hash::make('password'), 'role' => 'owner']
        );
        $demoManager = User::firstOrCreate(
            ['email' => 'demo_manager@cybernova-erp.test'],
            ['name' => 'Budi Hartono Kusuma (Manager)', 'password' => Hash::make('password'), 'role' => 'Operasional & Sales']
        );
        $demoEmployee = User::firstOrCreate(
            ['email' => 'demo_employee@cybernova-erp.test'],
            ['name' => 'Farhan Maulana (Staff)', 'password' => Hash::make('password'), 'role' => 'Teknologi Informasi']
        );

        Employee::firstOrCreate(['user_id' => $demoOwner->id], [
            'employee_code' => 'OWN001', 'outlet_id' => $outletModels[0]->id, 'position_id' => $posModels['Owner']->id,
            'nik' => '3276010101850001', 'gender' => 'Male', 'employment_status' => 'permanent', 'join_date' => '2020-01-01',
            'place_of_birth' => 'Jakarta', 'date_of_birth' => '1985-01-01', 'is_active' => true, 'working_days' => 26
        ]);
        Employee::firstOrCreate(['user_id' => $demoManager->id], [
            'employee_code' => 'MGR001', 'outlet_id' => $outletModels[0]->id, 'position_id' => $posModels['Operations Manager']->id,
            'nik' => '3276010101900002', 'gender' => 'Male', 'employment_status' => 'permanent', 'join_date' => '2021-06-01',
            'place_of_birth' => 'Bandung', 'date_of_birth' => '1990-06-01', 'is_active' => true, 'working_days' => 26
        ]);
        Employee::firstOrCreate(['user_id' => $demoEmployee->id], [
            'employee_code' => 'STF001', 'outlet_id' => $outletModels[0]->id, 'position_id' => $posModels['IT Senior Engineer']->id,
            'nik' => '3276010101950003', 'gender' => 'Male', 'employment_status' => 'permanent', 'join_date' => '2023-01-01',
            'place_of_birth' => 'Jakarta', 'date_of_birth' => '1995-01-01', 'is_active' => true, 'working_days' => 26
        ]);
    }
}
