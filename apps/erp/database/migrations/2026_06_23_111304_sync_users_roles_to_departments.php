<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Gunakan raw DB query agar aman saat test (menghindari kolom yg belum ada)
        if (!\Schema::hasTable('users') || !\Schema::hasTable('employees')) {
            return;
        }

        $users = \DB::table('users')
            ->join('employees', 'users.id', '=', 'employees.user_id')
            ->join('positions', 'employees.position_id', '=', 'positions.id')
            ->leftJoin('departments', 'positions.department_id', '=', 'departments.id')
            ->where('users.role', '!=', 'owner')
            ->select('users.id', 'departments.name as dept_name')
            ->get();

        foreach ($users as $u) {
            \DB::table('users')->where('id', $u->id)->update([
                'role' => $u->dept_name ?: 'DEP CREW STORE',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverting would restore owner/manager/employee roles
        $users = \App\Models\User::all();
        foreach ($users as $u) {
            if ($u->role === 'owner') {
                continue;
            }
            $u->role = 'employee';
            $u->save();
        }
    }
};
