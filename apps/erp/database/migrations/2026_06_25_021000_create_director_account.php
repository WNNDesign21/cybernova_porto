<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Department;
use App\Models\Outlet;

return new class extends Migration
{
    public function up(): void
    {
        // Gunakan raw DB agar aman saat test (tidak ada kolom deleted_at saat berjalan)
        if (!\Schema::hasTable('users') || !\Schema::hasTable('employees')) {
            return;
        }

        // 1. Department
        $deptId = \DB::table('departments')->where('name', 'DEP DIREKTUR')->value('id');
        if (!$deptId) {
            $deptId = \DB::table('departments')->insertGetId(['name' => 'DEP DIREKTUR', 'created_at' => now(), 'updated_at' => now()]);
        }

        // 2. Position
        $posId = \DB::table('positions')->where('title', 'Direktur Utama')->value('id');
        if (!$posId) {
            $posId = \DB::table('positions')->insertGetId([
                'department_id'   => $deptId,
                'title'           => 'Direktur Utama',
                'base_salary'     => 15000000,
                'meal_allw'       => 200000,
                'transport_allw'  => 200000,
                'kpi_config_json' => json_encode(['discipline' => 40, 'sales' => 30, 'sop' => 30]),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        // 3. User
        $userId = \DB::table('users')->where('email', 'direktur@mitrasubur.com')->value('id');
        if (!$userId) {
            $userId = \DB::table('users')->insertGetId([
                'name'       => 'Direktur Utama',
                'email'      => 'direktur@mitrasubur.com',
                'password'   => bcrypt('WNNDesign21'),
                'role'       => 'DEP DIREKTUR',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4. Employee
        $empExists = \DB::table('employees')->where('user_id', $userId)->exists();
        if (!$empExists) {
            $outletId = \DB::table('outlets')->where('code', 'Office')->value('id')
                     ?: \DB::table('outlets')->value('id');
            if (!$outletId) {
                $outletId = \DB::table('outlets')->insertGetId([
                    'code' => 'Office', 'name' => 'Head Office', 'address' => 'Office Address',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            \DB::table('employees')->insert([
                'user_id'           => $userId,
                'outlet_id'         => $outletId,
                'position_id'       => $posId,
                'employee_code'     => 'DIR001',
                'nik'               => '9999999999999999',
                'join_date'         => now(),
                'employment_status' => 'permanent',
                'is_active'         => true,
                'gender'            => 'male',
                'marital_status'    => 'single',
                'religion'          => 'islam',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
    }

    public function down(): void
    {
        $user = User::where('email', 'direktur@mitrasubur.com')->first();
        if ($user) {
            Employee::where('user_id', $user->id)->delete();
            $user->delete();
        }
        
        $position = Position::where('title', 'Direktur Utama')->first();
        if ($position) {
            $position->delete();
        }

        Department::where('name', 'DEP DIREKTUR')->delete();
    }
};
