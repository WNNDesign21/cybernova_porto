    <!-- History Modal -->
    @if($showHistoryModal)
    <div class="fixed inset-0 z-50 overflow-y-auto flex items-start sm:items-center justify-center p-4" x-data>
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/45 backdrop-blur-sm transition-opacity animate-in fade-in duration-200" wire:click="$set('showHistoryModal', false)"></div>

        <!-- Modal Content Wrapper -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-4xl my-auto max-h-[90vh] overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
            
            <!-- Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-800 tracking-tight">Riwayat Approval Anda</h3>
                    <p class="text-xs font-bold text-slate-400 mt-0.5">Daftar permohonan beban yang telah selesai.</p>
                </div>
                <button type="button" wire:click="$set('showHistoryModal', false)" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Filters Area -->
            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100">
                <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <!-- Date Range -->
                    <div class="flex-1 grid grid-cols-2 gap-4">
                        <div>
                           <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Dari Tanggal</label>
                           <input type="date" wire:model.live="filterStartDate" 
                                  class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800">
                        </div>
                        <div>
                           <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Sampai Tanggal</label>
                           <input type="date" wire:model.live="filterEndDate" 
                                  class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Body / List -->
            <div class="flex-1 overflow-y-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest bg-slate-50/30 sticky top-0 z-10 backdrop-blur-md">
                            <th class="px-6 py-4">Tgl. Pengajuan</th>
                            <th class="px-6 py-4">Merek & Kategori</th>
                            <th class="px-6 py-4">Outlet</th>
                            <th class="px-6 py-4 text-right">Nominal</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600 bg-white">
                        @forelse($history as $item)
                        <tr wire:key="history-row-{{ $item->id }}" class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 text-slate-500 font-bold">
                                {{ \Carbon\Carbon::parse($item->date)->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-black text-slate-800">{{ $item->brand_code ?? $item->category_id }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @if($item->outlet)
                                    <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider">
                                        {{ $item->outlet->name }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-black text-slate-800">
                                Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($item->status === 'paid')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wider">
                                        Selesai (Paid)
                                    </span>
                                @elseif($item->status === 'approved')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-blue-50 text-blue-700 border border-blue-100 uppercase tracking-wider">
                                        Menunggu Bayar Kasir
                                    </span>
                                @elseif($item->status === 'manager_approved')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-100 uppercase tracking-wider">
                                        Menunggu Owner (ACC)
                                    </span>
                                @elseif($item->status === 'pending_revision')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-100 uppercase tracking-wider">
                                        Di-Rollback (Revisi Staff)
                                    </span>
                                @elseif($item->status === 'pending')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-100 uppercase tracking-wider">
                                        Di-Rollback (Revisi Manager)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-red-50 text-red-700 border border-red-100 uppercase tracking-wider">
                                        Ditolak
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" wire:click="showDetail({{ $item->id }})"
                                            class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold text-[11px] transition-all cursor-pointer">
                                        Detail
                                    </button>
                                    @if(in_array($item->status, ['paid', 'approved', 'manager_approved', 'rejected']))
                                        <a href="{{ $item->whatsapp_konfirmasi_url }}" target="_blank"
                                           class="bg-blue-50 hover:bg-blue-550 hover:text-white border border-blue-200 text-blue-600 px-3 py-1.5 rounded-xl text-[10px] font-black cursor-pointer transition-all inline-flex items-center">
                                            KONFIRMASI
                                        </a>
                                        <button type="button" wire:click="rollbackToUser({{ $item->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-650 font-bold text-[11px] transition-all cursor-pointer">
                                            Rollback
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-16 text-slate-400 bg-slate-50/20">
                                <p class="text-xs font-bold">Tidak ada riwayat approval.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Links -->
            @if($history && $history->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[11px] font-bold text-slate-500">
                    <div>
                        Menampilkan {{ $history->firstItem() }}-{{ $history->lastItem() }} dari {{ $history->total() }} data
                    </div>
                    <div class="flex items-center justify-center gap-1.5">
                        {{-- Tombol Sebelumnya --}}
                        @if($history->onFirstPage())
                            <span class="px-3 py-1.5 rounded-xl border border-slate-100 text-slate-300 cursor-not-allowed select-none bg-slate-50/50">
                                &lsaquo;
                            </span>
                        @else
                            <button type="button" wire:click="gotoPage({{ $history->currentPage() - 1 }}, 'historyPage')" 
                                    class="px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 transition-all cursor-pointer font-black bg-white">
                                &lsaquo;
                            </button>
                        @endif

                        {{-- Daftar Angka Halaman --}}
                        @foreach(range(1, $history->lastPage()) as $i)
                            @if($i == 1 || $i == $history->lastPage() || abs($history->currentPage() - $i) <= 1)
                                @if($i == $history->currentPage())
                                    <span class="px-3 py-1.5 rounded-xl bg-blue-600 text-white font-black shadow-sm shadow-blue-500/10 min-w-[32px] text-center">
                                        {{ $i }}
                                    </span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $i }}, 'historyPage')"
                                            class="px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 transition-all cursor-pointer min-w-[32px] text-center font-bold bg-white">
                                        {{ $i }}
                                    </button>
                                @endif
                            @elseif($i == 2 || $i == $history->lastPage() - 1)
                                <span class="px-1 text-slate-400">...</span>
                            @endif
                        @endforeach

                        {{-- Tombol Berikutnya --}}
                        @if($history->hasMorePages())
                            <button type="button" wire:click="gotoPage({{ $history->currentPage() + 1 }}, 'historyPage')"
                                    class="px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 transition-all cursor-pointer font-black bg-white">
                                &rsaquo;
                            </button>
                        @else
                            <span class="px-3 py-1.5 rounded-xl border border-slate-100 text-slate-300 cursor-not-allowed select-none bg-slate-50/50">
                                &rsaquo;
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
    @endif
