<div>
    <!-- Bulk Actions Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-50 border border-slate-100 p-4 rounded-3xl">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">
                {{ $activeTab === 'takeover_pending' ? 'Take Over Persetujuan Manager' : 'Persetujuan Akhir Owner' }}
            </h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">
                {{ $activeTab === 'takeover_pending' ? 'Daftar pengajuan baru dari staff yang masih menggantung di level Manager. Anda bisa menyetujui langsung (Take Over).' : 'Daftar pengajuan biaya yang sudah disetujui Manager dan menunggu persetujuan akhir Anda.' }}
            </p>
        </div>
        
        @if(auth()->user()->hasAccess('approvals_expense', 'edit'))
        <div class="flex items-center gap-2 flex-wrap">
            <!-- Select All Checkbox -->
            <div class="bg-white border border-slate-200 px-3 py-2 rounded-2xl flex items-center gap-2 shadow-sm mr-2">
                <input type="checkbox" wire:model.live="selectAll" wire:click="toggleSelectAll" id="select_all_pending" class="w-4 h-4 cursor-pointer accent-blue-600 rounded border-slate-300">
                <label for="select_all_pending" class="text-xs font-black text-slate-650 cursor-pointer select-none">Pilih Semua</label>
            </div>

            <button wire:click="approveSelected" 
                    {{ empty($selectedExpenses) ? 'disabled' : '' }}
                    class="bg-blue-600 disabled:bg-slate-200 hover:bg-blue-700 disabled:text-slate-400 disabled:cursor-not-allowed text-white px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer shadow-md shadow-blue-500/10">
                {{ $activeTab === 'takeover_pending' ? 'Take Over Approve' : 'Setujui Final' }} ({{ count($selectedExpenses) }})
            </button>
            
            <button wire:click="rejectSelected" 
                    {{ empty($selectedExpenses) ? 'disabled' : '' }}
                    class="bg-white border border-slate-200 disabled:border-slate-100 disabled:text-slate-300 disabled:cursor-not-allowed hover:bg-red-50 hover:text-red-500 hover:border-red-200 text-red-500 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all cursor-pointer">
                {{ $activeTab === 'takeover_pending' ? 'Take Over Reject' : 'Tolak' }} ({{ count($selectedExpenses) }})
            </button>
        </div>
        @endif
    </div>

    <!-- Expense Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($expenses as $expense)
            <div wire:key="expense-{{ $expense->id }}" class="border border-slate-200/60 rounded-3xl overflow-hidden bg-white flex flex-col relative shadow-sm">
                <!-- Checkbox selection -->
                @if(auth()->user()->hasAccess('approvals_expense', 'edit'))
                <div class="absolute top-4 left-4 z-10 bg-white/85 backdrop-blur-md p-1.5 rounded-lg border border-slate-200/50 shadow-sm flex items-center justify-center">
                    <input type="checkbox" wire:model.live="selectedExpenses" value="{{ $expense->id }}" class="w-4 h-4 cursor-pointer accent-blue-600 rounded border-slate-300">
                </div>
                @endif

                <!-- Media Section -->
                <div class="h-[180px] bg-slate-200 relative overflow-hidden flex hover:opacity-95 transition-opacity">
                    @if($expense->payment_proof_img && $expense->evidence_img)
                        <!-- Jika ada kedua bukti (Tampilkan Berdampingan) -->
                        <div class="w-1/2 h-full border-r border-white/20 relative">
                            @if(str_ends_with(strtolower($expense->evidence_img), '.pdf'))
                                <a href="{{ asset('storage/' . $expense->evidence_img) }}" target="_blank" @click.stop class="w-full h-full flex flex-col items-center justify-center gap-1 bg-red-50 text-red-700 font-bold p-2 text-center hover:bg-red-100 transition-colors">
                                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <span class="text-[8px] underline">PDF</span>
                                </a>
                            @else
                                <a href="{{ asset('storage/' . $expense->evidence_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="w-full h-full block">
                                    <img src="{{ asset('storage/' . $expense->evidence_img) }}" class="w-full h-full object-cover" alt="Nota Pengajuan">
                                </a>
                            @endif
                            <span class="absolute bottom-2 left-2 bg-slate-900/60 backdrop-blur-sm text-white px-2 py-0.5 rounded text-[8px] font-black uppercase">Nota</span>
                        </div>
                        <div class="w-1/2 h-full relative">
                            @if(str_starts_with($expense->payment_proof_img, 'text:'))
                                <div class="w-full h-full bg-blue-50 text-blue-750 p-2 flex flex-col justify-center items-center text-center">
                                    <p class="text-[9px] font-bold leading-tight">{{ substr($expense->payment_proof_img, 5) }}</p>
                                </div>
                            @else
                                <a href="{{ asset('storage/' . $expense->payment_proof_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="w-full h-full block">
                                    <img src="{{ asset('storage/' . $expense->payment_proof_img) }}" class="w-full h-full object-cover" alt="Transfer Kasir">
                                </a>
                            @endif
                            <span class="absolute bottom-2 left-2 bg-blue-600/70 backdrop-blur-sm text-white px-2 py-0.5 rounded text-[8px] font-black uppercase">Bayar</span>
                        </div>
                    @elseif($expense->payment_proof_img)
                        <!-- Hanya ada bukti transfer kasir -->
                        @if(str_starts_with($expense->payment_proof_img, 'text:'))
                            <div class="w-full h-full bg-blue-50 text-blue-750 p-4 flex flex-col justify-center items-center text-center">
                                <span class="text-[8px] font-black uppercase tracking-widest text-blue-500 mb-1">Detail Bayar</span>
                                <p class="text-xs font-bold leading-normal">{{ substr($expense->payment_proof_img, 5) }}</p>
                            </div>
                        @else
                            <a href="{{ asset('storage/' . $expense->payment_proof_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="w-full h-full block">
                                <img src="{{ asset('storage/' . $expense->payment_proof_img) }}" class="w-full h-full object-cover" alt="Bukti Transfer">
                            </a>
                        @endif
                        <span class="absolute bottom-2 left-2 bg-blue-600/70 backdrop-blur-sm text-white px-2 py-0.5 rounded text-[8px] font-black uppercase">Bayar (Kasir)</span>
                    @elseif($expense->evidence_img)
                        <!-- Hanya ada nota pengajuan awal -->
                        @if(str_ends_with(strtolower($expense->evidence_img), '.pdf'))
                            <a href="{{ asset('storage/' . $expense->evidence_img) }}" target="_blank" @click.stop class="w-full h-full flex flex-col items-center justify-center gap-2 bg-red-50 text-red-700 font-bold p-4 text-center hover:bg-red-100 transition-colors">
                                <svg class="w-8 h-8 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                <span class="text-[10px] underline">Buka PDF / Lampiran</span>
                            </a>
                        @else
                            <a href="{{ asset('storage/' . $expense->evidence_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="w-full h-full block">
                                <img src="{{ asset('storage/' . $expense->evidence_img) }}" class="w-full h-full object-cover" alt="Nota Bukti">
                            </a>
                        @endif
                        <span class="absolute bottom-2 left-2 bg-slate-900/60 backdrop-blur-sm text-white px-2 py-0.5 rounded text-[8px] font-black uppercase">Nota (Pengaju)</span>
                    @else
                        <!-- Tidak ada gambar -->
                        <div class="w-full h-full bg-slate-100 flex flex-col items-center justify-center text-slate-400 gap-2">
                            <svg class="w-8 h-8 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span class="text-[10px] font-bold">Tidak ada foto bukti</span>
                        </div>
                    @endif

                    <div class="absolute top-4 right-4 bg-slate-950/70 backdrop-blur-md text-white px-3 py-1 rounded-full text-[9px] font-black z-10 uppercase tracking-wider">
                        {{ $expense->brand_code ?? $expense->category_id }}
                    </div>
                </div>

                <!-- Info Section -->
                <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <div class="font-black text-slate-800 text-xs">{{ $expense->employee->user->name ?? 'Staf' }}</div>
                                <div class="text-[9px] text-slate-400 font-bold">Oleh: {{ $expense->employee->employee_code }}</div>
                                @if($expense->ipos_transaction_no)
                                    <div class="mt-1">
                                        <span class="px-2 py-0.5 bg-blue-50 text-blue-700 font-black rounded-lg text-[10px] border border-blue-100">
                                            No. IPOS: {{ $expense->ipos_transaction_no }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                            @if($expense->outlet)
                                <div class="flex flex-col items-end gap-1.5">
                                    <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2.5 py-1 rounded-xl text-[9px] font-black uppercase tracking-wider">
                                        {{ $expense->outlet->name }}
                                    </span>
                                    @if($expense->is_rollback)
                                        <!-- Jika status manager_approved tapi sebelumnya di-rollback dari paid -->
                                        <span class="bg-red-500 text-white px-2.5 py-1 rounded-xl text-[9px] font-black uppercase tracking-wider animate-pulse shadow-sm shadow-red-500/20">
                                            🚨 ROLLBACK OWNER
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="pt-2 border-t border-slate-100 space-y-1 text-slate-600">
                            <div class="text-[9px] font-bold text-slate-400">Keterangan:</div>
                            <p class="text-xs font-semibold text-slate-700 line-clamp-2 leading-relaxed">{{ $expense->description ?? '-' }}</p>
                        </div>

                        <div class="pt-2 border-t border-slate-100 flex justify-between items-start text-[10px] font-bold text-slate-500">
                            <div>
                                <div class="mb-1 text-[9px] text-slate-400">Metode Kas: <span class="text-slate-700 font-bold">{{ $expense->payment_method ?: '-' }}</span></div>
                                <div class="text-[9px] text-slate-400">Beban Kas: <span class="text-blue-600 font-black">{{ $expense->payment_source ?: 'Belum diatur' }}</span></div>
                            </div>
                            <div class="flex flex-col items-end">
                                <div class="text-xs font-black text-slate-900">Rp {{ number_format($expense->amount, 0, ',', '.') }}</div>
                                <div class="text-[9px] font-black text-slate-750 mt-1 uppercase tracking-wider bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-lg">
                                    {{ $expense->brand_code ?: 'NO BRAND' }}
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-500">
                            <span>📅 TANGGAL PENGAJUAN:</span>
                            <span class="text-slate-900 font-extrabold bg-slate-100 px-2.5 py-1 rounded-lg">
                                {{ $expense->created_at ? $expense->created_at->translatedFormat('d M Y, H:i') : '-' }}
                            </span>
                        </div>
                    </div>

                    <!-- Actions Section -->
                    <div class="mt-4 pt-4 border-t border-slate-200/60 flex gap-2 items-center justify-end">
                        <button type="button" wire:click="showDetail({{ $expense->id }})" class="flex-1 bg-blue-50 hover:bg-blue-100 text-blue-600 px-3 py-2 rounded-xl text-[10px] font-black cursor-pointer transition-all border border-blue-100 text-center">
                            Detail
                        </button>
                        @if(auth()->user()->hasAccess('approvals_expense', 'edit'))
                        <button wire:click="rejectSingle({{ $expense->id }})" class="flex-1 bg-white border border-red-200 hover:bg-red-50 text-red-500 px-3 py-2 rounded-xl text-[10px] font-black cursor-pointer transition-all text-center">
                            Tolak
                        </button>
                        <button wire:click="approveSingle({{ $expense->id }})" class="flex-2 bg-emerald-500 hover:bg-emerald-600 text-white border border-emerald-500 px-3 py-2 rounded-xl text-[10px] font-black cursor-pointer transition-all text-center shadow-sm shadow-emerald-500/10">
                            Setuju Final
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white border border-slate-100 rounded-3xl p-16 text-center shadow-sm shadow-slate-100/40">
                <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-sm font-black text-slate-800 mb-1">Semua Beres!</h3>
                <p class="text-xs text-slate-400 max-w-[280px] mx-auto leading-relaxed">Tidak ada pengajuan transfer beban yang menunggu persetujuan Owner saat ini.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($expenses->hasPages())
        <div class="mt-6">
            {{ $expenses->links() }}
        </div>
    @endif
</div>
