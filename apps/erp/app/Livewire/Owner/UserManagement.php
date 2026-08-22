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

    public $showEditModal = false;
    public $showPasswordModal = false;

    public $selectedUserId;
    public $name;
    public $email;
    public $role = 'employee';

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

    public function updatedFilterRole() { $this->resetPage(); }
    public function updatedSearch()     { $this->resetPage(); }

    /**
     * Tulis audit event CRUD langsung ke JSONL file menggunakan IP asli dari browser (request()->ip()).
     * TIDAK menggunakan Http::post cross-domain ke Go backend agar tidak terjadi loopback IP VPS.
     */
    private function writeSentinelAuditLog(string $action, string $model, string $summary, array $changes): void
    {
        try {
            $request = request();
            $ip      = $request->ip() ?? '127.0.0.1';

            $guest = session('sandbox_guest');
            $authUser = $request->user();

            $effectiveUser = null;
            if ($guest && !empty($guest['name'])) {
                $effectiveUser = [
                    'id'       => $guest['id'] ?? 'guest',
                    'name'     => $guest['name'],
                    'email'    => $guest['email'] ?? '',
                    'role'     => $guest['role'] ?? 'Demo Owner (Sandbox)',
                    'provider' => $guest['provider'] ?? 'Google SSO Official',
                ];
            } elseif ($authUser) {
                $effectiveUser = [
                    'id'    => $authUser->id,
                    'name'  => $authUser->name,
                    'email' => $authUser->email,
                    'role'  => $authUser->role ?? 'Owner / Internal',
                ];
            }

            $entry = [
                'id'               => uniqid('sentinel_', true),
                'timestamp'        => time(),
                'datetime'         => now()->toIso8601String(),
                'ip'               => $ip,
                'domain'           => 'erp.cybernovadev.my.id',
                'method'           => 'POST',
                'path'             => '/' . ltrim($request->path(), '/'),
                'status'           => 200,
                'action'           => $action,
                'model'            => $model,
                'summary'          => $summary,
                'changes'          => $changes,
                'user'             => $effectiveUser,
                'session_id'       => substr($request->session()?->getId() ?? 'guest', 0, 8),
                'user_agent'       => ['browser' => 'Chrome / Modern Browser', 'device' => 'Desktop / Laptop', 'os' => 'Windows'],
                'raw_user_agent'   => substr($request->userAgent() ?? '', 0, 200),
                'location'         => ['city' => 'Central Jakarta', 'region' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'isp' => 'ISP Indonesia'],
                'is_threat'        => false,
                'threat_type'      => 'normal',
                'response_time_ms' => 10.0,
            ];

            $logDir  = storage_path('sentinel_logs');
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'access_' . date('Y-m-d') . '.jsonl', json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }

    public function openEditModal($id)
    {
        $user = User::findOrFail($id);
        $this->selectedUserId = $user->id;
        $this->name  = $user->name;
        $this->email = $user->email;
        $this->role  = $user->role ?? 'employee';
        $this->showEditModal = true;
    }

    public function updateUser()
    {
        $this->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role'  => 'required|string',
        ]);

        $user = User::findOrFail($this->selectedUserId);

        $oldData = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role];

        $user->update([
            'name'  => $this->name,
            'email' => $this->email,
            'role'  => $this->role,
        ]);

        $newData = ['name' => $this->name, 'email' => $this->email, 'role' => $this->role];

        $this->writeSentinelAuditLog(
            'UPDATE',
            'User (Pengguna ERP)',
            "Mengubah profil akun user \"{$this->name}\" ({$this->email})",
            ['user_id' => $user->id, 'before' => $oldData, 'after' => $newData]
        );

        $this->showEditModal = false;
        $this->dispatch('notify', message: 'Akses/Data user berhasil diperbarui.', type: 'success');
    }

    public function generateNewPassword($id)
    {
        $user = User::findOrFail($id);
        $newPassword = Str::random(8);
        $user->update(['password' => Hash::make($newPassword)]);

        $this->generatedPassword  = $newPassword;
        $this->generatedUserEmail = $user->email;
        $this->showPasswordModal  = true;

        $this->writeSentinelAuditLog(
            'UPDATE_PASSWORD',
            'User (Security)',
            "Melakukan Reset Password baru untuk user \"{$user->name}\" ({$user->email})",
            [
                'user_id'                => $user->id,
                'user_name'              => $user->name,
                'user_email'             => $user->email,
                'password_reset'         => true,
                'new_password_generated' => substr($newPassword, 0, 2) . '******',
            ]
        );

        $this->dispatch('notify', message: 'Password berhasil di-reset!', type: 'success');
    }

    public function render()
    {
        $query = User::with('employee');

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterRole !== '') {
            $query->where('role', $this->filterRole);
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $users       = $query->paginate(10);
        $departments = \App\Models\Department::pluck('name')->toArray();

        return view('livewire.owner.user-management', [
            'users'       => $users,
            'departments' => $departments,
        ]);
    }
}
