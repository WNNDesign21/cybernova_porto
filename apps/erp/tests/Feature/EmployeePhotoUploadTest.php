<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Livewire\Owner\EmployeeManagement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class EmployeePhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_add_employee_with_profile_photo()
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'owner']);
        $position = Position::create(['title' => 'Staff Toko', 'base_salary' => 3000000]);
        $outlet = Outlet::create(['code' => 'CAB51', 'name' => 'CyberNova Dev Cabang 51']);

        $photo = UploadedFile::fake()->create('employee_photo.jpg', 100, 'image/jpeg');

        Livewire::actingAs($owner)
            ->test(EmployeeManagement::class)
            ->set('name', 'John Doe')
            ->set('email', 'john.doe@mitrasubur.com')
            ->set('nik', '1234567890123456')
            ->set('outlet_id', $outlet->id)
            ->set('position_id', $position->id)
            ->set('gender', 'male')
            ->set('employment_status', 'permanent')
            ->set('join_date', '2026-06-15')
            ->set('photo', $photo)
            ->call('saveEmployee')
            ->assertHasNoErrors();

        $employeeUser = User::where('email', 'john.doe@mitrasubur.com')->first();
        $this->assertNotNull($employeeUser);
        $this->assertNotNull($employeeUser->profile_photo_path);
        Storage::disk('public')->assertExists($employeeUser->profile_photo_path);
    }

    public function test_owner_can_edit_employee_profile_photo()
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'owner']);
        $position = Position::create(['title' => 'Staff Toko', 'base_salary' => 3000000]);
        $outlet = Outlet::create(['code' => 'CAB51', 'name' => 'CyberNova Dev Cabang 51']);

        $employeeUser = User::factory()->create([
            'name' => 'Jane Doe',
            'email' => 'jane.doe@mitrasubur.com',
            'role' => 'employee'
        ]);

        $employee = Employee::create([
            'user_id' => $employeeUser->id,
            'position_id' => $position->id,
            'outlet_id' => $outlet->id,
            'nik' => '987654321',
            'join_date' => now(),
        ]);

        $newPhoto = UploadedFile::fake()->create('new_employee_photo.jpg', 100, 'image/jpeg');

        Livewire::actingAs($owner)
            ->test(EmployeeManagement::class)
            ->call('editEmployee', $employee->id)
            ->set('photo', $newPhoto)
            ->call('saveEmployee')
            ->assertHasNoErrors();

        $employeeUser->refresh();
        $this->assertNotNull($employeeUser->profile_photo_path);
        Storage::disk('public')->assertExists($employeeUser->profile_photo_path);
    }
}
