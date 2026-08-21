<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;
use App\Helpers\ShiftHelper;

class LongshiftOvertimeTest extends TestCase
{
    use RefreshDatabase;

    private $employee;
    private $position;
    private $outlet;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create(['role' => 'employee']);
        
        $this->position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);
        
        $this->outlet = Outlet::create([
            'code' => 'CAB51',
            'name' => 'CyberNova Dev Cabang 51',
        ]);
        
        $this->employee = Employee::create([
            'user_id' => $user->id,
            'position_id' => $this->position->id,
            'outlet_id' => $this->outlet->id,
            'nik' => '987654321',
            'join_date' => now(),
        ]);
    }

    public function test_standard_shift_overtime_calculation()
    {
        // For 'Store Shift 1' (07:00 - 16:00):
        // Clock out at 18:00 -> Overtime is 2 hours -> Qualified is 0 (No popup)
        $clockIn = Carbon::parse('2026-06-10 07:00:00');
        $clockOut2h = Carbon::parse('2026-06-10 18:00:00');
        $this->assertEquals(0, ShiftHelper::getQualifiedOvertime('Store Shift 1', $clockIn, $clockOut2h));

        // Clock out at 19:00 -> Overtime is 3 hours -> Qualified is 3 (Show 3h option)
        $clockOut3h = Carbon::parse('2026-06-10 19:00:00');
        $this->assertEquals(3, ShiftHelper::getQualifiedOvertime('Store Shift 1', $clockIn, $clockOut3h));

        // Clock out at 21:00 -> Overtime is 5 hours -> Qualified is 5 (Show 3h and 5h options)
        $clockOut5h = Carbon::parse('2026-06-10 21:00:00');
        $this->assertEquals(5, ShiftHelper::getQualifiedOvertime('Store Shift 1', $clockIn, $clockOut5h));
    }

    public function test_longshift_in_08_overtime_calculation()
    {
        // 'Store Shift Longshift (BR)' scheduled: 08:00 - 17:00
        // Clock out at 21:00 -> Overtime is 4 hours -> Qualified is 3
        $clockIn = Carbon::parse('2026-06-10 08:00:00');
        $clockOut4h = Carbon::parse('2026-06-10 21:00:00');
        $this->assertEquals(3, ShiftHelper::getQualifiedOvertime('Store Shift Longshift (BR)', $clockIn, $clockOut4h));

        // Clock out at 23:00 -> Overtime is 6 hours -> Qualified is 5
        $clockOut6h = Carbon::parse('2026-06-10 23:00:00');
        $this->assertEquals(5, ShiftHelper::getQualifiedOvertime('Store Shift Longshift (BR)', $clockIn, $clockOut6h));
    }
}
