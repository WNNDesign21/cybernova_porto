<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\SalesSummary;
use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class EmployeeDashboardSalesTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $employee;
    protected $outlet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'employee']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);

        $this->outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
            'target_monthly' => 100000000,
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->user->id,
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

    public function test_employee_dashboard_aggregates_sales_summary_data()
    {
        $today = Carbon::today();

        // Create uploaded sales summary for today
        SalesSummary::create([
            'date' => $today->toDateString(),
            'employee_id' => $this->employee->id,
            'outlet_id' => $this->outlet->id,
            'total_qty' => 5,
            'total_amount' => 150000,
        ]);

        // Create daily sales report and items
        $report = DailySalesReport::create([
            'outlet_id' => $this->outlet->id,
            'date' => $today->toDateString(),
            'status' => 'approved',
            'filename' => 'dummy_report.xlsx',
        ]);

        DailySalesItem::create([
            'daily_sales_report_id' => $report->id,
            'sales_code' => 'MS176',
            'sales_name' => 'Staff',
            'item_name' => 'Kopi Susu',
            'type' => 'retail',
            'category' => 'Minuman',
            'quantity' => 5,
            'amount' => 150000,
        ]);

        $daysCount = Carbon::today()->diffInDays(Carbon::now()->startOfMonth(), true) + 1;
        $expectedChartSales = array_fill(0, $daysCount, 0.0);
        $expectedChartSales[$daysCount - 1] = 150000.0;

        // Test Livewire component
        Livewire::actingAs($this->user)
            ->test('employee.dashboard')
            ->call('loadData')
            ->assertSet('todaySales', 150000.0)
            ->assertSet('mtdSales', 150000.0)
            ->assertSet('mtdTransactions', 5)
            ->assertSet('outletCurrentSales', 150000.0)
            ->assertSet('chartSales', $expectedChartSales)
            ->assertCount('personalSalesItems', 1)
            ->set('searchItem', 'Kopi')
            ->assertCount('personalSalesItems', 1)
            ->set('searchItem', 'NonExistent')
            ->assertCount('personalSalesItems', 0);
    }
}
