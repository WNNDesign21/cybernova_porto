    <!-- Detail Modal -->
    @if($showDetailModal && $selectedExpense)
    <div class="fixed inset-0 z-[60] overflow-y-auto flex items-start sm:items-center justify-center p-4" x-data>
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/45 backdrop-blur-sm transition-opacity animate-in fade-in duration-200" wire:click="$set('showDetailModal', false)"></div>

        <!-- Modal Wrapper -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-lg my-auto overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
            <!-- Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-800 tracking-tight">Detail Permohonan Beban</h3>
                    <p class="text-xs font-bold text-slate-400 mt-0.5">Informasi lengkap pengajuan biaya.</p>
                </div>
                <button type="button" wire:click="$set('showDetailModal', false)" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Body Content -->
            <div class="p-6 space-y-6 overflow-y-auto max-h-[70vh]">
                <!-- Main details -->
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="bg-blue-50 text-blue-700 px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider">
                            {{ $selectedExpense->brand_code ?? $selectedExpense->category_id }}
                        </span>
                        @if($selectedExpense->outlet)
                            <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider">
                                {{ $selectedExpense->outlet->name }}
                            </span>
                        @endif
                    </div>
                    <div class="text-2xl font-black text-slate-800">
                        Rp {{ number_format($selectedExpense->amount, 0, ',', '.') }}
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Keterangan</span>
                        <p class="text-xs text-slate-500 font-semibold leading-relaxed bg-slate-50 p-3 rounded-xl border border-slate-100">
                            {{ $selectedExpense->description }}
                        </p>
                    </div>
                </div>

                @if($selectedExpense->rollback_notes)
                <div class="bg-red-50 border border-red-200 rounded-2xl p-3 flex items-start gap-2">
                    <span class="text-red-500 text-sm shrink-0">🚨</span>
                    <div>
                        <h4 class="text-[9px] font-black text-red-700 uppercase tracking-wider">Catatan Rollback</h4>
                        <p class="text-[11px] font-semibold text-red-700 mt-0.5">"{{ $selectedExpense->rollback_notes }}"</p>
                    </div>
                </div>
                @endif

                    <!-- Info Grid -->
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Kategori</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->category_id }}</span>
                        @if($selectedExpense->category_code)
                            <span class="text-[10px] text-slate-400 font-bold block">{{ $selectedExpense->category_code }}</span>
                        @endif
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Merek Beban (Brand)</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->full_brand_name }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Diajukan Oleh</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->employee->user->name ?? 'Staf' }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">No. IPOS</span>
                        <span class="font-black text-slate-700 block uppercase">{{ $selectedExpense->ipos_transaction_no ?? '-' }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Metode Kas</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->payment_method ?? '-' }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Alokasi Unit</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->cost_center ?? '-' }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Tanggal Nota / Beban</span>
                        <span class="font-black text-slate-700 block">{{ \Carbon\Carbon::parse($selectedExpense->date)->translatedFormat('d M Y') }}</span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Tanggal Diajukan Sistem</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->created_at ? $selectedExpense->created_at->format('d M Y H:i') : '-' }}</span>
                    </div>
                    @if(($selectedExpense->expense_type ?? 'beban') === 'pembelian')
                    <div class="space-y-1">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Tipe Pengajuan</span>
                        <span class="font-black text-blue-600 block">🛒 Pembelian</span>
                    </div>
                    <div class="space-y-1 col-span-2">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Nama Suplier</span>
                        <span class="font-black text-slate-800 block">{{ $selectedExpense->supplier_name ?? '-' }}</span>
                    </div>
                    @endif
                    @if($selectedExpense->status === 'paid' || $selectedExpense->status === 'approved')
                    <div class="space-y-1 col-span-2">
                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Tanggal Dibayar (Kasir)</span>
                        <span class="font-black text-slate-700 block">{{ $selectedExpense->paid_at ? \Carbon\Carbon::parse($selectedExpense->paid_at)->format('d M Y H:i') : '-' }}</span>
                    </div>
                    @endif
                </div>

                <!-- Evidence Section -->
                @if($selectedExpense->evidence_img)
                <div class="space-y-2 border-t border-slate-100 pt-4">
                    <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Bukti Nota / Resi (Klik untuk memperbesar)</span>
                    @if(str_ends_with(strtolower($selectedExpense->evidence_img), '.pdf'))
                        <a href="{{ asset('storage/' . $selectedExpense->evidence_img) }}" target="_blank" 
                           class="flex items-center justify-center gap-2 p-4 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-2xl font-black text-xs transition-all cursor-pointer">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Buka Lampiran Dokumen (PDF)</span>
                        </a>
                    @else
                        <a href="{{ asset('storage/' . $selectedExpense->evidence_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="block relative rounded-2xl overflow-hidden border border-slate-200/60 hover:opacity-90 transition-opacity cursor-zoom-in max-h-[220px]">
                            <img src="{{ asset('storage/' . $selectedExpense->evidence_img) }}" class="w-full object-cover" alt="Bukti Nota">
                        </a>
                    @endif
                </div>
                @endif

                <!-- Payment Proof Section (Bukti Bayar) -->
                <div class="space-y-2 border-t border-slate-100 pt-4">
                    <span class="block text-[9px] font-black text-blue-600 uppercase tracking-widest">Bukti Transfer (Payment)</span>
                    @if($selectedExpense->payment_proof_img)
                        <div class="relative rounded-2xl overflow-hidden border border-blue-200/60 max-h-[220px]">
                            @if(str_starts_with($selectedExpense->payment_proof_img, 'text:'))
                                <div class="bg-blue-50 text-blue-750 p-4 rounded-xl border border-blue-100 font-bold text-xs">
                                    {{ substr($selectedExpense->payment_proof_img, 5) }}
                                </div>
                            @else
                                <a href="{{ asset('storage/' . $selectedExpense->payment_proof_img) }}" @click.prevent.stop="previewImage = $event.currentTarget.href" class="block relative rounded-2xl overflow-hidden border border-blue-200/60 hover:opacity-90 transition-opacity cursor-zoom-in max-h-[220px]">
                                    <img src="{{ asset('storage/' . $selectedExpense->payment_proof_img) }}" class="w-full object-cover">
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="bg-blue-50/20 border border-blue-100 rounded-2xl p-4 text-center text-blue-400/80 text-xs font-bold">
                            Belum diproses transfer oleh kasir/payment
                        </div>
                    @endif
                </div>

                <!-- Riwayat Perubahan (Audit Log) -->
                <div class="space-y-3 border-t border-slate-100 pt-4">
                    <span class="block text-[9px] font-black text-slate-400 uppercase tracking-widest">Riwayat Perubahan & Audit Log</span>
                    <div class="space-y-2 max-h-[160px] overflow-y-auto pr-1">
                        @forelse($this->expenseLogs as $log)
                            <div class="p-3 bg-slate-55 rounded-2xl border border-slate-100 space-y-1.5 text-[11px] hover:bg-slate-50 transition-colors">
                                <div class="flex justify-between items-center text-slate-500 font-bold">
                                    <span>👤 {{ $log->user_name }} ({{ $log->action }})</span>
                                    <span>{{ \Carbon\Carbon::parse($log->timestamp)->format('d/m/y H:i') }}</span>
                                </div>
                                @if(!empty($log->changes))
                                    <div class="space-y-1 border-t border-slate-200/60 pt-1.5">
                                        @foreach($log->changes as $key => $change)
                                            @php
                                                $keyName = match($key) {
                                                    'ipos_transaction_no' => 'No. IPOS',
                                                    'amount' => 'Nominal',
                                                    'date' => 'Tanggal',
                                                    'description' => 'Deskripsi',
                                                    'payment_method' => 'Metode Bayar',
                                                    'payment_proof_img' => 'Bukti Transfer',
                                                    'payment_notes' => 'Catatan Bayar',
                                                    'status' => 'Status',
                                                    'rollback_notes' => 'Alasan Rollback',
                                                    'reject_notes' => 'Alasan Tolak',
                                                    default => $key
                                                };
                                                
                                                $oldVal = $change['old'];
                                                $newVal = $change['new'];
                                                
                                                if (str_starts_with($oldVal ?? '', 'text:')) $oldVal = substr($oldVal, 5);
                                                if (str_starts_with($newVal ?? '', 'text:')) $newVal = substr($newVal, 5);
                                            @endphp
                                            <div class="flex items-start gap-1 font-semibold text-[10px]">
                                                <span class="text-slate-400 font-bold uppercase shrink-0">{{ $keyName }}:</span>
                                                <div class="text-slate-600 truncate flex items-center gap-1.5">
                                                    <span class="text-red-500 line-through truncate max-w-[120px]">{{ $oldVal ?: 'Kosong' }}</span>
                                                    <span>➔</span>
                                                    <span class="text-emerald-600 font-black truncate max-w-[120px]">{{ $newVal ?: 'Kosong' }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-slate-400 text-center text-xs py-2 italic font-semibold">Belum ada riwayat perubahan.</div>
                        @endforelse
                    </div>
                </div>

            </div>

            <!-- Footer Action Buttons -->
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-2">
                <div>
                    <button type="button" wire:click="openEditModal({{ $selectedExpense->id }})" wire:loading.attr="disabled"
                            class="px-4 py-2 bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-600 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        ✏️ Edit Data
                    </button>
                </div>
                <div class="flex items-center gap-2">
                @if($selectedExpense->status === 'pending')
                    <button type="button" wire:click="rollbackToUser({{ $selectedExpense->id }})" wire:loading.attr="disabled"
                            class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold transition-all cursor-pointer">
                        🔄 Rollback ke User
                    </button>
                    <button type="button" wire:click="reject({{ $selectedExpense->id }})" wire:loading.attr="disabled"
                            class="px-4 py-2 bg-white border border-red-200 hover:bg-red-50 text-red-500 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Tolak Permohonan
                    </button>
                    <button type="button" wire:click="approve({{ $selectedExpense->id }})" wire:loading.attr="disabled"
                            class="px-5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-emerald-500/10">
                        Setujui & Teruskan
                    </button>
                @elseif($selectedExpense->status === 'manager_approved')
                    <button type="button" wire:click="rollbackToUser({{ $selectedExpense->id }})" wire:loading.attr="disabled"
                            class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold transition-all cursor-pointer">
                        🔄 Rollback ke User
                    </button>
                    <button type="button" wire:click="reject({{ $selectedExpense->id }})" wire:loading.attr="disabled"
                            class="px-4 py-2 bg-white border border-red-200 hover:bg-red-50 text-red-500 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batalkan / Tolak
                    </button>
                    <button type="button" wire:click="$set('showDetailModal', false)"
                            class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Tutup
                    </button>
                @else
                    <button type="button" wire:click="$set('showDetailModal', false)"
                            class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Tutup
                    </button>
                @endif
                </div>
            </div>
        </div>

        <!-- Edit Permohonan Beban Modal (Manager) -->
        @if($showEditModal && $editExpenseId)
        @php $editItem = \App\Models\Expense::with(['outlet','employee.user'])->find($editExpenseId); @endphp
        @if($editItem)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="closeEditModal"></div>
            <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-2xl p-6 space-y-5 z-10" @click.stop>
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-sm font-black text-slate-800">Edit Permohonan Beban</h3>
                        <p class="text-[10px] text-slate-400 font-bold mt-0.5 uppercase tracking-wider">{{ $editItem->outlet->name ?? $editItem->cost_center }} &mdash; {{ $editItem->employee->user->name ?? '-' }}</p>
                    </div>
                    <button type="button" wire:click="closeEditModal" class="p-1.5 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="bg-slate-50 rounded-2xl p-3 text-xs flex justify-between">
                    <span class="text-slate-400 font-bold">Jumlah Saat Ini</span>
                    <span class="font-black text-emerald-700">Rp {{ number_format($editItem->amount, 0, ',', '.') }}</span>
                </div>
                <form wire:submit.prevent="saveEdit" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-h-[320px] overflow-y-auto pr-1">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">No. IPOS</label>
                            <input type="text" wire:model="editIposNo" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800" placeholder="No. IPOS...">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Nominal Beban</label>
                            <input type="number" step="0.01" wire:model="editAmount" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800" placeholder="Nominal...">
                            @error('editAmount') <span class="text-red-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Tanggal</label>
                            <input type="date" wire:model="editDate" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800">
                            @error('editDate') <span class="text-red-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Metode Pembayaran</label>
                            <select wire:model="editPaymentMethod" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800">
                                <option value="">-- Pilih Metode --</option>
                                @foreach($paymentMethods as $pm)
                                    <option value="{{ $pm }}">{{ $pm }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Alokasi Beban (Cost Center)</label>
                            <select wire:model="editCostCenter" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800">
                                <option value="">-- Pilih Alokasi/Outlet --</option>
                                @foreach($outlets as $out)
                                    <option value="{{ $out->name }}">{{ $out->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Merek Beban</label>
                            <select wire:model="editBrandCode" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800">
                                <option value="">-- Pilih Merek --</option>
                                @foreach($brands as $brand)
                                    <option value="{{ trim($brand->code) }}">{{ $brand->code }} - {{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Kategori Beban</label>
                            <select wire:model="editCategoryCode" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ trim($cat->code) }}">{{ $cat->code }} - {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2 border-t border-slate-100 pt-3">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Bukti Transfer (File Baru - Opsional)</label>
                            <input type="file" wire:model="editPaymentProofFile" class="w-full text-xs text-slate-500">
                            <div wire:loading wire:target="editPaymentProofFile" class="text-[10px] font-bold text-blue-600">Mengunggah...</div>
                            @error('editPaymentProofFile') <span class="text-red-500 text-[10px] font-bold block mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Bukti Transfer (Keterangan Teks - Opsional)</label>
                            <textarea wire:model="editPaymentProofText" rows="2" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800" placeholder="Masukkan keterangan teks jika bukti transfer berupa teks (misal: Transfer sukses ke rek BCA...)"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Keterangan / Deskripsi</label>
                            <textarea wire:model="editDescription" rows="2" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold outline-none text-slate-800" placeholder="Keterangan pengajuan..."></textarea>
                            @error('editDescription') <span class="text-red-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black transition-all shadow-lg shadow-blue-200/50 cursor-pointer">
                        Simpan Perubahan Data
                    </button>
                </form>
            </div>
        </div>
        @endif
        @endif
    </div>
    @endif

    <!-- Rollback Reason Modal (Manager) -->
    @if($showRollbackModal)
    <div class="fixed inset-0 z-[100] overflow-y-auto flex items-start sm:items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity" wire:click="$set('showRollbackModal', false)"></div>

        <!-- Modal Content -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md my-auto overflow-hidden flex flex-col transform transition-all p-6 space-y-4 z-10" @click.stop>
            <div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight uppercase">Konfirmasi Rollback ke Karyawan</h3>
                <p class="text-[11px] font-bold text-slate-400 mt-1">Alasan rollback wajib diisi agar karyawan mengetahui apa yang perlu diperbaiki.</p>
            </div>
            
            <div class="space-y-3">
                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Diturunkan / Rollback Kepada</label>
                    <select wire:model.live="rollbackTargetRole" class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800">
                        <option value="owner">Owner / Direktur (ACC Akhir)</option>
                        <option value="manager">Manager Sales (ACC 1)</option>
                        <option value="user">User / Staff Pembuat Draf (Revisi)</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Alasan Rollback (Wajib)</label>
                    <textarea wire:model.live="rollbackNotes" placeholder="Contoh: Nota tidak terlihat jelas, lampiran PDF rusak, deskripsi kurang lengkap..." rows="3"
                            class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:bg-white focus:ring-4 focus:ring-red-500/10 p-2.5 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800"></textarea>
                    @error('rollbackNotes')
                        <span class="text-red-500 text-[10px] font-bold block mt-1">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" wire:click="$set('showRollbackModal', false)"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="confirmRollback"
                        class="px-4.5 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-red-500/10">
                    Konfirmasi Rollback
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Reject Reason Modal (Manager) -->
    @if($showRejectModal)
    <div class="fixed inset-0 z-[100] overflow-y-auto flex items-start sm:items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm transition-opacity" wire:click="$set('showRejectModal', false)"></div>

        <!-- Modal Content -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md my-auto overflow-hidden flex flex-col transform transition-all p-6 space-y-4 z-10" @click.stop>
            <div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight uppercase">Konfirmasi Penolakan Pengajuan</h3>
                <p class="text-[11px] font-bold text-slate-400 mt-1">Alasan penolakan wajib diisi agar karyawan mengetahui alasan permohonan ditolak.</p>
            </div>
            
            <div class="space-y-1">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Alasan Ditolak (Wajib)</label>
                <textarea wire:model.live="rejectNotes" placeholder="Contoh: Pengeluaran tidak disetujui Manager, salah input item..." rows="3"
                          class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:bg-white focus:ring-4 focus:ring-red-500/10 p-2.5 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800"></textarea>
                @error('rejectNotes')
                    <span class="text-red-500 text-[10px] font-bold block mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" wire:click="$set('showRejectModal', false)"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="confirmReject"
                        class="px-4.5 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-red-500/10">
                    Konfirmasi Tolak
                </button>
            </div>
        </div>
    </div>
    @endif

