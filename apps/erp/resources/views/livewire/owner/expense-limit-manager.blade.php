<div class="w-full py-6">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Master Limit Saldo Beban</h1>
            <p class="text-xs font-semibold text-slate-500 mt-1">Kelola batas anggaran pengajuan beban untuk masing-masing departemen per cabang secara bulanan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="downloadTemplate"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-blue-50/10 text-slate-700 hover:text-blue-600 font-bold text-sm transition-all shadow-sm shadow-slate-100/50 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Download Template Excel</span>
            </button>
            <button type="button" wire:click="$set('showUploadModal', true)"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition-all shadow-md shadow-emerald-500/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                <span>Upload Excel Limit</span>
            </button>
            <button type="button" wire:click="openCreate"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition-all shadow-md shadow-blue-500/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Limit Anggaran</span>
            </button>
        </div>
    </div>

    <!-- Alert Messages -->
    @if (session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-2xl mb-6 font-bold text-sm flex items-center gap-3 shadow-sm">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-2xl mb-6 font-bold text-sm flex items-center gap-3 shadow-sm">
            <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Filters Section -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-slate-100/40 p-6 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- Filter Outlet -->
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Filter Cabang</label>
                <select wire:model.live="filterOutletId" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 outline-none transition-all">
                    <option value="">Semua Cabang</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->code }} - {{ $o->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Period -->
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Filter Periode (Bulan)</label>
                <input type="month" wire:model.live="filterPeriod" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-700 outline-none transition-all">
            </div>

            <!-- Reset Button -->
            <div class="flex items-end">
                @if($filterOutletId || $filterPeriod)
                    <button type="button" wire:click="$set('filterOutletId', ''); $set('filterPeriod', '');"
                            class="px-4 py-2.5 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs transition-all cursor-pointer h-[38px] w-full text-center">
                        Reset Filter
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Limits Table Card -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-slate-100/40 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest bg-slate-50/50">
                        <th class="px-6 py-4">Cabang</th>
                        <th class="px-6 py-4">Periode</th>
                        <th class="px-6 py-4 text-right">Limit Anggaran</th>
                        <th class="px-6 py-4 text-right">Terpakai</th>
                        <th class="px-6 py-4 text-right">Sisa Limit</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                    @forelse($limits as $limit)
                        <tr class="hover:bg-slate-50/30 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-black text-slate-800">{{ $limit->outlet->name }}</div>
                                <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $limit->outlet->code }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-500">
                                {{ \Carbon\Carbon::parse($limit->period . '-01')->translatedFormat('F Y') }}
                            </td>
                            <td class="px-6 py-4 text-right font-black text-slate-800">
                                Rp {{ number_format($limit->limit_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-amber-600">
                                Rp {{ number_format($limit->spent_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right font-black {{ $limit->remaining_amount > 0 ? 'text-blue-600' : 'text-red-500' }}">
                                Rp {{ number_format($limit->remaining_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" wire:click="editLimit({{ $limit->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold text-[11px] transition-all cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="deleteLimit({{ $limit->id }})"
                                            wire:confirm="Yakin ingin menghapus limit anggaran ini?"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 font-bold text-[11px] transition-all cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center text-slate-400">
                                <p class="text-xs font-bold">Belum ada data limit anggaran untuk periode filter ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($limits->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $limits->links() }}
            </div>
        @endif
    </div>

    <!-- Create/Edit Modal -->
    @if($showCreateModal)
    <div wire:key="create-edit-limit-modal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <!-- Backdrop -->
        <div class="fixed inset-0" wire:click="closeCreateModal"></div>

        <!-- Modal Wrapper -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
            <!-- Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-800 tracking-tight">{{ $editingLimitId ? 'Edit' : 'Tambah' }} Limit Anggaran</h3>
                    <p class="text-xs font-bold text-slate-400 mt-0.5">Atur limit saldo beban operasional bulanan.</p>
                </div>
                <button type="button" wire:click="closeCreateModal" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Body Form -->
            <form wire:submit.prevent="save">
                <div class="p-6 space-y-4">
                    <!-- Cabang / Outlet -->
                    <div>
                        <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Cabang (Outlet)</label>
                        <select wire:model="selectedOutletId" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                            <option value="">Pilih Cabang</option>
                            @foreach($outlets as $o)
                                <option value="{{ $o->id }}">{{ $o->code }} - {{ $o->name }}</option>
                            @endforeach
                        </select>
                        @error('selectedOutletId') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Periode -->
                    <div>
                        <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Periode Bulan</label>
                        <input type="month" wire:model="period" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                        @error('period') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Limit Nominal -->
                    <div>
                        <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Limit Saldo Anggaran</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
                            <input type="text" wire:model.live="limitAmountDisplay" placeholder="0" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-3 rounded-2xl text-sm font-bold transition-all outline-none text-slate-800">
                        </div>
                        @error('limitAmount') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Footer Buttons -->
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeCreateModal"
                            class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-blue-500/10">
                        Simpan Limit
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Upload Excel Modal -->
    @if($showUploadModal)
    <div wire:key="upload-excel-limit-modal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <!-- Backdrop -->
        <div class="fixed inset-0" onclick="Livewire.find(document.querySelector('[wire\\:id]').getAttribute('wire:id')).set('showUploadModal', false)"></div>

        <!-- Modal Wrapper -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-4xl overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
            <!-- Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-800 tracking-tight">Upload Excel Limit Saldo Beban</h3>
                    <p class="text-xs font-bold text-slate-400 mt-0.5">Unggah berkas excel untuk menyetel limit saldo anggaran secara massal.</p>
                </div>
                <button type="button" 
                    onclick="Livewire.find(this.closest('[wire\\:id]').getAttribute('wire:id')).set('showUploadModal', false)"
                    class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Body Content -->
            <div class="p-6 space-y-6 overflow-y-auto max-h-[65vh]">
                <!-- Drag and Drop Box -->
                <div class="border-2 border-dashed border-slate-200 rounded-3xl bg-slate-50/50 p-8 text-center hover:bg-slate-50 transition-colors">
                    <label for="limitExcelInput" class="cursor-pointer block">
                        <svg class="mx-auto h-12 w-12 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="mt-4 text-xs font-bold text-slate-600">
                            <span>Pilih Berkas Excel</span> atau seret ke sini
                        </div>
                        <p class="text-[10px] font-semibold text-slate-400 mt-1">Hanya file berekstensi .xlsx atau .xls (Maks. 5MB)</p>
                    </label>
                    <input type="file" id="limitExcelInput" wire:model="limitExcelFile" accept=".xlsx,.xls" class="hidden">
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
                                        <th class="px-4 py-3">Kode Cabang</th>
                                        <th class="px-4 py-3">Nama Cabang</th>
                                        <th class="px-4 py-3 text-right">Limit Saldo</th>
                                        <th class="px-4 py-3">Periode</th>
                                        <th class="px-4 py-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50 text-[11px] font-semibold text-slate-600">
                                    @foreach($previewData as $p)
                                        <tr class="hover:bg-slate-50/30 transition-colors">
                                            <td class="px-4 py-3 font-bold text-slate-800">{{ $p['outlet_code'] }}</td>
                                            <td class="px-4 py-3">{{ $p['outlet_name'] }}</td>
                                            <td class="px-4 py-3 text-right font-black text-slate-800">Rp {{ number_format($p['limit_amount'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3">{{ $p['period'] }}</td>
                                            <td class="px-4 py-3 text-center">
                                                @if($p['status'] === 'Valid')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">Valid</span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold bg-red-50 text-red-700 border border-red-100" title="{{ $p['note'] }}">Error</span>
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
                <button type="button" 
                        onclick="Livewire.find(this.closest('[wire\\:id]').getAttribute('wire:id')).set('showUploadModal', false)"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" 
                        wire:click="importLimits"
                        @if(empty($previewData)) disabled @endif
                        class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-emerald-500/10 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                    Proses Impor Limit
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
