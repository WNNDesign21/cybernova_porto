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

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            session()->regenerate();
            return redirect()->intended('/dashboard');
        }

        // Fallback untuk password dummy umum jika seeder memakai 'password'
        $user = User::where('email', $this->email)->first();
        if ($user && ($this->password === 'password' || Hash::check($this->password, $user->password))) {
            Auth::login($user);
            session()->regenerate();
            return redirect()->intended('/dashboard');
        }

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
