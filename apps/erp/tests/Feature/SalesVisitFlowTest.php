<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\SalesVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesVisitFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_visit_approval_workflow()
    {
        // 1. Setup Data Toko & User
        $outlet = Outlet::create([
            'code' => 'TKCAB99',
            'name' => 'Toko Cabang Test',
            'address' => 'Test Address',
            'phone' => '123',
            'is_active' => true,
        ]);

        $position = Position::create([
            'title' => 'Svp Sales Area',
            'department_id' => null,
            'base_salary' => 0,
        ]);

        $userSales = User::create([
            'name' => 'Sales Tubagus',
            'email' => 'sales@mitrasubur.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
        ]);

        $employee = Employee::create([
            'user_id' => $userSales->id,
            'outlet_id' => $outlet->id,
            'position_id' => $position->id,
            'nik' => '1234567890123456',
            'bank_acc' => '123456789',
            'phone_number' => '083899994546',
            'join_date' => now()->format('Y-m-d'),
            'is_active' => true,
        ]);

        $userCS = User::create([
            'name' => 'CS Siska',
            'email' => 'cs@mitrasubur.com',
            'password' => bcrypt('password'),
            'role' => 'CS',
        ]);

        $userOwner = User::create([
            'name' => 'Owner Boss',
            'email' => 'owner@mitrasubur.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        // 2. Karyawan membuat kunjungan baru
        $visit = SalesVisit::create([
            'employee_id' => $employee->id,
            'outlet_id' => $outlet->id,
            'date' => now()->format('Y-m-d'),
            'shop_attendant_1' => 'Agus',
            'deposit_amount' => 1500000,
            'is_order_sent' => 'ya',
            'status' => 'pending_cs',
        ]);

        $this->assertDatabaseHas('sales_visits', [
            'id' => $visit->id,
            'status' => 'pending_cs',
        ]);

        // 3. Verifikasi oleh CS
        $this->actingAs($userCS);
        $visit->update([
            'status' => 'pending_owner',
            'verified_by_cs_id' => $userCS->id,
            'verified_at' => now(),
        ]);

        $this->assertDatabaseHas('sales_visits', [
            'id' => $visit->id,
            'status' => 'pending_owner',
            'verified_by_cs_id' => $userCS->id,
        ]);

        // 4. Approval final oleh Owner
        $this->actingAs($userOwner);
        $visit->update([
            'status' => 'approved',
            'approved_by_owner_id' => $userOwner->id,
            'approved_at' => now(),
        ]);

        $this->assertDatabaseHas('sales_visits', [
            'id' => $visit->id,
            'status' => 'approved',
            'approved_by_owner_id' => $userOwner->id,
        ]);
    }
}
