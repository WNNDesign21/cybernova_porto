<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Google SSO - CyberNova Dev Core V7.0</title>
    <link rel="icon" type="image/svg+xml" href="/cybernova-icon.svg">
    <link rel="shortcut icon" href="/cybernova-icon.svg">
    <!-- Google Identity Services (GSI) Client Library -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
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

        // 🚀 Google Official Identity Services (GSI) OAuth Client
        function initGoogleIdentityServices() {
            if (typeof google !== 'undefined' && google.accounts && google.accounts.id) {
                google.accounts.id.initialize({
                    client_id: "688198547281-9b4n9e46a782v3n8f9p2f18k19p0a8m1.apps.googleusercontent.com",
                    callback: handleGoogleCredentialResponse,
                    auto_select: false,
                    cancel_on_tap_outside: true
                });

                // Tampilkan Google One-Tap Prompt jika didukung browser
                google.accounts.id.prompt((notification) => {
                    if (notification.isNotDisplayed() || notification.isSkippedMoment()) {
                        console.log('Google One-Tap is available on manual button tap');
                    }
                });
            }
        }

        // Callback resmi saat pengunjung memilih akun Google mereka
        function handleGoogleCredentialResponse(response) {
            if (response && response.credential) {
                try {
                    // Decode Google JWT Token (Header.Payload.Signature)
                    const base64Url = response.credential.split('.')[1];
                    const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
                    const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
                        return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
                    }).join(''));

                    const googleUser = JSON.parse(jsonPayload);
                    const name = googleUser.name || googleUser.given_name || 'Pengguna Google';
                    const email = googleUser.email || 'google_user@gmail.com';

                    processGoogleSSOLogin(name, email, googleUser.picture);
                } catch(e) {
                    console.error('Gagal memproses token Google:', e);
                }
            }
        }

        // Trigger Tombol "Lanjutkan dengan Akun Google"
        function triggerGoogleSSOLogin() {
            if (typeof google !== 'undefined' && google.accounts && google.accounts.oauth2) {
                const client = google.accounts.oauth2.initTokenClient({
                    client_id: "688198547281-9b4n9e46a782v3n8f9p2f18k19p0a8m1.apps.googleusercontent.com",
                    scope: "https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email",
                    callback: (tokenResponse) => {
                        if (tokenResponse && tokenResponse.access_token) {
                            fetch('https://www.googleapis.com/oauth2/v3/userinfo', {
                                headers: { 'Authorization': `Bearer ${tokenResponse.access_token}` }
                            })
                            .then(res => res.json())
                            .then(userInfo => {
                                const name = userInfo.name || 'Pengguna Google';
                                const email = userInfo.email || 'google_user@gmail.com';
                                processGoogleSSOLogin(name, email, userInfo.picture);
                            })
                            .catch(err => {
                                console.warn('Fetch Google UserInfo fallback:', err);
                            });
                        }
                    }
                });
                client.requestAccessToken();
            } else if (typeof google !== 'undefined' && google.accounts && google.accounts.id) {
                google.accounts.id.prompt();
            } else {
                // Fallback Google Sign-In Popup Simulation
                window.open('https://accounts.google.com/o/oauth2/v2/auth', '_blank', 'width=500,height=600');
            }
        }

        function processGoogleSSOLogin(name, email, avatarUrl) {
            // Tampilkan loader
            const navLoader = document.getElementById('page-nav-loader');
            if (navLoader) {
                navLoader.querySelector('span').innerText = `Menghubungkan Akun Google (${name})...`;
                navLoader.classList.remove('hidden');
            }

            // Simpan identitas sementara di localStorage browser tamu
            const guestUser = {
                id: 'google_' + Date.now(),
                name: name,
                email: email,
                avatar: avatarUrl || '',
                provider: 'Google SSO Official',
                role: 'Demo Owner (Google Authenticated)'
            };
            localStorage.setItem('cybernova_sandbox_user', JSON.stringify(guestUser));

            // Kirim audit log event ke Sentinel Dashboard Portofolio
            try {
                const eventPayload = {
                    path: '/dashboard',
                    referrer: window.location.href,
                    title: 'ERP Sandbox Dashboard',
                    action: 'LOGIN_SSO',
                    model: 'Authentication',
                    summary: `Pengunjung "${name}" (${email}) berhasil login melalui Google SSO API`,
                    changes: {
                        user_name: name,
                        user_email: email,
                        provider: "Google Identity Services SSO",
                        logged_in_at: new Date().toISOString()
                    },
                    user: guestUser
                };

                fetch('https://cybernovadev.my.id/api/v1/sentinel-ping', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(eventPayload),
                    mode: 'no-cors',
                    keepalive: true
                }).catch(() => {});
            } catch(e) {}

            // Pass ke Livewire Component Login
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

            // Fallback reload jika Livewire belum siap
            window.location.href = '/dashboard';
        }

        window.addEventListener('load', initGoogleIdentityServices);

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
