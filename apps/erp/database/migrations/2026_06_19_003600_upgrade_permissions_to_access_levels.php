<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update all permissions from sequential array representation to key-value (object) format
        $permissions = DB::table('permissions')->get();
        foreach ($permissions as $p) {
            $roles = json_decode($p->allowed_roles ?: '[]', true);
            $positions = json_decode($p->allowed_positions ?: '[]', true);
            $users = json_decode($p->allowed_users ?: '[]', true);
            
            // Convert simple list array to associative mapping where default access is "full"
            if (is_array($roles) && (empty($roles) || array_is_list($roles))) {
                $newRoles = [];
                foreach ($roles as $r) {
                    $newRoles[$r] = 'full';
                }
                $roles = $newRoles;
            }
            if (is_array($positions) && (empty($positions) || array_is_list($positions))) {
                $newPositions = [];
                foreach ($positions as $posId) {
                    $newPositions[$posId] = 'full';
                }
                $positions = $newPositions;
            }
            if (is_array($users) && (empty($users) || array_is_list($users))) {
                $newUsers = [];
                foreach ($users as $uId) {
                    $newUsers[$uId] = 'full';
                }
                $users = $newUsers;
            }
            
            DB::table('permissions')->where('id', $p->id)->update([
                'allowed_roles' => json_encode($roles),
                'allowed_positions' => json_encode($positions),
                'allowed_users' => json_encode($users),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back from key-value (object) format to simple sequential array representation
        $permissions = DB::table('permissions')->get();
        foreach ($permissions as $p) {
            $roles = json_decode($p->allowed_roles ?: '[]', true);
            $positions = json_decode($p->allowed_positions ?: '[]', true);
            $users = json_decode($p->allowed_users ?: '[]', true);
            
            if (is_array($roles) && !array_is_list($roles)) {
                $roles = array_keys($roles);
            }
            if (is_array($positions) && !array_is_list($positions)) {
                $positions = array_keys($positions);
            }
            if (is_array($users) && !array_is_list($users)) {
                $users = array_keys($users);
            }
            
            DB::table('permissions')->where('id', $p->id)->update([
                'allowed_roles' => json_encode($roles),
                'allowed_positions' => json_encode($positions),
                'allowed_users' => json_encode($users),
            ]);
        }
    }
};
