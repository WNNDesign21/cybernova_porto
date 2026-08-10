<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $email;
    public $password;
    public $remember = false;

    public function login()
    {
        $credentials = $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $this->remember)) {
            $user = Auth::user();
            if (!$user->isOwner() && $user->employee && !$user->employee->is_active) {
                Auth::logout();
                $this->addError('email', 'Akun Anda telah dinonaktifkan. Silakan hubungi Owner.');
                return;
            }

            session()->regenerate();

            // The route /dashboard will handle the role-based redirect
            return redirect()->intended('dashboard');
        }

        $this->addError('email', 'The provided credentials do not match our records.');
    }
};
?>

<div class="min-h-screen flex items-center justify-center bg-slate-50 px-4">
    <style>
        .animate-card {
            animation: card-fade-in 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .animate-header {
            animation: slide-down-in 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.15s both;
        }
        .animate-email {
            animation: slide-right-in 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.25s both;
        }
        .animate-password {
            animation: slide-left-in 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.35s both;
        }
        .animate-actions {
            animation: slide-up-in 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.45s both;
        }
        .animate-footer {
            animation: footer-fade 1.0s cubic-bezier(0.16, 1, 0.3, 1) 0.6s both;
        }

        @keyframes card-fade-in {
            0% { opacity: 0; transform: scale(0.95); }
            100% { opacity: 1; transform: scale(1); }
        }
        @keyframes slide-down-in {
            0% { opacity: 0; transform: translateY(-20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes slide-right-in {
            0% { opacity: 0; transform: translateX(-30px); }
            100% { opacity: 1; transform: translateX(0); }
        }
        @keyframes slide-left-in {
            0% { opacity: 0; transform: translateX(30px); }
            100% { opacity: 1; transform: translateX(0); }
        }
        @keyframes slide-up-in {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes footer-fade {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
    </style>

    <div class="animate-card bg-white/80 backdrop-blur-xl border border-slate-100 p-8 md:p-10 rounded-3xl shadow-xl shadow-slate-200/50 w-full max-w-[440px]">
        <div class="animate-header text-center mb-8">
            <img src="/MitraSuburbg.png" alt="PT Mitra Subur Berkah Logo" class="h-16 w-auto mx-auto object-contain mb-4">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight leading-none">PT MITRA SUBUR BERKAH</h1>
            <p class="text-[10px] font-black text-blue-600 tracking-widest uppercase mt-2">Enterprise Resource Planning</p>
        </div>

        <form wire:submit.prevent="login" class="space-y-6">
            <div class="animate-email">
                <label class="block text-xs font-extrabold text-slate-500 tracking-wide uppercase mb-2">Email Address</label>
                <input type="email" name="email" id="email" wire:model="email" placeholder="name@company.com" autocomplete="username"
                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm transition-all outline-none text-slate-800 placeholder-slate-400 font-medium">
                @error('email') <span class="text-red-500 text-xs font-bold mt-1.5 block">{{ $message }}</span> @enderror
            </div>

            <div class="animate-password" x-data="{ showPassword: false }">
                <label class="block text-xs font-extrabold text-slate-500 tracking-wide uppercase mb-2">Password</label>
                <div class="relative">
                    <input :type="showPassword ? 'text' : 'password'" name="password" id="password" wire:model="password" placeholder="••••••••" autocomplete="current-password"
                        class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3.5 pr-12 rounded-2xl text-sm transition-all outline-none text-slate-800 placeholder-slate-400 font-medium">
                    <button type="button" @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors flex items-center justify-center p-1">
                        <!-- Eye Icon (Show) -->
                        <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        <!-- Eye Off Icon (Hide) -->
                        <svg x-show="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                    </button>
                </div>
                @error('password') <span class="text-red-500 text-xs font-bold mt-1.5 block">{{ $message }}</span> @enderror
            </div>

            <div class="animate-actions space-y-6">
                <div class="flex items-center gap-2">
                    <input type="checkbox" wire:model="remember" id="remember" class="w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500/20 focus:ring-4">
                    <label for="remember" class="text-xs font-bold text-slate-500 select-none cursor-pointer uppercase tracking-wider">Remember me</label>
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold py-3.5 px-6 rounded-2xl text-sm transition-all shadow-lg shadow-blue-500/20 active:scale-[0.98] cursor-pointer">
                    Sign In to System
                </button>
            </div>
        </form>

        <div class="animate-footer mt-8 pt-6 border-t border-slate-100 text-center">
            <p class="text-[10px] font-bold text-slate-400 leading-relaxed uppercase tracking-wider">
                &copy; 2026 PT Mitra Subur Berkah.<br>ZeroTrust Security Protocol Active.
            </p>
        </div>
    </div>
</div>