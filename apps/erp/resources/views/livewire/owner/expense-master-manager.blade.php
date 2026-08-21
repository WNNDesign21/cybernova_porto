<div class="space-y-6">
    <!-- Header Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Total Categories Card -->
        <div
            class="bg-white/80 backdrop-blur-md rounded-3xl border border-slate-200/60 p-6 shadow-sm flex items-center justify-between hover:shadow-md transition-all duration-300">
            <div class="space-y-2">
                <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Total Jenis Beban (Kategori)</p>
                <h3 class="text-3xl font-black text-slate-800 tracking-tight">{{ \App\Models\ExpenseCategory::count() }}
                </h3>
            </div>
            <div class="p-3.5 bg-blue-50 text-blue-600 rounded-2xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
        </div>

        <!-- Total Brands Card -->
        <div
            class="bg-white/80 backdrop-blur-md rounded-3xl border border-slate-200/60 p-6 shadow-sm flex items-center justify-between hover:shadow-md transition-all duration-300">
            <div class="space-y-2">
                <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Total Merek Beban (Item)</p>
                <h3 class="text-3xl font-black text-slate-800 tracking-tight">{{ \App\Models\ExpenseBrand::count() }}
                </h3>
            </div>
            <div class="p-3.5 bg-indigo-50 text-indigo-600 rounded-2xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M7 7h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="bg-white rounded-3xl border border-slate-200/60 shadow-sm overflow-hidden">
        <!-- Tabs & Actions Bar -->
        <div
            class="border-b border-slate-100 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-50/50">
            <!-- Tabs -->
            <div class="flex items-center p-1 bg-slate-200/60 rounded-2xl w-fit">
                <button wire:click="switchTab('brands')"
                    class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer {{ $activeTab === 'brands' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Merek Beban
                </button>
                <button wire:click="switchTab('categories')"
                    class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer {{ $activeTab === 'categories' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Jenis Beban (Kategori)
                </button>
                <button wire:click="switchTab('payments')"
                    class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer {{ $activeTab === 'payments' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Metode Pembayaran
                </button>
                <button wire:click="switchTab('suppliers')"
                    class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer {{ $activeTab === 'suppliers' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Daftar Supplier
                </button>
                <button wire:click="switchTab('complaint_titles')"
                    class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer {{ $activeTab === 'complaint_titles' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                    Judul Keluhan
                </button>
            </div>

            <!-- Global Action Button & Excel Actions -->
            <div class="flex flex-wrap items-center gap-3">
                @if(in_array($activeTab, ['brands', 'categories']))
                    <button type="button" wire:click="downloadTemplate"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-blue-50/10 text-slate-700 hover:text-blue-600 font-bold text-xs transition-all shadow-sm cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span>Template Excel</span>
                    </button>
                    <button type="button" wire:click="exportData"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/10 text-slate-700 hover:text-indigo-600 font-bold text-xs transition-all shadow-sm cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M9 17v-2a4 4 0 00-4-4H3m18 0h-2a4 4 0 00-4 4v2m2 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                            </path>
                        </svg>
                        <span>Export Excel</span>
                    </button>
                    <button type="button" wire:click="openUploadModal"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-md shadow-emerald-500/10 cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span>Import Excel</span>
                    </button>
                @endif

                @if($activeTab === 'brands')
                    <button wire:click="openBrandModal"
                        class="flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-blue-600/10 active:scale-95 transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Merek
                    </button>
                @elseif($activeTab === 'categories')
                    <button wire:click="openCategoryModal"
                        class="flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-blue-600/10 active:scale-95 transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Kategori
                    </button>
                @elseif($activeTab === 'payments')
                    <button wire:click="openPaymentModal()"
                        class="flex items-center gap-2 bg-gradient-to-r from-emerald-600 to-teal-600 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-emerald-600/10 active:scale-95 transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Metode
                    </button>
                @elseif($activeTab === 'suppliers')
                    <button type="button" onclick="window.location.href='{{ route('supplier.template') }}'"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-blue-50/10 text-slate-700 hover:text-blue-600 font-bold text-xs transition-all shadow-sm cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span>Template Excel</span>
                    </button>
                    <button type="button" wire:click="exportSupplierData"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/10 text-slate-700 hover:text-indigo-600 font-bold text-xs transition-all shadow-sm cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M9 17v-2a4 4 0 00-4-4H3m18 0h-2a4 4 0 00-4 4v2m2 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                            </path>
                        </svg>
                        <span>Export Excel</span>
                    </button>
                    <button type="button" wire:click="openSupplierUploadModal"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-md shadow-emerald-500/10 cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span>Import Excel</span>
                    </button>
                    <button wire:click="openSupplierModal()"
                        class="flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-blue-600/10 active:scale-95 transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Supplier
                    </button>
                @elseif($activeTab === 'complaint_titles')
                    <button wire:click="openComplaintTitleModal"
                        class="flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-blue-600/10 active:scale-95 transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Judul Keluhan
                    </button>
                @endif
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row gap-4 items-center bg-white">
            @if($activeTab === 'brands')
                <div class="relative w-full md:w-80">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="searchBrand"
                        placeholder="Cari nama atau kode merek..."
                        class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all placeholder-slate-400">
                </div>

                <div class="w-full md:w-60">
                    <select wire:model.live="filterCategoryCode"
                        class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all">
                        <option value="">Semua Jenis Beban</option>
                        @foreach($allCategories as $cat)
                            <option value="{{ $cat->code }}">{{ $cat->code }} - {{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($activeTab === 'suppliers')
                <div class="relative w-full md:w-80">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="searchSupplier"
                        placeholder="Cari nama, kode, atau telp supplier..."
                        class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all placeholder-slate-400">
                </div>
            @elseif($activeTab === 'complaint_titles')
                <div class="relative w-full md:w-80">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="searchComplaintTitle"
                        placeholder="Cari judul keluhan..."
                        class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all placeholder-slate-400">
                </div>
            @else
                <div class="relative w-full md:w-80">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="searchCategory"
                        placeholder="Cari nama atau kode kategori..."
                        class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all placeholder-slate-400">
                </div>
            @endif
        </div>

        <!-- Content Area -->
        <div class="overflow-x-auto">
            @if($activeTab === 'brands')
                <!-- Brands Bulk Action Bar -->
                @if(count($selectedBrands) > 0)
                    <div class="px-6 py-3 bg-rose-50 border-b border-rose-100 flex items-center justify-between">
                        <span class="text-xs font-black text-rose-700">{{ count($selectedBrands) }} merek dipilih</span>
                        <button wire:click="confirmBulkDelete('brands')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl transition-all cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Hapus Terpilih ({{ count($selectedBrands) }})
                        </button>
                    </div>
                @endif
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50/70 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                            <th class="py-4 pl-6 pr-2 w-10">
                                <input type="checkbox" wire:model.live="selectAllBrands"
                                    class="w-3.5 h-3.5 rounded accent-rose-600 cursor-pointer">
                            </th>
                            <th class="py-4 px-6">Kode Merek</th>
                            <th class="py-4 px-6">Nama Merek</th>
                            <th class="py-4 px-6">Keterangan</th>
                            <th class="py-4 px-6">Jenis Beban (Kategori)</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                        @forelse($brands as $brand)
                            <tr
                                class="hover:bg-slate-50/40 transition-colors {{ in_array((string) $brand->id, $selectedBrands) ? 'bg-rose-50/30' : '' }}">
                                <td class="py-4 pl-6 pr-2">
                                    <input type="checkbox" wire:model.live="selectedBrands" value="{{ $brand->id }}"
                                        class="w-3.5 h-3.5 rounded accent-rose-600 cursor-pointer">
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span
                                        class="bg-blue-50 text-blue-600 px-3 py-1 rounded-xl text-[11px] font-black font-mono border border-blue-100">{{ $brand->code }}</span>
                                </td>
                                <td class="py-4 px-6 font-extrabold text-slate-800">
                                    <button wire:click="showBrandDetail({{ $brand->id }})"
                                        class="hover:text-blue-600 hover:underline cursor-pointer text-left focus:outline-none"
                                        title="Klik untuk lihat detail keterangan">
                                        {{ $brand->name }}
                                    </button>
                                </td>
                                <td class="py-4 px-6">
                                    @if($brand->description)
                                        <span wire:click="showBrandDetail({{ $brand->id }})"
                                            class="text-slate-600 text-xs truncate max-w-xs block cursor-pointer hover:text-blue-600">
                                            {{ \Illuminate\Support\Str::limit($brand->description, 45) }}
                                        </span>
                                    @else
                                        <span class="text-slate-300 italic text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6">
                                    @if($brand->category)
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-lg text-[9px] font-extrabold font-mono border border-slate-200">{{ $brand->category->code }}</span>
                                            <span class="text-slate-600 font-bold">{{ $brand->category->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-rose-500 italic font-bold">Tidak terikat</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" wire:click="toggleBrandStatus({{ $brand->id }})"
                                            class="sr-only peer" {{ $brand->is_active ? 'checked' : '' }}>
                                        <div
                                            class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500">
                                        </div>
                                        <span
                                            class="ml-2 text-[10px] font-extrabold {{ $brand->is_active ? 'text-emerald-600' : 'text-slate-400' }}">
                                            {{ $brand->is_active ? 'AKTIF' : 'NON-AKTIF' }}
                                        </span>
                                    </label>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap space-x-2">
                                    <!-- Edit Button -->
                                    <button wire:click="openBrandModal({{ $brand->id }})"
                                        class="p-2 bg-slate-100 text-slate-600 hover:bg-blue-50 hover:text-blue-600 rounded-xl transition-all cursor-pointer inline-flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>
                                    <!-- Delete Button -->
                                    <button
                                        onclick="confirm('Apakah Anda yakin ingin menghapus merek beban ini?') || event.stopImmediatePropagation()"
                                        wire:click="deleteBrand({{ $brand->id }})"
                                        class="p-2 bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-rose-600 rounded-xl transition-all cursor-pointer inline-flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400 font-bold">
                                    Tidak ada data merek beban yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <!-- Brands Pagination & Hapus Semua -->
                <div class="p-6 border-t border-slate-100 flex items-center justify-between">
                    <button wire:click="confirmBulkDelete('all_brands')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-rose-200 hover:bg-rose-50 text-rose-600 text-xs font-black rounded-xl transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Hapus Semua Merek
                    </button>
                    <div>
                        @if($brands->hasPages())
                            {{ $brands->links(data: ['scrollTo' => false]) }}
                        @endif
                    </div>
                </div>

            @elseif($activeTab === 'categories')
                <!-- Categories Bulk Action Bar -->
                @if(count($selectedCategories) > 0)
                    <div class="px-6 py-3 bg-rose-50 border-b border-rose-100 flex items-center justify-between">
                        <span class="text-xs font-black text-rose-700">{{ count($selectedCategories) }} kategori dipilih</span>
                        <button wire:click="confirmBulkDelete('categories')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl transition-all cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Hapus Terpilih ({{ count($selectedCategories) }})
                        </button>
                    </div>
                @endif
                <!-- Categories Table -->
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50/70 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                            <th class="py-4 pl-6 pr-2 w-10">
                                <input type="checkbox" wire:model.live="selectAllCategories"
                                    class="w-3.5 h-3.5 rounded accent-rose-600 cursor-pointer">
                            </th>
                            <th class="py-4 px-6">Kode Kategori</th>
                            <th class="py-4 px-6">Nama Kategori (Jenis Beban)</th>
                            <th class="py-4 px-6">Jumlah Merek Terikat</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                        @forelse($categories as $category)
                            <tr
                                class="hover:bg-slate-50/40 transition-colors {{ in_array((string) $category->id, $selectedCategories) ? 'bg-rose-50/30' : '' }}">
                                <td class="py-4 pl-6 pr-2">
                                    <input type="checkbox" wire:model.live="selectedCategories" value="{{ $category->id }}"
                                        class="w-3.5 h-3.5 rounded accent-rose-600 cursor-pointer">
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span
                                        class="bg-indigo-50 text-indigo-600 px-3 py-1 rounded-xl text-[11px] font-black font-mono border border-indigo-100">{{ $category->code }}</span>
                                </td>
                                <td class="py-4 px-6 font-extrabold text-slate-800">
                                    {{ $category->name }}
                                </td>
                                <td class="py-4 px-6">
                                    <span
                                        class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded-lg text-[10px] font-extrabold">{{ $category->brands_count ?? $category->brands()->count() }}
                                        Merek</span>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" wire:click="toggleCategoryStatus({{ $category->id }})"
                                            class="sr-only peer" {{ $category->is_active ? 'checked' : '' }}>
                                        <div
                                            class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500">
                                        </div>
                                        <span
                                            class="ml-2 text-[10px] font-extrabold {{ $category->is_active ? 'text-emerald-600' : 'text-slate-400' }}">
                                            {{ $category->is_active ? 'AKTIF' : 'NON-AKTIF' }}
                                        </span>
                                    </label>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap space-x-2">
                                    <!-- Edit Button -->
                                    <button wire:click="openCategoryModal({{ $category->id }})"
                                        class="p-2 bg-slate-100 text-slate-600 hover:bg-blue-50 hover:text-blue-600 rounded-xl transition-all cursor-pointer inline-flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>
                                    <!-- Delete Button -->
                                    <button
                                        onclick="confirm('PERINGATAN: Menghapus kategori ini juga akan menghapus seluruh merek beban di dalamnya secara cascade! Apakah Anda yakin?') || event.stopImmediatePropagation()"
                                        wire:click="deleteCategory({{ $category->id }})"
                                        class="p-2 bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-rose-600 rounded-xl transition-all cursor-pointer inline-flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400 font-bold">
                                    Tidak ada data kategori beban yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <!-- Categories Pagination & Hapus Semua -->
                <div class="p-6 border-t border-slate-100 flex items-center justify-between">
                    <button wire:click="confirmBulkDelete('all_categories')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-rose-200 hover:bg-rose-50 text-rose-600 text-xs font-black rounded-xl transition-all cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Hapus Semua Kategori & Merek
                    </button>
                    <div>
                        @if($categories->hasPages())
                            {{ $categories->links(data: ['scrollTo' => false]) }}
                        @endif
                    </div>
                </div>
            @elseif($activeTab === 'payments')
                <!-- Payment Methods Table -->
                <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                    <thead>
                        <tr
                            class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-6">#</th>
                            <th class="py-3 px-6">Nama Metode</th>
                            <th class="py-3 px-6">Tipe</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($paymentMethodsList as $pm)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-6 text-slate-400 font-bold">{{ $loop->iteration }}</td>
                                <td class="py-3.5 px-6 font-black text-slate-800">{{ $pm->name }}</td>
                                <td class="py-3.5 px-6">
                                    @if($pm->type === 'bank')
                                        <span
                                            class="bg-blue-50 text-blue-600 border border-blue-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">Bank</span>
                                    @elseif($pm->type === 'company_cash')
                                        <span
                                            class="bg-emerald-50 text-emerald-600 border border-emerald-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">Kas
                                            Perusahaan</span>
                                    @else
                                        <span
                                            class="bg-slate-100 text-slate-500 border border-slate-200 px-2 py-0.5 rounded text-[10px] font-black uppercase">Lainnya</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6">
                                    @if($pm->is_active)
                                        <span
                                            class="bg-emerald-50 text-emerald-600 border border-emerald-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">Aktif</span>
                                    @else
                                        <span
                                            class="bg-red-50 text-red-500 border border-red-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-right">
                                    <div class="flex gap-1.5 justify-end">
                                        <button type="button" wire:click="openPaymentModal({{ $pm->id }})"
                                            class="bg-blue-50 hover:bg-blue-100 text-blue-600 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-blue-100 transition-all cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="togglePaymentActive({{ $pm->id }})"
                                            class="{{ $pm->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-600 border-amber-100' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border-emerald-100' }} px-2.5 py-1.5 rounded-xl text-[10px] font-black border transition-all cursor-pointer">
                                            {{ $pm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" wire:click="deletePaymentMethod({{ $pm->id }})"
                                            wire:confirm="Hapus metode '{{ $pm->name }}'? Tidak bisa dihapus jika masih digunakan."
                                            class="bg-red-50 hover:bg-red-100 text-red-600 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-red-100 transition-all cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400 font-bold">Belum ada metode pembayaran.
                                    Klik "+ Tambah Metode".</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($activeTab === 'suppliers')
                <!-- Suppliers Table -->
                <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                    <thead>
                        <tr
                            class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-6">#</th>
                            <th class="py-3 px-6">Nama Supplier</th>
                            <th class="py-3 px-6">Kode</th>
                            <th class="py-3 px-6">Bank</th>
                            <th class="py-3 px-6">No. Rekening</th>
                            <th class="py-3 px-6">Keterangan</th>
                            <th class="py-3 px-6">No. Telepon</th>
                            <th class="py-3 px-6">Alamat</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($suppliersList as $supplier)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-6 text-slate-400 font-bold">
                                    {{ ($suppliersList->currentPage() - 1) * $suppliersList->perPage() + $loop->iteration }}
                                </td>
                                <td class="py-3.5 px-6 font-black text-slate-800">
                                    <button wire:click="showSupplierDetail({{ $supplier->id }})"
                                        class="hover:text-blue-600 hover:underline cursor-pointer text-left focus:outline-none"
                                        title="Klik untuk lihat detail keterangan supplier">
                                        {{ $supplier->name }}
                                    </button>
                                </td>
                                <td
                                    class="py-3.5 px-6 font-mono text-[10px] bg-slate-50 border border-slate-100 px-2 py-0.5 rounded text-slate-600 w-fit">
                                    {{ $supplier->code }}</td>
                                <td class="py-3.5 px-6 font-black text-slate-800 uppercase">
                                    @if($supplier->bank_name)
                                        <span
                                            class="bg-blue-50 text-blue-700 border border-blue-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">{{ $supplier->bank_name }}</span>
                                    @else
                                        <span class="text-slate-300 italic text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 font-mono text-slate-700 font-bold">
                                    {{ $supplier->bank_account_no ?: '-' }}
                                </td>
                                <td class="py-3.5 px-6">
                                    @if($supplier->description)
                                        <span wire:click="showSupplierDetail({{ $supplier->id }})"
                                            class="text-slate-600 text-xs truncate max-w-[180px] block cursor-pointer hover:text-blue-600"
                                            title="{{ $supplier->description }}">
                                            {{ \Illuminate\Support\Str::limit($supplier->description, 35) }}
                                        </span>
                                    @else
                                        <span class="text-slate-300 italic text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6">{{ $supplier->phone ?: '-' }}</td>
                                <td class="py-3.5 px-6 truncate max-w-[180px]" title="{{ $supplier->address }}">
                                    {{ $supplier->address ?: '-' }}</td>
                                <td class="py-3.5 px-6">
                                    @if($supplier->is_active)
                                        <span
                                            class="bg-emerald-50 text-emerald-600 border border-emerald-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">Aktif</span>
                                    @else
                                        <span
                                            class="bg-red-50 text-red-500 border border-red-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-right">
                                    <div class="flex gap-1.5 justify-end">
                                        <button type="button" wire:click="openSupplierModal({{ $supplier->id }})"
                                            class="bg-blue-50 hover:bg-blue-100 text-blue-600 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-blue-100 transition-all cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="toggleSupplierStatus({{ $supplier->id }})"
                                            class="{{ $supplier->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-600 border-amber-100' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border-emerald-100' }} px-2.5 py-1.5 rounded-xl text-[10px] font-black border transition-all cursor-pointer">
                                            {{ $supplier->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" wire:click="deleteSupplier({{ $supplier->id }})"
                                            wire:confirm="Hapus supplier '{{ $supplier->name }}'?"
                                            class="bg-red-50 hover:bg-red-100 text-red-600 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-red-100 transition-all cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-400 font-bold">Belum ada data supplier.
                                    Klik "+ Tambah Supplier".</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <!-- Pagination -->
                <div class="p-6 border-t border-slate-100 flex items-center justify-end">
                    <div>
                        @if($suppliersList->hasPages())
                            {{ $suppliersList->links(data: ['scrollTo' => false]) }}
                        @endif
                    </div>
                </div>
            @elseif($activeTab === 'complaint_titles')
                <!-- Complaint Titles Table -->
                <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                    <thead>
                        <tr
                            class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-6">#</th>
                            <th class="py-3 px-6">Judul Keluhan</th>
                            <th class="py-3 px-6">Penerima Pesan (Otomatis)</th>
                            <th class="py-3 px-6">Deskripsi Keterangan</th>
                            <th class="py-3 px-6">Template Pesan</th>
                            <th class="py-3 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($complaintTitlesList as $title)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-6 text-slate-400 font-bold">
                                    {{ ($complaintTitlesList->currentPage() - 1) * $complaintTitlesList->perPage() + $loop->iteration }}
                                </td>
                                <td class="py-3.5 px-6 font-black text-slate-800">{{ $title->title }}</td>
                                <td class="py-3.5 px-6">
                                    @php
                                        $targetIds = $title->target_position_ids ?? [];
                                        $targetUserIds = $title->target_user_ids ?? [];
                                        $assignedPositions = $positionsList->whereIn('id', $targetIds);
                                        $assignedUsers = $usersList->whereIn('user_id', $targetUserIds);
                                    @endphp
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($assignedPositions as $pos)
                                            <span class="bg-indigo-50 text-indigo-700 border border-indigo-100 px-2 py-0.5 rounded-lg text-[10px] font-extrabold">
                                                👔 {{ $pos->title }}
                                            </span>
                                        @endforeach
                                        @foreach($assignedUsers as $emp)
                                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2 py-0.5 rounded-lg text-[10px] font-extrabold">
                                                👤 {{ $emp->user->name ?? $emp->employee_code }}
                                            </span>
                                        @endforeach
                                        @if($assignedPositions->isEmpty() && $assignedUsers->isEmpty())
                                            <span class="text-slate-300 italic text-[11px]">Belum di-set (Manual)</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-6 text-slate-500 max-w-[200px] truncate" title="{{ $title->description }}">
                                    {{ $title->description ?: '-' }}
                                </td>
                                <td class="py-3.5 px-6 max-w-[220px]">
                                    @if($title->message_template)
                                        <div class="text-[10px] font-mono text-slate-600 bg-slate-50 border border-slate-200 p-1.5 rounded-xl truncate" title="{{ $title->message_template }}">
                                            📝 {{ Str::limit($title->message_template, 45) }}
                                        </div>
                                    @else
                                        <span class="text-slate-300 italic text-[10px]">Tanpa Template</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-right">
                                    <div class="flex gap-1.5 justify-end">
                                        <button type="button" wire:click="openComplaintTitleDetailModal({{ $title->id }})"
                                            class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-emerald-200 transition-all cursor-pointer flex items-center gap-1">
                                            👁️ Lihat
                                        </button>
                                        <button type="button" wire:click="openComplaintTitleModal({{ $title->id }})"
                                            class="bg-blue-50 hover:bg-blue-100 text-blue-600 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-blue-100 transition-all cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deleteComplaintTitle({{ $title->id }})"
                                            wire:confirm="Hapus judul keluhan '{{ $title->title }}'?"
                                            class="bg-red-50 hover:bg-red-100 text-red-600 px-2.5 py-1.5 rounded-xl text-[10px] font-black border border-red-100 transition-all cursor-pointer">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400 font-bold">Belum ada data judul keluhan.
                                    Klik "+ Tambah Judul Keluhan".</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <!-- Pagination -->
                <div class="p-6 border-t border-slate-100 flex items-center justify-end">
                    <div>
                        @if($complaintTitlesList->hasPages())
                            {{ $complaintTitlesList->links(data: ['scrollTo' => false]) }}
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Bulk Delete Confirmation Modal -->
    @if($showBulkDeleteModal)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm">
            <div class="bg-white rounded-3xl border border-slate-200/60 max-w-sm w-full shadow-2xl p-6 space-y-5">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-rose-100 rounded-2xl shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-rose-600" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-black text-slate-800">Konfirmasi Hapus</h4>
                        <p class="text-xs font-semibold text-slate-500 mt-1">
                            @if($bulkDeleteTarget === 'brands')
                                Anda akan menghapus <strong>{{ count($selectedBrands) }} merek beban</strong> yang dipilih.
                                Tindakan ini tidak dapat dibatalkan.
                            @elseif($bulkDeleteTarget === 'categories')
                                Anda akan menghapus <strong>{{ count($selectedCategories) }} kategori</strong> beserta seluruh
                                merek di dalamnya. Tindakan ini tidak dapat dibatalkan.
                            @elseif($bulkDeleteTarget === 'all_brands')
                                Anda akan menghapus <strong>SEMUA merek beban</strong> yang ada di sistem. Tindakan ini tidak
                                dapat dibatalkan!
                            @elseif($bulkDeleteTarget === 'all_categories')
                                Anda akan menghapus <strong>SEMUA kategori dan merek beban</strong> yang ada di sistem. Tindakan
                                ini tidak dapat dibatalkan!
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                    <button wire:click="$set('showBulkDeleteModal', false)"
                        class="px-5 py-2.5 border border-slate-200 rounded-2xl text-xs font-black text-slate-500 uppercase tracking-wider hover:bg-slate-50 active:scale-95 transition-all cursor-pointer">
                        Batal
                    </button>
                    <button wire:click="executeBulkDelete"
                        class="bg-rose-600 hover:bg-rose-700 text-white px-5 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider active:scale-95 transition-all cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Category Modal -->
    @if($showCategoryModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-all duration-300">
            <div class="bg-white rounded-3xl border border-slate-200/60 max-w-md w-full shadow-2xl p-6 space-y-6">
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest">
                        {{ $catId ? 'Edit Kategori Beban' : 'Tambah Kategori Beban' }}
                    </h3>
                    <button wire:click="closeCategoryModal"
                        class="text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form -->
                <form wire:submit.prevent="saveCategory" class="space-y-4">
                    <!-- Category Code -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Kode Kategori</label>
                        <input type="text" wire:model="catCode" placeholder="Contoh: 8-1000"
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all">
                        @error('catCode') <span
                        class="text-rose-500 text-[10px] font-black tracking-wide">{{ $message }}</span> @enderror
                    </div>

                    <!-- Category Name -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Nama Kategori (Jenis
                            Beban)</label>
                        <input type="text" wire:model="catName" placeholder="Contoh: BIAYA INTERNET"
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all">
                        @error('catName') <span
                        class="text-rose-500 text-[10px] font-black tracking-wide">{{ $message }}</span> @enderror
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="closeCategoryModal"
                            class="px-5 py-2.5 border border-slate-200 rounded-2xl text-xs font-black text-slate-500 uppercase tracking-wider hover:bg-slate-50 active:scale-95 transition-all cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-blue-600/10 active:scale-95 transition-all cursor-pointer">
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Brand Modal -->
    @if($showBrandModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-all duration-300">
            <div class="bg-white rounded-3xl border border-slate-200/60 max-w-md w-full shadow-2xl p-6 space-y-6">
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest">
                        {{ $brandId ? 'Edit Merek Beban' : 'Tambah Merek Beban' }}
                    </h3>
                    <button wire:click="closeBrandModal"
                        class="text-slate-400 hover:text-slate-600 transition-colors cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form -->
                <form wire:submit.prevent="saveBrand" class="space-y-4">
                    <!-- Brand Category Code Selection -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Jenis Beban (Kategori
                            Induk)</label>
                        <select wire:model="brandCategoryCode"
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all">
                            <option value="">Pilih Jenis Beban...</option>
                            @foreach($allCategories as $cat)
                                <option value="{{ $cat->code }}">{{ $cat->code }} - {{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('brandCategoryCode') <span
                        class="text-rose-500 text-[10px] font-black tracking-wide">{{ $message }}</span> @enderror
                    </div>

                    <!-- Brand Code -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Kode Merek</label>
                        <input type="text" wire:model="brandCode" placeholder="Contoh: 8-1003"
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all">
                        @error('brandCode') <span
                        class="text-rose-500 text-[10px] font-black tracking-wide">{{ $message }}</span> @enderror
                    </div>

                    <!-- Brand Name -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Nama Merek</label>
                        <input type="text" wire:model="brandName" placeholder="Contoh: INTERNET CAB03"
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all">
                        @error('brandName') <span
                        class="text-rose-500 text-[10px] font-black tracking-wide">{{ $message }}</span> @enderror
                    </div>

                    <!-- Brand Description (Keterangan Pop-up Alert saat pengajuan) -->
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex justify-between">
                            <span>Keterangan / Pesan Alert</span>
                            <span class="text-slate-400 font-normal lowercase">(muncul jika foto tidak di-upload)</span>
                        </label>
                        <textarea wire:model="brandDescription" rows="3"
                            placeholder="Contoh: Beban wajib upload foto KWH / struk asli"
                            class="w-full text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl p-3.5 outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all placeholder-slate-400"></textarea>
                        @error('brandDescription') <span
                        class="text-rose-500 text-[10px] font-black tracking-wide">{{ $message }}</span> @enderror
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="closeBrandModal"
                            class="px-5 py-2.5 border border-slate-200 rounded-2xl text-xs font-black text-slate-500 uppercase tracking-wider hover:bg-slate-50 active:scale-95 transition-all cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-2.5 rounded-2xl text-xs font-black uppercase tracking-wider hover:opacity-95 shadow-md shadow-blue-600/10 active:scale-95 transition-all cursor-pointer">
                            Simpan Merek
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Brand Detail & Description Alert Modal -->
    @if($showBrandDetailModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-all duration-300"
            wire:click.self="closeBrandDetailModal">
            <div
                class="bg-white rounded-3xl border border-slate-200/60 max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="p-6 bg-slate-900 text-white flex items-center justify-between">
                    <div>
                        <span
                            class="text-[10px] font-black text-blue-400 uppercase tracking-widest">{{ $detailBrandCode }}</span>
                        <h3 class="text-base font-black text-white mt-0.5">{{ $detailBrandName }}</h3>
                    </div>
                    <button wire:click="closeBrandDetailModal"
                        class="p-1 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                            </path>
                        </svg>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl space-y-2">
                        <div class="flex items-center gap-2 text-amber-800 font-extrabold text-xs">
                            <svg class="w-4 h-4 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Keterangan Merek Beban:</span>
                        </div>
                        <p class="text-xs font-semibold text-amber-900 leading-relaxed pl-6">
                            {{ $detailBrandDescription }}
                        </p>
                    </div>
                    <div class="text-[11px] font-semibold text-slate-400">
                        Jenis Beban: <strong class="text-slate-700 font-bold">{{ $detailBrandCategory }}</strong>
                    </div>
                    <div class="pt-2 flex justify-end">
                        <button wire:click="closeBrandDetailModal"
                            class="w-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs py-3 rounded-2xl transition-all cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Upload Excel Modal -->
    @if($showUploadModal)
        <div wire:key="upload-excel-expense-modal"
            class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
            <!-- Backdrop -->
            <div class="fixed inset-0 z-0"
                onclick="Livewire.find(document.querySelector('[wire\\:id]').getAttribute('wire:id')).set('showUploadModal', false)">
            </div>

            <!-- Modal Wrapper -->
            <div
                class="relative z-10 bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-4xl overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
                <!-- Header -->
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-slate-800 tracking-tight">Upload Excel Master Beban</h3>
                        <p class="text-xs font-bold text-slate-400 mt-0.5">Unggah berkas excel untuk menyetel Jenis & Merek
                            beban secara massal.</p>
                    </div>
                    <button type="button"
                        onclick="Livewire.find(this.closest('[wire\\:id]').getAttribute('wire:id')).set('showUploadModal', false)"
                        class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Body Content -->
                <div class="p-6 space-y-6 overflow-y-auto max-h-[65vh]">
                    <!-- Alert Messages -->
                    @if (session()->has('error'))
                        <div
                            class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-2xl font-bold text-xs flex items-center gap-3">
                            <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    <!-- Warning for Revisions -->
                    @if($revisionCount > 0)
                        <div
                            class="bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-2xl font-bold text-xs flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                            <div>
                                <span class="font-black text-amber-900 block">Peringatan Overwrite Data!</span>
                                <span class="font-normal text-amber-700 block mt-1">Terdeteksi {{ $revisionCount }} data yang
                                    berbeda dengan database saat ini. Melanjutkan impor akan **mereplace/menimpa** data lama
                                    dengan yang baru.</span>
                            </div>
                        </div>
                    @endif

                    <!-- Drag and Drop Box -->
                    <div
                        class="border-2 border-dashed border-slate-200 rounded-3xl bg-slate-50/50 p-8 text-center hover:bg-slate-50 transition-colors">
                        <label for="expenseExcelInput" class="cursor-pointer block">
                            <svg class="mx-auto h-12 w-12 text-slate-400" stroke="currentColor" fill="none"
                                viewBox="0 0 48 48">
                                <path
                                    d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="mt-4 text-xs font-bold text-slate-600">
                                <span>Pilih Berkas Excel</span> atau seret ke sini
                            </div>
                            <p class="text-[10px] font-semibold text-slate-400 mt-1">Hanya file berekstensi .xlsx atau .xls
                                (Maks. 5MB)</p>
                        </label>
                        <input type="file" id="expenseExcelInput" wire:model="expenseExcelFile" accept=".xlsx,.xls"
                            class="hidden">
                    </div>

                    @if($expenseExcelFile)
                        <div class="p-4 bg-blue-50 border border-blue-100 rounded-2xl flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="text-2xl">📊</span>
                                <div>
                                    <p class="text-xs font-black text-slate-800">
                                        {{ $expenseExcelFile->getClientOriginalName() }}</p>
                                    <p class="text-[10px] font-bold text-slate-400 mt-0.5">
                                        {{ number_format($expenseExcelFile->getSize() / 1024, 0) }} KB</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Excel Preview Table -->
                    @if(count($previewData) > 0)
                        <div>
                            <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3">Preview Data Excel
                                ({{ count($previewData) }} Baris)</h4>
                            <div class="border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr
                                            class="border-b border-slate-100 text-[9px] font-black text-slate-400 uppercase tracking-widest bg-slate-50/50">
                                            <th class="px-4 py-3">Kode Jenis</th>
                                            <th class="px-4 py-3">Nama Jenis</th>
                                            <th class="px-4 py-3">Kode Merek</th>
                                            <th class="px-4 py-3">Nama Merek</th>
                                            <th class="px-4 py-3 text-center">Status</th>
                                            <th class="px-4 py-3">Perbandingan / Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50 text-[11px] font-semibold text-slate-600">
                                        @foreach($previewData as $p)
                                            <tr class="hover:bg-slate-50/30 transition-colors">
                                                <td class="px-4 py-3 font-bold text-slate-800 font-mono">{{ $p['cat_code'] }}</td>
                                                <td class="px-4 py-3">{{ $p['cat_name'] }}</td>
                                                <td class="px-4 py-3 font-bold text-slate-800 font-mono">{{ $p['brand_code'] }}</td>
                                                <td class="px-4 py-3">{{ $p['brand_name'] }}</td>
                                                <td class="px-4 py-3 text-center">
                                                    @if($p['status'] === 'Valid Baru')
                                                        <span
                                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">Valid
                                                            Baru</span>
                                                    @elseif($p['status'] === 'Revisi')
                                                        <span
                                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-100">Revisi</span>
                                                    @elseif($p['status'] === 'Duplikat (Sama)')
                                                        <span
                                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-50 text-slate-500 border border-slate-200">Duplikat</span>
                                                    @else
                                                        <span
                                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-red-50 text-red-700 border border-red-100"
                                                            title="{{ $p['note'] }}">Error</span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-[10px] text-slate-400 font-bold max-w-[200px] truncate"
                                                    title="{{ $p['comparison'] ?: $p['note'] }}">
                                                    {{ $p['comparison'] ?: ($p['note'] ?: '-') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Footer Buttons -->
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2">
                    <button type="button"
                        onclick="Livewire.find(this.closest('[wire\\:id]').getAttribute('wire:id')).set('showUploadModal', false)"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="importExpenses" @if(empty($previewData)) disabled @endif
                        class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-emerald-500/10 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                        Proses Impor / Update
                    </button>
                </div>
            </div>
        </div>
    @endif
    {{-- Modal Tambah/Edit Metode Pembayaran --}}
    @if($showPaymentModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-3xl shadow-xl border border-slate-100 relative z-55">
                <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wide">{{ $pmId ? 'Edit' : 'Tambah' }}
                        Metode Pembayaran</h3>
                    <button type="button" wire:click="$set('showPaymentModal', false)"
                        class="text-slate-400 hover:text-slate-600 text-lg">×</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Nama Metode
                            <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="pmName" placeholder="Contoh: TF BNI"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('pmName') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Tipe <span
                                class="text-red-500">*</span></label>
                        <select wire:model="pmType"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                            <option value="bank">Bank (TF BCA, BRI, dll)</option>
                            <option value="company_cash">Kas Perusahaan (TKCAB)</option>
                            <option value="other">Lainnya</option>
                        </select>
                        @error('pmType') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showPaymentModal', false)"
                        class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="savePaymentMethod"
                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Tambah/Edit Supplier --}}
    @if($showSupplierModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-3xl shadow-xl border border-slate-100 relative z-55">
                <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wide">{{ $supId ? 'Edit' : 'Tambah' }}
                        Supplier</h3>
                    <button type="button" wire:click="closeSupplierModal"
                        class="text-slate-400 hover:text-slate-600 text-lg">×</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Nama
                            Supplier <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="supName" placeholder="Contoh: PT. Sumber Agung"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('supName') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Kode
                            Supplier (Opsional)</label>
                        <input type="text" wire:model="supCode"
                            placeholder="Contoh: SAG01 (Biarkan kosong untuk auto-generate)"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('supCode') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Nama
                                Bank</label>
                            <input type="text" wire:model="supBankName" placeholder="Contoh: BCA, Mandiri, BRI"
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                            @error('supBankName') <span
                            class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">No.
                                Rekening Supplier</label>
                            <input type="text" wire:model="supBankAccountNo" placeholder="Contoh: 1234567890"
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                            @error('supBankAccountNo') <span
                            class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">No. Telepon
                            / WA</label>
                        <input type="text" wire:model="supPhone" placeholder="Contoh: 08123456789"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('supPhone') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Alamat
                            Supplier</label>
                        <textarea wire:model="supAddress" placeholder="Masukkan alamat lengkap..." rows="2"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-3 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                        @error('supAddress') <span
                        class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Keterangan
                            / Catatan Khusus</label>
                        <textarea wire:model="supDescription"
                            placeholder="Contoh: Hanya untuk pembelian produk Indosat Voucher" rows="2"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-3 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                        @error('supDescription') <span
                        class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" wire:click="closeSupplierModal"
                        class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="saveSupplier"
                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Detail / Alert Keterangan Supplier --}}
    @if($showSupplierDetailModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm transition-all duration-300"
            wire:click.self="closeSupplierDetailModal">
            <div
                class="bg-white rounded-3xl border border-slate-200/60 max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <div class="p-6 bg-slate-900 text-white flex items-center justify-between">
                    <div>
                        <span
                            class="text-[10px] font-black text-emerald-400 uppercase tracking-widest">{{ $detailSupplierCode }}</span>
                        <h3 class="text-base font-black text-white mt-0.5">{{ $detailSupplierName }}</h3>
                    </div>
                    <button wire:click="closeSupplierDetailModal"
                        class="p-1 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                            </path>
                        </svg>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-2xl space-y-2">
                        <div class="flex items-center gap-2 text-blue-800 font-extrabold text-xs">
                            <svg class="w-4 h-4 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Keterangan / Catatan Supplier:</span>
                        </div>
                        <p class="text-xs font-semibold text-blue-950 leading-relaxed pl-6">
                            {{ $detailSupplierDescription }}
                        </p>
                    </div>

                    <div
                        class="space-y-2 text-xs font-semibold text-slate-600 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-[10px] font-black text-slate-400 uppercase block">Bank:</span>
                                <span class="font-bold text-slate-800 uppercase">{{ $detailSupplierBankName }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-black text-slate-400 uppercase block">No. Rekening:</span>
                                <span class="font-bold text-slate-800 font-mono">{{ $detailSupplierBankAccountNo }}</span>
                            </div>
                        </div>
                        <div>
                            <span class="text-[10px] font-black text-slate-400 uppercase block">No. Telepon:</span>
                            <span class="font-bold text-slate-800">{{ $detailSupplierPhone }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-black text-slate-400 uppercase block">Alamat:</span>
                            <span class="font-bold text-slate-800">{{ $detailSupplierAddress }}</span>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button wire:click="closeSupplierDetailModal"
                            class="w-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs py-3 rounded-2xl transition-all cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Upload Data Supplier --}}
    @if($showSupplierUploadModal)
        <div class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-3xl shadow-xl border border-slate-100 overflow-hidden">
                <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Upload Data Supplier</h3>
                        <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Format: .xlsx, .xls, .csv — Maks. 5MB</p>
                    </div>
                    <button wire:click="closeSupplierUploadModal"
                        class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                            </path>
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Hasil import --}}
                    @if(!empty($supplierUploadResult))
                        @if($supplierUploadResult['success'])
                            @php
                                $supImportedCount = $supplierUploadResult['count'] ?? 0;
                                $supSkippedCount = $supplierUploadResult['skipped'] ?? 0;
                            @endphp

                            @if($supImportedCount > 0 && $supSkippedCount == 0)
                                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-start gap-3">
                                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-xs font-black text-emerald-800">Import Berhasil Sempurna!</p>
                                        <p class="text-[11px] text-emerald-700 font-semibold mt-0.5">Seluruh {{ $supImportedCount }}
                                            data supplier berhasil diproses tanpa kendala.</p>
                                    </div>
                                </div>
                            @elseif($supImportedCount > 0 && $supSkippedCount > 0)
                                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start gap-3">
                                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                        </path>
                                    </svg>
                                    <div>
                                        <p class="text-xs font-black text-amber-900">Import Selesai dengan Catatan</p>
                                        <p class="text-[11px] text-amber-800 font-semibold mt-0.5">{{ $supImportedCount }} data berhasil
                                            diproses, namun terdapat {{ $supSkippedCount }} data yang ditolak.</p>
                                    </div>
                                </div>
                            @else
                                <div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-3">
                                    <svg class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-xs font-black text-red-800">Import Ditolak!</p>
                                        <p class="text-[11px] text-red-700 font-semibold mt-0.5">Tidak ada data baru yang dimasukkan.
                                            Seluruh {{ $supSkippedCount }} data ditolak karena tidak memenuhi kriteria metode import.
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- List Rincian Data Ditolak --}}
                            @if(!empty($supplierUploadResult['skippedDetails']))
                                <div class="space-y-2 mt-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-black text-rose-700 uppercase tracking-wider">Rincian Data Ditolak
                                            ({{ count($supplierUploadResult['skippedDetails']) }} Baris):</span>
                                    </div>
                                    <div
                                        class="max-h-48 overflow-y-auto border border-rose-200 rounded-2xl bg-rose-50/50 p-2 space-y-1.5 divide-y divide-rose-100">
                                        @foreach($supplierUploadResult['skippedDetails'] as $detail)
                                            <div class="pt-1.5 first:pt-0 text-xs text-rose-900 flex items-start gap-2">
                                                <span
                                                    class="bg-rose-200 text-rose-800 font-mono text-[10px] font-black px-1.5 py-0.5 rounded shrink-0">Baris
                                                    {{ $detail['row'] }}</span>
                                                <div class="flex-1">
                                                    <span class="font-black">{{ $detail['code'] }}</span> -
                                                    <span>{{ $detail['name'] }}</span>
                                                    <p class="text-[11px] font-semibold text-rose-700 mt-0.5">{{ $detail['reason'] }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-3">
                                <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div>
                                    <p class="text-xs font-black text-red-700">Import Gagal</p>
                                    <p class="text-[11px] text-red-600 font-semibold mt-0.5">{{ $supplierUploadResult['message'] }}
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endif

                    @if(empty($supplierUploadResult) || !($supplierUploadResult['success'] ?? false))
                        <form wire:submit.prevent="importSuppliers" class="space-y-4">
                            <div>
                                <label
                                    class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1.5">Metode
                                    Import <span class="text-red-500">*</span></label>
                                <select wire:model="supplierImportMode"
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3.5 text-xs font-bold text-slate-800 focus:outline-none focus:border-blue-500">
                                    <option value="">-- Pilih Metode --</option>
                                    <option value="create">Create</option>
                                    <option value="update">Update</option>
                                </select>
                                @error('supplierImportMode') <span
                                class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Pilih
                                    Berkas Excel/CSV <span class="text-red-500">*</span></label>
                                <input type="file" wire:key="supplier-file-input" wire:model="supplierExcelFile"
                                    accept=".xlsx,.xls,.csv"
                                    class="w-full text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer border border-slate-200 rounded-2xl p-2 bg-slate-50">
                                @error('supplierExcelFile') <span
                                class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div
                                class="bg-blue-50 border border-blue-100 rounded-2xl p-3 text-[10px] text-blue-700 font-semibold leading-relaxed">
                                <strong>Format header kolom Excel wajib:</strong><br>
                                <code class="bg-blue-100 px-1 rounded">code</code>, <code
                                    class="bg-blue-100 px-1 rounded">name</code>, <code
                                    class="bg-blue-100 px-1 rounded">phone</code>, <code
                                    class="bg-blue-100 px-1 rounded">address</code>, <code
                                    class="bg-blue-100 px-1 rounded">bank_name</code>, <code
                                    class="bg-blue-100 px-1 rounded">bank_account_no</code>, <code
                                    class="bg-blue-100 px-1 rounded">description</code>
                            </div>

                            <div class="flex gap-3 justify-end pt-2 border-t border-slate-100">
                                <button type="button" wire:click="closeSupplierUploadModal"
                                    class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" @if(!$supplierExcelFile) disabled @endif
                                    class="bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-sm cursor-pointer">
                                    <span wire:loading.remove wire:target="importSuppliers">Proses Import</span>
                                    <span wire:loading wire:target="importSuppliers" class="flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                stroke-width="4" />
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z" />
                                        </svg>
                                        Memproses...
                                    </span>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="flex gap-2 justify-end pt-2 border-t border-slate-100">
                            <button type="button" wire:click="resetSupplierUploadForm"
                                class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer">
                                Upload Berkas Lain
                            </button>
                            <button type="button" wire:click="closeSupplierUploadModal"
                                class="bg-slate-900 hover:bg-slate-800 text-white px-6 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Tambah/Edit Judul Keluhan --}}
    @if($showComplaintTitleModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-3xl shadow-xl border border-slate-100 relative z-55">
                <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wide">
                        {{ $complTitleId ? 'Edit' : 'Tambah' }} Judul Keluhan</h3>
                    <button type="button" wire:click="closeComplaintTitleModal"
                        class="text-slate-400 hover:text-slate-600 text-lg">×</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Judul
                            Keluhan <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="complTitleText" placeholder="Contoh: AC Rusak / Kurang Dingin"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('complTitleText') <span
                        class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">
                            Jabatan Penerima Pesan (Otomatis)
                        </label>
                        <select wire:model="complTitlePositions" multiple size="4"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800 text-xs">
                            @foreach($positionsList as $pos)
                                <option value="{{ $pos->id }}">👔 {{ $pos->title }}</option>
                            @endforeach
                        </select>
                        <span class="text-[10px] text-slate-400 font-medium mt-1 block">Tahan Ctrl/Cmd untuk memilih lebih dari 1 Jabatan.</span>
                        @error('complTitlePositions') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">
                            Personal Karyawan Penerima Pesan (Otomatis)
                        </label>
                        <select wire:model="complTitleUsers" multiple size="4"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800 text-xs">
                            @foreach($usersList as $emp)
                                <option value="{{ $emp->user_id ?: $emp->id }}">
                                    👤 {{ $emp->user->name ?? $emp->employee_code }} ({{ $emp->position?->title ?? 'Staf' }} - {{ $emp->outlet?->name ?? 'Pusat' }})
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[10px] text-slate-400 font-medium mt-1 block">Tahan Ctrl/Cmd untuk memilih lebih dari 1 Personal Karyawan Spesifik.</span>
                        @error('complTitleUsers') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Deskripsi /
                            Keterangan (Opsional)</label>
                        <textarea wire:model="complTitleDesc" placeholder="Jelaskan deskripsi singkat keluhan ini..." rows="2"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-3 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                        @error('complTitleDesc') <span
                        class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-blue-600 uppercase tracking-wider mb-2">
                            📝 Template Pesan (Otomatis Terisi di Form Karyawan)
                        </label>
                        <textarea wire:model="complTitleTemplate" placeholder="Tuliskan format draft isian awal / poin-poin laporan yang otomatis muncul saat karyawan memilih judul ini..." rows="5"
                            class="w-full bg-blue-50/40 border border-blue-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-3 rounded-2xl font-semibold transition-all outline-none text-slate-800 text-xs font-mono"></textarea>
                        <span class="text-[10px] text-slate-400 font-medium mt-1 block">Teks ini akan otomatis terisi di kolom "Isi Keluhan / Catatan *" pada halaman /employee/complaints ketika karyawan memilih judul ini.</span>
                        @error('complTitleTemplate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" wire:click="closeComplaintTitleModal"
                        class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="saveComplaintTitle"
                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">
                        Simpan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL POPUP LIHAT DETAIL JUDUL KELUHAN & TEMPLATE PESAN --}}
    @if($showComplaintTitleDetailModal)
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 flex items-center justify-center p-4" wire:click.self="closeComplaintTitleDetailModal">
            <div class="bg-white w-full rounded-3xl border border-slate-100 overflow-hidden shadow-2xl flex flex-col animate-in fade-in zoom-in-95 duration-200 max-w-xl max-h-[90vh]">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Detail Judul Keluhan & Template Pesan</h3>
                        <p class="text-[10px] font-bold text-slate-400">Rincian penerima otomatis dan format draft pesan laporan karyawan.</p>
                    </div>
                    <button type="button" wire:click="closeComplaintTitleDetailModal" class="w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-400 hover:text-slate-700 font-bold flex items-center justify-center cursor-pointer transition-all">&times;</button>
                </div>

                <div class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                    <div>
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block mb-1">Judul Keluhan / Subjek</span>
                        <span class="text-sm font-black text-slate-900 block">{{ $detailComplaintTitleText }}</span>
                    </div>

                    @if($detailComplaintTitleDesc)
                        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block mb-1">Deskripsi Keterangan</span>
                            <p class="text-slate-700 font-semibold leading-relaxed">{{ $detailComplaintTitleDesc }}</p>
                        </div>
                    @endif

                    <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-100 space-y-2">
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block">Penerima Pesan Otomatis:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @php
                                $detailPositions = $positionsList->whereIn('id', $detailComplaintTitlePositions);
                                $detailUsers = $usersList->whereIn('user_id', $detailComplaintTitleUsers);
                            @endphp
                            @foreach($detailPositions as $pos)
                                <span class="bg-indigo-50 text-indigo-700 border border-indigo-100 px-2.5 py-1 rounded-xl text-[10px] font-black">
                                    👔 {{ $pos->title }}
                                </span>
                            @endforeach
                            @foreach($detailUsers as $emp)
                                <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2.5 py-1 rounded-xl text-[10px] font-black">
                                    👤 {{ $emp->user->name ?? $emp->employee_code }}
                                </span>
                            @endforeach
                            @if($detailPositions->isEmpty() && $detailUsers->isEmpty())
                                <span class="text-slate-400 italic text-[11px]">Belum di-set (Diisi manual oleh karyawan)</span>
                            @endif
                        </div>
                    </div>

                    <div class="bg-blue-50/50 p-4 rounded-2xl border border-blue-100 space-y-2">
                        <span class="text-[9px] font-black text-blue-600 uppercase tracking-wider block">📝 Template Pesan (Draft Otomatis):</span>
                        @if($detailComplaintTitleTemplate)
                            <div class="bg-white p-3.5 rounded-xl border border-blue-200 text-slate-800 font-mono text-[11px] whitespace-pre-wrap leading-relaxed">
                                {{ $detailComplaintTitleTemplate }}
                            </div>
                        @else
                            <div class="text-slate-400 italic text-[11px] bg-white p-3 rounded-xl border border-slate-200 text-center font-medium">
                                Belum ada template pesan yang di-set untuk judul keluhan ini.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end flex-shrink-0">
                    <button type="button" wire:click="closeComplaintTitleDetailModal" class="bg-slate-900 hover:bg-slate-800 text-white px-5 py-2 rounded-xl font-bold text-xs cursor-pointer transition-all">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>