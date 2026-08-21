<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Employee;
use App\Livewire\Owner\SystemAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class SystemAccessTest extends TestCase
{
    use RefreshDatabase;

    private $owner;
    private $employeeUser;
    private $position;
    private $outlet;
    private $employee;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed default permissions since we need them in the DB
        $this->artisan('migrate');

        $this->owner = User::factory()->create(['role' => 'owner']);
        
        $this->employeeUser = User::factory()->create([
            'role' => 'employee',
            'email' => 'staff@mitrasubur.com'
        ]);

        $this->position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000
        ]);

        $this->outlet = Outlet::create([
            'code' => 'CAB51',
            'name' => 'CyberNova Dev Cabang 51'
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'position_id' => $this->position->id,
            'outlet_id' => $this->outlet->id,
            'nik' => '123456789',
            'join_date' => now(),
        ]);
    }

    public function test_owner_can_access_system_access_page()
    {
        $response = $this->actingAs($this->owner)->get('/owner/system-access');
        $response->assertStatus(200);
        $response->assertSeeLivewire(SystemAccess::class);
    }

    public function test_employee_is_blocked_from_unauthorized_pages()
    {
        // By default, mgmt_positions ('/owner/positions') is owner only
        $response = $this->actingAs($this->employeeUser)->get('/owner/positions');
        $response->assertStatus(403);
    }

    public function test_livewire_can_update_permission_settings()
    {
        Livewire::actingAs($this->owner)
            ->test(SystemAccess::class)
            ->call('selectPermission', 'mgmt_positions')
            ->set('allowedRoles.employee', 'full')
            ->call('saveSettings')
            ->assertHasNoErrors();

        // Check DB
        $permission = Permission::where('menu_key', 'mgmt_positions')->first();
        $this->assertArrayHasKey('employee', $permission->allowed_roles);
        $this->assertEquals('full', $permission->allowed_roles['employee']);

        // Now, the employee should be able to access the page!
        $response = $this->actingAs($this->employeeUser)->get('/owner/positions');
        $response->assertStatus(200);
    }

    public function test_special_user_override_allows_access()
    {
        // Add employee ID to allowed_users override for mgmt_outlets
        Livewire::actingAs($this->owner)
            ->test(SystemAccess::class)
            ->call('selectPermission', 'mgmt_outlets')
            ->call('addUserOverride', $this->employeeUser->id)
            ->set('allowedUsers.' . $this->employeeUser->id, 'full')
            ->call('saveSettings')
            ->assertHasNoErrors();

        // Check DB
        $permission = Permission::where('menu_key', 'mgmt_outlets')->first();
        $this->assertArrayHasKey($this->employeeUser->id, $permission->allowed_users);
        $this->assertEquals('full', $permission->allowed_users[$this->employeeUser->id]);

        // Employee can access outlets page now
        $response = $this->actingAs($this->employeeUser)->get('/owner/outlets');
        $response->assertStatus(200);
    }
}
