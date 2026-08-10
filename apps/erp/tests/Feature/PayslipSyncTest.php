<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Outlet;
use App\Models\Attendance;
use Carbon\Carbon;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * PayslipSyncTest
 *
 * Memastikan modul Gaji Digital (PayslipArchive) menampilkan label status
 * yang tepat untuk setiap kombinasi approval_status × attendance status.
 * Bug utama yang dikunci: tier2_approved tidak boleh PERNAH menampilkan
 * label "Menunggu Persetujuan".
 */
class PayslipSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'employee']);
        $position   = Position::create([
            'title'          => 'Staff Test',
            'base_salary'    => 3000000,
            'meal_allw'      => 200000,
            'transport_allw' => 100000,
        ]);
        $outlet = Outlet::create([
            'code'    => 'TST01',
            'name'    => 'Outlet Test',
            'address' => 'Test',
        ]);
        $this->employee = Employee::create([
            'user_id'           => $this->user->id,
            'employee_code'     => 'T001',
            'position_id'       => $position->id,
            'outlet_id'         => $outlet->id,
            'nik'               => '9999999999',
            'npwp'              => '9999999999',
            'bank_acc'          => '999999',
            'phone_number'      => '0811111111',
            'emergency_contact' => '0822222222',
            'employment_status' => 'PKWT',
            'join_date'         => '2026-01-01',
        ]);
    }

    private function makeAttendance(string $status, string $approvalStatus): Attendance
    {
        return Attendance::create([
            'employee_id'     => $this->employee->id,
            'outlet_id'       => $this->employee->outlet_id,
            'shift_name'      => 'Shift Pagi',
            'clock_in'        => Carbon::create(2026, 6, 15, 8, 5),
            'clock_out'       => Carbon::create(2026, 6, 15, 17, 0),
            'status'          => $status,
            'approval_status' => $approvalStatus,
        ]);
    }

    /** Ambil data hari dari calendarDays berdasarkan tanggal */
    private function getDayStatus(string $date, int $month = 6, int $year = 2026): ?array
    {
        $component = Livewire::actingAs($this->user)
            ->test(\App\Livewire\Employee\PayslipArchive::class)
            ->set('selectedMonth', $month)
            ->set('selectedYear', $year);

        $salary       = $component->get('realtimeSalary');
        $calendarDays = $salary['calendarDays'] ?? [];

        return collect($calendarDays)->first(
            fn($d) => Carbon::parse($d['date'])->format('Y-m-d') === $date
        );
    }

    // ─── tier2_approved TIDAK BOLEH PERNAH "Menunggu" ─────────────────────

    /** Hadir + tier2_approved → harus tampil sebagai Hadir (Disetujui), bukan Menunggu */
    public function test_present_tier2_approved_is_not_pending(): void
    {
        $this->makeAttendance('present', 'tier2_approved');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day, "Harus ada entry untuk tanggal 2026-06-15");
        $this->assertNotEquals('pending', $day['status'], "Status tidak boleh 'pending' saat approval_status adalah tier2_approved.");
        $this->assertEquals('present', $day['status']);
        $this->assertTrue($day['paid']);
    }

    /** Lupa Absen + tier2_approved → tampil Lupa Absen (Disetujui), paid = true */
    public function test_forgot_tier2_approved_is_approved_and_paid(): void
    {
        $this->makeAttendance('forgot', 'tier2_approved');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day);
        $this->assertNotEquals('pending', $day['status']);
        $this->assertEquals('forgot_approved', $day['status']);
        $this->assertTrue($day['paid']);
    }

    /** Dayoff + tier2_approved → paid = false, bukan Menunggu */
    public function test_dayoff_tier2_approved_is_not_pending_and_not_paid(): void
    {
        $this->makeAttendance('dayoff', 'tier2_approved');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day);
        $this->assertNotEquals('pending', $day['status']);
        $this->assertEquals('dayoff', $day['status']);
        $this->assertFalse($day['paid']);
    }

    /** Sakit + tier2_approved → paid = true */
    public function test_sick_tier2_approved_is_paid(): void
    {
        $this->makeAttendance('sick', 'tier2_approved');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day);
        $this->assertNotEquals('pending', $day['status']);
        $this->assertEquals('sick_approved', $day['status']);
        $this->assertTrue($day['paid']);
    }

    // ─── STATUS MENUNGGU YANG BENAR ────────────────────────────────────────

    /** Hadir + pending → tampil Menunggu Persetujuan (ini yang benar) */
    public function test_present_pending_is_shown_as_pending(): void
    {
        $this->makeAttendance('present', 'pending');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day);
        $this->assertEquals('pending', $day['status']);
        $this->assertFalse($day['paid']);
    }

    /** Hadir + tier1_approved → tampil Disetujui Manager (Menunggu Owner) */
    public function test_present_tier1_approved_shows_waiting_owner(): void
    {
        $this->makeAttendance('present', 'tier1_approved');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day);
        $this->assertEquals('tier1_pending', $day['status']);
        $this->assertFalse($day['paid']);
    }

    // ─── DITOLAK ───────────────────────────────────────────────────────────

    /** Hadir + rejected → paid = false */
    public function test_present_rejected_is_not_paid(): void
    {
        $this->makeAttendance('present', 'rejected');

        $day = $this->getDayStatus('2026-06-15');

        $this->assertNotNull($day);
        $this->assertEquals('rejected', $day['status']);
        $this->assertFalse($day['paid']);
    }
}
