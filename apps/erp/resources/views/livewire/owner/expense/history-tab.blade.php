<div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm shadow-slate-100/40">
    <div class="p-5 border-b border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h4 class="text-xs font-black text-slate-400 uppercase tracking-wider">Riwayat Persetujuan Biaya</h4>
        <div class="relative w-full sm:w-[300px]">
            <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <input type="text" wire:model.live="searchHistory" placeholder="Cari keterangan atau outlet..." 
                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <th class="py-3.5 px-5">Outlet</th>
                    <th class="py-3.5 px-4">Pengaju</th>
                    <th class="py-3.5 px-4 hidden sm:table-cell">Kategori & Merek</th>
                    <th class="py-3.5 px-4">Keterangan</th>
                    <th class="py-3.5 px-4 hidden md:table-cell">No IPOS</th>
                    <th class="py-3.5 px-4">Jumlah</th>
                    <th class="py-3.5 px-4">Metode Pembayaran (Sumber Kas)</th>
                    <th class="py-3.5 px-4 hidden sm:table-cell">Disetujui Oleh</th>
                    <th class="py-3.5 px-4 hidden sm:table-cell">Waktu</th>
                    <th class="py-3.5 px-4 text-center">Status</th>
                    <th class="py-3.5 px-5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                @forelse($history as $item)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-5">
                            <div class="font-black text-slate-800">{{ $item->outlet->name }}</div>
                            <div class="text-[10px] text-blue-600 font-bold mt-0.5 uppercase tracking-wider">{{ $item->outlet->code }}</div>
                        </td>
                        <td class="py-4 px-4">
                            @if($item->employee)
                                <div class="font-black text-slate-800">{{ $item->employee->user->name ?? '' }}</div>
                                <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $item->employee->employee_code }}</div>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 hidden sm:table-cell">
                            @if($item->brand_code)
                                <div class="text-[10px] font-black text-slate-800 uppercase tracking-wider">{{ $item->brand_code }}</div>
                                <div class="text-[9px] text-slate-400 font-bold mt-0.5">{{ $item->category_code }}</div>
                            @else
                                <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-[10px] font-black uppercase border border-blue-100">{{ $item->category_id }}</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-slate-700">
                            <div class="font-bold">{{ $item->description }}</div>
                        </td>
                        <td class="py-4 px-4 hidden md:table-cell">
                            <span class="font-mono text-[10px] font-bold bg-slate-100 px-2 py-1 rounded">{{ $item->ipos_transaction_no ?: '-' }}</span>
                        </td>
                        <td class="py-4 px-4 text-slate-900 font-bold">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                        <td class="py-4 px-4 text-slate-700 font-bold">
                            <span class="bg-slate-100 text-slate-700 px-2 py-1 rounded text-[10px]">{{ $item->payment_method ?? '-' }}</span>
                        </td>
                        <td class="py-4 px-4 hidden sm:table-cell text-slate-500">
                            {{ $item->approver->name ?? '-' }}
                        </td>
                        <td class="py-4 px-4 hidden sm:table-cell text-slate-500">
                            {{ $item->updated_at->translatedFormat('d M Y, H:i') }}
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            @if($item->status === 'paid')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[9px] font-black bg-emerald-50 text-emerald-700 border border-emerald-100 uppercase tracking-wider">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Lunas (Paid)
                                </span>
                            @elseif($item->status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[9px] font-black bg-amber-50 text-amber-700 border border-amber-100 uppercase tracking-wider">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Approved
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[9px] font-black bg-red-50 text-red-700 border border-red-200 uppercase tracking-wider">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Rejected
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            <div class="flex gap-2 justify-end items-center">
                                <button type="button" wire:click="showDetail({{ $item->id }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 px-3 py-1.5 rounded-xl text-[10px] font-black cursor-pointer transition-all border border-blue-100">
                                    Detail
                                </button>
                                <button type="button" wire:click="openEditModal({{ $item->id }})" class="bg-slate-50 hover:bg-slate-100 text-slate-600 px-3 py-1.5 rounded-xl text-[10px] font-black cursor-pointer transition-all border border-slate-200" title="Edit Status">
                                    Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-16 text-center text-slate-450">
                            <p class="text-xs font-bold">Tidak ada riwayat data.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($history->hasPages())
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $history->links() }}
        </div>
    @endif
</div>

{{-- Edit Modal (Rollback & Revisi Status) --}}
@if($showEditModal && $editExpenseId)
@php $editItem = \App\Models\Expense::with(['outlet','employee.user','approver'])->find($editExpenseId); @endphp
@if($editItem)
<div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data>
    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" wire:click="closeEditModal"></div>

    {{-- Modal Card --}}
    <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-2xl p-6 space-y-5 z-10">
        {{-- Header --}}
        <div class="flex items-start justify-between">
            <div>
                <h3 class="text-sm font-black text-slate-800">Edit Status Pengajuan</h3>
                <p class="text-[10px] text-slate-400 font-bold mt-0.5 uppercase tracking-wider">Riwayat Approval</p>
            </div>
            <button type="button" wire:click="closeEditModal" class="p-1.5 rounded-xl hover:bg-slate-100 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Info Ringkas --}}
        <div class="bg-slate-50 rounded-2xl p-4 space-y-2 text-xs">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400 font-bold">Outlet</span>
                        <span class="font-black text-slate-800">{{ $editItem->outlet->name ?? $editItem->cost_center }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400 font-bold">Pengaju</span>
                        <span class="font-black text-slate-800">{{ $editItem->employee->user->name ?? '-' }}</span>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400 font-bold">Jumlah</span>
                        <span class="font-black text-emerald-700">Rp {{ number_format($editItem->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1 items-center">
                        <span class="text-slate-400 font-bold">Status</span>
                        @if($editItem->status === 'approved')
                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Approved</span>
                        @elseif($editItem->status === 'rejected')
                            <span class="bg-red-50 text-red-700 border border-red-200 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Rejected</span>
                        @else
                            <span class="bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">{{ $editItem->status }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex justify-between border-t border-slate-200/60 pt-2">
                <span class="text-slate-400 font-bold">Keterangan</span>
                <span class="font-black text-slate-700 text-right max-w-[80%]">{{ $editItem->description }}</span>
            </div>
        </div>

        {{-- Form Edit Data --}}
        <form wire:submit.prevent="saveEdit" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-h-[300px] overflow-y-auto pr-1">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">No. IPOS</label>
                    <input type="text" wire:model="editIposNo" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800" placeholder="No. IPOS...">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Nominal Beban</label>
                    <input type="number" step="0.01" wire:model="editAmount" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800" placeholder="Nominal...">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Tanggal</label>
                    <input type="date" wire:model="editDate" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Metode Pembayaran (Sumber Kas)</label>
                    <select wire:model="editPaymentMethod" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">-- Pilih Metode --</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm }}">{{ $pm }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Pengukuhan (Alokasi Beban/Unit)</label>
                    <select wire:model="editCostCenter" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">-- Pilih Alokasi/Outlet --</option>
                        @foreach($outlets as $out)
                            <option value="{{ $out->name }}">{{ $out->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Merek Beban</label>
                    <select wire:model="editBrandCode" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">-- Pilih Merek --</option>
                        @foreach($brands as $brand)
                            <option value="{{ trim($brand->code) }}">{{ $brand->code }} - {{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Kategori Beban</label>
                    <select wire:model="editCategoryCode" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ trim($cat->code) }}">{{ $cat->code }} - {{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Keterangan / Deskripsi</label>
                    <textarea wire:model="editDescription" rows="2" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800" placeholder="Keterangan pengajuan..."></textarea>
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black transition-all shadow-lg shadow-blue-200/50">
                Simpan Perubahan Data
            </button>
        </form>

        {{-- Actions --}}
        <div class="space-y-3 border-t border-slate-100 pt-4">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Aksi Status</p>

            {{-- Rollback --}}
            <button type="button"
                wire:click="rollback({{ $editItem->id }})"
                wire:confirm="Yakin ingin melakukan rollback status pengajuan ini menjadi Menunggu Approval?"
                class="w-full flex items-center gap-3 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 px-4 py-3 rounded-2xl text-xs font-black cursor-pointer transition-all text-left">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                <div>
                    <div>Rollback ke Menunggu Approval</div>
                    <div class="text-[10px] font-bold text-amber-500 mt-0.5">Status akan dikembalikan ke antrian pending</div>
                </div>
            </button>

            {{-- Revisi Status --}}
            <button type="button"
                wire:click="toggleStatus({{ $editItem->id }})"
                wire:confirm="Yakin ingin merevisi/mengubah status persetujuan ini?"
                class="w-full flex items-center gap-3 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 px-4 py-3 rounded-2xl text-xs font-black cursor-pointer transition-all text-left">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <div>
                    <div>Revisi Status</div>
                    <div class="text-[10px] font-bold text-purple-400 mt-0.5">
                        @if($editItem->status === 'approved') Ubah ke Ditolak
                        @elseif($editItem->status === 'rejected') Ubah ke Disetujui
                        @else Toggle status approved/rejected
                        @endif
                    </div>
                </div>
            </button>
        </div>

        {{-- Cancel --}}
        <button type="button" wire:click="closeEditModal" class="w-full py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-black transition-all">
            Batal / Tutup
        </button>
    </div>
</div>
@endif
@endif
