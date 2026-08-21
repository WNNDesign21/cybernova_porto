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

class ForgotAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_attendance_complete_workflow()
    {
        // 1. Setup Users and Entities
        $ownerUser = User::factory()->create(['role' => 'owner']);
        $managerUser = User::factory()->create(['role' => 'manager']);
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

        // 2. Employee submits forgot attendance request
        $this->actingAs($employeeUser);
        \Illuminate\Support\Facades\Storage::fake('public');
        $file = \Illuminate\Http\UploadedFile::fake()->create('forgot_proof.jpg', 100, 'image/jpeg');

        $clockInComponent = new \App\Livewire\Employee\ClockIn();
        $clockInComponent->employee = $employee;
        $clockInComponent->outlet = $outlet;
        $clockInComponent->availableShifts = \App\Helpers\ShiftHelper::getShiftsForOutlet($outlet->code);
        $clockInComponent->forgotShiftName = 'Store Shift 1';
        $clockInComponent->forgotDate = Carbon::yesterday()->toDateString();
        $clockInComponent->forgotClockInHour = '08';
        $clockInComponent->forgotClockInMinute = '00';
        $clockInComponent->forgotClockOutHour = '17';
        $clockInComponent->forgotClockOutMinute = '00';
        $clockInComponent->forgotNotes = 'Lupa absen karena buru-buru pulang.';
        $clockInComponent->forgotPhoto = $file;
        $clockInComponent->submitForgotRequest();

        // Assert attendance was created with 'forgot' status and 'pending' approval
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'status' => 'forgot',
            'approval_status' => 'pending',
            'notes' => 'Lupa absen karena buru-buru pulang.',
        ]);

        $attendance = Attendance::where('employee_id', $employee->id)->first();

        // 3. Manager approves the forgot request (it moves to tier1_approved)
        $this->actingAs($managerUser);
        $managerComponent = new \App\Livewire\Manager\AttendanceApproval();
        $managerComponent->isSalesManager = true;
        $managerComponent->approve($attendance->id);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'approval_status' => 'tier1_approved',
            'tier1_approved_by' => $managerUser->id,
        ]);

        // 4. Owner approves the request (it moves to tier2_approved)
        $this->actingAs($ownerUser);
        $ownerComponent = new \App\Livewire\Owner\AttendanceApproval();
        $ownerComponent->approve($attendance->id);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'approval_status' => 'tier2_approved',
            'tier2_approved_by' => $ownerUser->id,
        ]);

        // 5. Check recap data property on Owner Recap Component
        $recapComponent = new \App\Livewire\Owner\AttendanceRecap();
        $recapComponent->month = Carbon::now()->month;
        $recapComponent->year = Carbon::now()->year;
        $recapData = $recapComponent->getRecapDataProperty();

        $this->assertEquals(1, $recapData[0]['hadir']);
    }

    public function test_attendance_recap_search()
    {
        // Setup Users and Entities
        $employeeUser1 = User::factory()->create(['name' => 'Ahmad Budi', 'role' => 'employee']);
        $employeeUser2 = User::factory()->create(['name' => 'Siti Aminah', 'role' => 'employee']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);
        
        $outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
        ]);
        
        $emp1 = Employee::create([
            'user_id' => $employeeUser1->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567890',
            'join_date' => now(),
        ]);

        $emp2 = Employee::create([
            'user_id' => $employeeUser2->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567891',
            'join_date' => now(),
        ]);

        $recapComponent = new \App\Livewire\Owner\AttendanceRecap();
        $recapComponent->month = Carbon::now()->month;
        $recapComponent->year = Carbon::now()->year;

        // 1. Empty search - should return both
        $recapComponent->search = '';
        $recapData = $recapComponent->getRecapDataProperty();
        $this->assertCount(2, $recapData);

        // 2. Search by name match - 'Ahmad'
        $recapComponent->search = 'Ahmad';
        $recapData = $recapComponent->getRecapDataProperty();
        $this->assertCount(1, $recapData);
        $this->assertEquals('Ahmad Budi', $recapData[0]['employee']->user->name);

        // 3. Search by ID match - $emp2->id
        $recapComponent->search = (string) $emp2->id;
        $recapData = $recapComponent->getRecapDataProperty();
        $this->assertCount(1, $recapData);
        $this->assertEquals('Siti Aminah', $recapData[0]['employee']->user->name);

        // 4. Search by non-matching query - 'Zzz'
        $recapComponent->search = 'Zzz';
        $recapData = $recapComponent->getRecapDataProperty();
        $this->assertCount(0, $recapData);
    }

    public function test_attendance_recap_excel_download()
    {
        $employeeUser = User::factory()->create(['role' => 'employee']);
        $position = Position::create(['title' => 'Staff Toko', 'base_salary' => 3000000]);
        $outlet = Outlet::create(['code' => 'OUT001', 'name' => 'CyberNova Dev Karawang']);
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567890',
            'join_date' => now(),
        ]);

        \Maatwebsite\Excel\Facades\Excel::fake();

        $recapComponent = new \App\Livewire\Owner\AttendanceRecap();
        $recapComponent->month = Carbon::now()->month;
        $recapComponent->year = Carbon::now()->year;

        $response = $recapComponent->downloadExcel();

        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('Rekap_Absensi_' . date('F') . '_' . date('Y') . '.xlsx');
    }
}
