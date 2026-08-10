@if($showHkModal && $hkDetection)
    <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full border border-slate-100 overflow-hidden transform transition-all">
            {{-- Modal Header --}}
            <div class="bg-gradient-to-r from-slate-900 to-slate-800 p-6 text-white flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/20 border border-amber-400/30 flex items-center justify-center text-amber-400 text-xl font-bold">
                        ⚡
                    </div>
                    <div>
                        <h3 class="font-black text-lg">Konversi Kelebihan HK</h3>
                        <p class="text-xs text-slate-300">Periode {{ \Carbon\Carbon::create($filterYear, $filterMonth, 1)->translatedFormat('F Y') }}</p>
                    </div>
                </div>
                <button wire:click.prevent="closeHkModal" type="button" class="text-slate-400 hover:text-white p-2 rounded-xl transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="p-6 space-y-5">
                {{-- Stats Ringkasan HK --}}
                <div class="grid grid-cols-3 gap-3 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-center">
                    <div>
                        <span class="block text-[10px] font-black uppercase text-slate-400">HK Standar</span>
                        <span class="text-sm font-extrabold text-slate-700">{{ $hkDetection['allocated_hk'] }} Hari</span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black uppercase text-slate-400">HK Dikerjakan</span>
                        <span class="text-sm font-extrabold text-emerald-600">{{ $hkDetection['actual_hk_worked'] }} Hari</span>
                    </div>
                    <div class="bg-amber-50 rounded-xl p-1 border border-amber-200/60">
                        <span class="block text-[10px] font-black uppercase text-amber-700">Lebih HK</span>
                        <span class="text-base font-black text-amber-600">+{{ $hkDetection['excess_hk'] }} Hari</span>
                    </div>
                </div>

                {{-- Form Alokasi Split --}}
                <div class="space-y-4">
                    <div class="text-xs font-bold text-slate-700 uppercase tracking-wider">Tentukan Alokasi Kelebihan HK</div>

                    <div class="grid grid-cols-2 gap-4">
                        {{-- Opsi 1: Cuti Pengganti --}}
                        <div class="bg-emerald-50/50 border border-emerald-200/80 p-3.5 rounded-2xl space-y-2">
                            <label class="block text-xs font-bold text-emerald-800 flex items-center gap-1.5">
                                <span>✈️</span> Cuti Pengganti (Hari)
                            </label>
                            <input type="number" step="0.5" min="0" max="{{ $hkDetection['excess_hk'] }}" wire:model.live="daysToLeave" class="w-full bg-white border border-emerald-300 rounded-xl px-3 py-2 text-sm font-bold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                            <span class="block text-[10px] text-emerald-600 font-medium">Ditambahkan ke saldo Cuti Pengganti</span>
                        </div>

                        {{-- Opsi 2: Uang (Cash Pay) --}}
                        <div class="bg-blue-50/50 border border-blue-200/80 p-3.5 rounded-2xl space-y-2">
                            <label class="block text-xs font-bold text-blue-800 flex items-center gap-1.5">
                                <span>💵</span> Uang / Cash (Hari)
                            </label>
                            <input type="number" step="0.5" min="0" max="{{ $hkDetection['excess_hk'] }}" wire:model.live="daysToCash" class="w-full bg-white border border-blue-300 rounded-xl px-3 py-2 text-sm font-bold text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <span class="block text-[10px] text-blue-600 font-medium">Di-inject langsung ke payroll bulan ini</span>
                        </div>
                    </div>

                    {{-- Dynamic Total Validation --}}
                    @php
                        $totalAllocated = (float)$daysToLeave + (float)$daysToCash;
                        $isExceeded = $totalAllocated > $hkDetection['excess_hk'];
                    @endphp
                    <div class="flex items-center justify-between text-xs px-2 py-1 rounded-lg {{ $isExceeded ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-500' }}">
                        <span>Total Dialokasikan: <strong>{{ $totalAllocated }}</strong> dari <strong>{{ $hkDetection['excess_hk'] }} Hari</strong></span>
                        @if($isExceeded)
                            <span class="text-rose-600 font-black">⚠️ Melebihi kelebihan HK!</span>
                        @endif
                    </div>

                    {{-- Catatan --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Catatan / Alasan</label>
                        <input type="text" wire:model="hkNotes" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs focus:ring-slate-800 focus:border-slate-800" placeholder="Keterangan alokasi...">
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex items-center justify-between">
                <div>
                    @if($hkDetection['conversion'])
                        <button wire:click="cancelHkConversion({{ $hkDetection['conversion']->id }})" type="button" class="text-xs text-rose-600 hover:text-rose-800 font-bold underline transition">
                            Reset / Batal Konversi
                        </button>
                    @endif
                </div>
                <div class="flex space-x-2">
                    <button wire:click.prevent="closeHkModal" type="button" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 text-xs font-bold rounded-xl transition">
                        Batal
                    </button>
                    <button wire:click="executeHkConversion" type="button" @if($isExceeded) disabled @endif class="px-5 py-2 bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-white text-xs font-black rounded-xl shadow-md transition">
                        Simpan &amp; Proses Konversi
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
