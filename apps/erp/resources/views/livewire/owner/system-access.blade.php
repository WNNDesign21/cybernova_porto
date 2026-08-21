<div x-data="{ activeCategory: '' }" class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="flex h-2 w-2 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="text-xs font-black text-blue-600 uppercase tracking-widest">Sistem Otorisasi</span>
            </div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight">Pengaturan Akses Sistem</h1>
            <p class="text-slate-500 text-xs font-semibold mt-1">Kelola dan batasi akses menu aplikasi secara presisi berdasarkan Departemen, Jabatan, atau Pengecualian User.</p>
        </div>
    </div>

    <!-- Main Workspace (Split-Panel Kiri-Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- ================= PANEL KIRI (MASTER SELEKTOR) ================= -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
            <!-- Tab Switcher Aktor -->
            <div class="flex border-b border-slate-100 bg-slate-50/50 p-2 gap-1.5">
                <button wire:click="setTargetType('position')" 
                        class="flex-1 py-2 px-1 rounded-xl text-[11px] font-black tracking-wide transition-all cursor-pointer border border-transparent flex items-center justify-center gap-1 {{ $targetType === 'position' ? 'bg-white text-blue-600 shadow-sm border-slate-200/40' : 'text-slate-500 hover:text-slate-700' }}">
                    💼 Jabatan
                </button>
                <button wire:click="setTargetType('user')" 
                        class="flex-1 py-2 px-1 rounded-xl text-[11px] font-black tracking-wide transition-all cursor-pointer border border-transparent flex items-center justify-center gap-1 {{ $targetType === 'user' ? 'bg-white text-blue-600 shadow-sm border-slate-200/40' : 'text-slate-500 hover:text-slate-700' }}">
                    👤 Override
                </button>
            </div>

            <!-- List Aktor Aktif -->
            <div class="p-4 max-h-[60vh] overflow-y-auto space-y-1 bg-white">
                @if($targetType === 'position')
                    <!-- JABATAN LIST -->
                    @forelse($positionsList as $pos)
                        <button wire:click="selectTarget({{ $pos['id'] }})" 
                                class="w-full text-left px-4 py-3 rounded-2xl transition-all font-bold text-xs flex items-center justify-between border cursor-pointer {{ $targetId == $pos['id'] ? 'bg-blue-50/50 text-blue-600 border-blue-100 shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-50/60 border-transparent' }}">
                            <span class="truncate">{{ $pos['title'] }}</span>
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5 {{ $targetId == $pos['id'] ? 'text-blue-500' : 'text-slate-300' }}"></i>
                        </button>
                    @empty
                        <div class="text-center py-8 text-slate-400 text-xs">Belum ada jabatan.</div>
                    @endforelse

                @elseif($targetType === 'user')
                    <!-- USER OVERRIDE SEARCH & LIST -->
                    <div class="space-y-3">
                        <!-- Search Box -->
                        <div class="relative flex items-center mb-2">
                            <input type="text" 
                                   wire:model.live="userSearch" 
                                   placeholder="Cari user untuk diberi override..."
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-3 pr-3 py-2.5 rounded-2xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400 shadow-sm">
                            
                            <!-- Suggestions Dropdown -->
                            @if(!empty($userSearchResults))
                                <div class="absolute top-full left-0 z-35 w-full mt-1 bg-white rounded-2xl border border-slate-100 shadow-xl overflow-hidden divide-y divide-slate-50">
                                    @foreach($userSearchResults as $u)
                                        <button type="button" 
                                                wire:click="selectUserOverride({{ $u['id'] }})"
                                                class="w-full text-left p-3 hover:bg-slate-50 flex items-center justify-between cursor-pointer transition-colors outline-none border-none">
                                            <div class="flex flex-col gap-0.5 min-w-0">
                                                <span class="text-xs font-bold text-slate-700 truncate">{{ $u['name'] }}</span>
                                                <span class="text-[9px] font-semibold text-slate-400 truncate">{{ $u['email'] }}</span>
                                            </div>
                                            <span class="text-[8px] font-black uppercase text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 shrink-0 ml-2">Pilih</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- User List with Override -->
                        <div class="space-y-1">
                            @forelse($usersList as $user)
                                <button wire:click="selectTarget({{ $user['id'] }})" 
                                        class="w-full text-left px-4 py-3 rounded-2xl transition-all font-bold text-xs flex items-center justify-between border cursor-pointer {{ $targetId == $user['id'] ? 'bg-blue-50/50 text-blue-600 border-blue-100 shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-50/60 border-transparent' }}">
                                    <div class="flex flex-col min-w-0 pr-2">
                                        <span class="truncate text-slate-800 font-extrabold">{{ $user['name'] }}</span>
                                        <span class="text-[9px] text-slate-400 font-semibold truncate">{{ $user['email'] }}</span>
                                    </div>
                                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 shrink-0 {{ $targetId == $user['id'] ? 'text-blue-500' : 'text-slate-300' }}"></i>
                                </button>
                            @empty
                                <div class="text-center py-6 text-slate-400 text-xs font-semibold bg-slate-50 rounded-2xl border border-slate-100">
                                    Belum ada pengecualian user aktif.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- ================= PANEL KANAN (DETAIL CONFIGURATOR) ================= -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden flex flex-col relative min-h-[50vh]">
            
            <!-- Loading Indicator -->
            <div wire:loading wire:target="setAccessLevel, setTargetType, selectTarget, executeCopyPermissions" class="absolute inset-0 bg-white/50 backdrop-blur-[1px] z-30 flex items-center justify-center transition-all">
                <div class="bg-white shadow-lg border border-slate-100 px-4 py-2.5 rounded-2xl flex items-center gap-2.5">
                    <span class="flex h-2.5 w-2.5 rounded-full bg-blue-600 animate-ping"></span>
                    <span class="text-xs font-black text-slate-700 tracking-tight">Memproses...</span>
                </div>
            </div>

            <!-- Panel Header -->
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Target Pengaturan</span>
                    <h2 class="text-lg font-black text-slate-800 tracking-tight flex items-center gap-2">
                        @if($targetType === 'department') 🏢
                        @elseif($targetType === 'position') 💼
                        @elseif($targetType === 'user') 👤
                        @endif
                        {{ $targetName ?: 'Silakan Pilih Target' }}
                    </h2>
                </div>

                <div class="flex items-center gap-2.5">
                    <!-- Search Input -->
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari menu..." 
                           class="bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2 rounded-2xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400 w-full sm:w-44 shadow-sm">
                    
                    @if($targetId && $targetType !== 'user')
                        <!-- Copy Permission Button -->
                        <button type="button" wire:click="openCopyModal" 
                                class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3.5 py-2 rounded-2xl text-xs font-extrabold transition-all border border-slate-200 cursor-pointer flex items-center gap-1.5 justify-center shadow-sm shrink-0">
                            📋 <span>Salin Akses</span>
                        </button>
                    @endif
                </div>
            </div>

            @if($targetId)
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-0" x-data="{
                    simMode: 'desktop',
                    simMenuKey: '',
                    simMenuName: '',
                    simMenuLevel: 'none'
                }">
                    <!-- Left Configurator (3/5 cols) -->
                    <div class="lg:col-span-3 divide-y divide-slate-100 max-h-[75vh] overflow-y-auto border-r border-slate-100">
                        @php
                        $catIcons = [
                            'overview' => '📁',
                            'financial' => '💵',
                            'management' => '👥',
                            'my_attendance' => '📅',
                            'self_service' => '⚙️',
                            'upload_report' => '📤',
                            'approval' => '✅',
                            'stock_opname' => '📋',
                            'keluh_kesah' => '💬',
                            'sales_visit' => '📍',
                            'asset_management' => '📦'
                        ];
                        $catLabels = [
                            'overview' => 'Overview Laporan',
                            'financial' => 'Financial (Keuangan Owner & Manager)',
                            'management' => 'Management (Data Roster & Pegawai)',
                            'my_attendance' => 'Absensi Saya (Self-Service Staf)',
                            'self_service' => 'Keuangan Staf (Kasbon & Payslip)',
                            'upload_report' => 'Upload Laporan POS',
                            'approval' => 'Persetujuan / Approval',
                            'stock_opname' => 'Stock Opname',
                            'keluh_kesah' => 'Pesan',
                            'sales_visit' => 'Kunjungan Sales',
                            'asset_management' => 'Manajemen Aset'
                        ];
                    @endphp

                    @foreach($permissionsGrouped as $category => $items)
                        <div x-data="{ isOpen: activeCategory === '{{ $category }}' }" x-init="$watch('activeCategory', val => isOpen = (val === '{{ $category }}'))" class="bg-white">
                            <!-- Accordion Header -->
                            <button @click="activeCategory = (activeCategory === '{{ $category }}' ? '' : '{{ $category }}')"
                                    class="w-full flex items-center justify-between px-6 py-4.5 bg-slate-50/20 hover:bg-slate-50/50 transition-colors border-b border-slate-100 outline-none cursor-pointer">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-base">{{ $catIcons[$category] ?? '📁' }}</span>
                                    <span class="text-xs sm:text-sm font-black text-slate-800 tracking-wide uppercase">
                                        {{ $catLabels[$category] ?? $category }}
                                    </span>
                                    <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded-lg text-[9px] font-black uppercase tracking-wider ml-2">
                                        {{ count($items) }} Menu
                                    </span>
                                </div>
                                <span class="text-xs text-slate-405 font-black" x-text="isOpen ? '▲' : '▼'"></span>
                            </button>

                            <!-- Accordion Content -->
                            <div x-show="isOpen" x-collapse class="divide-y divide-slate-50 bg-white">
                                @foreach($items as $item)
                                    <div class="px-6 py-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50/30 transition-colors"
                                         @mouseenter="simMenuKey = '{{ $item['menu_key'] }}'; simMenuName = '{{ $item['menu_name'] }}'; simMenuLevel = '{{ $item['current_level'] }}'">
                                        <!-- Menu Info -->
                                        <div class="space-y-1 flex-1 min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-black text-slate-800 text-sm truncate">{{ $item['menu_name'] }}</span>
                                                @if(($item['type'] ?? '') === 'halaman')
                                                    <span class="bg-blue-50 text-blue-700 border border-blue-100 px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-wider">Halaman</span>
                                                @else
                                                    <span class="bg-amber-50 text-amber-700 border border-amber-100 px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-wider">Modul</span>
                                                @endif
                                                @if($item['danger'])
                                                    <span class="bg-red-50 text-red-650 border border-red-100 px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-wider">Sensitif</span>
                                                @endif
                                            </div>
                                            <p class="text-[10px] text-slate-400 font-semibold leading-relaxed max-w-[420px]">{{ $item['description'] }}</p>
                                            <div class="text-[8px] text-slate-350 font-mono">Key: {{ $item['menu_key'] }}</div>
                                        </div>

                                        <!-- Segmented Slider Access Buttons -->
                                        @if($item['menu_key'] === 'approvals_attendance')
                                            <div class="bg-blue-50/70 border border-blue-200/80 px-3.5 py-2 rounded-2xl flex items-center gap-2 text-blue-700 shadow-sm shrink-0">
                                                <span class="text-xs">🔒</span>
                                                <div class="flex flex-col text-[9px] font-extrabold">
                                                    <span>Level: <span class="uppercase font-black text-indigo-700">{{ $item['current_level'] }}</span></span>
                                                    <span class="text-[8px] font-semibold text-slate-500">Terkunci Otomatis (Diatur di /owner/attendance-settings)</span>
                                                </div>
                                            </div>
                                        @else
                                            <div class="bg-slate-100 p-1.5 rounded-2xl flex items-center gap-1 self-start md:self-auto shrink-0 shadow-inner">
                                                <button wire:click="setAccessLevel('{{ $item['menu_key'] }}', 'none')" 
                                                        @click="simMenuLevel = 'none'"
                                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border-none outline-none {{ $item['current_level'] === 'none' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-400 hover:text-slate-600' }}">
                                                    None
                                                </button>
                                                <button wire:click="setAccessLevel('{{ $item['menu_key'] }}', 'view')" 
                                                        @click="simMenuLevel = 'view'"
                                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border-none outline-none {{ $item['current_level'] === 'view' ? 'bg-blue-600 text-white shadow-md shadow-blue-500/10' : 'text-slate-400 hover:text-slate-600' }}">
                                                    View
                                                </button>
                                                <button wire:click="setAccessLevel('{{ $item['menu_key'] }}', 'edit')" 
                                                        @click="simMenuLevel = 'edit'"
                                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border-none outline-none {{ $item['current_level'] === 'edit' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/10' : 'text-slate-400 hover:text-slate-600' }}">
                                                    Edit
                                                </button>
                                                <button wire:click="setAccessLevel('{{ $item['menu_key'] }}', 'full')" 
                                                        @click="simMenuLevel = 'full'"
                                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border-none outline-none {{ $item['current_level'] === 'full' ? 'bg-purple-600 text-white shadow-md shadow-purple-500/10' : 'text-slate-400 hover:text-slate-600' }}">
                                                    Full
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    </div>

                    <!-- Right: Live Interactive Simulation Card (2/5 cols) -->
                    <div class="lg:col-span-2 bg-slate-50/50 p-5 flex flex-col gap-4 border-l border-slate-100">
                        <div class="flex items-center justify-between">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Live Access Simulator</span>
                            
                            <!-- Simulator Mode Toggle -->
                            <div class="bg-white p-1 rounded-xl border border-slate-200/60 shadow-sm flex gap-1">
                                <button type="button" @click="simMode = 'desktop'" 
                                        :class="simMode === 'desktop' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                        class="px-2.5 py-1 rounded-lg text-[9px] font-black transition-all border-none cursor-pointer">
                                    🖥️ Desktop
                                </button>
                                <button type="button" @click="simMode = 'mobile'" 
                                        :class="simMode === 'mobile' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                        class="px-2.5 py-1 rounded-lg text-[9px] font-black transition-all border-none cursor-pointer">
                                    📱 Mobile
                                </button>
                            </div>
                        </div>

                        <!-- Main Simulator Shell -->
                        <div class="flex-1 flex flex-col justify-center items-center py-4">
                            
                            <!-- DESKTOP SIMULATOR MOCKUP -->
                            <template x-if="simMode === 'desktop'">
                                <div class="w-full bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden flex flex-col transition-all duration-300" style="aspect-ratio: 16/10; font-size: 10px;">
                                    <!-- Browser Header Bar -->
                                    <div class="bg-slate-100 px-3 py-2 border-b border-slate-200 flex items-center gap-2">
                                        <div class="flex gap-1">
                                            <span class="w-2.5 h-2.5 rounded-full bg-red-400"></span>
                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                                        </div>
                                        <div class="bg-white border border-slate-200 rounded-lg px-2 py-0.5 text-[8px] text-slate-400 font-mono w-48 truncate">
                                            msbcore.my.id/owner/system-access
                                        </div>
                                    </div>
                                    
                                    <!-- App Layout -->
                                    <div class="flex-1 flex overflow-hidden min-h-0 relative">
                                        <!-- Sidebar -->
                                        <div class="w-24 bg-slate-900 text-slate-400 p-2 flex flex-col gap-1.5 shrink-0">
                                            <div class="h-4 bg-slate-800 rounded mb-2"></div>
                                            <div class="h-3 bg-slate-800 rounded w-16"></div>
                                            <div class="h-3 bg-slate-800 rounded w-12"></div>
                                            
                                            <!-- Dynamic Sidebar Menu Item Simulator -->
                                            <template x-if="simMenuKey">
                                                <div class="p-1.5 rounded text-[7px] font-bold transition-all"
                                                     :class="simMenuLevel === 'none' ? 'bg-red-950/40 text-red-400 border border-red-900/30' : 'bg-blue-600/10 text-blue-400 border border-blue-500/20'">
                                                    <span x-text="simMenuLevel === 'none' ? '🔒' : '👁️'"></span>
                                                    <span x-text="simMenuName" class="truncate block max-w-16"></span>
                                                </div>
                                            </template>
                                        </div>
                                        
                                        <!-- App Content Screen -->
                                        <div class="flex-1 p-3 bg-slate-50 flex flex-col gap-2 overflow-y-auto relative">
                                            
                                            <!-- 403 ACCESS DENIED OVERLAY -->
                                            <div x-show="simMenuLevel === 'none'" 
                                                 class="absolute inset-0 bg-red-50/95 flex flex-col items-center justify-center p-4 text-center z-10 transition-all duration-300">
                                                <span class="text-xl mb-1">🛑</span>
                                                <span class="font-black text-red-650 text-[10px] tracking-wider uppercase">403 Forbidden</span>
                                                <p class="text-[8px] text-slate-400 font-bold mt-0.5 leading-tight">Izin ditolak. Halaman ini tidak diaktifkan untuk Anda.</p>
                                            </div>
                                            
                                            <!-- Normal Content Simulation -->
                                            <div class="flex justify-between items-center border-b border-slate-200 pb-1.5">
                                                <div class="space-y-0.5">
                                                    <span class="text-[9px] font-black text-slate-800 block" x-text="simMenuName || 'Pilih menu...'"></span>
                                                    <span class="text-[6px] text-slate-400 block font-mono" x-text="simMenuKey ? 'Route: ' + simMenuKey : 'Arahkan kursor ke baris menu'"></span>
                                                </div>
                                                
                                                <!-- Action Buttons inside Simulator -->
                                                <div class="flex gap-1">
                                                    <button type="button" :disabled="simMenuLevel === 'view'" 
                                                            :class="simMenuLevel === 'view' ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-blue-600 text-white'"
                                                            class="px-2 py-1 rounded text-[7px] font-black border-none flex items-center gap-0.5 transition-all">
                                                        <span x-text="simMenuLevel === 'view' ? '🔒' : '➕'"></span> Tambah
                                                    </button>
                                                    <button type="button" :disabled="simMenuLevel === 'view'" 
                                                            :class="simMenuLevel === 'view' ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-red-600 text-white'"
                                                            class="px-2 py-1 rounded text-[7px] font-black border-none flex items-center gap-0.5 transition-all">
                                                        <span x-text="simMenuLevel === 'view' ? '🔒' : '🗑️'"></span> Hapus
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <div class="bg-white border border-slate-200 rounded-xl p-3 flex-1 flex flex-col justify-center items-center text-center text-slate-400">
                                                <span class="text-lg">📊</span>
                                                <span class="text-[8px] font-extrabold text-slate-650 mt-1 block">Live Preview Area</span>
                                                <p class="text-[7px] font-semibold text-slate-400 max-w-[150px] leading-tight">Ubah opsi akses di sebelah kiri untuk melihat reaksi simulator.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- MOBILE SIMULATOR MOCKUP -->
                            <template x-if="simMode === 'mobile'">
                                <div class="w-48 bg-slate-900 p-2.5 rounded-[32px] shadow-lg border border-slate-800 transition-all duration-300" style="aspect-ratio: 9/16; font-size: 8px;">
                                    <div class="w-full h-full bg-white rounded-[24px] overflow-hidden flex flex-col relative">
                                        <!-- Notch / Camera bar -->
                                        <div class="bg-slate-100 h-4 border-b border-slate-200 flex justify-center items-center shrink-0">
                                            <div class="w-10 h-1.5 bg-slate-900 rounded-full"></div>
                                        </div>
                                        
                                        <!-- Mobile Screen Layout -->
                                        <div class="flex-1 bg-slate-50 flex flex-col p-2.5 min-h-0 relative overflow-y-auto">
                                            <!-- 403 ACCESS DENIED OVERLAY (MOBILE) -->
                                            <div x-show="simMenuLevel === 'none'" 
                                                 class="absolute inset-0 bg-red-50/98 flex flex-col items-center justify-center p-3 text-center z-10 transition-all duration-300">
                                                <span class="text-lg mb-1">🛑</span>
                                                <span class="font-black text-red-650 text-[9px] tracking-wider uppercase">403 Forbidden</span>
                                                <p class="text-[7px] text-slate-400 font-bold mt-0.5 leading-tight">Akses diblokir oleh Direktur.</p>
                                            </div>

                                            <!-- Content Header -->
                                            <div class="flex justify-between items-center border-b border-slate-200 pb-1 mb-2">
                                                <span class="font-black text-slate-800 text-[8px] truncate max-w-[90px]" x-text="simMenuName || 'Pilih menu...'"></span>
                                                <span class="bg-blue-100 text-blue-800 px-1 py-0.5 rounded text-[6px] font-black uppercase" x-text="simMenuLevel"></span>
                                            </div>
                                            
                                            <!-- Mobile Actions Widget -->
                                            <div class="bg-white border border-slate-200 rounded-xl p-2 flex flex-col gap-1.5">
                                                <div class="flex justify-between items-center">
                                                    <span class="text-[6px] text-slate-400 font-semibold">Tindakan Cepat</span>
                                                    <span class="text-[6px] font-black" :class="simMenuLevel === 'view' ? 'text-red-500' : 'text-emerald-500'" x-text="simMenuLevel === 'view' ? 'Kunci' : 'Aktif'"></span>
                                                </div>
                                                <div class="grid grid-cols-2 gap-1">
                                                    <button type="button" :disabled="simMenuLevel === 'view'"
                                                            :class="simMenuLevel === 'view' ? 'bg-slate-100 text-slate-400' : 'bg-emerald-600 text-white'"
                                                            class="py-1 rounded text-[6px] font-black border-none cursor-pointer flex items-center justify-center gap-0.5 transition-all">
                                                        <span x-text="simMenuLevel === 'view' ? '🔒' : '✅'"></span> Proses
                                                    </button>
                                                    <button type="button" :disabled="simMenuLevel === 'view'"
                                                            :class="simMenuLevel === 'view' ? 'bg-slate-100 text-slate-400' : 'bg-red-600 text-white'"
                                                            class="py-1 rounded text-[6px] font-black border-none cursor-pointer flex items-center justify-center gap-0.5 transition-all">
                                                        <span x-text="simMenuLevel === 'view' ? '🔒' : '❌'"></span> Tolak
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Bottom Navigation Bar Mobile -->
                                        <div class="bg-slate-900 h-8 border-t border-slate-800 flex justify-around items-center shrink-0">
                                            <span class="text-[8px]">🏠</span>
                                            <span class="text-[8px] bg-slate-800 p-0.5 rounded" :class="simMenuLevel === 'none' ? 'opacity-40' : 'opacity-100'">📍</span>
                                            <span class="text-[8px]">👤</span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            @else
                <!-- Empty State (No Target Selected) -->
                <div class="flex-1 flex flex-col items-center justify-center py-20 px-6 text-center">
                    <span class="text-4xl mb-3">👈</span>
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest">Belum Ada Target Terpilih</h3>
                    <p class="text-xs text-slate-400 font-semibold mt-1 max-w-[280px]">Pilih salah satu Departemen, Jabatan, atau User di panel kiri untuk mulai mengatur hak akses.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- ================= MODAL SALIN AKSES (COPY PERMISSIONS) ================= -->
    @if($showCopyModal)
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50 animate-in fade-in-50 duration-200">
            <div class="bg-white rounded-3xl w-full max-w-[420px] shadow-2xl border border-slate-100 overflow-hidden transform transition-all animate-in zoom-in-95 duration-200">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white">
                    <div>
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest flex items-center gap-1.5">
                            📋 Salin Hak Akses
                        </h3>
                        <p class="text-[10px] text-slate-400 mt-0.5 font-semibold">Gandakan seluruh hak akses dari sumber terpilih ke target saat ini.</p>
                    </div>
                    <button wire:click="$set('showCopyModal', false)" class="text-slate-400 hover:text-slate-600 font-bold bg-transparent border-none text-lg cursor-pointer">✕</button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="bg-blue-50/50 border border-blue-100 p-4 rounded-2xl space-y-1 text-xs">
                        <div class="text-slate-400 font-semibold">Target Penerima (Saat Ini):</div>
                        <div class="font-extrabold text-blue-700 flex items-center gap-1.5">
                            @if($targetType === 'department') 🏢 Departemen
                            @elseif($targetType === 'position') 💼 Jabatan
                            @endif
                            "{{ $targetName }}"
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Pilih Sumber Salin Akses:</label>
                        <select wire:model="copySourceId" 
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-2.5 rounded-2xl text-xs font-semibold outline-none text-slate-800 cursor-pointer">
                            <option value="">-- Pilih Sumber --</option>
                            @if($targetType === 'department')
                                @foreach($departmentsList as $dept)
                                    @if($dept !== $targetId)
                                        <option value="{{ $dept }}">🏢 {{ $dept }}</option>
                                    @endif
                                @endforeach
                            @elseif($targetType === 'position')
                                @foreach($positionsList as $pos)
                                    @if($pos['id'] != $targetId)
                                        <option value="{{ $pos['id'] }}">💼 {{ $pos['title'] }}</option>
                                    @endif
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex justify-end gap-2 flex-shrink-0">
                    <button wire:click="$set('showCopyModal', false)" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                    <button wire:click="executeCopyPermissions" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer border-none">Proses Salin</button>
                </div>
            </div>
        </div>
    @endif
</div>
