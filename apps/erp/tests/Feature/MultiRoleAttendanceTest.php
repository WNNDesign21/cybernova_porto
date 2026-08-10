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

class MultiRoleAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure we have at least one active outlet and position for auto-provisioning
        Outlet::create([
            'code' => 'HQ',
            'name' => 'Headquarters',
            'status' => 'active',
            'coord_lat' => -6.301,
            'coord_long' => 107.301,
            'radius_check' => 100,
        ]);

        Position::create([
            'title' => 'Owner',
            'base_salary' => 25000000,
        ]);

        Position::create([
            'title' => 'Manager',
            'base_salary' => 10000000,
        ]);
    }

    public function test_owner_can_access_attendance_and_gets_auto_provisioned_employee()
    {
        Storage::fake('public');
        $ownerUser = User::factory()->create(['role' => 'owner']);

        // Assert Owner does not have employee record yet
        $this->assertDatabaseMissing('employees', [
            'user_id' => $ownerUser->id,
        ]);

        // Access route as Owner
        $response = $this->actingAs($ownerUser)->get('/employee/attendance');
        $response->assertStatus(200);

        // Verify employee record is automatically provisioned
        $this->assertDatabaseHas('employees', [
            'user_id' => $ownerUser->id,
        ]);

        $employee = Employee::where('user_id', $ownerUser->id)->first();
        $this->assertEquals('Owner', $employee->position->title);

        // Verify Owner can clock in
        Carbon::setTestNow(Carbon::today()->setHour(9)->setMinute(0));
        $photo = UploadedFile::fake()->create('selfie.jpg', 100);

        Livewire::actingAs($ownerUser)
            ->test(\App\Livewire\Employee\ClockIn::class)
            ->set('type', 'present')
            ->set('selectedShiftName', 'Store Shift 1')
            ->set('photo', $photo)
            ->set('latitude', -6.301)
            ->set('longitude', 107.301)
            ->call('submitAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'status' => 'present',
        ]);

        Carbon::setTestNow();
    }

    public function test_manager_can_access_attendance_and_gets_auto_provisioned_employee()
    {
        Storage::fake('public');
        $managerUser = User::factory()->create(['role' => 'manager']);

        // Assert Manager does not have employee record yet
        $this->assertDatabaseMissing('employees', [
            'user_id' => $managerUser->id,
        ]);

        // Access route as Manager
        $response = $this->actingAs($managerUser)->get('/employee/attendance');
        $response->assertStatus(200);

        // Verify employee record is automatically provisioned
        $this->assertDatabaseHas('employees', [
            'user_id' => $managerUser->id,
        ]);

        $employee = Employee::where('user_id', $managerUser->id)->first();
        $this->assertEquals('Manager', $employee->position->title);

        // Verify Manager can clock in
        Carbon::setTestNow(Carbon::today()->setHour(9)->setMinute(0));
        $photo = UploadedFile::fake()->create('selfie.jpg', 100);

        Livewire::actingAs($managerUser)
            ->test(\App\Livewire\Employee\ClockIn::class)
            ->set('type', 'present')
            ->set('selectedShiftName', 'Store Shift 1')
            ->set('photo', $photo)
            ->set('latitude', -6.301)
            ->set('longitude', 107.301)
            ->call('submitAttendance')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'status' => 'present',
        ]);

        Carbon::setTestNow();
    }

    public function test_history_page_auto_provisions_employee_and_renders()
    {
        $ownerUser = User::factory()->create(['role' => 'owner']);

        $response = $this->actingAs($ownerUser)->get('/employee/attendance-history');
        $response->assertStatus(200);

        $this->assertDatabaseHas('employees', [
            'user_id' => $ownerUser->id,
        ]);
    }
}
