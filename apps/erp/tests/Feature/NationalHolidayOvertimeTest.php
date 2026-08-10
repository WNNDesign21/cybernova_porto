<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Employee;
use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use App\Helpers\ShiftHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;

class NationalHolidayOvertimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_national_holiday_overtime_pay_calculations(): void
    {
        // 1. Setup mock outlet & positions
        $officeOutlet = Outlet::create(['code' => 'OFFICE', 'name' => 'Office', 'status' => 'active']);
        $storeOutlet = Outlet::create(['code' => 'CAB51', 'name' => 'Store 51', 'status' => 'active']);
        
        $officePos = Position::create(['title' => 'Manager', 'base_salary' => '10000000']);
        $storePos = Position::create(['title' => 'Crew', 'base_salary' => '4000000']);

        // 2. Setup mock employees
        // A. Standard Office employee (rate Rp 12.500)
        $userOffice = User::factory()->create(['name' => 'Office Worker', 'role' => 'staff']);
        $empOffice = Employee::create([
            'user_id' => $userOffice->id,
            'outlet_id' => $officeOutlet->id,
            'position_id' => $officePos->id,
            'employee_code' => 'MS100',
            'nik' => '1000000010',
            'join_date' => now(),
            'is_active' => true
        ]);

        // B. Standard Store employee (rate Rp 5.000)
        $userStore = User::factory()->create(['name' => 'Store Worker', 'role' => 'staff']);
        $empStore = Employee::create([
            'user_id' => $userStore->id,
            'outlet_id' => $storeOutlet->id,
            'position_id' => $storePos->id,
            'employee_code' => 'MS200',
            'nik' => '2000000020',
            'join_date' => now(),
            'is_active' => true
        ]);

        // C. Exception Office employee - Egi Budiman MS238 (rate Rp 5.000)
        $userEgi = User::factory()->create(['name' => 'Egi Budiman', 'role' => 'staff']);
        $empEgi = Employee::create([
            'user_id' => $userEgi->id,
            'outlet_id' => $officeOutlet->id,
            'position_id' => $officePos->id,
            'employee_code' => 'MS238',
            'nik' => '2380000023',
            'join_date' => now(),
            'is_active' => true
        ]);

        // 3. Test Case 1: Meet/Exceed Schedule (Schedule: 08:00 - 16:00, Actual: 07:50 - 16:05)
        // Should calculate exactly 8 hours = 480 minutes
        // Store Worker pay: (480 / 60) * 5000 * 2 = 80,000
        $payStore = ShiftHelper::calculateNationalHolidayPay(
            '2026-06-01 07:50:00',
            '2026-06-01 16:05:00',
            $empStore,
            '08:00',
            '16:00'
        );
        $this->assertEquals(80000, $payStore);

        // Office Worker pay: (480 / 60) * 12500 * 2 = 200,000
        $payOffice = ShiftHelper::calculateNationalHolidayPay(
            '2026-06-01 07:50:00',
            '2026-06-01 16:05:00',
            $empOffice,
            '08:00',
            '16:00'
        );
        $this->assertEquals(200000, $payOffice);

        // Egi Budiman (Exception Office Worker) pay: (480 / 60) * 5000 * 2 = 80,000
        $payEgi = ShiftHelper::calculateNationalHolidayPay(
            '2026-06-01 07:50:00',
            '2026-06-01 16:05:00',
            $empEgi,
            '08:00',
            '16:00'
        );
        $this->assertEquals(80000, $payEgi);

        // 4. Test Case 2: Late / Early clock out (Schedule: 08:00 - 16:00, Actual: 08:50 - 15:35)
        // Intersection is 08:50 to 15:35 = 6 hours and 45 minutes = 405 minutes
        // Store Worker pay: (405 / 60) * 5000 * 2 = 6.75 * 5000 * 2 = 67,500
        $payLateStore = ShiftHelper::calculateNationalHolidayPay(
            '2026-06-01 08:50:00',
            '2026-06-01 15:35:00',
            $empStore,
            '08:00',
            '16:00'
        );
        $this->assertEquals(67500, $payLateStore);

        // 5. Test Case 3: Custom Hourly Rate (Schedule: 08:00 - 16:00, Actual: 07:50 - 16:05, Custom rate: 10000)
        // Store Worker pay: (480 / 60) * 10000 * 2 = 8 * 10000 * 2 = 160,000
        $payCustom = ShiftHelper::calculateNationalHolidayPay(
            '2026-06-01 07:50:00',
            '2026-06-01 16:05:00',
            $empStore,
            '08:00',
            '16:00',
            10000
        );
        $this->assertEquals(160000, $payCustom);
    }
}
