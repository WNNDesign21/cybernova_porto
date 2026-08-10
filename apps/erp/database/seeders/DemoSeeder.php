<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\Employee;
use App\Models\Transaction;
use App\Models\Expense;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Owner User
        $owner = User::create([
            'name' => 'Owner Mitra',
            'email' => 'owner@mitrasubur.com',
            'password' => Hash::make('password'),
            'role' => 'owner',
        ]);

        $rawOutlets = [
            ['TKCAB02', 'MS - PEDES (R2)'],
            ['TKCAB03', 'MS - BOJONG 01 (R1)'],
            ['TKCAB05', 'MS - TURI PASAR BARAT (R2)'],
            ['TKCAB06', 'MS - Pisangsambo'],
            ['TKCAB07', 'MS - SUNGAI BUNTU (R2)'],
            ['TKCAB08', 'MS - TUNGGAKJATI 01 (R2)'],
            ['TKCAB09', 'MS - Bengle'],
            ['TKCAB10', 'MS - PEGADUNGAN (R2)'],
            ['TKCAB11', 'MS - PEBAYURAN 01 (R2)'],
            ['TKCAB12', 'MS - LAMARAN (R2)'],
            ['TKCAB13', 'MS - KEMIRI (R2)'],
            ['TKCAB14', 'MS - '],
            ['TKCAB15', 'MS - TELUK BANGO (R2)'],
            ['TKCAB16', 'MS - '],
            ['TKCAB17', 'MS - CILAMAYA KULON (R3)'],
            ['TKCAB18', 'MS - TEGAL LURUNG (R3)'],
            ['TKCAB19', 'MS - PANGAKARAN (R2)'],
            ['TKCAB20', 'MS - KEDUNG WARINGIN (R1)'],
            ['TKCAB21', 'MS - SEGARAN (R2)'],
            ['TKCAB22', 'MS - PEBAYURAN 02 (R3)'],
            ['TKCAB23', 'MS - PEBAYURAN 03 (R3)'],
            ['TKCAB24', 'MS - TUNGGAKJATI 02 (R2)'],
            ['TKCAB25', 'MS - BALONGSARI (R2)'],
            ['TKCAB26', 'MS - PASAR TEMPURAN (R2)'],
            ['TKCAB27', 'MS - CITEUREUP (R1)'],
            ['TKCAB28', 'MS - LAMARAN 02 (R2)'],
            ['TKCAB29', 'MS - RAWAMERTA (R2)'],
            ['TKCAB30', 'MS - CIKANGKUNG (R2)'],
            ['TKCAB31', 'MS - Cilamaya'],
            ['TKCAB32', 'MS - SAMPALAN (R3)'],
            ['TKCAB33', 'MS - RAWAMERTA 02 (R2)'],
            ['TKCAB34', 'MS - CIBUAYA (R2)'],
            ['TKCAB35', 'MS - BATU JAYA (R2)'],
            ['TKCAB36', 'MS - KUTAGANDOK 02 (R2)'],
            ['TKCAB37', 'MS - BATU JAYA (R2)'],
            ['TKCAB38', 'MS - JUNTI (R2)'],
            ['TKCAB39', 'MS - Mekarmaya'],
            ['TKCAB40', 'MS - Pagadungan'],
            ['TKCAB41', 'MS - Belendung CKM'],
            ['TKCAB42', 'MS - Kondangjaya'],
            ['TKCAB43', 'MS - Gintungkerta'],
            ['TKCAB44', 'MS - Belendung'],
            ['TKCAB45', 'MS - Belendung'],
            ['TKCAB46', 'MS - Duren'],
            ['TKCAB47', 'MS - Pancawati'],
            ['TKCAB48', 'MS - Talagasari'],
            ['TKCAB49', 'MS - '],
            ['TKCAB50', 'MS - '],
        ];

        $firstOutlet = null;

        foreach ($rawOutlets as $index => $data) {
            $code = trim($data[0]);
            $rawName = trim($data[1]);
            
            $status = 'active';
            $name = $rawName;
            
            if ($rawName === 'MS -') {
                $name = 'MS - TBA (Under Construction)';
                $status = 'under_construction';
            }

            // Extract Category (R1, R2, R3) if exists
            $category = null;
            if (preg_match('/\((R[1-3])\)/', $name, $matches)) {
                $category = $matches[1];
            }

            $outlet = Outlet::create([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'address' => 'Karawang, Jawa Barat', // Default dummy
                'phone_number' => '0812' . rand(10000000, 99999999),
                'pic_name' => 'PIC ' . $code,
                'opening_time' => '08:00:00',
                'closing_time' => '22:00:00',
                'target_monthly' => 500000000,
                'coord_lat' => -6.3117 + ($index * 0.001), // Slight variance
                'coord_long' => 107.2895 + ($index * 0.001),
                'radius_check' => 50,
                'status' => $status,
            ]);

            if ($index === 0) {
                $firstOutlet = $outlet;
            }
        }

        // --- Positions ---
        $posOwner = Position::create([
            'title' => 'Owner',
            'base_salary' => 25000000,
            'meal_allw' => 0,
            'transport_allw' => 0,
        ]);

        $posDirektur = Position::create([
            'title' => 'Direktur',
            'base_salary' => 15000000,
            'meal_allw' => 1500000,
            'transport_allw' => 1500000,
        ]);

        $posManager = Position::create([
            'title' => 'Sales Manager',
            'base_salary' => 8000000,
            'meal_allw' => 800000,
            'transport_allw' => 800000,
            'kpi_config_json' => ['discipline' => 30, 'sales' => 50, 'sop' => 20],
        ]);

        $posSales = Position::create([
            'title' => 'Sales',
            'base_salary' => 4500000,
            'meal_allw' => 450000,
            'transport_allw' => 450000,
            'kpi_config_json' => ['discipline' => 40, 'sales' => 40, 'sop' => 20],
        ]);

        // --- Employee: Budi Manager ---
        $employeeUser = User::create([
            'name' => 'Budi Manager',
            'email' => 'budi@mitrasubur.com',
            'password' => Hash::make('password'),
            'role' => 'employee',
        ]);

        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'outlet_id' => $firstOutlet->id, // Assign to first outlet
            'position_id' => $posManager->id,
            'nik' => '3215010101010001',
            
            // New Demographic Data
            'place_of_birth' => 'Karawang',
            'date_of_birth' => '1990-05-15',
            'gender' => 'Male',
            'marital_status' => 'Married',
            'religion' => 'Islam',
            'blood_type' => 'O',
            'full_address' => 'Jl. Galuh Mas Raya No. 12, Karawang Barat',
            'phone_number' => '081234567890',
            'npwp' => '12.345.678.9-012.000',
            
            'join_date' => now()->subYear(),
            'bank_acc' => '1234567890',
            'employment_status' => 'permanent',
            'emergency_contact' => 'Istri - 081987654321',
            'leave_balance' => 12,
            'is_active' => true,
        ]);

        // Dummy Transactions
        for ($i = 0; $i < 20; $i++) {
            Transaction::create([
                'outlet_id' => $firstOutlet->id,
                'employee_id' => $employee->id,
                'amount' => rand(50000, 500000),
                'payment_method' => rand(0, 1) ? 'cash' : 'qris',
                'status' => 'success',
                'created_at' => now()->subDays(rand(0, 30)),
            ]);
        }

        // Dummy Expenses
        Expense::create([
            'outlet_id' => $firstOutlet->id,
            'category_id' => 'electricity',
            'amount' => 1500000,
            'description' => 'Listrik April',
            'approved_by' => $owner->id,
            'date' => now()->subDays(5),
        ]);

        Expense::create([
            'outlet_id' => $firstOutlet->id,
            'category_id' => 'rent',
            'amount' => 5000000,
            'description' => 'Sewa Ruko',
            'approved_by' => $owner->id,
            'date' => now()->subMonth(),
        ]);
    }
}
