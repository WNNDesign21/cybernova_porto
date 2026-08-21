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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class ClockInRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_clock_in_is_allowed_after_eight_am()
    {
        Storage::fake('public');

        $employeeUser = User::factory()->create(['role' => 'employee']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);
        
        $outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
            'coord_lat' => -6.301,
            'coord_long' => 107.301,
            'radius_check' => 100,
        ]);
        
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567890',
            'join_date' => now(),
        ]);

        // Mock time to 09:30 AM (after 8:00 AM limit)
        Carbon::setTestNow(Carbon::today()->setHour(9)->setMinute(30));

        $photo = UploadedFile::fake()->create('selfie.jpg', 100);

        Livewire::actingAs($employeeUser)
            ->test(\App\Livewire\Employee\ClockIn::class)
            ->set('type', 'present')
            ->set('selectedShiftName', 'Store Shift 1')
            ->set('photo', $photo)
            ->set('latitude', -6.301)
            ->set('longitude', 107.301)
            ->call('submitAttendance')
            ->assertHasNoErrors();

        // Verify attendance created successfully
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'status' => 'present',
            'approval_status' => 'pending',
        ]);

        Carbon::setTestNow(); // Reset time
    }

    public function test_clock_out_is_allowed_after_four_pm_even_if_less_than_eight_hours()
    {
        Storage::fake('public');

        $employeeUser = User::factory()->create(['role' => 'employee']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);
        
        $outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
        ]);
        
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567890',
            'join_date' => now(),
        ]);

        // Clocked in at 09:30 AM
        $clockIn = Carbon::today()->setHour(9)->setMinute(30);
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'clock_in' => $clockIn,
            'status' => 'present',
            'approval_status' => 'tier2_approved',
        ]);

        // Mock time to 16:30 PM (7 hours later, but past 16:00 PM)
        Carbon::setTestNow(Carbon::today()->setHour(16)->setMinute(30));

        $clockOutPhoto = UploadedFile::fake()->create('clockout.jpg', 100);

        Livewire::actingAs($employeeUser)
            ->test(\App\Livewire\Employee\ClockIn::class)
            ->set('clockOutPhoto', $clockOutPhoto)
            ->call('submitClockOut')
            ->assertHasNoErrors();

        $attendance->refresh();
        $this->assertNotNull($attendance->clock_out);

        Carbon::setTestNow(); // Reset time
    }

    public function test_clock_in_fails_without_selecting_shift()
    {
        Storage::fake('public');

        $employeeUser = User::factory()->create(['role' => 'employee']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);
        
        $outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
            'coord_lat' => -6.301,
            'coord_long' => 107.301,
            'radius_check' => 100,
        ]);
        
        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '1234567890',
            'join_date' => now(),
        ]);

        Carbon::setTestNow(Carbon::today()->setHour(9)->setMinute(30));

        $photo = UploadedFile::fake()->create('selfie.jpg', 100);

        // Assert validation fails when selectedShiftName is empty
        Livewire::actingAs($employeeUser)
            ->test(\App\Livewire\Employee\ClockIn::class)
            ->set('type', 'present')
            ->set('photo', $photo)
            ->set('latitude', -6.301)
            ->set('longitude', 107.301)
            ->call('submitAttendance')
            ->assertHasErrors(['selectedShiftName' => 'required']);

        Carbon::setTestNow(); // Reset time
    }
}
