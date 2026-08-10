<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Employee;

class ProfileDetails extends Component
{
    use WithFileUploads;

    public $user;
    public $employee;
    
    // Password change fields
    public $showPasswordModal = false;
    public $currentPassword = '';
    public $newPassword = '';
    public $newPasswordConfirmation = '';

    // Profile photo fields
    public $photo;
    public $showPhotoModal = false;
    public $tempFaceDescriptor = null;

    public function mount()
    {
        $this->user = Auth::user();
        if ($this->user) {
            $this->employee = Employee::with(['position', 'outlet'])
                ->where('user_id', $this->user->id)
                ->first();
        }
    }

    public function openPhotoModal()
    {
        $this->showPhotoModal = true;
    }

    public function closePhotoModal()
    {
        $this->showPhotoModal = false;
    }

    public function setTempFaceDescriptor($descriptor)
    {
        $this->tempFaceDescriptor = $descriptor;
    }

    public function updatedPhoto()
    {
        $this->validate([
            'photo' => 'image|max:10240', // 10MB max but will be compressed on client side
        ]);

        $user = Auth::user();

        // Delete old photo if it exists
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        // Store new photo
        $path = $this->photo->store('profile-photos', 'public');

        // Update database
        $userModel = User::find($user->id);
        $userModel->profile_photo_path = $path;
        $userModel->face_descriptor = $this->tempFaceDescriptor; // Set the pre-computed face descriptor
        $userModel->save();

        $this->user = $userModel;
        $this->tempFaceDescriptor = null; // Reset

        session()->flash('success_photo', 'Foto profil Anda berhasil diperbarui!');
        $this->closePhotoModal();
    }

    public function deletePhoto()
    {
        $user = Auth::user();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $userModel = User::find($user->id);
        $userModel->profile_photo_path = null;
        $userModel->face_descriptor = null; // Clear cached face descriptor
        $userModel->save();

        $this->user = $userModel;

        session()->flash('success_photo', 'Foto profil Anda berhasil dihapus!');
        $this->closePhotoModal();
    }

    public function openPasswordModal()
    {
        $this->resetValidation();
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->showPasswordModal = true;
    }

    public function closePasswordModal()
    {
        $this->showPasswordModal = false;
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
    }

    public function changePassword()
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'min:8', 'different:currentPassword'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [
            'currentPassword.required' => 'Password lama wajib diisi.',
            'currentPassword.current_password' => 'Password lama yang Anda masukkan salah.',
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min' => 'Password baru harus minimal 8 karakter.',
            'newPassword.different' => 'Password baru harus berbeda dengan password lama.',
            'newPasswordConfirmation.required' => 'Konfirmasi password baru wajib diisi.',
            'newPasswordConfirmation.same' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $userModel = User::find($this->user->id);
        $userModel->password = Hash::make($this->newPassword);
        $userModel->save();

        session()->flash('success_password', 'Password Anda berhasil diperbarui!');
        $this->closePasswordModal();
    }

    public function render()
    {
        return view('livewire.profile-details');
    }
}
