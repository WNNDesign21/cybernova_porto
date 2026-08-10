        <!-- Bulk Action Bar -->
        @if(!empty($selectedExpenses))
        <div class="bg-blue-50/70 border-b border-blue-100 px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <span class="text-xs font-black text-blue-700">
                ⚡ {{ count($selectedExpenses) }} pengajuan terpilih untuk diproses.
            </span>
            <div class="flex items-center gap-2">
                @if($activeTab === 'pending')
                    <button type="button" wire:click="approveSelected"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs transition-all cursor-pointer shadow-md shadow-blue-500/10">
                        Setujui Semua Terpilih
                    </button>
                    <button type="button" wire:click="rollbackSelectedToUser"
                            class="px-4 py-2 rounded-xl bg-red-650 hover:bg-red-700 text-white font-black text-xs transition-all cursor-pointer shadow-md shadow-red-500/10">
                        Rollback Semua Terpilih
                    </button>
                @elseif($activeTab === 'payment')
                    <div class="flex items-center gap-2 bg-white border border-slate-200 p-1.5 rounded-xl shadow-sm">
                        <span class="text-[10px] font-black text-slate-500 uppercase px-2">Bukti Transfer:</span>
                        <input type="file" wire:model="paymentProof" class="text-xs max-w-[150px]">
                        <button type="button" wire:click="paySelected"
                                class="px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white font-black text-[11px] transition-all cursor-pointer">
                            Bayar Semua Terpilih
                        </button>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Grid of Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 p-6">
            @forelse($pending as $item)
                <div wire:key="pending-{{ $item->id }}" class="border border-slate-200/60 rounded-3xl overflow-hidden bg-slate-50 flex flex-col relative shadow-sm">
                    <!-- Checkbox selection -->
                    <div class="absolute top-4 left-4 z-10 bg-white/85 backdrop-blur-md p-1.5 rounded-lg border border-slate-200/50 shadow-sm flex items-center justify-center">
                        <input type="checkbox" wire:model.live="selectedExpenses" value="{{ $item->id }}" class="w-4 h-4 cursor-pointer accent-blue-600 rounded border-slate-300">
                    </div>

                    <!-- Media Section -->
                    <div class="h-[180px] bg-slate-200 relative overflow-hidden flex hover:opacity-95 transition-opacity">
                        @if($item->evidence_img)
                            @if(str_ends_with(strtolower($item->evidence_img), '.pdf'))
                                <a href="{{ asset('storage/' . $item->evidence_img) }}" target="_blank" @click.stop class="w-full h-full flex flex-col items-center justify-center gap-2 bg-red-50 text-red-700 font-bold p-4 text-center hover:bg-red-100 transition-colors">
                                    <svg class="w-8 h-8 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                    <span class="text-[10px] underline">Buka PDF / Lampiran</span>
                                </a>
                            @else
                                <a href="{{ asset('storage/' . $item->evidence_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="w-full h-full block">
                                    <img src="{{ asset('storage/' . $item->evidence_img) }}" class="w-full h-full object-cover" alt="Nota Bukti">
                                </a>
                            @endif
                        @else
                            <div wire:click="showDetail({{ $item->id }})" class="w-full h-full bg-slate-100 flex flex-col items-center justify-center text-slate-400 gap-2 cursor-pointer">
                                <svg class="w-8 h-8 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="text-[10px] font-bold">Tidak ada media/lampiran</span>
                            </div>
                        @endif

                        <div class="absolute top-4 right-4 bg-slate-950/70 backdrop-blur-md text-white px-3 py-1 rounded-full text-[9px] font-black z-10 uppercase tracking-wider">
                            {{ $item->brand_code ?? $item->category_id }}
                        </div>
                    </div>

                    <!-- Info Section -->
                    <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between">
                        <div class="space-y-2">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <div class="font-black text-slate-800 text-sm">{{ $item->employee->user->name ?? 'Staf' }}</div>
                                    <div class="text-[10px] text-slate-400 font-bold">{{ $item->employee->position->title ?? 'Karyawan' }}</div>
                                    @if($item->ipos_transaction_no)
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 bg-blue-50 text-blue-700 font-black rounded-lg text-[10px] border border-blue-100">
                                                No. IPOS: {{ $item->ipos_transaction_no }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                                @if($item->outlet)
                                    <div class="flex flex-col items-end gap-1.5">
                                        <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2.5 py-1 rounded-xl text-[9px] font-black uppercase tracking-wider">
                                            {{ $item->outlet->name }}
                                        </span>
                                        @if($item->status === 'pending_revision')
                                            <span class="bg-red-600 text-white px-2.5 py-1 rounded-xl text-[9px] font-black uppercase tracking-wider animate-pulse shadow-sm shadow-red-500/20">
                                                🚨 BUTUH REVISI / ROLLBACK
                                            </span>
                                        @endif
                                        @if($item->is_rollback)
                                            <!-- Data di tab Payment tetapi statusnya manager_approved (karena di-rollback Owner) -->
                                            <span class="bg-red-500 text-white px-2.5 py-1 rounded-xl text-[9px] font-black uppercase tracking-wider animate-pulse shadow-sm shadow-red-500/20">
                                                🚨 ROLLBACK DARI OWNER
                                            </span>
                                            @if($item->rollback_notes)
                                                <span class="bg-red-50 text-red-700 border border-red-200 px-2.5 py-1 rounded-xl text-[9px] font-bold block mt-0.5 max-w-[160px] truncate" title="{{ $item->rollback_notes }}">
                                                    💬 {{ $item->rollback_notes }}
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="pt-2 border-t border-slate-100 space-y-1 text-slate-600">
                                <div class="text-[9px] font-bold text-slate-400">Keterangan:</div>
                                <p class="text-xs font-semibold text-slate-700 line-clamp-2 leading-relaxed">{{ $item->description ?? '-' }}</p>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex justify-between items-start text-[10px] font-bold text-slate-500">
                                <div>
                                    <div class="mb-1 text-[9px] text-slate-400">Metode Kas: <span class="text-slate-700 font-bold">{{ $item->payment_method ?: '-' }}</span></div>
                                    <div class="text-[9px] text-slate-400">Beban Kas: <span class="text-blue-600 font-black">{{ $item->payment_source ?: 'Belum diatur' }}</span></div>
                                </div>
                                <div class="flex flex-col items-end">
                                    <div class="text-xs font-black text-slate-900">Rp {{ number_format($item->amount, 0, ',', '.') }}</div>
                                    <div class="text-[9px] font-black text-slate-700 mt-1 uppercase tracking-wider bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-lg">
                                        {{ $item->full_brand_name }}
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] font-bold text-slate-500">
                                <span>📅 TANGGAL PENGAJUAN:</span>
                                <span class="text-slate-900 font-extrabold bg-slate-100 px-2.5 py-1 rounded-lg">
                                    {{ $item->created_at ? $item->created_at->translatedFormat('d M Y, H:i') : '-' }}
                                </span>
                            </div>
                        </div>

                        <!-- Actions Section -->
                        <div class="mt-4 pt-4 border-t border-slate-200/60 flex flex-wrap gap-2 items-center justify-end">
                            <button type="button" wire:click="showDetail({{ $item->id }})"
                                    class="flex-1 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold text-[11px] transition-all cursor-pointer text-center border border-blue-100">
                                Detail
                            </button>
                            @if($activeTab === 'pending')
                                <button type="button" wire:click="reject({{ $item->id }})"
                                        class="flex-1 px-3 py-2 rounded-xl bg-red-55 hover:bg-red-50 text-red-500 border border-red-200 font-bold text-[11px] transition-all cursor-pointer text-center bg-white">
                                    Tolak
                                </button>
                                <button type="button" wire:click="approve({{ $item->id }})"
                                        class="flex-1 px-3 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-[11px] transition-all cursor-pointer text-center shadow-sm shadow-emerald-500/10">
                                    Setuju
                                </button>
                            @elseif($activeTab === 'payment')
                                <div class="w-full flex flex-col gap-2">
                                    <button type="button" wire:click="openPaymentModal({{ $item->id }})"
                                            class="w-full px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition-all cursor-pointer text-center shadow-sm">
                                        💳 Bayar
                                    </button>
                                    <button type="button" wire:click="rollbackToUser({{ $item->id }})"
                                            class="w-full px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-650 font-bold text-[10px] transition-all cursor-pointer text-center border border-red-100 flex items-center justify-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0019 16V8a1 1 0 00-1.6-.8l-5.334 4z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0011 16V8a1 1 0 00-1.6-.8l-5.334 4z"></path></svg>
                                        <span>Rollback / Batal Approval</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-16 border-2 border-dashed border-slate-200 rounded-3xl bg-slate-50/50">
                    <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <h3 class="text-sm font-black text-slate-800 mb-1">Semua Bersih!</h3>
                    <p class="text-xs text-slate-400 max-w-[280px] mx-auto leading-relaxed">Tidak ada pengajuan data.</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($pending->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $pending->links('vendor.pagination.pending') }}
            </div>
        @endif
