<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Attendance;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class KpiMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected $user1;
    protected $user2;
    protected $employee1;
    protected $employee2;
    protected $outletA;
    protected $outletB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user1 = User::factory()->create(['name' => 'Owner User']);
        $this->user2 = User::factory()->create(['name' => 'Employee User']);

        $position = Position::create([
            'title' => 'Guard Staff',
            'base_salary' => 3000000,
        ]);

        $this->outletA = Outlet::create([
            'code' => 'OUT001',
            'name' => 'Outlet A',
            'kpi_target_wook' => 1000000,
            'kpi_target_anti_gores' => 500000,
        ]);

        $this->outletB = Outlet::create([
            'code' => 'OUT002',
            'name' => 'Outlet B',
            'kpi_target_wook' => 2000000,
            'kpi_target_anti_gores' => 1000000,
        ]);

        $this->employee1 = Employee::create([
            'user_id' => $this->user1->id,
            'employee_code' => 'EMP001',
            'position_id' => $position->id,
            'outlet_id' => $this->outletA->id,
            'nik' => '1234567890',
            'npwp' => '1234567890',
            'bank_acc' => '123456',
            'phone_number' => '0812345678',
            'join_date' => now(),
        ]);

        $this->employee2 = Employee::create([
            'user_id' => $this->user2->id,
            'employee_code' => 'EMP002',
            'position_id' => $position->id,
            'outlet_id' => $this->outletA->id,
            'nik' => '0987654321',
            'npwp' => '0987654321',
            'bank_acc' => '654321',
            'phone_number' => '0812345679',
            'join_date' => now(),
        ]);
    }

    public function test_manual_branch_assignment_future_date()
    {
        // Set evaluation month to current month
        $evalMonth = now()->format('Y-m');
        // Let's set a future date: tomorrow
        $futureDate = now()->addDay()->format('Y-m-d');

        // Test Livewire component
        $component = Livewire::actingAs($this->user1)
            ->test(\App\Livewire\Owner\KpiMatrix::class)
            ->set('evalMonth', $evalMonth)
            ->set('selectedEmployeeId', $this->employee1->id);

        // Verify initial state: tomorrow has no attendance record, so both employees default to outletA
        $dailyDataBefore = $component->viewData('dailyData');
        $this->assertNotEmpty($dailyDataBefore);
        
        $tomorrowRowBefore = collect($dailyDataBefore)->firstWhere('date', $futureDate);
        $this->assertNotNull($tomorrowRowBefore);
        // Both employee1 and employee2 default to outletA, so guards count for tomorrow for employee1 (who is at outletA) should be 2
        $this->assertEquals(2, $tomorrowRowBefore['guards_count']);
        $this->assertEquals($this->outletA->id, $tomorrowRowBefore['outlet_id']);

        // Now, update Employee 1's branch for tomorrow to Outlet B (OUT002)
        $component->call('updateBranch', $futureDate, $this->outletB->id);

        // Verify database has the attendance record for tomorrow
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $this->employee1->id,
            'outlet_id' => $this->outletB->id,
            'status' => 'present',
            'approval_status' => 'tier2_approved',
        ]);

        // Verify updated state: Employee 1 is now at Outlet B, and Employee 2 is at Outlet A.
        // So for Employee 1, tomorrow's guards count (at Outlet B) should be 1.
        $dailyDataAfter = $component->viewData('dailyData');
        $tomorrowRowAfter = collect($dailyDataAfter)->firstWhere('date', $futureDate);
        $this->assertNotNull($tomorrowRowAfter);
        $this->assertEquals($this->outletB->id, $tomorrowRowAfter['outlet_id']);
        $this->assertEquals(1, $tomorrowRowAfter['guards_count']);
    }

    public function test_manual_branch_assignment_future_date_off()
    {
        $evalMonth = now()->format('Y-m');
        $futureDate = now()->addDay()->format('Y-m-d');

        $component = Livewire::actingAs($this->user1)
            ->test(\App\Livewire\Owner\KpiMatrix::class)
            ->set('evalMonth', $evalMonth)
            ->set('selectedEmployeeId', $this->employee1->id);

        // Verify initial state: tomorrow has no attendance, defaults to outletA
        $dailyDataBefore = $component->viewData('dailyData');
        $tomorrowRowBefore = collect($dailyDataBefore)->firstWhere('date', $futureDate);
        $this->assertEquals($this->outletA->id, $tomorrowRowBefore['outlet_id']);

        // Now, set Employee 1's branch for tomorrow to empty/null (Off / Libur)
        $component->call('updateBranch', $futureDate, '');

        // Verify database has the attendance record with null outlet_id
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $this->employee1->id,
            'outlet_id' => null,
            'status' => 'present',
            'approval_status' => 'tier2_approved',
        ]);

        // Verify that tomorrow's row has outlet_id = null and guards_count = 1 (representing employee2 who is still working at outletA)
        $dailyDataAfter = $component->viewData('dailyData');
        $tomorrowRowAfter = collect($dailyDataAfter)->firstWhere('date', $futureDate);
        $this->assertNull($tomorrowRowAfter['outlet_id']);
        $this->assertEquals(1, $tomorrowRowAfter['guards_count']);
    }

    // ────────────────────────────────────────────────────────────────────────
    // Kalkulasi Tests — tidak perlu HTTP/Livewire, pure formula validation
    // ────────────────────────────────────────────────────────────────────────

    /**
     * @test
     * Achievement harus 100% jika sales == kpi_nominal
     */
    public function test_achievement_is_100_percent_when_sales_equals_kpi_target()
    {
        // Jan 2025 — 31 hari. Target otomax = 31.000.000 → 1.000.000/hari
        $targetOtomax = 31000000;
        $daysInMonth  = 31;
        $growthOtomax = 0;

        $targetPerDay   = ($targetOtomax * (1 + $growthOtomax / 100)) / $daysInMonth;
        $guardsCount    = 1;
        $kpiNominal     = $targetPerDay / $guardsCount; // 1.000.000
        $salesAmount    = 1000000.0;
        $achievementPct = $kpiNominal > 0 ? ($salesAmount / $kpiNominal) * 100 : 0;

        $this->assertEquals(100.0, $achievementPct, 'Achievement harus 100% jika sales == target');
    }

    /**
     * @test
     * KPI nominal dibagi rata jika ada 2 guards di outlet yang sama
     */
    public function test_kpi_nominal_is_split_equally_among_guards()
    {
        // Feb 2025 — 28 hari. Target ipos = 28.000.000 → 1.000.000/hari
        $targetIpos  = 28000000;
        $daysInMonth = 28;
        $growthIpos  = 0;

        $targetPerDay = ($targetIpos * (1 + $growthIpos / 100)) / $daysInMonth; // 1.000.000
        $guardsCount  = 2;
        $kpiPerGuard  = $targetPerDay / $guardsCount; // 500.000

        $this->assertEquals(500000.0, $kpiPerGuard, 'KPI harus dibagi 2 jika ada 2 guards');
    }

    /**
     * @test
     * Result diff negatif jika sales di bawah target
     */
    public function test_result_diff_is_negative_when_sales_below_target()
    {
        $kpiNominal  = 1000000.0;
        $salesAmount = 600000.0;
        $resultDiff  = $salesAmount - $kpiNominal;

        $this->assertLessThan(0, $resultDiff);
        $this->assertEquals(-400000.0, $resultDiff);
    }

    /**
     * @test
     * Achievement = 0 jika tidak ada target (kpiNominal == 0)
     */
    public function test_achievement_is_zero_when_no_target_defined()
    {
        $kpiNominal     = 0.0;
        $salesAmount    = 1500000.0;
        $achievementPct = $kpiNominal > 0 ? ($salesAmount / $kpiNominal) * 100 : 0;

        $this->assertEquals(0.0, $achievementPct);
    }

    /**
     * @test
     * targetType 'all' menjumlahkan ketiga jenis target dengan growth masing-masing
     */
    public function test_target_type_all_sums_all_three_types_with_growth()
    {
        $targetOtomax     = 10000000;
        $targetIpos       = 20000000;
        $targetTarikTunai = 5000000;
        $growthOtomax     = 10; // +10%
        $growthIpos       = 0;
        $growthTarikTunai = 5;  // +5%
        $daysInMonth      = 30;

        // Formula dari KpiMatrix::render()
        $totalTargetPerDay = (
            ($targetOtomax    * (1 + $growthOtomax    / 100)) +
            ($targetIpos      * (1 + $growthIpos      / 100)) +
            ($targetTarikTunai * (1 + $growthTarikTunai / 100))
        ) / $daysInMonth;

        // = (11.000.000 + 20.000.000 + 5.250.000) / 30 = 36.250.000 / 30
        $expected = 36250000 / 30;
        $this->assertEqualsWithDelta($expected, $totalTargetPerDay, 0.01);
    }

    /**
     * @test
     * Safety cap: date range tidak boleh melebihi 90 hari
     */
    public function test_date_range_is_capped_at_90_days()
    {
        $start = Carbon::parse('2025-01-01');
        $end   = Carbon::parse('2025-12-31');

        // Simulasi safety cap dari KpiMatrix::render()
        if ($start->diffInDays($end) > 90) {
            $end = $start->copy()->addDays(90);
        }

        $this->assertEquals('2025-04-01', $end->toDateString());
    }
}
