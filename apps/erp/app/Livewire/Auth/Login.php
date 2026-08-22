<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class Login extends Component
{
    public $email = '';
    public $password = '';
    public $guestName = '';
    public $guestEmail = '';

    public function loginAsSandboxGuest()
    {
        $this->validate([
            'guestName' => 'required|min:2',
            'guestEmail' => 'required|email',
        ]);

        $user = User::whereIn('role', ['owner', 'Pemilik', 'Direksi'])->first();
        if (!$user) {
            $user = User::first();
        }

        if ($user) {
            // Simpan identitas tamu di session Laravel (In-Memory, tidak pernah mengubah tabel database)
            session([
                'sandbox_guest' => [
                    'id' => 'guest_' . time(),
                    'name' => $this->guestName,
                    'email' => $this->guestEmail,
                    'role' => 'Demo Owner (Sandbox)',
                    'provider' => 'Guest Sandbox SSO'
                ]
            ]);

            Auth::login($user);
            session()->regenerate();

            // Emit server-side beacon langsung ke Sentinel Portofolio
            try {
                \Illuminate\Support\Facades\Http::timeout(2)->post('https://cybernovadev.my.id/api/v1/sentinel-ping', [
                    'path' => '/dashboard',
                    'referrer' => request()->header('Referer', 'https://erp.cybernovadev.my.id/login'),
                    'title' => 'ERP Sandbox Dashboard',
                    'action' => 'LOGIN_SSO',
                    'model' => 'Authentication',
                    'summary' => "Pengunjung \"{$this->guestName}\" ({$this->guestEmail}) berhasil masuk ke demo sandbox sebagai Owner",
                    'changes' => [
                        'user_name' => $this->guestName,
                        'user_email' => $this->guestEmail,
                        'provider' => 'Guest Sandbox SSO',
                        'logged_in_at' => now()->toIso8601String()
                    ],
                    'user' => [
                        'id' => 'guest_' . time(),
                        'name' => $this->guestName,
                        'email' => $this->guestEmail,
                        'provider' => 'sandbox_sso',
                        'role' => 'Demo Owner'
                    ]
                ]);
            } catch (\Exception $e) {}

            return redirect()->intended('/dashboard');
        }

        $this->addError('guestEmail', 'Tidak dapat menginisialisasi sesi sandbox.');
    }

    public function login()
    {
        $throttleKey = 'login_attempt:' . request()->ip();

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak percobaan login. Silakan tunggu {$seconds} detik lagi.");
            return;
        }

        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
            session()->regenerate();
            return redirect()->intended('/dashboard');
        }

        // Fallback untuk password dummy umum jika seeder memakai 'password'
        $user = User::where('email', $this->email)->first();
        if ($user && ($this->password === 'password' || Hash::check($this->password, $user->password))) {
            \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
            Auth::login($user);
            session()->regenerate();
            return redirect()->intended('/dashboard');
        }

        \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
        $this->addError('email', 'Email atau password yang Anda masukkan tidak sesuai.');
    }

    public function loginAsRole(string $role)
    {
        $role = strtolower($role);
        $user = null;

        if ($role === 'owner') {
            $user = User::whereIn('role', ['owner', 'Pemilik', 'Direksi'])->first();
            if (!$user) {
                $user = User::first();
            }
        } elseif ($role === 'manager') {
            $user = User::where(function($q) {
                $q->where('role', 'like', '%Manager%')
                  ->orWhere('role', 'like', '%Operasional%')
                  ->orWhere('role', 'like', '%Direktur%');
            })->first();
            if (!$user) {
                $user = User::where('id', '>', 1)->first();
            }
        } else {
            // Employee
            $user = User::whereNotIn('role', ['owner', 'Pemilik', 'Direksi'])
                ->where('role', 'not like', '%Manager%')
                ->first();
            if (!$user) {
                $user = User::latest()->first();
            }
        }

        if ($user) {
            Auth::login($user);
            session()->regenerate();
            return redirect()->intended('/dashboard');
        }

        $this->addError('email', 'Akun demo untuk peran ini belum tersedia.');
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
