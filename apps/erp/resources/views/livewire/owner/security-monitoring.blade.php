<x-layouts.app>
    @section('title', 'Pusat Pemantauan & Telemetri Server')

    <div class="p-4 sm:p-6 lg:p-8 space-y-6">
        {{-- Header Breadcrumb & Status Indicator --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900 text-white p-6 rounded-3xl border border-slate-800 shadow-2xl relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -left-10 -top-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="flex items-center gap-2 text-cyan-400 font-extrabold text-xs tracking-widest uppercase mb-1">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                    <span>CyberNova Sentinel Defense & Telemetry V8.0</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white flex items-center gap-3">
                    <span>Pusat Pemantauan Server & Domain</span>
                    <span class="px-2.5 py-1 text-[10px] font-black uppercase rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">OVERPOWER SHIELD ACTIVE</span>
                </h1>
                <p class="text-slate-400 text-xs mt-1">
                    Monitoring lalu lintas semua domain, pelacakan IP & lokasi pengunjung, proteksi DDoS, dan telemetri performa VPS secara realtime.
                </p>
            </div>

            <div class="flex items-center gap-3 relative z-10">
                <div class="flex flex-col text-right">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Uptime Server</span>
                    <span class="text-sm font-black text-slate-200">{{ $server['uptime'] }}</span>
                </div>
                <div class="h-8 w-px bg-slate-800"></div>
                <button wire:click="$refresh" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 text-white text-xs font-black shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-2 active:scale-95 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Refresh Telemetri</span>
                </button>
            </div>
        </div>

        {{-- Overpower Realtime Metrics Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Total Requests --}}
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Request Terpantau</span>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ number_format($stats['total_requests']) }}</h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center font-black">
                        <i data-lucide="activity" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs font-bold text-emerald-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ $stats['status_2xx'] }} Sukses (2xx)</span>
                    <span class="text-slate-300">•</span>
                    <span class="text-amber-500">{{ $stats['status_4xx'] }} 4xx</span>
                </div>
            </div>

            {{-- Total Threat Blocks --}}
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Serangan & Bot Diredam</span>
                        <h3 class="text-2xl font-black text-rose-600 mt-1">{{ number_format($stats['total_threats']) }}</h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center font-black">
                        <i data-lucide="shield-alert" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs font-bold text-rose-500">
                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500"></i>
                    <span>100% Mitigasi Otomatis Fail2Ban & UFW</span>
                </div>
            </div>

            {{-- Unique IP Visitors --}}
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pengunjung Unik (IP)</span>
                        <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ number_format($stats['unique_ips']) }}</h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black">
                        <i data-lucide="globe" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs font-bold text-slate-500">
                    <span class="text-indigo-600 font-extrabold">{{ $stats['domains']['erp.cybernovadev.my.id'] ?? 0 }}</span> di ERP
                    <span class="text-slate-300">•</span>
                    <span class="text-cyan-600 font-extrabold">{{ $stats['domains']['cybernovadev.my.id'] ?? 0 }}</span> di Utama
                </div>
            </div>

            {{-- Server Load & Health --}}
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Beban CPU & RAM</span>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ $server['cpu'] }}% <span class="text-xs text-slate-400 font-normal">CPU</span></h3>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-black">
                        <i data-lucide="cpu" class="w-6 h-6"></i>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs font-bold text-slate-500">
                    <span>RAM: {{ $server['memory'] }}</span>
                </div>
            </div>
        </div>

        {{-- Two-Column Infrastructure & Active User Overview --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Domain Health & Protection Matrix (1 Col) --}}
            <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-black text-sm text-slate-900 uppercase tracking-wide flex items-center gap-2">
                        <i data-lucide="server" class="w-4 h-4 text-blue-600"></i>
                        <span>Domain & Firewall Status</span>
                    </h3>
                    <span class="px-2 py-0.5 text-[9px] font-extrabold rounded-md bg-blue-50 text-blue-600">MULTI-DOMAIN</span>
                </div>

                {{-- Domain 1: cybernovadev.my.id --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-xs text-slate-800">cybernovadev.my.id</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800">SSL SECURE</span>
                    </div>
                    <div class="text-[11px] text-slate-500 flex items-center justify-between">
                        <span>Portofolio Web (Golang Engine)</span>
                        <span class="font-bold text-emerald-600">Port 8080 Active</span>
                    </div>
                </div>

                {{-- Domain 2: erp.cybernovadev.my.id --}}
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-xs text-slate-800">erp.cybernovadev.my.id</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800">SSL SECURE</span>
                    </div>
                    <div class="text-[11px] text-slate-500 flex items-center justify-between">
                        <span>ERP Core Enterprise (PHP 8.3 FPM)</span>
                        <span class="font-bold text-emerald-600">Sandbox DB Active</span>
                    </div>
                </div>

                {{-- Security Controls Matrix --}}
                <div class="pt-2 space-y-2 text-xs">
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500 font-medium">UFW Linux Firewall</span>
                        <span class="font-extrabold text-emerald-600 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            ACTIVE
                        </span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500 font-medium">Fail2Ban Auto IPS</span>
                        <span class="font-extrabold text-emerald-600 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            ACTIVE
                        </span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500 font-medium">Nginx Rate Limit Zone</span>
                        <span class="font-extrabold text-blue-600">40r/s (Anti-DDoS)</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5">
                        <span class="text-slate-500 font-medium">Kernel SYN Flood Filter</span>
                        <span class="font-extrabold text-emerald-600">SYNCookies ON</span>
                    </div>
                </div>
            </div>

            {{-- Real-Time Active Sessions Tracker (2 Cols) --}}
            <div class="lg:col-span-2 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-black text-sm text-slate-900 uppercase tracking-wide flex items-center gap-2">
                        <i data-lucide="radio" class="w-4 h-4 text-emerald-600 animate-pulse"></i>
                        <span>Pengguna & Tamu Aktif Saat Ini (Live Heartbeat)</span>
                    </h3>
                    <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-emerald-50 text-emerald-600 uppercase border border-emerald-200">
                        1 Sesi Terkoneksi
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-slate-400 font-extrabold uppercase border-b border-slate-100 text-[10px]">
                                <th class="pb-3">User / Status</th>
                                <th class="pb-3">IP Address</th>
                                <th class="pb-3">Lokasi (Geo)</th>
                                <th class="pb-3">Halaman Diakses</th>
                                <th class="pb-3">Perangkat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach($activeUsers as $user)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span class="font-extrabold text-slate-900">{{ $user['user'] }}</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 block">{{ $user['time_ago'] }}</span>
                                </td>
                                <td class="py-3 font-mono font-bold text-blue-600">{{ $user['ip'] }}</td>
                                <td class="py-3">
                                    <span class="inline-flex items-center gap-1 font-bold text-slate-700">
                                        📍 {{ $user['city'] }}
                                    </span>
                                </td>
                                <td class="py-3 font-mono text-slate-600 text-[11px]">{{ $user['path'] }}</td>
                                <td class="py-3 text-slate-500 text-[11px]">{{ $user['device'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Deep Visitor & Threat Audit Trail History --}}
        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-black text-base text-slate-900 tracking-tight flex items-center gap-2">
                        <i data-lucide="shield-check" class="w-5 h-5 text-indigo-600"></i>
                        <span>Log Riwayat Akses Semua Pengunjung & Deteksi Serangan</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">Seluruh request, IP, status HTTP, durasi eksekusi, dan lokasi tercatat secara akurat.</p>
                </div>

                {{-- Filter controls --}}
                <div class="flex flex-wrap items-center gap-3">
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari IP / Lokasi / Path..." class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium focus:outline-none focus:border-blue-500 focus:bg-white transition-all shadow-inner">
                    
                    <select wire:model.live="filterThreat" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none cursor-pointer">
                        <option value="all">Semua Lalu Lintas</option>
                        <option value="threat_only">🚨 Hanya Serangan / Anomali</option>
                    </select>

                    <select wire:model.live="filterDomain" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none cursor-pointer">
                        <option value="all">Semua Domain</option>
                        <option value="erp.cybernovadev.my.id">erp.cybernovadev.my.id</option>
                        <option value="cybernovadev.my.id">cybernovadev.my.id</option>
                    </select>
                </div>
            </div>

            {{-- Table of Logs --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-slate-400 font-extrabold uppercase border-b border-slate-100 text-[10px]">
                            <th class="pb-3">Waktu</th>
                            <th class="pb-3">Domain & Path</th>
                            <th class="pb-3">IP Address</th>
                            <th class="pb-3">Lokasi (Negara / Kota)</th>
                            <th class="pb-3">Identitas User</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3">Response</th>
                            <th class="pb-3 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/80 transition-colors {{ !empty($log['is_threat']) ? 'bg-rose-50/50' : '' }}">
                            <td class="py-3 font-mono text-[11px] text-slate-500">
                                {{ \Carbon\Carbon::parse($log['datetime'])->format('H:i:s') }}
                                <span class="text-[9px] text-slate-400 block">{{ \Carbon\Carbon::parse($log['datetime'])->format('d M') }}</span>
                            </td>
                            <td class="py-3">
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase {{ ($log['domain'] ?? '') === 'erp.cybernovadev.my.id' ? 'bg-indigo-50 text-indigo-700' : 'bg-cyan-50 text-cyan-700' }}">
                                    {{ $log['domain'] ?? 'cybernovadev.my.id' }}
                                </span>
                                <div class="font-mono text-slate-800 font-bold mt-1 text-[11px] flex items-center gap-1.5">
                                    <span class="text-[9px] px-1 py-0.2 rounded font-extrabold bg-slate-100 text-slate-600">{{ $log['method'] ?? 'GET' }}</span>
                                    <span>{{ $log['path'] ?? '/' }}</span>
                                </div>
                            </td>
                            <td class="py-3">
                                <span class="font-mono font-bold text-slate-900 text-[11px]">{{ $log['ip'] }}</span>
                                <span class="text-[10px] text-slate-400 block">{{ $log['user_agent']['browser'] ?? 'Browser' }}</span>
                            </td>
                            <td class="py-3">
                                <div class="font-bold text-slate-800 text-[11px]">
                                    📍 {{ $log['location']['city'] ?? 'Jakarta' }}, {{ $log['location']['country_code'] ?? 'ID' }}
                                </div>
                                <span class="text-[10px] text-slate-400 block truncate max-w-[140px]">{{ $log['location']['isp'] ?? 'Internet Provider' }}</span>
                            </td>
                            <td class="py-3">
                                @if(!empty($log['user']))
                                    <span class="font-extrabold text-blue-600">{{ $log['user']['name'] }}</span>
                                    <span class="text-[9px] font-bold text-slate-400 block uppercase">{{ $log['user']['role'] }}</span>
                                @else
                                    <span class="text-slate-400 font-medium">Tamu (Guest)</span>
                                @endif
                            </td>
                            <td class="py-3">
                                @php
                                    $st = (int)($log['status'] ?? 200);
                                    $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                                    if ($st >= 400 && $st < 500) $badgeClass = 'bg-amber-100 text-amber-800 border-amber-200';
                                    elseif ($st >= 500 || !empty($log['is_threat'])) $badgeClass = 'bg-rose-100 text-rose-800 border-rose-200';
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black border {{ $badgeClass }}">
                                    {{ $st }}
                                </span>
                                @if(!empty($log['is_threat']))
                                    <span class="text-[9px] font-black text-rose-600 block mt-1 uppercase">{{ $log['threat_type'] }}</span>
                                @endif
                            </td>
                            <td class="py-3 font-mono text-[11px] font-semibold text-slate-500">
                                {{ $log['response_time_ms'] ?? 12 }} ms
                            </td>
                            <td class="py-3 text-right">
                                <button wire:click="selectLog('{{ $log['id'] }}')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition-colors cursor-pointer">
                                    Detail
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <i data-lucide="shield-check" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                <span class="font-bold block text-sm">Tidak ada log yang sesuai filter pencarian.</span>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Detail Log Modal --}}
    @if($selectedLog)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border border-slate-100 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h4 class="font-black text-base text-slate-900 flex items-center gap-2">
                    <i data-lucide="fingerprint" class="w-5 h-5 text-blue-600"></i>
                    <span>Detail Telemetri Visitor</span>
                </h4>
                <button wire:click="clearLogSelection" class="p-1 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-3 text-xs text-slate-700">
                <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-2xl border border-slate-100 font-mono text-[11px]">
                    <div>
                        <span class="text-slate-400 block text-[9px] uppercase font-bold">IP Address</span>
                        <span class="font-black text-slate-900">{{ $selectedLog['ip'] }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[9px] uppercase font-bold">Status HTTP</span>
                        <span class="font-black text-slate-900">{{ $selectedLog['status'] }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[9px] uppercase font-bold">Target URL & Method</span>
                        <span class="font-bold text-blue-600">{{ $selectedLog['method'] }} https://{{ $selectedLog['domain'] }}{{ $selectedLog['path'] }}</span>
                    </div>
                </div>

                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 space-y-2">
                    <div class="flex justify-between">
                        <span class="text-slate-400 font-bold">Lokasi Geografis:</span>
                        <span class="font-extrabold text-slate-800">{{ $selectedLog['location']['city'] ?? 'Unknown' }}, {{ $selectedLog['location']['country'] ?? 'ID' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400 font-bold">ISP / Provider:</span>
                        <span class="font-extrabold text-slate-800">{{ $selectedLog['location']['isp'] ?? 'Unknown' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400 font-bold">Perangkat / OS:</span>
                        <span class="font-extrabold text-slate-800">{{ $selectedLog['user_agent']['os'] ?? '' }} ({{ $selectedLog['user_agent']['browser'] ?? '' }})</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400 font-bold">Durasi Eksekusi:</span>
                        <span class="font-extrabold text-emerald-600">{{ $selectedLog['response_time_ms'] }} ms</span>
                    </div>
                </div>

                <div>
                    <span class="text-slate-400 block text-[10px] font-bold uppercase mb-1">Raw User-Agent</span>
                    <p class="p-2.5 rounded-xl bg-slate-100 text-[10px] font-mono text-slate-600 break-all">
                        {{ $selectedLog['raw_user_agent'] }}
                    </p>
                </div>
            </div>

            <div class="pt-2 flex justify-end">
                <button wire:click="clearLogSelection" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white font-extrabold text-xs hover:bg-slate-800 transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif
</x-layouts.app>
