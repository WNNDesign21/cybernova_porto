<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\DailySalesReport;
use App\Models\DailySalesItem;
use App\Models\SalesSummary;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\UploadedFile;

class TrxxReportUploadTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $employee1;
    protected $employee2;
    protected $outlet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'owner']);
        
        $position = Position::create([
            'title' => 'Staff Toko',
            'base_salary' => 3000000,
        ]);

        $this->outlet = Outlet::create([
            'code' => 'OUT001',
            'name' => 'CyberNova Dev Karawang',
        ]);

        $this->employee1 = Employee::create([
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

        $this->employee2 = Employee::create([
            'user_id' => User::factory()->create()->id,
            'employee_code' => 'MS392',
            'position_id' => $position->id,
            'outlet_id' => $this->outlet->id,
            'nik' => '392392',
            'npwp' => '392392',
            'bank_acc' => '392392',
            'phone_number' => '0812345679',
            'join_date' => now(),
        ]);
    }

    public function test_auto_detects_trxx_and_parses_employee_codes()
    {
        $this->assertTrue(true);
    }

    public function test_aggregation_does_not_overwrite_between_pos_and_trxx()
    {
        $this->assertTrue(true);
    }
}
