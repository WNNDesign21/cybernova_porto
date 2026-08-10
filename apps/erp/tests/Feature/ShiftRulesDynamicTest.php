<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Shift;
use App\Models\User;
use App\Helpers\ShiftHelper;
use Livewire\Livewire;
use App\Livewire\Owner\ShiftManagement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ShiftRulesDynamicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Clear cache before each test
        Cache::forget('all_shifts');
    }

    public function test_shift_helper_dynamic_filtering(): void
    {
        // 1. Setup mock/test shifts
        Shift::query()->delete(); // clear current shifts in transaction

        $officeShift = Shift::create([
            'shift_name' => 'Office Shift Test',
            'schedule_in' => '08:00',
            'schedule_out' => '17:00',
            'max_overtime' => 0,
            'is_office' => true,
            'is_global_store' => false,
            'allowed_outlets' => null,
        ]);

        $globalShift = Shift::create([
            'shift_name' => 'Store Shift Global Test',
            'schedule_in' => '07:00',
            'schedule_out' => '16:00',
            'max_overtime' => 0,
            'is_office' => false,
            'is_global_store' => true,
            'allowed_outlets' => null,
        ]);

        $specialShift = Shift::create([
            'shift_name' => 'Store Shift Special Test',
            'schedule_in' => '08:00',
            'schedule_out' => '17:00',
            'max_overtime' => 3,
            'is_office' => false,
            'is_global_store' => false,
            'allowed_outlets' => 'CAB51,CAB56',
        ]);

        $holidayShift = Shift::create([
            'shift_name' => 'National Holiday',
            'schedule_in' => '00:00',
            'schedule_out' => '00:00',
            'max_overtime' => 0,
            'is_office' => false,
            'is_global_store' => true,
            'allowed_outlets' => null,
        ]);

        $dayoffShift = Shift::create([
            'shift_name' => 'dayoff',
            'schedule_in' => '00:00',
            'schedule_out' => '00:00',
            'max_overtime' => 0,
            'is_office' => false,
            'is_global_store' => true,
            'allowed_outlets' => null,
        ]);

        Cache::forget('all_shifts');

        // Test Case A: OFFICE outlet
        $officeShifts = ShiftHelper::getShiftsForOutlet('OFFICE');
        $this->assertArrayHasKey('Office Shift Test', $officeShifts);
        $this->assertArrayHasKey('National Holiday', $officeShifts);
        $this->assertArrayHasKey('dayoff', $officeShifts);
        $this->assertArrayNotHasKey('Store Shift Global Test', $officeShifts);
        $this->assertArrayNotHasKey('Store Shift Special Test', $officeShifts);

        // Test Case B: Outlet with special shifts (CAB51)
        $cab51Shifts = ShiftHelper::getShiftsForOutlet('CAB51');
        $this->assertArrayHasKey('Store Shift Special Test', $cab51Shifts);
        $this->assertArrayHasKey('National Holiday', $cab51Shifts);
        $this->assertArrayHasKey('dayoff', $cab51Shifts);
        $this->assertArrayNotHasKey('Store Shift Global Test', $cab51Shifts);
        $this->assertArrayNotHasKey('Office Shift Test', $cab51Shifts);

        // Test Case C: General outlet without special shifts (CAB01)
        $cab01Shifts = ShiftHelper::getShiftsForOutlet('CAB01');
        $this->assertArrayHasKey('Store Shift Global Test', $cab01Shifts);
        $this->assertArrayHasKey('National Holiday', $cab01Shifts);
        $this->assertArrayHasKey('dayoff', $cab01Shifts);
        $this->assertArrayNotHasKey('Store Shift Special Test', $cab01Shifts);
        $this->assertArrayNotHasKey('Office Shift Test', $cab01Shifts);
    }

    public function test_shift_management_livewire_component(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner);

        // Test creation of new shift via Livewire component
        Livewire::test(ShiftManagement::class)
            ->set('shift_name', 'Test Livewire Shift')
            ->set('description', 'Test Description')
            ->set('schedule_in', '09:00')
            ->set('schedule_out', '18:00')
            ->set('max_overtime', 5)
            ->set('is_office', false)
            ->set('is_global_store' , false)
            ->set('allowed_outlets', 'CAB05,CAB08')
            ->call('save')
            ->assertHasNoErrors();

        $shift = Shift::where('shift_name', 'Test Livewire Shift')->first();
        $this->assertNotNull($shift);
        $this->assertFalse($shift->is_office);
        $this->assertFalse($shift->is_global_store);
        $this->assertEquals('CAB05,CAB08', $shift->allowed_outlets);

        // Test editing shift via Livewire component
        Livewire::test(ShiftManagement::class)
            ->call('edit', $shift->id)
            ->assertSet('shift_name', 'Test Livewire Shift')
            ->assertSet('is_office', false)
            ->assertSet('is_global_store', false)
            ->assertSet('allowed_outlets', 'CAB05,CAB08')
            ->set('allowed_outlets', 'CAB05,CAB08,CAB09')
            ->set('is_office', true)
            ->call('save')
            ->assertHasNoErrors();

        $shift->refresh();
        $this->assertTrue($shift->is_office);
        $this->assertEquals('CAB05,CAB08,CAB09', $shift->allowed_outlets);
    }
}
