<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CyberNova Dev Core V7.0') - CyberNova Dev</title>
    
    <link rel="icon" type="image/svg+xml" href="/cybernova-icon.svg">
    <link rel="shortcut icon" href="/cybernova-icon.svg">
    
    <!-- Google Fonts (Client Side) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons (Local) -->
    <script src="/js/lucide.min.js" defer></script>
    
    <!-- ApexCharts Global (Local) -->
    <script src="/js/apexcharts.min.js" defer></script>
    
    <!-- Vite Assets (Tailwind CSS v4 & JS) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Instrument Sans', sans-serif; }
        
        @keyframes header-maroon-pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(159, 18, 57, 0.95);
                transform: scale(1);
            }
            50% {
                box-shadow: 0 0 0 14px rgba(159, 18, 57, 0);
                transform: scale(1.04);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(159, 18, 57, 0);
                transform: scale(1);
            }
        }
        .nyentrik-pulse-maroon {
            animation: header-maroon-pulse 1.3s infinite ease-in-out;
        }
    </style>
    @livewireStyles
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-slate-50" x-data="{ sidebarOpen: false }">
    <!-- Mobile sidebar backdrop -->
    <div x-show="sidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false" 
         class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden" 
         x-cloak></div>

    <!-- Mobile sidebar drawer -->
    <div x-show="sidebarOpen" 
         x-transition:enter="transition ease-in-out duration-300 transform"
         x-transition:enter-start="-translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in-out duration-300 transform"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="-translate-x-full"
         class="fixed inset-y-0 left-0 z-50 w-72 bg-white flex flex-col p-6 shadow-2xl border-r border-slate-100 lg:hidden overflow-y-auto"
         x-cloak>
        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center gap-3">
                <img src="/cybernova-icon.svg" alt="CyberNova Dev Logo" class="h-10 w-10 object-contain drop-shadow-md">
                <div class="flex flex-col">
                    <span class="font-black text-sm text-slate-900 tracking-tight leading-none">CyberNova Dev</span>
                    <span class="text-[9px] font-extrabold text-blue-600 tracking-widest uppercase mt-1">CORE SYSTEM</span>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-500 hover:text-slate-800 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Sidebar Navigation (Mobile) -->
        <nav class="flex-1 overflow-y-auto space-y-6 pr-2">
            @include('components.layouts.navigation-menu')
        </nav>

        <!-- Sidebar Footer (Mobile) -->
        <div class="pt-4 border-t border-slate-100 mt-auto">
            <a href="/profile" class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 border border-slate-100 rounded-2xl transition-colors group">
                <div class="w-10 h-10 rounded-xl overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-sm shadow-md shadow-blue-600/20 group-hover:scale-105 transition-transform">
                    @if(session()->has('sandbox_guest'))
                        {{ substr(session('sandbox_guest.name'), 0, 1) }}
                    @elseif(Auth::user()->profile_photo_path)
                        <img src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}" class="w-full h-full object-cover">
                    @else
                        {{ substr(Auth::user()->name, 0, 1) }}
                    @endif
                </div>
                <div class="flex flex-col overflow-hidden">
                    <span class="text-xs font-extrabold text-slate-900 truncate group-hover:text-blue-600 transition-colors leading-tight">
                        {{ session('sandbox_guest.name') ?? Auth::user()->name }}
                    </span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider truncate mt-0.5">
                        {{ session('sandbox_guest.role') ?? (Auth::user()->employee?->position?->title ?? Auth::user()->role) }}
                    </span>
                    @if(session()->has('sandbox_guest'))
                        <span class="text-[9px] font-medium text-indigo-500 truncate">
                            {{ session('sandbox_guest.email') }}
                        </span>
                    @elseif(Auth::user()->employee?->position?->department)
                        <span class="text-[9px] font-medium text-slate-400 uppercase tracking-wider truncate">
                            {{ Auth::user()->employee->position->department->name }}
                        </span>
                    @endif
                </div>
            </a>
            <a href="/logout" class="flex items-center gap-2 mt-4 px-4 py-3 text-red-500 hover:bg-red-50/50 font-extrabold text-xs tracking-wider rounded-xl transition-colors">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>KELUAR (LOGOUT)</span>
            </a>
        </div>
    </div>

    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 lg:z-40 lg:w-72 lg:bg-white lg:p-6 lg:border-r lg:border-slate-100 lg:shadow-md lg:shadow-slate-100/40">
        <div class="flex items-center gap-3 mb-8">
            <img src="/cybernova-icon.svg" alt="CyberNova Dev Logo" class="h-10 w-10 object-contain drop-shadow-md">
            <div class="flex flex-col">
                <span class="font-black text-sm text-slate-900 tracking-tight leading-none">CyberNova Dev</span>
                <span class="text-[9px] font-extrabold text-blue-600 tracking-widest uppercase mt-1">CORE SYSTEM</span>
            </div>
        </div>

        <!-- Sidebar Navigation (Desktop) -->
        <nav class="flex-1 overflow-y-auto space-y-6 pr-1">
            @include('components.layouts.navigation-menu')
        </nav>

        <!-- Sidebar Footer (Desktop) -->
        <div class="pt-4 border-t border-slate-100 mt-auto">
            <a href="/profile" class="flex items-center gap-3 p-3 bg-slate-50 hover:bg-slate-100 border border-slate-100 rounded-2xl transition-colors group">
                <div class="w-10 h-10 rounded-xl overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-sm shadow-md shadow-blue-600/20 group-hover:scale-105 transition-transform">
                    @if(session()->has('sandbox_guest'))
                        {{ substr(session('sandbox_guest.name'), 0, 1) }}
                    @elseif(Auth::user()->profile_photo_path)
                        <img src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}" class="w-full h-full object-cover">
                    @else
                        {{ substr(Auth::user()->name, 0, 1) }}
                    @endif
                </div>
                <div class="flex flex-col overflow-hidden">
                    <span class="text-xs font-extrabold text-slate-900 truncate group-hover:text-blue-600 transition-colors leading-tight">
                        {{ session('sandbox_guest.name') ?? Auth::user()->name }}
                    </span>
                    <span class="text-[9px] font-bold text-slate-500 uppercase tracking-wider truncate mt-0.5">
                        {{ session('sandbox_guest.role') ?? (Auth::user()->employee?->position?->title ?? Auth::user()->role) }}
                    </span>
                    @if(session()->has('sandbox_guest'))
                        <span class="text-[9px] font-medium text-indigo-500 truncate">
                            {{ session('sandbox_guest.email') }}
                        </span>
                    @elseif(Auth::user()->employee?->position?->department)
                        <span class="text-[9px] font-medium text-slate-400 uppercase tracking-wider truncate">
                            {{ Auth::user()->employee->position->department->name }}
                        </span>
                    @endif
                </div>
            </a>
            <a href="/logout" class="flex items-center gap-2 mt-4 px-4 py-3 text-red-500 hover:bg-red-50/50 font-extrabold text-xs tracking-wider rounded-xl transition-colors">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>KELUAR (LOGOUT)</span>
            </a>
        </div>

    </aside>

    <!-- Main Content Wrapper -->
    <div class="lg:pl-72 flex flex-col min-h-screen">
        <!-- Mobile Header Bar -->
        <header class="lg:hidden sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-100 bg-white px-4 shadow-sm">
            <button @click="sidebarOpen = true" class="p-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
            <div class="flex items-center gap-2">
                <img src="/MitraSuburbg.png" alt="CyberNova Dev Logo" class="h-7 w-auto object-contain">
                <span class="font-extrabold text-xs text-slate-900 tracking-tight">CyberNova Dev</span>
            </div>
            <div class="w-9"></div> <!-- Spacer to balance -->
        </header>

        <!-- Page Main Section -->
        <main class="flex-1 p-4 md:p-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">@yield('header', $header ?? 'Dashboard')</h1>
                    <p class="text-xs md:text-sm text-slate-400 font-semibold mt-1">{{ now()->format('l, d F Y') }} • CyberNova Dev Core Intelligence</p>
                </div>
                <div class="flex items-center gap-3 self-start md:self-auto">
                    {{-- Quick Message Dropdown --}}
                    @php
                        $inboxCount = (new \App\Services\ComplaintService())->inboxBadgeCount(Auth::user());
                        $ownerCount = (Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') ? \App\Models\Complaint::pendingValidation()->count() : 0;
                        $totalHeaderBadge = $inboxCount + $ownerCount;
                    @endphp
                    <div x-data="{ openHeaderMsg: false }" class="relative">
                        <button @click="openHeaderMsg = !openHeaderMsg" @click.away="openHeaderMsg = false" 
                                class="flex items-center gap-2 px-3 py-2 rounded-xl transition-all duration-200 shadow-sm cursor-pointer outline-none border
                                       {{ $totalHeaderBadge > 0 
                                          ? 'bg-gradient-to-r from-red-600 to-rose-950 text-white border-transparent nyentrik-pulse-maroon' 
                                          : 'bg-blue-600 text-white border-transparent hover:bg-blue-700' }}"
                                style="{{ $totalHeaderBadge > 0 ? 'font-weight: 800;' : '' }}">
                            <i data-lucide="message-square" class="w-[16px] h-[16px] text-white"></i>
                            <span class="text-[10px] font-black uppercase tracking-wider">Pesan</span>
                            @if($totalHeaderBadge > 0)
                                <span class="bg-white text-rose-950 rounded-lg flex items-center justify-center text-[9px] font-black px-1.5 py-0.5 shadow-sm">
                                    {{ $totalHeaderBadge }}
                                </span>
                            @endif
                        </button>
                        <div x-show="openHeaderMsg" 
                             x-transition:enter="transition ease-out duration-100" 
                             x-transition:enter-start="opacity-0 scale-95" 
                             x-transition:enter-end="opacity-100 scale-100"
                             class="absolute left-0 md:left-auto md:right-0 mt-2 w-60 bg-white border border-slate-100 rounded-2xl shadow-xl z-[999] p-2" 
                             x-cloak>
                            <div class="px-3 py-2 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-50 mb-1">
                                Layanan Pesan
                            </div>
                            @if(Auth::user()->hasAccess('my_complaints'))
                            <a href="/employee/complaints" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                                <i data-lucide="edit-3" class="w-4 h-4 text-slate-400"></i>
                                <span>Buat Pesan Baru</span>
                            </a>
                            @endif
                            @if(Auth::user()->hasAccess('complaints_inbox'))
                            <a href="/complaints/inbox" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <i data-lucide="inbox" class="w-4 h-4 text-slate-400"></i>
                                    <span>Kotak Masuk Pesan</span>
                                </div>
                                @if($inboxCount > 0)
                                <span class="bg-red-500 text-white font-black text-[9px] px-1.5 py-0.5 rounded-full">{{ $inboxCount }}</span>
                                @endif
                            </a>
                            @endif
                            @if(Auth::user()->hasAccess('owner_complaints'))
                            <a href="/owner/complaints" class="flex items-between justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 hover:text-blue-600 transition-colors">
                                <div class="flex items-center gap-2.5">
                                    <i data-lucide="clipboard-list" class="w-4 h-4 text-slate-400"></i>
                                    <span>Manajemen Pesan</span>
                                </div>
                                @if($ownerCount > 0)
                                <span class="bg-orange-500 text-white font-black text-[9px] px-1.5 py-0.5 rounded-full">{{ $ownerCount }}</span>
                                @endif
                            </a>
                            @endif
                        </div>
                    </div>

                    <div id="realtime-clock" class="bg-white px-4 py-2 rounded-xl border border-slate-100 flex items-center gap-2 text-[10px] font-extrabold text-slate-600 shadow-sm font-mono">
                        <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span id="clock-display">00:00:00</span>
                    </div>
                    @if(request()->is('owner/kpi') || request()->is('dashboard') || request()->is('owner/performance-sales') || request()->is('owner/performance-product') || request()->is('owner/finance'))
                        <div class="bg-white px-4 py-2 rounded-xl border border-slate-100 flex items-center gap-2 text-[10px] font-extrabold text-slate-600 shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>LIVE DATA POS: {{ \Carbon\Carbon::parse(\App\Models\SalesSummary::max('date') ?? now())->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif
                    <div class="bg-white px-4 py-2 rounded-xl border border-slate-100 flex items-center gap-2 text-[10px] font-extrabold text-slate-600 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>SYSTEM STATUS: OPTIMIZED</span>
                    </div>
                </div>
            </div>

            <!-- Page Content Slot -->
            {{ $slot }}
        </main>
    </div>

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
            requestAnimationFrame(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });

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
                const activeEl = document.activeElement;
                const isTyping = activeEl && (
                    activeEl.tagName === 'INPUT' || 
                    activeEl.tagName === 'TEXTAREA'
                );

                const isChatPage = window.location.pathname.indexOf('pesan') !== -1 || 
                                   window.location.pathname.indexOf('complaint') !== -1 ||
                                   window.location.pathname.indexOf('complaints') !== -1;
                const isKpiPage  = window.location.pathname.indexOf('kpi') !== -1;

                const loader = document.getElementById('page-nav-loader');
                if (loader && !isTyping && !isChatPage && !isKpiPage) {
                    loader.querySelector('span').innerText = 'Memproses Data...';
                    loader.classList.remove('hidden');
                }
                respond(() => {
                    if (loader) {
                        loader.classList.add('hidden');
                    }
                });
            });
        });

        document.addEventListener('livewire:navigated', function() {
            requestAnimationFrame(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
        });

        // Register Service Worker for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').then(function(reg) {
                    console.log('PWA ServiceWorker registered successfully.');
                }).catch(function(err) {
                    console.warn('PWA ServiceWorker registration failed:', err);
                });
            });
        }

        // Realtime Clock Functionality
        function updateClock() {
            const display = document.getElementById('clock-display');
            if (display) {
                const now = new Date();
                const timeString = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                display.textContent = timeString;
            }
        }
        setInterval(updateClock, 1000);
        document.addEventListener('livewire:navigated', updateClock);
        updateClock();

        // 🛡️ Sentinel Real-Time Telemetry & Visitor Presence Beacon (ERP Subdomain)
        function sendErpSentinelBeacon() {
            try {
                let currentUser = null;
                try {
                    currentUser = JSON.parse(localStorage.getItem('cybernova_sandbox_user'));
                } catch(e) {}

                // Prioritaskan identitas tamu sandbox dari session Laravel
                @if(session()->has('sandbox_guest'))
                    currentUser = {
                        id: "{{ session('sandbox_guest.id') }}",
                        name: "{{ session('sandbox_guest.name') }}",
                        email: "{{ session('sandbox_guest.email') }}",
                        role: "{{ session('sandbox_guest.role') }}",
                        provider: "Guest Sandbox SSO"
                    };
                @elseif(auth()->check())
                    if (!currentUser) {
                        currentUser = {
                            id: "{{ auth()->id() }}",
                            name: "{{ auth()->user()->name }}",
                            email: "{{ auth()->user()->email }}",
                            role: "Owner / Internal"
                        };
                    }
                @endif

                const beaconPayload = {
                    path: window.location.pathname,
                    referrer: document.referrer || '',
                    title: document.title || 'ERP Cybernova App',
                    width: window.innerWidth,
                    height: window.innerHeight,
                    action: 'VIEW',
                    user: currentUser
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
        sendErpSentinelBeacon();
        setInterval(sendErpSentinelBeacon, 15000);
        document.addEventListener('livewire:navigated', sendErpSentinelBeacon);

        // Global Audit Event Dispatcher untuk mutasi data (CREATE / UPDATE / DELETE / POS)
        window.emitSentinelAuditEvent = function(action, model, summary, changes) {
            try {
                @if(session()->has('sandbox_guest'))
                    currentUser = {
                        id: "{{ session('sandbox_guest.id') }}",
                        name: "{{ session('sandbox_guest.name') }}",
                        email: "{{ session('sandbox_guest.email') }}",
                        role: "{{ session('sandbox_guest.role') }}",
                        provider: "Guest Sandbox SSO"
                    };
                @elseif(auth()->check())
                    if (!currentUser) {
                        currentUser = {
                            id: "{{ auth()->id() }}",
                            name: "{{ auth()->user()->name }}",
                            email: "{{ auth()->user()->email }}",
                            role: "Owner / Internal"
                        };
                    }
                @endif

                const payload = {
                    path: window.location.pathname,
                    action: action,
                    model: model,
                    summary: summary,
                    changes: changes,
                    user: currentUser
                };

                fetch('https://cybernovadev.my.id/api/v1/sentinel-ping', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                    mode: 'no-cors',
                    keepalive: true
                }).catch(() => {});
            } catch(e) {}
        };

        // Listen Livewire dispatched audit events
        document.addEventListener('livewire:init', () => {
            Livewire.on('sentinel-audit-event', (eventData) => {
                const data = Array.isArray(eventData) ? eventData[0] : eventData;
                if (data && window.emitSentinelAuditEvent) {
                    window.emitSentinelAuditEvent(
                        data.action || 'UPDATE',
                        data.model || 'ERP Data',
                        data.summary || 'Melakukan perubahan data ERP',
                        data.changes || {}
                    );
                }
            });
        });

        // Bersihkan data sandbox tamu saat logout agar kembali semula
        document.addEventListener('click', function(e) {
            const logoutTrigger = e.target.closest('[wire\\:click*="logout"], a[href*="logout"], form[action*="logout"]');
            if (logoutTrigger) {
                try {
                    const user = JSON.parse(localStorage.getItem('cybernova_sandbox_user'));
                    if (user) {
                        window.emitSentinelAuditEvent('LOGOUT', 'Authentication', `Pengunjung "${user.name}" (${user.email}) telah logout dari sesi Sandbox`, { session_cleared: true });
                    }
                } catch(err) {}
                localStorage.removeItem('cybernova_sandbox_user');
            }
        });
    </script>
</body>
</html>
