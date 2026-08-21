<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\SalesSummary;
use App\Models\Expense;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class FinancialAnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected $ownerUser;
    protected $outlet;
    protected $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerUser = User::factory()->create(['role' => 'owner']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);

        $this->outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
            'target_monthly' => 100000000,
        ]);

        $employeeUser = User::factory()->create(['role' => 'employee']);
        $this->employee = Employee::create([
            'user_id' => $employeeUser->id,
            'employee_code' => 'MS176',
            'position_id' => $position->id,
            'outlet_id' => $this->outlet->id,
            'nik' => '176176',
            'npwp' => '176176',
            'bank_acc' => '176176',
            'phone_number' => '0812345678',
            'join_date' => now(),
        ]);
    }

    public function test_owner_financial_analysis_calculates_correct_data()
    {
        $today = Carbon::today();

        // Create SalesSummary
        SalesSummary::create([
            'date' => $today->toDateString(),
            'employee_id' => $this->employee->id,
            'outlet_id' => $this->outlet->id,
            'total_qty' => 10,
            'total_amount' => 500000,
        ]);

        // Create Expense
        Expense::create([
            'outlet_id' => $this->outlet->id,
            'employee_id' => $this->employee->id,
            'category_id' => 'operasional',
            'amount' => 200000,
            'status' => 'approved',
            'date' => $today->toDateString(),
        ]);

        Livewire::actingAs($this->ownerUser)
            ->test(\App\Livewire\Owner\FinancialAnalysis::class)
            ->assertSet('month', (string) $today->month)
            ->assertSet('year', $today->year)
            ->assertViewHas('totalRevenue', 500000.0)
            ->assertViewHas('totalExpenses', 200000.0);
    }
}
