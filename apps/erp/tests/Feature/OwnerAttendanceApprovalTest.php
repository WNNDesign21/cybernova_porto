<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Attendance;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OwnerAttendanceApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_approve_and_cancel_attendance_approval()
    {
        // Create an Owner user
        $ownerUser = User::factory()->create([
            'role' => 'owner'
        ]);

        // Create a Manager user to satisfy the foreign key constraint
        $managerUser = User::factory()->create([
            'role' => 'manager'
        ]);

        // Create an Employee user and employee profile
        $employeeUser = User::factory()->create(['role' => 'employee']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
            'meal_allw' => 300000,
            'transport_allw' => 200000,
        ]);
        
        $outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
            'address' => 'Karawang',
        ]);
        
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'employee_code' => 'EMP001',
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567890',
            'npwp' => '1234567890',
            'bank_acc' => '123456',
            'phone_number' => '0812345678',
            'emergency_contact' => '0812345679',
            'employment_status' => 'PKWT',
            'join_date' => now(),
        ]);

        // Create a pending attendance (tier1_approved)
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'clock_in' => now(),
            'photo_path' => 'attendances/photos/selfie.jpg',
            'status' => 'present',
            'approval_status' => 'tier1_approved',
            'tier1_approved_by' => $managerUser->id,
            'tier1_approved_at' => now(),
        ]);

        // Test Livewire component
        Livewire::actingAs($ownerUser)
            ->test(\App\Livewire\Owner\AttendanceApproval::class)
            // Verify it sees the pending attendance
            ->assertSee($employeeUser->name)
            // Approve the attendance
            ->call('approve', $attendance->id)
            // Verify database update
            ->assertHasNoErrors();

        $attendance->refresh();
        $this->assertEquals('tier2_approved', $attendance->approval_status);
        $this->assertEquals($ownerUser->id, $attendance->tier2_approved_by);

        // Cancel approval
        Livewire::actingAs($ownerUser)
            ->test(\App\Livewire\Owner\AttendanceApproval::class)
            ->call('cancelApproval', $attendance->id)
            ->assertHasNoErrors();

        $attendance->refresh();
        $this->assertEquals('tier1_approved', $attendance->approval_status);
        $this->assertNull($attendance->tier2_approved_by);
        $this->assertNull($attendance->tier2_approved_at);
    }
}
