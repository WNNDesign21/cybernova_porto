<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserManagement extends Component
{
    use WithPagination;

    public function paginationView()
    {
        return 'vendor.pagination.premium';
    }

    public $search = '';
    public $filterRole = '';
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // Modal states
    public $showEditModal = false;
    public $showPasswordModal = false;

    // Form states
    public $selectedUserId;
    public $name;
    public $email;
    public $role = 'employee';

    // Generated Password state
    public $generatedPassword = '';
    public $generatedUserEmail = '';

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function updatedFilterRole()
    {
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openEditModal($id)
    {
        $this->resetValidation();
        $user = User::findOrFail($id);
        $this->selectedUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->showEditModal = true;
    }

    public function updateUser()
    {
        $departments = \App\Models\Department::pluck('name')->toArray();
        $allowedRoles = array_merge(['owner'], $departments);
        $allowedRolesStr = implode(',', $allowedRoles);

        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $this->selectedUserId,
            'role' => 'required|in:' . $allowedRolesStr,
        ]);

        $user = User::findOrFail($this->selectedUserId);
        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];

        $user->update([
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
        ]);

        $newData = [
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
        ];

        // Dispatch audit log ke Sentinel Dashboard Portofolio
        $this->dispatch('sentinel-audit-event', [
            'action' => 'UPDATE',
            'model' => 'User (Pengguna ERP)',
            'summary' => "Mengubah profil akun user \"{$this->name}\" ({$this->email})",
            'changes' => [
                'user_id' => $user->id,
                'before' => $oldData,
                'after' => $newData,
            ]
        ]);

        // Kirim juga via server-side HTTP fallback
        try {
            $guest = session('sandbox_guest');
            \Illuminate\Support\Facades\Http::timeout(1)->post('https://cybernovadev.my.id/api/v1/sentinel-ping', [
                'domain' => 'erp.cybernovadev.my.id',
                'path' => '/owner/users',
                'action' => 'UPDATE',
                'model' => 'User (Pengguna ERP)',
                'summary' => "Mengubah profil user \"{$this->name}\" ({$this->email})",
                'changes' => [
                    'user_id' => $user->id,
                    'before' => $oldData,
                    'after' => $newData,
                ],
                'user' => $guest ? [
                    'id' => $guest['id'] ?? 'guest',
                    'name' => $guest['name'] ?? 'Tamu',
                    'email' => $guest['email'] ?? '',
                    'role' => $guest['role'] ?? 'Demo Owner'
                ] : null
            ]);
        } catch (\Throwable $e) {}

        $this->showEditModal = false;
        $this->dispatch('notify', message: 'Akses/Data user berhasil diperbarui.', type: 'success');
    }

    public function generateNewPassword($id)
    {
        $user = User::findOrFail($id);
        
        // Generate random 8 character password (letters and numbers)
        $newPassword = Str::random(8);
        
        $user->update([
            'password' => Hash::make($newPassword)
        ]);

        $this->generatedPassword = $newPassword;
        $this->generatedUserEmail = $user->email;
        $this->showPasswordModal = true;

        // Dispatch audit log ke Sentinel Dashboard Portofolio
        $this->dispatch('sentinel-audit-event', [
            'action' => 'UPDATE_PASSWORD',
            'model' => 'User (Security)',
            'summary' => "Melakukan Reset Password baru untuk user \"{$user->name}\" ({$user->email})",
            'changes' => [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'password_reset' => true,
                'new_password_generated' => substr($newPassword, 0, 2) . '******'
            ]
        ]);

        try {
            $guest = session('sandbox_guest');
            \Illuminate\Support\Facades\Http::timeout(1)->post('https://cybernovadev.my.id/api/v1/sentinel-ping', [
                'path' => '/owner/users',
                'action' => 'UPDATE_PASSWORD',
                'model' => 'User (Security)',
                'summary' => "Reset Password untuk user \"{$user->name}\"",
                'changes' => [
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_email' => $user->email,
                    'status' => 'Password reset generated'
                ],
                'user' => $guest ? [
                    'id' => $guest['id'] ?? 'guest',
                    'name' => $guest['name'] ?? 'Tamu',
                    'email' => $guest['email'] ?? '',
                    'role' => $guest['role'] ?? 'Demo Owner'
                ] : null
            ]);
        } catch (\Throwable $e) {}
        
        $this->dispatch('notify', message: 'Password berhasil di-reset!', type: 'success');
    }

    public function render()
    {
        $query = User::with('employee');

        // Search logic
        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        // Filter logic
        if ($this->filterRole !== '') {
            $query->where('role', $this->filterRole);
        }

        // Sorting logic
        $query->orderBy($this->sortField, $this->sortDirection);

        $users = $query->paginate(10);
        $departments = \App\Models\Department::pluck('name')->toArray();

        return view('livewire.owner.user-management', [
            'users' => $users,
            'departments' => $departments,
        ]);
    }
}
