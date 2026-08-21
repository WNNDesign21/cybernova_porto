<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PayslipArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_payslip_archive_period_selection()
    {
        $user = User::factory()->create();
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
            'user_id' => $user->id,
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

        Livewire::actingAs($user)
            ->test(\App\Livewire\Employee\PayslipArchive::class)
            ->set('selectedMonth', 5)
            ->set('selectedYear', 2026)
            ->assertHasNoErrors();
    }

    public function test_custom_salary_in_payslip_calculation()
    {
        $user = User::factory()->create();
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
            'user_id' => $user->id,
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
            'custom_salary' => 5000000, // custom salary
        ]);

        $component = Livewire::actingAs($user)
            ->test(\App\Livewire\Employee\PayslipArchive::class);
            
        $realtimeSalary = $component->get('realtimeSalary');
        
        $this->assertEquals(5000000, $realtimeSalary['baseSalary']);
    }
}
