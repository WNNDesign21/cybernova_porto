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
        $user->update([
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
        ]);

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
