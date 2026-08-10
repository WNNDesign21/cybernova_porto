        <!-- Filters Area -->
        <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <!-- Left Side: Search input & Select All -->
            <div class="flex items-center gap-4 flex-1 min-w-[280px]">
                <div class="flex items-center gap-2 bg-white border border-slate-200 px-3.5 py-2.5 rounded-xl shadow-sm cursor-pointer select-none">
                    <input type="checkbox" wire:model.live="selectAll" wire:click="toggleSelectAll" id="selectAllCheckbox" class="w-4 h-4 cursor-pointer accent-blue-600 rounded border-slate-300">
                    <label for="selectAllCheckbox" class="text-xs font-black text-slate-700 cursor-pointer">Pilih Semua</label>
                </div>

                <div class="flex-1 relative">
                    <input type="text" wire:model.live.debounce.300ms="searchPending" 
                           placeholder="Cari deskripsi, nominal, merek, kategori, outlet, staf..."
                           style="padding-left: 2.75rem; padding-right: 1.25rem; padding-top: 0.65rem; padding-bottom: 0.65rem;"
                           class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400 shadow-sm shadow-slate-100/50">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                </div>
            </div>

            <!-- Right Side: Sorting, Calendar & Reset Buttons -->
            <div class="flex items-center gap-2.5" x-data="{ open: false }" @click.outside="open = false">
                <!-- Sorting Dropdown -->
                <div class="relative">
                    <select wire:model="sortBy" 
                            style="padding-right: 2rem;"
                            class="bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 shadow-sm cursor-pointer outline-none appearance-none">
                        <option value="newest">Tanggal Terbaru</option>
                        <option value="oldest">Tanggal Terlama</option>
                        <option value="outlet">Berdasarkan Outlet</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>

                <!-- Filter Beban Kas -->
                <div class="relative">
                    <select wire:model.live="filterPaymentSource" 
                            style="padding-right: 2rem;"
                            class="bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 shadow-sm cursor-pointer outline-none appearance-none">
                        <option value="">Semua Beban Kas</option>
                        @foreach($paymentSources as $source)
                            <option value="{{ $source }}">{{ $source }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>

                <!-- Filter Jenis Beban -->
                <div class="relative">
                    <select wire:model.live="filterCategoryCode" 
                            style="padding-right: 2rem;"
                            class="bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 shadow-sm cursor-pointer outline-none appearance-none">
                        <option value="">Semua Jenis</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->code }}">{{ $category->code }} - {{ $category->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>

                <!-- Filter Merek Beban -->
                <div class="relative">
                    <select wire:model.live="filterBrandCode" 
                            style="padding-right: 2rem;"
                            class="bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 shadow-sm cursor-pointer outline-none appearance-none">
                        <option value="">Semua Merek</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->code }}">{{ $brand->code }} - {{ $brand->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>

                <!-- Date Filter Trigger Button -->
                <div class="relative">
                    <button type="button" @click="open = !open"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition-all shadow-sm cursor-pointer">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span>
                            @if($pendingStartDate && $pendingEndDate)
                                {{ \Carbon\Carbon::parse($pendingStartDate)->translatedFormat('d M') }} - {{ \Carbon\Carbon::parse($pendingEndDate)->translatedFormat('d M Y') }}
                            @elseif($pendingStartDate)
                                Mulai {{ \Carbon\Carbon::parse($pendingStartDate)->translatedFormat('d M Y') }}
                            @elseif($pendingEndDate)
                                S/d {{ \Carbon\Carbon::parse($pendingEndDate)->translatedFormat('d M Y') }}
                            @else
                                Semua Periode
                            @endif
                        </span>
                        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                    </button>

                    <!-- Popover Dropdown Panel -->
                    <div x-show="open" 
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                         class="absolute right-0 mt-2 w-72 bg-white rounded-2xl border border-slate-100 shadow-2xl p-4 z-50 space-y-4"
                         style="display: none;">
                        
                        <!-- Quick Presets -->
                        <div class="space-y-1.5">
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Pilih Cepat</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" 
                                        @click="$wire.set('pendingStartDate', null); $wire.set('pendingEndDate', null); open = false;"
                                        class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] transition-all text-left cursor-pointer">
                                    Semua Periode
                                </button>
                                <button type="button" 
                                        @click="$wire.set('pendingStartDate', '{{ now()->format('Y-m-d') }}'); $wire.set('pendingEndDate', '{{ now()->format('Y-m-d') }}'); open = false;"
                                        class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] transition-all text-left cursor-pointer">
                                    Hari Ini
                                </button>
                                <button type="button" 
                                        @click="$wire.set('pendingStartDate', '{{ now()->subDays(6)->format('Y-m-d') }}'); $wire.set('pendingEndDate', '{{ now()->format('Y-m-d') }}'); open = false;"
                                        class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] transition-all text-left cursor-pointer">
                                    7 Hari Terakhir
                                </button>
                                <button type="button" 
                                        @click="$wire.set('pendingStartDate', '{{ now()->startOfMonth()->format('Y-m-d') }}'); $wire.set('pendingEndDate', '{{ now()->format('Y-m-d') }}'); open = false;"
                                        class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] transition-all text-left cursor-pointer">
                                    Bulan Ini
                                </button>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-3.5 space-y-3">
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Kustom Tanggal</span>
                            <div class="space-y-2">
                                <div>
                                    <label class="block text-[9px] font-bold text-slate-500 mb-1">Mulai</label>
                                    <input type="date" wire:model.live="pendingStartDate"
                                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-2.5 py-1.5 rounded-lg text-xs font-semibold outline-none transition-all text-slate-800">
                                </div>
                                <div>
                                    <label class="block text-[9px] font-bold text-slate-500 mb-1">Selesai</label>
                                    <input type="date" wire:model.live="pendingEndDate"
                                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-2.5 py-1.5 rounded-lg text-xs font-semibold outline-none transition-all text-slate-800">
                                </div>
                            </div>
                        </div>

                        <!-- Apply Button -->
                        <button type="button" @click="open = false"
                                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-2 rounded-xl transition-all shadow-md shadow-blue-500/10 cursor-pointer text-center">
                            Terapkan
                        </button>
                    </div>
                </div>

                <!-- Reset Button -->
                @if($searchPending || $pendingStartDate || $pendingEndDate || $filterCategoryCode || $filterBrandCode || $filterPaymentSource)
                    <button type="button" 
                            wire:click="$set('searchPending', ''); $set('pendingStartDate', null); $set('pendingEndDate', null); $set('filterCategoryCode', ''); $set('filterBrandCode', ''); $set('filterPaymentSource', '');"
                            class="px-4 py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs transition-all cursor-pointer h-[38px] shadow-sm flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        <span>Reset</span>
                    </button>
                @endif
            </div>
        </div>
