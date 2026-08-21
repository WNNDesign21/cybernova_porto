<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Payroll;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PayrollSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $employee;
    protected $payroll1;
    protected $payroll2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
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
        $this->employee = Employee::create([
            'user_id' => $this->user->id,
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

        $this->payroll1 = Payroll::create([
            'employee_id' => $this->employee->id,
            'month' => 6,
            'year' => 2026,
            'base_pay' => 3000000,
            'incentive' => 500000,
            'deduction' => 100000,
            'net_pay' => 3400000,
            'base_snap' => ['base' => 3000000],
        ]);

        $this->payroll2 = Payroll::create([
            'employee_id' => $this->employee->id,
            'month' => 6,
            'year' => 2026,
            'base_pay' => 3000000,
            'incentive' => 400000,
            'deduction' => 50000,
            'net_pay' => 3350000,
            'base_snap' => ['base' => 3000000],
        ]);
    }

    public function test_bulk_delete_selected_payrolls()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Owner\PayrollSystem::class)
            ->set('month', 6)
            ->set('year', 2026)
            ->set('selectedPayrollIds', [$this->payroll1->id])
            ->call('deleteSelectedPayrolls')
            ->assertSet('selectedPayrollIds', []);

        $this->assertDatabaseMissing('payrolls', ['id' => $this->payroll1->id]);
        $this->assertDatabaseHas('payrolls', ['id' => $this->payroll2->id]);
    }

    public function test_delete_all_payrolls()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Owner\PayrollSystem::class)
            ->set('month', 6)
            ->set('year', 2026)
            ->call('deleteAllPayrolls');

        $this->assertDatabaseMissing('payrolls', ['id' => $this->payroll1->id]);
        $this->assertDatabaseMissing('payrolls', ['id' => $this->payroll2->id]);
    }

    public function test_toggle_select_all_page()
    {
        Livewire::actingAs($this->user)
            ->test(\App\Livewire\Owner\PayrollSystem::class)
            ->set('month', 6)
            ->set('year', 2026)
            ->call('toggleSelectAllPage', [$this->payroll1->id, $this->payroll2->id])
            ->assertSet('selectedPayrollIds', [$this->payroll1->id, $this->payroll2->id])
            ->call('toggleSelectAllPage', [$this->payroll1->id, $this->payroll2->id])
            ->assertSet('selectedPayrollIds', []);
    }
}
