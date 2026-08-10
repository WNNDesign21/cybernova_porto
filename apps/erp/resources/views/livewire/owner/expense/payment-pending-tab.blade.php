<div>
    <!-- Header Actions -->
    <div class="mb-6">
        <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Menunggu Approval Payment / Saldo</h2>
        <p class="text-xs font-semibold text-slate-400 mt-1">Daftar pengajuan biaya yang masih menunggu persetujuan tingkat Outlet/Kantor atau proses pembayaran oleh Admin Saldo/Payment</p>
    </div>

    <!-- Expense Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($expenses as $expense)
            <div wire:key="expense-pp-{{ $expense->id }}" class="border border-slate-200/60 rounded-3xl overflow-hidden bg-white flex flex-col relative shadow-sm">
                
                <!-- Media Section -->
                <div wire:click="showDetail({{ $expense->id }})" class="h-[180px] bg-slate-200 relative overflow-hidden flex cursor-pointer hover:opacity-95 transition-opacity">
                    @if($expense->evidence_img)
                        <img src="{{ asset('storage/' . $expense->evidence_img) }}" class="w-full h-full object-cover" alt="Nota Bukti">
                    @else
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
                            </div>
                            @if($expense->outlet)
                                <div class="flex flex-col items-end gap-1.5">
                                    <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2.5 py-1 rounded-xl text-[9px] font-black uppercase tracking-wider">
                                        {{ $expense->outlet->name }}
                                    </span>
                                    @if($expense->is_rollback)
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

                        <div class="pt-2 border-t border-slate-100 flex justify-between items-center text-[10px] font-bold text-slate-500">
                            <div>
                                @if($expense->status === 'pending')
                                    <span class="bg-amber-50 text-amber-600 px-2 py-0.5 rounded text-[8px] font-black uppercase border border-amber-200">ACC Manager Pending</span>
                                @elseif($expense->status === 'manager_approved')
                                    <span class="bg-sky-50 text-sky-600 px-2 py-0.5 rounded text-[8px] font-black uppercase border border-sky-200">ACC Bayar Pending</span>
                                @endif
                            </div>
                            <div class="text-xs font-black text-slate-900">Rp {{ number_format($expense->amount, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <!-- Actions Section -->
                    <div class="mt-4 pt-4 border-t border-slate-200/60">
                        <button type="button" wire:click="showDetail({{ $expense->id }})" class="w-full bg-blue-50 hover:bg-blue-100 text-blue-600 px-3 py-2 rounded-xl text-[10px] font-black cursor-pointer transition-all border border-blue-100 text-center">
                            Detail
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white border border-slate-100 rounded-3xl p-16 text-center shadow-sm shadow-slate-100/40">
                <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-sm font-black text-slate-800 mb-1">Semua Beres!</h3>
                <p class="text-xs text-slate-400 max-w-[280px] mx-auto leading-relaxed">Tidak ada pengajuan yang sedang menunggu persetujuan / pembayaran di tingkat admin payment/admin saldo saat ini.</p>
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
