<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Helpers\ShiftHelper;
use Illuminate\Support\Facades\Cache;

/**
 * AttendanceLateRulesTest
 *
 * Mengunci aturan batas toleransi keterlambatan dan pengecualian status
 * agar tidak pernah rusak kembali saat ada perubahan kode di masa depan.
 *
 * Menggunakan partial mock cache agar tidak bergantung pada database.
 */
class AttendanceLateRulesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Inject fake shift data ke cache agar tidak butuh DB
        Cache::put('all_shifts', [
            'shift pagi' => ['in' => '08:00', 'out' => '17:00'],
            'shift siang' => ['in' => '12:00', 'out' => '21:00'],
            'dayoff'      => ['in' => '00:00', 'out' => '00:00'],
        ], now()->addMinutes(5));
    }

    protected function tearDown(): void
    {
        Cache::forget('all_shifts');
        parent::tearDown();
    }

    // ─── TOLERANSI 10 MENIT ────────────────────────────────────────────────

    /** Masuk tepat waktu → tidak terlambat */
    public function test_on_time_clock_in_is_not_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 08:00:00', 'present');
        $this->assertEquals(0, $minutes);
    }

    /** Masuk 10 menit = tepat di batas toleransi → tidak terlambat */
    public function test_10_minutes_late_is_within_tolerance(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 08:10:00', 'present');
        $this->assertEquals(0, $minutes);
    }

    /** Masuk 11 menit = 1 menit lewat toleransi → dihitung terlambat */
    public function test_11_minutes_late_exceeds_tolerance(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 08:11:00', 'present');
        $this->assertGreaterThan(0, $minutes);
        $this->assertEquals(11, $minutes);
    }

    /** Masuk 1 jam lebih → dihitung terlambat dengan nilai penuh */
    public function test_60_minutes_late_is_fully_counted(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 09:00:00', 'present');
        $this->assertEquals(60, $minutes);
    }

    // ─── STATUS DAYOFF ─────────────────────────────────────────────────────

    /** Status dayoff jam 09:00 → tidak terlambat */
    public function test_dayoff_status_at_9am_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 09:00:00', 'dayoff');
        $this->assertEquals(0, $minutes);
    }

    /** Status dayoff jam 23:59 → tidak terlambat */
    public function test_dayoff_status_at_midnight_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 23:59:00', 'dayoff');
        $this->assertEquals(0, $minutes);
    }

    /** Shift dayoff dengan clock_in tengah malam → tidak terlambat */
    public function test_dayoff_shift_name_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('dayoff', '2026-06-01 12:00:00', 'present');
        $this->assertEquals(0, $minutes);
    }

    // ─── STATUS SAKIT ──────────────────────────────────────────────────────

    /** Status sick jam 14:00 → tidak terlambat */
    public function test_sick_status_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 14:00:00', 'sick');
        $this->assertEquals(0, $minutes);
    }

    // ─── STATUS IZIN / LEAVE ───────────────────────────────────────────────

    /** Status leave jam 15:00 → tidak terlambat */
    public function test_leave_status_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 15:00:00', 'leave');
        $this->assertEquals(0, $minutes);
    }

    // ─── STATUS LUPA ABSEN ─────────────────────────────────────────────────

    /** Status forgot → tidak terlambat */
    public function test_forgot_status_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 10:00:00', 'forgot');
        $this->assertEquals(0, $minutes);
    }

    // ─── NATIONAL HOLIDAY ──────────────────────────────────────────────────

    /** Status national_holiday jam berapapun → tidak terlambat */
    public function test_national_holiday_status_is_never_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Siang', '2026-06-01 16:00:00', 'national_holiday');
        $this->assertEquals(0, $minutes);
    }

    /** Shift name national holiday / holiday jam berapapun dengan status present → tidak terlambat */
    public function test_national_holiday_shift_name_is_never_late(): void
    {
        $minutes1 = ShiftHelper::getLateMinutes('National Holiday', '2026-06-01 16:00:00', 'present');
        $minutes2 = ShiftHelper::getLateMinutes('Holiday', '2026-06-01 16:00:00', 'present');
        
        $this->assertEquals(0, $minutes1);
        $this->assertEquals(0, $minutes2);
    }

    // ─── SHIFT TIDAK DIKENAL ───────────────────────────────────────────────

    /** Shift tidak ada di database → selalu 0 (aman) */
    public function test_unknown_shift_name_returns_zero(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Tidak Ada', '2026-06-01 10:00:00', 'present');
        $this->assertEquals(0, $minutes);
    }

    /** Clock_in lebih awal dari jadwal → tidak terlambat */
    public function test_early_clock_in_is_not_late(): void
    {
        $minutes = ShiftHelper::getLateMinutes('Shift Pagi', '2026-06-01 07:30:00', 'present');
        $this->assertEquals(0, $minutes);
    }
}
