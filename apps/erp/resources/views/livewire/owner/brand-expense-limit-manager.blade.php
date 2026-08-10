<div class="w-full py-6">
    <div class="mb-8 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Master Limit Saldo Merek</h1>
            <p class="text-xs font-semibold text-slate-500 mt-1">Kelola batas anggaran pengajuan beban untuk masing-masing merek beban secara bulanan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 xl:justify-end">
            <!-- Filter Jenis Beban -->
            <div class="relative w-44">
                <select wire:model.live="filterCategoryCode" class="w-full bg-white border border-slate-200 focus:border-blue-500 px-3 py-2.5 rounded-2xl text-[11px] font-bold text-slate-700 outline-none shadow-sm cursor-pointer">
                    <option value="">Semua Jenis Beban</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->code }}">{{ $cat->code }} - {{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Merek (Searchable Dropdown) -->
            <div x-data="{ open: false, search: @entangle('searchFilterBrand') }" class="relative w-48">
                <input type="text" 
                       x-model="search"
                       x-on:click="open = true"
                       x-on:click.away="open = false"
                       x-on:input="open = true"
                       placeholder="Cari Filter Merek..."
                       class="w-full bg-white border border-slate-200 focus:border-blue-500 px-3 py-2 rounded-2xl text-[11px] font-bold outline-none text-slate-700 shadow-sm">
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[9px] transition-transform" :class="open ? 'rotate-180' : ''">▼</span>
                
                {{-- Dropdown Card List --}}
                <div x-show="open" 
                     x-transition
                     class="absolute z-50 left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl p-1.5 space-y-0.5"
                     style="display: none;">
                    <div x-on:click="$wire.set('filterBrandCode', ''); search = ''; open = false"
                         class="p-2 rounded-xl hover:bg-blue-50/50 hover:text-blue-700 cursor-pointer transition-colors text-left text-[11px] font-black text-slate-600">
                        Semua Merek
                    </div>
                    <template x-for="brand in {{ json_encode($brands->map(fn($b) => ['code' => $b->code, 'name' => $b->name])) }}" :key="brand.code">
                        <div x-show="!search || brand.code.toLowerCase().includes(search.toLowerCase()) || brand.name.toLowerCase().includes(search.toLowerCase())"
                             x-on:click="
                                $wire.set('filterBrandCode', brand.code);
                                search = brand.code + ' - ' + brand.name;
                                open = false;
                             "
                             class="p-2 rounded-xl hover:bg-blue-50/50 hover:text-blue-700 cursor-pointer transition-colors text-left text-[11px] font-bold text-slate-800">
                            <span x-text="brand.code + ' - ' + brand.name"></span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Filter Periode -->
            <div class="relative w-36">
                <input type="month" wire:model.live="filterPeriod" class="w-full bg-white border border-slate-200 focus:border-blue-500 px-3 py-2 rounded-2xl text-[11px] font-bold text-slate-700 outline-none shadow-sm">
            </div>

            <!-- Per Page -->
            <div class="relative w-28">
                <select wire:model.live="perPage" class="w-full bg-white border border-slate-200 focus:border-blue-500 px-3 py-2.5 rounded-2xl text-[11px] font-bold text-slate-700 outline-none shadow-sm cursor-pointer">
                    <option value="10">10 / hal</option>
                    <option value="15">15 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                    <option value="100">100 / hal</option>
                </select>
            </div>

            <button type="button" wire:click="exportExcel"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-blue-50/10 text-slate-700 hover:text-blue-600 font-bold text-xs transition-all shadow-sm cursor-pointer">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Download Excel</span>
            </button>
            <button type="button" wire:click="downloadTemplate"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-blue-50/10 text-slate-700 hover:text-blue-600 font-bold text-xs transition-all shadow-sm cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Template Excel</span>
            </button>
            <button type="button" wire:click="$set('showUploadModal', true)"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-md shadow-emerald-500/10 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                <span>Upload Excel</span>
            </button>
            <button type="button" wire:click="openCreate"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-all shadow-md shadow-blue-500/10 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Limit</span>
            </button>
        </div>
    </div>

    <!-- Bulk Action Bar -->
    @if(count($selectedLimits) > 0)
        <div class="bg-rose-50 border border-rose-100 p-4 rounded-2xl mb-6 flex items-center justify-between shadow-sm animate-in fade-in slide-in-from-top-4 duration-200">
            <div class="flex items-center gap-2">
                <span class="text-rose-600 text-sm font-black">🗑️ {{ count($selectedLimits) }} Item Terpilih</span>
                <span class="text-slate-400 text-xs font-semibold">siap untuk dihapus secara massal.</span>
            </div>
            <button type="button" wire:click="deleteSelected" wire:confirm="Apakah Anda yakin ingin menghapus semua limit anggaran merek terpilih ini?"
                    class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black transition-all shadow-md shadow-rose-500/10 cursor-pointer">
                Hapus Terpilih
            </button>
        </div>
    @endif

    <!-- Table Section -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-slate-100/40 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="pl-6 py-4.5 w-10 text-center">
                            <input type="checkbox" wire:model.live="selectAll" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 outline-none transition-all cursor-pointer">
                        </th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Kode Merek</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Jenis Beban</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Nama Merek</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Periode</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Limit Anggaran</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Telah Terpakai</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Sisa Saldo</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Persentase</th>
                        <th class="px-6 py-4.5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($limits as $l)
                        @php
                            $percentage = $l->limit_amount > 0 ? ($l->spent_amount / $l->limit_amount) * 100 : 0;
                            $percentage = min($percentage, 100);
                            $colorClass = 'bg-blue-500';
                            if ($percentage >= 90) {
                                $colorClass = 'bg-rose-500';
                            } elseif ($percentage >= 75) {
                                $colorClass = 'bg-amber-500';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors {{ in_array($l->id, $selectedLimits) ? 'bg-blue-50/10' : '' }}">
                            <td class="pl-6 py-4 text-center">
                                <input type="checkbox" wire:model.live="selectedLimits" value="{{ $l->id }}" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 outline-none transition-all cursor-pointer">
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-black text-slate-800 text-xs">{{ $l->brand_code }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-lg text-[10px] font-extrabold border border-indigo-100">{{ $l->brand->category->name ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs font-bold text-slate-600">{{ $l->brand->name ?? 'Merek Tidak Diketahui' }}</span>
                            </td>
                            <td class="px-6 py-4 text-xs font-bold text-slate-600">
                                {{ \Carbon\Carbon::parse($l->period . '-01')->translatedFormat('F Y') }}
                            </td>
                            <td class="px-6 py-4 text-xs font-black text-slate-800 text-right">
                                Rp {{ number_format($l->limit_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-xs font-bold text-slate-600 text-right">
                                Rp {{ number_format($l->spent_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-xs font-black text-right {{ $l->remaining_amount < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                Rp {{ number_format($l->remaining_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 max-w-[150px]">
                                <div class="flex items-center gap-2.5 justify-center">
                                    <div class="w-20 bg-slate-100 rounded-full h-2 overflow-hidden">
                                        <div class="h-full rounded-full {{ $colorClass }}" style="width: {{ $percentage }}%"></div>
                                    </div>
                                    <span class="text-[10px] font-black text-slate-700">{{ number_format($percentage, 0) }}%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" wire:click="editLimit({{ $l->id }})"
                                            class="p-2 hover:bg-blue-50 text-slate-400 hover:text-blue-600 rounded-xl transition-all cursor-pointer">
                                        ✏️
                                    </button>
                                    <button type="button" wire:click="deleteLimit({{ $l->id }})"
                                            wire:confirm="Apakah Anda yakin ingin menghapus limit anggaran merek ini?"
                                            class="p-2 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded-xl transition-all cursor-pointer">
                                        🗑️
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-xs font-bold text-slate-400">
                                Belum ada limit anggaran merek yang ditentukan untuk periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($limits->hasPages())
            <div class="px-6 py-4 border-t border-slate-50 bg-slate-50/30">
                {{ $limits->links() }}
            </div>
        @endif
    </div>

    <!-- Create/Edit Modal (Alpine.js Controlled) -->
    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" style="display: none;" class="fixed inset-0 z-[100] overflow-y-auto flex items-start sm:items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" @click="$wire.closeCreateModal(); open = false"></div>

        <!-- Modal Content -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md my-auto overflow-hidden flex flex-col transform transition-all p-6 space-y-4 z-10">
            <div class="flex items-center justify-between border-b border-slate-50 pb-2">
                <h3 class="text-sm font-black text-slate-800 tracking-tight uppercase">
                    {{ $editingLimitId ? 'Edit Limit Anggaran Merek' : 'Tambah Limit Anggaran Merek' }}
                </h3>
                <button type="button" @click="$wire.closeCreateModal(); open = false" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-1.5 rounded-xl transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form wire:submit.prevent="save" class="space-y-4">
                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Merek Beban</label>
                    <select wire:model="selectedBrandCode" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold outline-none text-slate-800" {{ $editingLimitId ? 'disabled' : '' }}>
                        <option value="">-- Pilih Merek --</option>
                        @foreach($brands as $b)
                            <option value="{{ $b->code }}">{{ $b->code }} - {{ $b->name }}</option>
                        @endforeach
                    </select>
                    @error('selectedBrandCode') <span class="text-rose-500 text-[10px] font-bold block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Periode Bulan</label>
                    <input type="month" wire:model="period" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold outline-none text-slate-800" {{ $editingLimitId ? 'disabled' : '' }}>
                    @error('period') <span class="text-rose-500 text-[10px] font-bold block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Nominal Limit Saldo (Rp)</label>
                    <input type="text" wire:model.live="limitAmountDisplay" placeholder="Contoh: 1.000.000" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold outline-none text-slate-800">
                    @error('limitAmount') <span class="text-rose-500 text-[10px] font-bold block mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="$wire.closeCreateModal(); open = false"
                            class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4.5 py-2.5 bg-blue-600 hover:bg-blue-750 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-blue-500/10">
                        Simpan Limit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Upload Excel Modal (Alpine.js Controlled) -->
    <div x-data="{ openUpload: @entangle('showUploadModal') }" x-show="openUpload" style="display: none;" class="fixed inset-0 z-[100] overflow-y-auto flex items-start sm:items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" @click="$wire.cancelUpload(); openUpload = false"></div>

        <!-- Modal Content -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-2xl my-auto overflow-hidden flex flex-col transform transition-all z-10">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black text-slate-800 tracking-tight uppercase">Import Limit Anggaran Merek via Excel</h3>
                    <p class="text-[11px] font-bold text-slate-400 mt-1">Unggah file template Excel untuk memperbarui limit anggaran merek secara massal.</p>
                </div>
                <button type="button" @click="$wire.cancelUpload(); openUpload = false" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="p-6 space-y-5 max-h-[60vh] overflow-y-auto">
                <!-- Upload Dropzone -->
                <div class="flex items-center justify-center w-full">
                    <label for="brandLimitExcelInput" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-200 hover:border-blue-500 bg-slate-50/50 hover:bg-blue-50/5 rounded-3xl cursor-pointer transition-all p-4 text-center">
                        <span class="text-3xl mb-2">📥</span>
                        <span class="text-xs font-black text-slate-700">Pilih atau Seret File Excel Limit Di Sini</span>
                        <span class="text-[10px] font-semibold text-slate-400 mt-1">Hanya file berekstensi .xlsx atau .xls (Maks. 5MB)</span>
                    </label>
                    <input type="file" id="brandLimitExcelInput" wire:model="limitExcelFile" accept=".xlsx,.xls" class="hidden">
                </div>

                @if($limitExcelFile)
                    <div class="p-4 bg-blue-50 border border-blue-100 rounded-2xl flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl">📊</span>
                            <div>
                                <p class="text-xs font-black text-slate-800">{{ $limitExcelFile->getClientOriginalName() }}</p>
                                <p class="text-[10px] font-bold text-slate-400 mt-0.5">{{ number_format($limitExcelFile->getSize() / 1024, 0) }} KB</p>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Excel Preview Table -->
                @if(count($previewData) > 0)
                    <div>
                        <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3">Preview Data Excel ({{ count($previewData) }} Baris)</h4>
                        <div class="border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 text-[9px] font-black text-slate-400 uppercase tracking-widest bg-slate-50/50">
                                        <th class="px-4 py-3">Kode Merek</th>
                                        <th class="px-4 py-3">Nama Merek</th>
                                        <th class="px-4 py-3 text-right">Limit Anggaran</th>
                                        <th class="px-4 py-3">Periode</th>
                                        <th class="px-4 py-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50 text-[11px] font-semibold text-slate-600">
                                    @foreach($previewData as $p)
                                        <tr class="hover:bg-slate-50/30 transition-colors">
                                            <td class="px-4 py-3 font-bold text-slate-800">{{ $p['brand_code'] }}</td>
                                            <td class="px-4 py-3">{{ $p['brand_name'] }}</td>
                                            <td class="px-4 py-3 text-right font-black text-slate-800">Rp {{ number_format($p['limit_amount'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3">{{ $p['period'] }}</td>
                                            <td class="px-4 py-3 text-center">
                                                @if($p['status'] === 'Valid')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">Valid</span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-100" title="{{ $p['note'] }}">Error</span>
                                                @endif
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
                <button type="button" @click="$wire.cancelUpload(); openUpload = false"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="importLimits"
                        @if(empty($previewData)) disabled @endif
                        class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-emerald-500/10 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                    Proses Impor Limit
                </button>
            </div>
        </div>
    </div>
</div>
