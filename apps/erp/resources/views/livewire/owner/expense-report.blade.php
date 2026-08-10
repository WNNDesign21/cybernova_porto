<div>
    @if(session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl text-xs font-bold mb-6 flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold ml-2">✕</button>
        </div>
    @endif

    <!-- Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-6 mb-8">
        <!-- Approved Metric -->
        <div wire:click="setStatusFilter('paid')" 
             class="bg-white border rounded-3xl p-6 shadow-sm flex items-center justify-between cursor-pointer select-none transition-all duration-200 hover:border-emerald-300 hover:shadow-md {{ $statusFilter === 'paid' ? 'ring-2 ring-emerald-500 border-transparent shadow-emerald-100/50' : 'border-slate-100 shadow-slate-100/40' }}">
            <div>
                <span class="text-xs font-black text-slate-400 uppercase tracking-wider block">Beban Selesai (Paid)</span>
                <span class="text-2xl font-black text-slate-900 mt-2 block">Rp {{ number_format($totalApproved, 0, ',', '.') }}</span>
                <span class="text-[10px] text-emerald-500 font-bold mt-1 block">Telah ditransfer & lunas</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100/50 shadow-sm shadow-emerald-500/5">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <!-- Pending Metric -->
        <div wire:click="setStatusFilter('pending_all')" 
             class="bg-white border rounded-3xl p-6 shadow-sm flex items-center justify-between cursor-pointer select-none transition-all duration-200 hover:border-amber-300 hover:shadow-md {{ $statusFilter === 'pending_all' ? 'ring-2 ring-amber-500 border-transparent shadow-amber-100/50' : 'border-slate-100 shadow-slate-100/40' }}">
            <div>
                <span class="text-xs font-black text-slate-400 uppercase tracking-wider block">Beban Tertunda (Pending)</span>
                <span class="text-2xl font-black text-amber-600 mt-2 block">Rp {{ number_format($totalPending, 0, ',', '.') }}</span>
                <span class="text-[10px] text-amber-500 font-bold mt-1 block">Menunggu ACC Manager/Direktur/Bayar</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100/50 shadow-sm shadow-amber-500/5">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <!-- Rejected Metric (Beban Reject) -->
        <div wire:click="setStatusFilter('rejected')" 
             class="bg-white border rounded-3xl p-6 shadow-sm flex items-center justify-between cursor-pointer select-none transition-all duration-200 hover:border-red-300 hover:shadow-md {{ $statusFilter === 'rejected' ? 'ring-2 ring-red-500 border-transparent shadow-red-100/50' : 'border-slate-100 shadow-slate-100/40' }}">
            <div>
                <span class="text-xs font-black text-slate-400 uppercase tracking-wider block">Beban Ditolak (Reject)</span>
                <span class="text-2xl font-black text-red-600 mt-2 block">Rp {{ number_format($totalRejected, 0, ',', '.') }}</span>
                <span class="text-[10px] text-red-500 font-bold mt-1 block">Beban yang ditolak Owner</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center border border-red-100/50 shadow-sm shadow-red-500/5">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <!-- Total Count Metric -->
        <div wire:click="setStatusFilter('')" 
             class="bg-white border rounded-3xl p-6 shadow-sm flex items-center justify-between cursor-pointer select-none transition-all duration-200 hover:border-blue-300 hover:shadow-md {{ $statusFilter === '' ? 'ring-2 ring-blue-500 border-transparent shadow-blue-100/50' : 'border-slate-100 shadow-slate-100/40' }}">
            <div>
                <span class="text-xs font-black text-slate-400 uppercase tracking-wider block">Total Pengajuan</span>
                <span class="text-2xl font-black text-blue-600 mt-2 block">{{ $totalCount }} Transaksi</span>
                <span class="text-[10px] text-blue-500 font-bold mt-1 block">Seluruh data dalam filter aktif</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100/50 shadow-sm shadow-blue-500/5">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm shadow-slate-100/40 mb-8">
        <div class="flex flex-col gap-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-9 gap-4">
                <!-- Start Date -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Mulai</label>
                    <input type="date" wire:model.live="startDate" 
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                </div>

                <!-- End Date -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Selesai</label>
                    <input type="date" wire:model.live="endDate" 
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                </div>

                <!-- Outlet Filter -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Outlet / Cabang</label>
                    <select wire:model.live="outletId" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">Semua Outlet</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}">{{ $outlet->code }} - {{ $outlet->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Category Filter -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Jenis Beban</label>
                    <select wire:model.live="categoryCode" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">Semua Jenis</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->code }}">{{ $category->code }} - {{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Brand Filter (Dropdown) -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Merek Beban</label>
                    <select wire:model.live="brandCode" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">Semua Merek</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->code }} - {{ $brand->name }}">{{ $brand->code }} - {{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Cost Center (Pengukuhan) Filter -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Pengukuhan</label>
                    <select wire:model.live="costCenterFilter" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">Semua Pengukuhan</option>
                        @foreach($costCenters as $cc)
                            <option value="{{ $cc }}">{{ $cc }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sumber Kas Beban Filter -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Sumber Kas Beban</label>
                    <select wire:model.live="paymentSourceFilter" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">Semua Sumber Kas</option>
                        <option value="company_cash">Kas Beban Perusahaan (TKCAB)</option>
                        <option value="bank_cash_all">Semua Kas Bank</option>
                        <option value="TF BCA">TF BCA/Kas Bank BCA</option>
                        <option value="TF Mandiri">TF Mandiri/Kas Bank Mandiri</option>
                        <option value="TF BRI">TF BRI/Kas Bank BRI</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Status</label>
                    <select wire:model.live="statusFilter" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">Semua Status</option>
                        <option value="pending">Pending Manager</option>
                        <option value="manager_approved">Pending Direktur</option>
                        <option value="approved">Pending Pembayaran</option>
                        <option value="paid">Paid</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>

                <!-- Search -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cari Deskripsi</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Ketik kata kunci..." 
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-between items-center border-t border-slate-100 pt-4">
                <button type="button" wire:click="resetFilters" 
                        class="bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-600 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Reset Filter
                </button>

                <div class="flex items-center gap-2 flex-wrap">
                    @if(auth()->user()->isOwner())
                    <button type="button" wire:click="openSettingModal" 
                            class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl text-xs font-black transition-all border border-slate-200 cursor-pointer flex items-center gap-1.5 justify-center">
                        ⚙️ <span>Setting Akses</span>
                    </button>
                    @endif

                    <button type="button" wire:click="openImportSetup" 
                            class="text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-lg shadow-blue-500/10 px-5 py-2.5 rounded-xl text-xs font-black transition-all flex items-center gap-1.5 cursor-pointer select-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Impor Excel</span>
                    </button>

                    <button type="button" wire:click="$set('showImportRollbackModal', true)" 
                            class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 hover:border-rose-200 px-4 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0019 16V8a1 1 0 00-1.6-.8l-5.334 4zM4.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0011 16V8a1 1 0 00-1.6-.8l-5.334 4z"></path></svg>
                        <span>Rollback</span>
                    </button>

                    <button type="button" wire:click="exportExcel" 
                            class="text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 shadow-lg shadow-emerald-500/10 px-5 py-2.5 rounded-xl text-xs font-black transition-all flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <span>Ekspor Excel</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm shadow-slate-100/40">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5">Tanggal</th>
                        <th class="py-3.5 px-4">Outlet</th>
                        <th class="py-3.5 px-4">Pengukuhan (Alokasi Beban/Unit)</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Permohonan Kas</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Payment Kas</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Kategori & Merek</th>
                        <th class="py-3.5 px-4">Keterangan / Diajukan</th>
                        <th class="py-3.5 px-4 hidden md:table-cell">No IPOS</th>
                        <th class="py-3.5 px-4">Jumlah</th>
                        <th class="py-3.5 px-4 text-center font-black">Status</th>
                        <th class="py-3.5 px-5 text-right font-black">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($expenses as $item)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-5 text-slate-600">
                                {{ \Carbon\Carbon::parse($item->date)->format('d/m/Y') }}
                            </td>
                            <td class="py-4 px-4 text-slate-800">
                                @if($item->outlet)
                                    <div class="font-bold">{{ $item->outlet->name }}</div>
                                    <div class="text-[9px] text-slate-400 font-bold uppercase tracking-wider mt-0.5">{{ $item->outlet->code }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-4 px-4 text-slate-700">
                                <span class="bg-slate-100 text-slate-700 px-2 py-1 rounded text-[10px] font-bold">
                                    {{ $item->cost_center ?: ($item->outlet->name ?? '-') }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-bold text-slate-700 hidden sm:table-cell">
                                {{ $item->payment_method ?: '-' }}
                            </td>
                            <td class="py-4 px-4 font-black text-slate-900 hidden sm:table-cell">
                                @if($item->payment_source)
                                    <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded text-[10px] font-black uppercase border border-blue-100">
                                        {{ $item->payment_source }}
                                    </span>
                                @elseif($item->payment_method)
                                    <span class="bg-slate-100 text-slate-500 px-2 py-0.5 rounded text-[10px] font-bold uppercase border border-slate-200" title="Fallback (Data Awal)">
                                        {{ $item->payment_method }}
                                    </span>
                                @else
                                    <span class="text-slate-400 font-bold">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 hidden sm:table-cell">
                                <div class="font-black text-slate-800 uppercase tracking-wider text-[10px]">{{ $item->brand_name }}</div>
                                <div class="text-[9px] text-slate-400 font-bold mt-0.5 uppercase">{{ $item->category_name }}</div>
                            </td>
                            <td class="py-4 px-4 text-slate-700 max-w-[220px]">
                                <div class="line-clamp-2" title="{{ $item->description }}">{{ $item->description }}</div>
                                @if($item->employee)
                                    <div class="text-[9px] text-slate-400 font-bold mt-1">Oleh: {{ $item->employee->employee_code }} - {{ $item->employee->user->name ?? '' }}</div>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-bold text-slate-800 hidden md:table-cell">
                                {{ $item->ipos_transaction_no ?: '-' }}
                            </td>
                            <td class="py-4 px-4 text-slate-900 font-black">
                                Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-4 text-center">
                                @if($item->status === 'paid')
                                    <span class="bg-emerald-50 text-emerald-600 px-2.5 py-0.5 rounded text-[9px] font-black uppercase border border-emerald-100">PAID</span>
                                @elseif($item->status === 'approved')
                                    <span class="bg-blue-55 text-blue-700 px-2.5 py-0.5 rounded text-[9px] font-black uppercase border border-blue-200">PENDING PEMBAYARAN</span>
                                @elseif($item->status === 'manager_approved')
                                    <span class="bg-indigo-50 text-indigo-600 px-2.5 py-0.5 rounded text-[9px] font-black uppercase border border-indigo-100">PENDING DIREKTUR</span>
                                @elseif($item->status === 'pending')
                                    <span class="bg-amber-50 text-amber-600 px-2.5 py-0.5 rounded text-[9px] font-black uppercase border border-amber-100">PENDING MANAGER</span>
                                @else
                                    <span class="bg-red-50 text-red-500 px-2.5 py-0.5 rounded text-[9px] font-black uppercase border border-red-100">REJECTED</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-right">
                                <div class="flex items-center gap-1.5 justify-end">
                                    <button type="button" 
                                            wire:click="viewDetail({{ $item->id }})"
                                            class="bg-emerald-50 hover:bg-emerald-100 text-emerald-600 hover:text-emerald-700 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border border-emerald-100 hover:border-emerald-250">
                                        View
                                    </button>
                                    <button type="button" 
                                            wire:click="editExpense({{ $item->id }})"
                                            class="bg-blue-50 hover:bg-blue-150 text-blue-600 hover:text-blue-750 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border border-blue-100 hover:border-blue-200">
                                        Edit
                                    </button>
                                    <button type="button" 
                                            wire:click="deleteExpense({{ $item->id }})"
                                            wire:confirm="Apakah Anda yakin ingin menghapus data pengeluaran ini?" 
                                            class="bg-red-50 hover:bg-red-150 text-red-600 hover:text-red-750 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer border border-red-100 hover:border-red-200">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-16 text-center text-slate-400">
                                <p class="font-bold">Tidak ada data mutasi kas & beban operasional.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 bg-white flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Tampilkan</label>
                <select wire:model.live="perPage" 
                        class="bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 px-3 py-2 rounded-xl outline-none cursor-pointer focus:border-blue-500 focus:bg-white transition-all">
                    <option value="15">15 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="100">100 Baris</option>
                    <option value="200">200 Baris</option>
                    <option value="500">500 Baris</option>
                    <option value="1000">1000 Baris</option>
                </select>
            </div>
            @if($expenses->hasPages())
                <div>
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- ===== MODAL PRATINJAU IMPOR EXCEL ===== --}}
    @if($showImportModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0" wire:click="$set('showImportModal', false)"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[800px] my-auto shadow-xl shadow-slate-900/10 overflow-hidden flex flex-col max-h-[90vh]">
            {{-- Header --}}
            <div class="p-6 bg-gradient-to-r from-blue-600 to-indigo-600 flex justify-between items-center text-white bg-blue-600">
                <div>
                    <h2 class="text-base font-black">Pratinjau Impor Beban Operasional</h2>
                    <p class="text-[10px] text-white/80 font-bold mt-0.5">Tinjau data pengeluaran sebelum dimasukkan ke database</p>
                </div>
                <button wire:click="$set('showImportModal', false)" class="bg-white/20 hover:bg-white/30 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center transition-colors">✕</button>
            </div>

            {{-- Table Preview --}}
            <div class="p-6 overflow-y-auto flex-1">
                @if(session()->has('error'))
                    <div class="bg-red-50 text-red-700 p-4 rounded-2xl mb-4 font-bold text-xs border border-red-200">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="bg-slate-50 border border-slate-200/60 rounded-2xl overflow-hidden mb-4">
                    <div class="overflow-x-auto max-h-[50vh]">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-100 text-[10px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                                    <th class="py-3 px-4">No Transaksi</th>
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Outlet</th>
                                    <th class="py-3 px-4">Merek Beban</th>
                                    <th class="py-3 px-4">Nominal</th>
                                    <th class="py-3 px-4 text-center">Status Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                @forelse($importPreview as $idx => $row)
                                    <tr class="{{ $row['already_exists'] ? 'bg-red-50/30' : ($row['period_mismatch'] ? 'bg-amber-50/30' : '') }}">
                                        <td class="py-3 px-4 font-mono text-[10px]">{{ $row['no_transaksi'] ?: '-' }}</td>
                                        <td class="py-3 px-4">
                                            <span>{{ $row['tanggal'] }}</span>
                                            @if($row['period_mismatch'])
                                                <span class="text-[9px] text-amber-600 bg-amber-100/50 px-1 py-0.5 rounded block mt-0.5 font-bold leading-tight" title="{{ $row['warning_message'] }}">{{ $row['warning_message'] }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($row['outlet_id'])
                                                <span class="text-slate-800 font-bold">{{ $row['outlet_name'] }}</span>
                                                <span class="text-[9px] text-slate-400 block">{{ $row['outlet_code'] }}</span>
                                            @else
                                                <span class="text-red-500 font-bold">Outlet Tidak Ditemukan ({{ $row['outlet_code'] ?: '-' }})</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="text-slate-800 font-bold block">{{ $row['brand_name'] ?: $row['merek'] }}</span>
                                            @if($row['brand_code'])
                                                <span class="text-[9px] text-slate-400 font-mono">{{ $row['brand_code'] }} ({{ $row['category_code'] }})</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 font-bold text-slate-900">
                                            Rp {{ number_format($row['nominal'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            @if($row['already_exists'])
                                                <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">OVERWRITE</span>
                                            @elseif(!$row['outlet_id'])
                                                <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">PERINGATAN</span>
                                            @else
                                                <span class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">SIAP IMPOR</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-8 text-slate-400 font-bold">Tidak ada data ditemukan dalam file Excel.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 text-[10px] text-blue-700 font-semibold leading-relaxed flex gap-2">
                    <span class="text-base leading-none">ℹ️</span>
                    <span>Sistem secara otomatis akan melakukan <strong>OVERWRITE</strong> (memperbarui data lama) jika ditemukan data berstatus <strong>OVERWRITE</strong> (No. IPOS sama). Data dengan status <strong>PERINGATAN</strong> akan diimpor menggunakan outlet cabang pertama sebagai default.</span>
                </div>
            </div>

            {{-- Footer --}}
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex gap-3 justify-end">
                <button type="button" wire:click="$set('showImportModal', false)" class="bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="saveImport" class="text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-lg shadow-blue-500/10 px-6 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer">
                    <span wire:loading.remove wire:target="saveImport">Konfirmasi Simpan</span>
                    <span wire:loading wire:target="saveImport" class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Menyimpan...
                    </span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ===== MODAL RIWAYAT IMPOR & ROLLBACK ===== --}}
    @if($showImportRollbackModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0" wire:click="$set('showImportRollbackModal', false)"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[680px] my-auto shadow-xl shadow-slate-900/10 overflow-hidden flex flex-col max-h-[90vh]">
            {{-- Header --}}
            <div class="p-6 bg-slate-900 flex justify-between items-center text-white bg-slate-900">
                <div>
                    <h2 class="text-base font-black">Riwayat Impor & Rollback</h2>
                    <p class="text-[10px] text-slate-400 font-bold mt-0.5">Kelola log pengunggahan dan batalkan transaksi impor</p>
                </div>
                <button wire:click="$set('showImportRollbackModal', false)" class="bg-white/10 hover:bg-white/20 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center transition-colors">✕</button>
            </div>

            {{-- Log List --}}
            <div class="p-6 overflow-y-auto flex-1">
                @php
                    $importLogs = \App\Models\ExpenseImport::with('importer')->latest()->get();
                @endphp

                <div class="bg-slate-50 border border-slate-200/60 rounded-2xl overflow-hidden">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-100 text-[10px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                                <th class="py-3.5 px-4">File / Tanggal</th>
                                <th class="py-3.5 px-4 text-center">Periode Target</th>
                                <th class="py-3.5 px-4 text-center">Jumlah Baris</th>
                                <th class="py-3.5 px-4">Pengimpor</th>
                                <th class="py-3.5 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                            @forelse($importLogs as $log)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="py-4 px-4">
                                        <div class="font-bold text-slate-800">{{ $log->filename }}</div>
                                        <div class="text-[9px] text-slate-400 mt-0.5">{{ $log->created_at->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-[10px] font-black border border-blue-100">{{ $log->period }}</span>
                                    </td>
                                    <td class="py-4 px-4 text-center font-bold text-slate-800">
                                        {{ $log->record_count }} Baris
                                    </td>
                                    <td class="py-4 px-4 text-slate-600">
                                        {{ $log->importer->name ?? '-' }}
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        <button type="button" 
                                                wire:click="rollbackImport({{ $log->id }})" 
                                                wire:confirm="PERINGATAN: Anda yakin ingin membatalkan/menghapus seluruh {{ $log->record_count }} data beban operasional dari file '{{ $log->filename }}' ini? Tindakan ini tidak dapat dibatalkan."
                                                class="bg-red-50 hover:bg-red-100 text-red-600 border border-red-100 hover:border-red-200 px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer">
                                            Rollback
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-12 text-slate-400 font-bold">Belum ada riwayat impor data.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer --}}
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" wire:click="$set('showImportRollbackModal', false)" class="bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ===== MODAL PILIHAN PERIODE & UNGGAH FILE ===== --}}
    @if($showImportSetupModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0" wire:click="$set('showImportSetupModal', false)"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[480px] my-auto shadow-xl shadow-slate-900/10 overflow-hidden flex flex-col">
            {{-- Header --}}
            <div class="p-6 bg-gradient-to-r from-blue-600 to-indigo-600 flex justify-between items-center text-white">
                <div>
                    <h2 class="text-base font-black">Impor Laporan Beban</h2>
                    <p class="text-[10px] text-white/80 font-bold mt-0.5">Tentukan periode pembukuan sebelum memilih berkas</p>
                </div>
                <button wire:click="$set('showImportSetupModal', false)" class="bg-white/20 hover:bg-white/30 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center transition-colors">✕</button>
            </div>

            {{-- Content --}}
            <div class="p-6 flex flex-col gap-6">
                <!-- Info Template Download -->
                <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 flex items-center justify-between gap-3">
                    <div class="flex-1">
                        <h4 class="text-xs font-black text-blue-900">Format Template Impor</h4>
                        <p class="text-[9px] text-blue-700 mt-0.5 leading-relaxed">Gunakan template resmi agar data terpetakan otomatis secara tepat di database.</p>
                    </div>
                    <button type="button" wire:click="downloadTemplate" 
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-xl text-[10px] font-black cursor-pointer transition-colors shadow-sm shadow-blue-500/10 flex items-center gap-1 select-none">
                        📥 Unduh Template
                    </button>
                </div>

                <!-- Period -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Periode Laporan</label>
                    <div class="grid grid-cols-2 gap-3">
                        <select wire:model="importMonth" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                            @foreach(range(1,12) as $m)
                                <option value="{{ $m }}">{{ Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                        <select wire:model="importYear" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                            @foreach(range(2025, 2035) as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- File Upload -->
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Berkas Excel (.xlsx)</label>
                    <div class="relative border-2 border-dashed border-slate-200 hover:border-blue-400 rounded-2xl p-6 transition-colors flex flex-col items-center justify-center bg-slate-50 hover:bg-blue-50/20 group">
                        <input type="file" wire:model="excelFile" accept=".xlsx" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                        <svg class="w-8 h-8 text-slate-400 group-hover:text-blue-500 mb-2 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                        <span class="text-xs font-bold text-slate-700">Pilih Berkas Excel</span>
                        <span class="text-[9px] text-slate-400 mt-1">Seret & lepas atau klik untuk mencari berkas</span>
                        <div wire:loading wire:target="excelFile" class="absolute inset-0 bg-white/90 backdrop-blur-sm rounded-2xl flex items-center justify-center z-20">
                            <div class="flex flex-col items-center gap-2">
                                <span class="w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></span>
                                <span class="text-[10px] font-black text-blue-600">Mengunggah & Membaca Berkas...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Footer --}}
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" wire:click="$set('showImportSetupModal', false)" class="bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Modal Setting Akses Dinamis (Hanya untuk Owner) --}}
    @if($isSettingModalOpen)
    <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-[700px] max-h-[88vh] overflow-hidden flex flex-col shadow-2xl" x-data="{ activeTabSetting: 'dept' }">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white flex-shrink-0">
                <div>
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                        ⚙️ Pengaturan Akses Kontekstual Laporan Mutasi
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-1 font-semibold">Tentukan hak akses dan tindakan secara presisi berdasarkan kelompok Departemen atau tingkat Jabatan spesifik.</p>
                </div>
                <button wire:click="$set('isSettingModalOpen', false)" class="text-slate-400 hover:text-slate-600 font-bold bg-transparent border-none text-lg cursor-pointer">✕</button>
            </div>

            {{-- Tab Switcher --}}
            <div class="flex border-b border-slate-100 bg-slate-50/50 p-2 gap-2 flex-shrink-0">
                <button @click="activeTabSetting = 'dept'" :class="activeTabSetting === 'dept' ? 'bg-white text-blue-600 shadow-sm border border-slate-200/40' : 'text-slate-500 hover:text-slate-700'" class="flex-1 py-2 rounded-xl text-xs font-black transition-all cursor-pointer border border-transparent">
                    🏢 Berdasarkan Departemen
                </button>
                <button @click="activeTabSetting = 'pos'" :class="activeTabSetting === 'pos' ? 'bg-white text-blue-600 shadow-sm border border-slate-200/40' : 'text-slate-500 hover:text-slate-700'" class="flex-1 py-2 rounded-xl text-xs font-black transition-all cursor-pointer border border-transparent">
                    💼 Berdasarkan Jabatan
                </button>
            </div>

            <div class="p-6 overflow-y-auto flex-1">
                {{-- TAB DEPARTEMEN --}}
                <div x-show="activeTabSetting === 'dept'">
                    <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-3">Nama Departemen</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Hak Akses Halaman</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allRoles as $role)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-3 font-black text-slate-800">{{ $role }}</td>
                                <td class="py-3.5 px-3 text-right">
                                    <select wire:model="allowedRoles.{{ $role }}" 
                                            class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-1.5 rounded-xl text-xs font-semibold outline-none text-slate-800">
                                        <option value="none">Tidak Ada Akses (None)</option>
                                        <option value="view">Buka Halaman (View)</option>
                                        <option value="edit">Buka + Tambah + Edit (Edit)</option>
                                        <option value="full">Akses Penuh + Hapus (Full)</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- TAB JABATAN --}}
                <div x-show="activeTabSetting === 'pos'">
                    <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-3">Nama Jabatan</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Hak Akses Halaman</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allPositions as $pos)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <div class="font-black text-slate-800">{{ $pos['title'] }}</div>
                                    <div class="text-[9px] text-slate-400 mt-0.5">{{ $pos['department']['name'] ?? 'Tanpa Departemen' }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <select wire:model="allowedPositions.{{ $pos['id'] }}" 
                                            class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-1.5 rounded-xl text-xs font-semibold outline-none text-slate-800">
                                        <option value="none">Tidak Ada Akses (None)</option>
                                        <option value="view">Buka Halaman (View)</option>
                                        <option value="edit">Buka + Tambah + Edit (Edit)</option>
                                        <option value="full">Akses Penuh + Hapus (Full)</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex justify-end gap-2 flex-shrink-0">
                <button wire:click="$set('isSettingModalOpen', false)" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                <button wire:click="saveSettings" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">Simpan Konfigurasi</button>
            </div>
        </div>
    </div>
    @endif
    <!-- Edit Expense Modal -->
    @if($showEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-2xl rounded-3xl shadow-xl border border-slate-100 flex flex-col max-h-[90vh]"
             x-data x-trap.noscroll="true">
            <!-- Modal Header -->
            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                <div>
                    <h3 class="text-base font-black text-slate-800 uppercase tracking-wide">Edit Mutasi & Beban</h3>
                    <p class="text-[10px] text-slate-400 font-bold mt-0.5">Sunting detail pengeluaran secara lengkap</p>
                </div>
                <button type="button" wire:click="closeEditModal" class="text-slate-400 hover:text-slate-600 text-lg">×</button>
            </div>

            <!-- Modal Content -->
            <div class="p-6 overflow-y-auto space-y-5 flex-1 text-xs">
                <!-- Row 1: No. IPOS & Tanggal -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">No. IPOS</label>
                        <input type="text" wire:model="editIposNo" placeholder="Contoh: 0071/KASO/MSB002/0726" 
                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('editIposNo') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Tanggal Pengeluaran</label>
                        <input type="date" wire:model="editDate" 
                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('editDate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Row 2: Nominal & Metode / Sumber Kas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Nominal (Rupiah)</label>
                        <input type="number" wire:model="editAmount" placeholder="Contoh: 150000" 
                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        @error('editAmount') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Metode / Sumber Kas</label>
                        <select wire:model="editPaymentMethod" 
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                            <option value="">Pilih Metode / Sumber Kas</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm }}">{{ $pm }}</option>
                            @endforeach
                        </select>
                        @error('editPaymentMethod') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Row 3: Pengukuhan (Alokasi) & Merek Beban -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Pengukuhan (Alokasi Unit/Cabang)</label>
                        <select wire:model="editCostCenter" 
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                            <option value="">Pilih Alokasi Unit</option>
                            @foreach($outlets as $ot)
                                <option value="{{ str_replace('MS - ', '', $ot->name) }}">{{ $ot->code }} - {{ $ot->name }}</option>
                            @endforeach
                            <option value="DIREKTUR">DIREKTUR</option>
                            <option value="SERVER">SERVER</option>
                            <option value="GUDANG">GUDANG</option>
                            <option value="HRD">HRD</option>
                            <option value="OFFICE">OFFICE</option>
                            <option value="SALES A">SALES A</option>
                            <option value="SALES B">SALES B</option>
                            <option value="MENEJER SALES">MENEJER SALES</option>
                            <option value="TRAINER">TRAINER</option>
                        </select>
                        @error('editCostCenter') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Merek Beban</label>
                        <select wire:model="editBrandCode" 
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                            <option value="">Pilih Merek Beban</option>
                            @foreach($brands as $br)
                                <option value="{{ $br->code }}">{{ $br->code }} - {{ $br->name }}</option>
                            @endforeach
                        </select>
                        @error('editBrandCode') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Row 4: Status -->
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Status Transaksi</label>
                    <select wire:model="editStatus" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800">
                        <option value="pending">Pending</option>
                        <option value="manager_approved">Approved by Manager</option>
                        <option value="approved">Approved Final (Owner)</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    @error('editStatus') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Row 5: Deskripsi / Keterangan -->
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Keterangan / Deskripsi</label>
                    <textarea wire:model="editDescription" rows="2" placeholder="Tuliskan keterangan detail pengeluaran..." 
                              class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                    @error('editDescription') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Row 6: Catatan Tambahan (Payment, Reject, Rollback) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Catatan Pembayaran</label>
                        <textarea wire:model="editPaymentNotes" rows="3" placeholder="Catatan pembayaran..." 
                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Catatan Penolakan (Reject)</label>
                        <textarea wire:model="editRejectNotes" rows="3" placeholder="Alasan ditolak..." 
                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Catatan Penarikan (Rollback)</label>
                        <textarea wire:model="editRollbackNotes" rows="3" placeholder="Alasan ditarik..." 
                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl font-semibold transition-all outline-none text-slate-800"></textarea>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex justify-end gap-2">
                <button type="button" wire:click="closeEditModal" 
                        class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="saveEdit" 
                        class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Modals Detail View -->
    @include('livewire.owner.expense.detail-modal')

</div>
