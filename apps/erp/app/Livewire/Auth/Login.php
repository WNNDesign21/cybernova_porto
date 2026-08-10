<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Login extends Component
{
    public $email = '';
    public $password = '';
    public $remember = false;

    protected $rules = [
        'email' => 'required|email',
        'password' => 'required',
    ];

    public function loginAsRole($role)
    {
        if ($role === 'owner') {
            $user = \App\Models\User::where('role', 'owner')->orWhere('role', 'DEP DIREKTUR')->first();
        } elseif ($role === 'manager') {
            $user = \App\Models\User::where('role', 'manager')->orWhere('role', 'MANAGER')->first();
        } else {
            $user = \App\Models\User::where('role', 'employee')->orWhere('role', 'KARYAWAN')->first();
        }

        if (!$user) {
            $user = \App\Models\User::first();
        }

        if ($user) {
            Auth::login($user);
            return redirect()->route('dashboard');
        }
    }

    public function login()
    {
        $this->validate();

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            session()->regenerate();
            return redirect()->route('dashboard');
        }

        $this->addError('email', 'Email atau password yang Anda masukkan salah.');
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
