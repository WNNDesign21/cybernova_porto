<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Livewire\ProfileDetails;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class ProfilePhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_profile_photo()
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $photo = UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg');

        Livewire::actingAs($user)
            ->test(ProfileDetails::class)
            ->set('photo', $photo)
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_user_can_delete_profile_photo()
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'profile_photo_path' => 'profile-photos/old_avatar.jpg'
        ]);

        Storage::disk('public')->put('profile-photos/old_avatar.jpg', 'fake content');

        Livewire::actingAs($user)
            ->test(ProfileDetails::class)
            ->call('deletePhoto')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertNull($user->profile_photo_path);
        Storage::disk('public')->assertMissing('profile-photos/old_avatar.jpg');
    }
}
