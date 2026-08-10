<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Livewire\Livewire;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProfileDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/profile');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_profile()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/profile');
        $response->assertStatus(200);
        $response->assertSeeLivewire('profile-details');
    }

    public function test_user_can_change_password_with_valid_credentials()
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\ProfileDetails::class)
            ->set('currentPassword', 'password123')
            ->set('newPassword', 'newpassword456')
            ->set('newPasswordConfirmation', 'newpassword456')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('newpassword456', $user->fresh()->password));
    }

    public function test_user_cannot_change_password_with_wrong_current_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\ProfileDetails::class)
            ->set('currentPassword', 'wrongpassword')
            ->set('newPassword', 'newpassword456')
            ->set('newPasswordConfirmation', 'newpassword456')
            ->call('changePassword')
            ->assertHasErrors(['currentPassword']);

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_user_cannot_change_password_with_mismatching_confirmation()
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        Livewire::actingAs($user)
            ->test(\App\Livewire\ProfileDetails::class)
            ->set('currentPassword', 'password123')
            ->set('newPassword', 'newpassword456')
            ->set('newPasswordConfirmation', 'different')
            ->call('changePassword')
            ->assertHasErrors(['newPasswordConfirmation']);
    }
}
