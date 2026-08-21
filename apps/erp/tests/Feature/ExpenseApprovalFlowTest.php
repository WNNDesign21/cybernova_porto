<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Expense;
use App\Livewire\Manager\ExpenseApproval as ManagerExpenseApproval;
use App\Livewire\Owner\ExpenseApproval as OwnerExpenseApproval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class ExpenseApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $adminSaldoUser;
    protected $regularManagerUser;
    protected $ownerUser;
    protected $outlet;
    protected $expense;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outlet = Outlet::create([
            'code' => 'CAB01',
            'name' => 'CyberNova Dev Cabang 1',
            'status' => 'active',
        ]);

        $adminPosition = Position::create([
            'title' => 'ADMIN SALDO',
            'base_salary' => '5000000',
        ]);

        \App\Models\Permission::updateOrCreate(
            ['menu_key' => 'approvals_expense'],
            [
                'menu_name' => 'Approvals Biaya',
                'category' => 'financial',
                'allowed_roles' => [],
                'allowed_positions' => [$adminPosition->id => 'full'],
                'allowed_users' => [],
            ]
        );

        $managerPosition = Position::create([
            'title' => 'Manager Sales',
            'base_salary' => '8000000',
        ]);

        // Create Admin Saldo
        $this->adminSaldoUser = User::factory()->create([
            'role' => 'manager',
        ]);
        Employee::create([
            'user_id' => $this->adminSaldoUser->id,
            'outlet_id' => $this->outlet->id,
            'position_id' => $adminPosition->id,
            'nik' => '1111111111',
            'join_date' => now(),
            'employment_status' => 'permanent',
            'is_active' => true,
        ]);

        // Create regular Manager
        $this->regularManagerUser = User::factory()->create([
            'role' => 'manager',
        ]);
        Employee::create([
            'user_id' => $this->regularManagerUser->id,
            'outlet_id' => $this->outlet->id,
            'position_id' => $managerPosition->id,
            'nik' => '2222222222',
            'join_date' => now(),
            'employment_status' => 'permanent',
            'is_active' => true,
        ]);

        // Create Owner
        $this->ownerUser = User::factory()->create([
            'role' => 'owner',
        ]);

        // Create a pending expense
        $this->expense = Expense::create([
            'outlet_id' => $this->outlet->id,
            'employee_id' => $this->adminSaldoUser->employee->id,
            'category_id' => 'Operasional',
            'amount' => 150000,
            'description' => 'Beli ATK Kantor',
            'date' => now()->format('Y-m-d'),
            'payment_method' => 'TKCAB01',
            'cost_center' => 'CAB01',
            'brand_code' => 'MS01',
            'category_code' => 'CAT01',
            'status' => 'pending',
        ]);
    }

    public function test_admin_saldo_can_access_first_stage_approval_page()
    {
        $response = $this->actingAs($this->adminSaldoUser)->get('/manager/approvals');
        $response->assertStatus(200);
        $response->assertSeeLivewire('manager.expense-approval');
    }

    public function test_non_admin_saldo_cannot_access_first_stage_approval_page()
    {
        // Try as regular manager
        $response = $this->actingAs($this->regularManagerUser)->get('/manager/approvals');
        $response->assertStatus(403);

        // Try as owner
        $response = $this->actingAs($this->ownerUser)->get('/manager/approvals');
        $response->assertStatus(403);
    }

    public function test_admin_saldo_can_approve_expense_to_second_stage()
    {
        Livewire::actingAs($this->adminSaldoUser)
            ->test(ManagerExpenseApproval::class)
            ->call('approve', $this->expense->id)
            ->assertHasNoErrors();

        $this->assertEquals('manager_approved', $this->expense->fresh()->status);
    }

    public function test_owner_can_approve_second_stage_expense_to_final_approved()
    {
        // Advance expense to stage 2 (ready for owner approval)
        $this->expense->update(['status' => 'paid']);

        Livewire::actingAs($this->ownerUser)
            ->test(OwnerExpenseApproval::class)
            ->call('approveSingle', $this->expense->id)
            ->assertHasNoErrors();

        $this->assertEquals('approved', $this->expense->fresh()->status);
    }
}
