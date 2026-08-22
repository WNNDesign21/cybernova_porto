<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - CyberNova Dev Core V7.0</title>
    <link rel="icon" type="image/svg+xml" href="/cybernova-icon.svg">
    <link rel="shortcut icon" href="/cybernova-icon.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Instrument Sans', sans-serif; }
    </style>
    @livewireStyles
</head>
<body class="h-full antialiased font-sans bg-slate-50 text-slate-800">
    <livewire:auth.login />

    <!-- Global Page & Action Loader -->
    <div id="page-nav-loader" class="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] z-[9999] flex items-center justify-center hidden">
        <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-xl flex items-center gap-3">
            <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-xs font-extrabold text-slate-700 tracking-wider uppercase">Memuat Halaman...</span>
        </div>
    </div>

    @livewireScripts
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle page loading animation on link clicks
            document.addEventListener('click', function(e) {
                const link = e.target.closest('a');
                if (link && 
                    link.getAttribute('href') && 
                    !link.getAttribute('href').startsWith('#') && 
                    !link.getAttribute('href').startsWith('javascript:') && 
                    !link.getAttribute('download') && 
                    link.getAttribute('target') !== '_blank') {
                    
                    const navLoader = document.getElementById('page-nav-loader');
                    if (navLoader) {
                        navLoader.querySelector('span').innerText = 'Memuat Halaman...';
                        navLoader.classList.remove('hidden');
                    }
                }
            });

            // Handle traditional form submissions loading animation
            document.addEventListener('submit', function(e) {
                setTimeout(() => {
                    if (!e.defaultPrevented) {
                        const navLoader = document.getElementById('page-nav-loader');
                        if (navLoader) {
                            navLoader.querySelector('span').innerText = 'Memuat Halaman...';
                            navLoader.classList.remove('hidden');
                        }
                    }
                }, 50);
            });
        });

        document.addEventListener('livewire:init', function() {
            Livewire.hook('request', ({ respond }) => {
                const loader = document.getElementById('page-nav-loader');
                if (loader) {
                    loader.querySelector('span').innerText = 'Memverifikasi Akun...';
                    loader.classList.remove('hidden');
                }
                respond(() => {
                    if (loader) {
                        loader.classList.add('hidden');
                    }
                });
            });
        });

        // 🚀 Trigger Google SSO Popup Prompt
        function triggerGoogleSSOLogin() {
            const defaultPrompt = prompt('Masuk dengan Akun Google (Demo Sandbox):\nMasukkan Nama Lengkap Anda:');
            if (defaultPrompt && defaultPrompt.trim() !== '') {
                const name = defaultPrompt.trim();
                const cleanSlug = name.toLowerCase().replace(/[^a-z0-9]/g, '');
                const email = `${cleanSlug}@gmail.com`;

                // Isi ke Livewire Component model jika tersedia
                const nameInput = document.getElementById('guest-sso-name');
                const emailInput = document.getElementById('guest-sso-email');
                if (nameInput) {
                    nameInput.value = name;
                    nameInput.dispatchEvent(new Event('input'));
                }
                if (emailInput) {
                    emailInput.value = email;
                    emailInput.dispatchEvent(new Event('input'));
                }

                if (window.Livewire) {
                    const compEl = document.querySelector('[wire\\:id]');
                    if (compEl) {
                        const comp = Livewire.find(compEl.getAttribute('wire:id'));
                        if (comp) {
                            comp.set('guestName', name);
                            comp.set('guestEmail', email);
                            comp.loginAsSandboxGuest();
                            return;
                        }
                    }
                }
            } else {
                const nameInput = document.getElementById('guest-sso-name');
                if (nameInput) nameInput.focus();
            }
        }

        // 🛡️ Sentinel Real-Time Telemetry & Visitor Presence Beacon (ERP Login Page)
        function sendErpLoginSentinelBeacon() {
            try {
                let guestUser = null;
                try {
                    guestUser = JSON.parse(localStorage.getItem('cybernova_sandbox_user'));
                } catch(e) {}

                const beaconPayload = {
                    path: window.location.pathname,
                    referrer: document.referrer || '',
                    title: document.title || 'ERP Login',
                    width: window.innerWidth,
                    height: window.innerHeight,
                    user: guestUser
                };
                if (navigator.sendBeacon) {
                    const blob = new Blob([JSON.stringify(beaconPayload)], { type: 'application/json' });
                    navigator.sendBeacon('https://cybernovadev.my.id/api/v1/sentinel-ping', blob);
                } else {
                    fetch('https://cybernovadev.my.id/api/v1/sentinel-ping', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(beaconPayload),
                        mode: 'no-cors',
                        keepalive: true
                    }).catch(() => {});
                }
            } catch(e) {}
        }
        sendErpLoginSentinelBeacon();
        setInterval(sendErpLoginSentinelBeacon, 15000);
    </script>
</body>
</html>
