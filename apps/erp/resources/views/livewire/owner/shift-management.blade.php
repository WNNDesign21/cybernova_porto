<div>
    @if(session()->has('success'))
        <div class="bg-emerald-500 text-white px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs flex justify-between items-center shadow-lg shadow-emerald-500/10">
            <span>✓ {{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none text-white font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif

    @if(session()->has('error'))
        <div class="bg-red-500 text-white px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs flex justify-between items-center shadow-lg shadow-red-500/10">
            <span>⚠ {{ session('error') }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none text-white font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="flex h-2 w-2 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="text-xs font-black text-blue-600 uppercase tracking-widest">Ketentuan Lembur</span>
            </div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Manajemen Shift & Batas Lembur</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Kelola konfigurasi shift kerja, jadwal jam masuk/pulang, dan batas maksimal jam lembur karyawan.</p>
        </div>
        @if(auth()->user()->hasAccess('mgmt_shifts', 'edit'))
        <button wire:click="openModal" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center gap-1.5 justify-center self-start">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
            </svg>
            <span>Tambah Shift</span>
        </button>
        @endif
    </div>

    {{-- Stats Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Jenis Shift</div>
            <div class="text-2xl font-black text-slate-800">{{ $shifts->total() }}</div>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Sistem Kehadiran</div>
            <div class="text-xs font-extrabold text-blue-600 bg-blue-50/50 border border-blue-100 px-2.5 py-1 rounded-lg inline-block">Terintegrasi Absensi</div>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Batas Max Overtime</div>
            <div class="text-xs font-extrabold text-emerald-600 bg-emerald-50/50 border border-emerald-100 px-2.5 py-1 rounded-lg inline-block">Konfigurasi Dinamis</div>
        </div>
    </div>

    {{-- List Table --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-5 border-b border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h4 class="text-xs font-black text-slate-400 uppercase tracking-wider">Daftar Shift & Ketentuan Lembur</h4>
            <div class="relative w-full sm:w-[300px]">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari shift atau keterangan..."
                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5">Nama Shift</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Keterangan</th>
                        <th class="py-3.5 px-4 text-center">Jadwal Shift</th>
                        <th class="py-3.5 px-4 text-center">Maksimal Lembur</th>
                        <th class="py-3.5 px-4 text-center">Upah Lembur Default</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($shifts as $shift)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-4 px-5">
                            <div class="font-black text-slate-800 text-sm">{{ $shift->shift_name }}</div>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @if($shift->is_office && $shift->is_global_store)
                                    <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-purple-50 text-purple-600 border border-purple-100">Global Office & Toko</span>
                                @elseif($shift->is_office)
                                    <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-600 border border-indigo-100">Office</span>
                                @endif
                                @if($shift->is_global_store && !$shift->is_office)
                                    <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-600 border border-emerald-100">Global Toko</span>
                                @endif
                                @if($shift->allowed_outlets)
                                    <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-amber-50 text-amber-600 border border-amber-100" title="Hanya di cabang: {{ $shift->allowed_outlets }}">Cabang: {{ $shift->allowed_outlets }}</span>
                                @endif
                                @if($shift->allowed_positions)
                                    @php
                                        $allowedPosIds = explode(',', $shift->allowed_positions);
                                        $allowedTitles = \App\Models\Position::whereIn('id', $allowedPosIds)->pluck('title')->implode(', ');
                                    @endphp
                                    @if(!empty($allowedTitles))
                                        <span class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 border border-blue-100" title="Hanya untuk jabatan: {{ $allowedTitles }}">Jabatan: {{ \Illuminate\Support\Str::limit($allowedTitles, 30) }}</span>
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td class="py-4 px-4 text-slate-500 font-medium max-w-xs truncate hidden sm:table-cell">
                            {{ $shift->description ?: '-' }}
                        </td>
                        <td class="py-4 px-4 text-center">
                            <span class="text-xs font-extrabold bg-blue-50 text-blue-600 px-3 py-1 rounded-xl border border-blue-100">
                                {{ $shift->schedule_in }} - {{ $shift->schedule_out }}
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center font-black text-slate-700">
                            @if($shift->max_overtime > 0)
                                <span class="bg-amber-50 text-amber-600 border border-amber-100 px-2.5 py-1 rounded-xl">
                                    {{ $shift->max_overtime }} Jam
                                </span>
                            @else
                                <span class="bg-slate-100 text-slate-400 px-2.5 py-1 rounded-xl">
                                    Tidak Ada
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-center font-black text-slate-700">
                            @if($shift->default_overtime_rate)
                                <span class="bg-emerald-50 text-emerald-600 border border-emerald-100 px-2.5 py-1 rounded-xl">
                                    Rp {{ number_format($shift->default_overtime_rate, 0, ',', '.') }}
                                </span>
                            @else
                                <span class="bg-slate-100 text-slate-400 px-2.5 py-1 rounded-xl text-[10px]" title="Mengikuti default: Office Rp 12.500 / Toko Rp 5.000">
                                    Sistem Default
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-center">
                            @if(auth()->user()->hasAccess('mgmt_shifts', 'edit'))
                                <button type="button" wire:click="toggleActive({{ $shift->id }})" 
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out outline-none {{ $shift->is_active ? 'bg-emerald-500' : 'bg-slate-200' }}">
                                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out {{ $shift->is_active ? 'translate-x-5' : 'translate-x-0' }}"></span>
                                </button>
                            @else
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider {{ $shift->is_active ? 'bg-emerald-55 text-emerald-600 border border-emerald-100' : 'bg-slate-105 text-slate-400' }}">
                                    {{ $shift->is_active ? 'Aktif' : 'Non-aktif' }}
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            <div class="flex items-center justify-center gap-2">
                                @if(auth()->user()->hasAccess('mgmt_shifts', 'edit'))
                                <button wire:click="edit({{ $shift->id }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-100 hover:border-blue-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Edit Shift">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                                    </svg>
                                </button>
                                @endif
                                @if(auth()->user()->hasAccess('mgmt_shifts', 'full'))
                                <button wire:confirm="Apakah Anda yakin ingin menghapus shift '{{ $shift->shift_name }}'?" wire:click="delete({{ $shift->id }})" class="bg-red-50 hover:bg-red-100 text-red-500 border border-red-100 hover:border-red-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Hapus Shift">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-16 text-center text-slate-400">
                            <div class="text-3xl mb-2">⏰</div>
                            <p class="font-bold">Belum ada data shift ditemukan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="p-4 border-t border-slate-100">
            {{ $shifts->links() }}
        </div>
    </div>

    {{-- CREATE/EDIT MODAL --}}
    @if($isModalOpen)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="absolute inset-0" wire:click="closeModal"></div>
        <div class="bg-white w-full max-w-[480px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden transform transition-all animate-in fade-in-50 zoom-in-95 duration-200 z-10">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-black text-slate-900">{{ $shiftId ? 'Edit Shift' : 'Tambah Shift Baru' }}</h3>
                <button wire:click="closeModal" class="bg-transparent border-none text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <form wire:submit.prevent="save" class="p-6 space-y-4">
                {{-- Nama Shift --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Shift</label>
                    <input wire:model="shift_name" type="text" placeholder="Contoh: Pagi, Middle, Malam" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                    @error('shift_name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>

                {{-- Keterangan --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Keterangan</label>
                    <textarea wire:model="description" placeholder="Keterangan mengenai shift ini" rows="3" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                    @error('description') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    {{-- Jam Masuk --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jam Masuk</label>
                        <input wire:model="schedule_in" type="text" placeholder="07:00" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        @error('schedule_in') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- Jam Pulang --}}
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jam Pulang</label>
                        <input wire:model="schedule_out" type="text" placeholder="16:00" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        @error('schedule_out') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Batas Maksimal Lembur --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Batas Maksimal Lembur (Jam)</label>
                    <select wire:model="max_overtime" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                        <option value="0">Tidak Ada Lembur</option>
                        <option value="3">3 Jam</option>
                        <option value="5">5 Jam</option>
                        @for($i = 1; $i <= 12; $i++)
                            @if($i != 3 && $i != 5)
                                <option value="{{ $i }}">{{ $i }} Jam</option>
                            @endif
                        @endfor
                    </select>
                    @error('max_overtime') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>

                {{-- Upah Lembur Default --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Upah Lembur Default (Rp)</label>
                    <input wire:model="default_overtime_rate" type="number" placeholder="Contoh: 12500, 5000" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                    <span class="text-[9px] text-slate-400 mt-1 block">Kosongkan jika ingin menggunakan tarif default kantor (Rp 12.500) atau toko (Rp 5.000).</span>
                    @error('default_overtime_rate') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>

                {{-- Jam Istirahat Default --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jam Istirahat Default (Menit)</label>
                    <input wire:model="default_rest_minutes" type="number" placeholder="Contoh: 60, 30" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                    <span class="text-[9px] text-slate-400 mt-1 block">Waktu istirahat bawaan yang akan memotong jam kerja libnas secara otomatis.</span>
                    @error('default_rest_minutes') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>

                <div class="bg-slate-50 border border-slate-200 p-4 rounded-2xl space-y-3.5">
                    @php
                        $isBranchRestricted = !empty(trim($allowed_outlets ?? ''));
                    @endphp

                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Aturan Akses Shift</div>
                    
                    <div class="flex items-center gap-3 py-1 {{ $isBranchRestricted ? 'opacity-50' : '' }}">
                        <input type="radio" id="shift_type_office" name="shift_type" value="office" wire:model.live="shift_type" 
                            class="w-5 h-5 text-blue-600 border-slate-300 focus:ring-blue-500 focus:ring-4 focus:ring-blue-500/10 cursor-pointer"
                            {{ $isBranchRestricted ? 'disabled' : '' }}>
                        <div class="flex flex-col">
                            <label for="shift_type_office" class="text-xs font-bold text-slate-700 {{ $isBranchRestricted ? 'cursor-not-allowed' : 'cursor-pointer' }}">Khusus Karyawan Kantor (Office)</label>
                            <span class="text-[10px] text-slate-400">Hanya muncul di outlet OFFICE</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 py-1 {{ $isBranchRestricted ? 'opacity-50' : '' }}">
                        <input type="radio" id="shift_type_global" name="shift_type" value="global_store" wire:model.live="shift_type" 
                            class="w-5 h-5 text-blue-600 border-slate-300 focus:ring-blue-500 focus:ring-4 focus:ring-blue-500/10 cursor-pointer"
                            {{ $isBranchRestricted ? 'disabled' : '' }}>
                        <div class="flex flex-col">
                            <label for="shift_type_global" class="text-xs font-bold text-slate-700 {{ $isBranchRestricted ? 'cursor-not-allowed' : 'cursor-pointer' }}">Berlaku Global untuk Toko Umum</label>
                            <span class="text-[10px] text-slate-400">Muncul di semua toko jika tidak ada shift khusus</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 py-1 {{ $isBranchRestricted ? 'opacity-50' : '' }}">
                        <input type="radio" id="shift_type_global_all" name="shift_type" value="global_all" wire:model.live="shift_type" 
                            class="w-5 h-5 text-blue-600 border-slate-300 focus:ring-blue-500 focus:ring-4 focus:ring-blue-500/10 cursor-pointer"
                            {{ $isBranchRestricted ? 'disabled' : '' }}>
                        <div class="flex flex-col">
                            <label for="shift_type_global_all" class="text-xs font-bold text-slate-700 {{ $isBranchRestricted ? 'cursor-not-allowed' : 'cursor-pointer' }}">Berlaku Global untuk Semua Outlet (Office & Toko)</label>
                            <span class="text-[10px] text-slate-400">Muncul di semua outlet kantor maupun toko tanpa terkecuali</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Batasi Cabang Tertentu</label>
                        <input wire:model.live.debounce.150ms="allowed_outlets" type="text" placeholder="Contoh: CAB51, CAB56" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        <span class="text-[9px] text-slate-400 mt-1 block">Mengisi kolom ini akan otomatis menonaktifkan pilihan radio di atas karena akses dibatasi khusus untuk cabang ini saja.</span>
                        @error('allowed_outlets') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="border-t border-slate-200/80 pt-3">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Batasi Jabatan Tertentu (Bisa Pilih Lebih dari 1)</label>
                        <div class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto p-2 bg-white border border-slate-200 rounded-xl">
                            @foreach($positions as $pos)
                                <label class="flex items-center gap-2 px-2 py-1.5 hover:bg-slate-50 rounded-lg cursor-pointer text-slate-700">
                                    <input type="checkbox" value="{{ $pos->id }}" wire:model="allowed_positions" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-500 focus:ring-4 focus:ring-blue-500/10 cursor-pointer">
                                    <span class="text-xs font-semibold">{{ $pos->title }}</span>
                                </label>
                            @endforeach
                        </div>
                        <span class="text-[9px] text-slate-400 mt-1 block">Biarkan kosong jika berlaku untuk semua jabatan.</span>
                        @error('allowed_positions') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    </div>

                {{-- Custom Overtime Rates (Upah Lembur Kustom) --}}
                <div class="bg-slate-50 border border-slate-200 p-4 rounded-2xl space-y-4">
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Upah Lembur Kustom (Opsional)</div>


                    {{-- Per Cabang / Outlet --}}
                    <div class="space-y-2">
                        <label class="block text-[9px] font-black text-slate-500 uppercase tracking-widest">Berdasarkan Cabang / Outlet</label>
                        <div class="flex gap-2">
                            <select wire:model="selected_outlet_id" class="flex-1 bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800 cursor-pointer w-0 min-w-0">
                                <option value="">Pilih Cabang</option>
                                @foreach($outlets as $otl)
                                    <option value="{{ $otl->id }}">{{ $otl->name }} ({{ $otl->code }})</option>
                                @endforeach
                            </select>
                            <input wire:model="selected_outlet_rate" type="number" placeholder="Rate (e.g. 7500)" class="w-[120px] bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800 shrink-0">
                            <button type="button" wire:click="addOutletRate" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 rounded-xl text-xs font-bold transition-all flex items-center justify-center cursor-pointer shrink-0">+</button>
                        </div>
                    </div>

                    {{-- Per Karyawan --}}
                    <div class="space-y-2 relative">
                        <label class="block text-[9px] font-black text-slate-500 uppercase tracking-widest">Berdasarkan Karyawan Personal</label>
                        <div class="flex gap-2">
                            <input wire:model.live.debounce.250ms="search_employee_query" type="text" placeholder="Cari nama karyawan..." class="flex-1 bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800">
                            <input wire:model="selected_employee_rate" type="number" placeholder="Rate (e.g. 7500)" class="w-[120px] bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800">
                            <button type="button" wire:click="addEmployeeRate" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 rounded-xl text-xs font-bold transition-all flex items-center justify-center cursor-pointer">+</button>
                        </div>

                        {{-- Employee search autocomplete dropdown --}}
                        @if(count($employee_search_results) > 0)
                            <div class="absolute left-0 right-[128px] top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-lg z-20 max-h-40 overflow-y-auto divide-y divide-slate-100">
                                @foreach($employee_search_results as $emp)
                                    <button type="button" wire:click="selectEmployeeForRate({{ $emp->id }}, '{{ $emp->user->name }}')" class="w-full text-left px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50 transition-colors block">
                                        {{ $emp->user->name }} ({{ $emp->nik }})
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Custom Rates Registered List --}}
                    @if(count($custom_overtime_rates['positions']) > 0 || count($custom_overtime_rates['departments']) > 0 || count($custom_overtime_rates['employees']) > 0 || (!empty($custom_overtime_rates['outlets']) && count($custom_overtime_rates['outlets']) > 0))
                        <div class="pt-3 border-t border-slate-200 space-y-2 max-h-48 overflow-y-auto">
                            <div class="text-[9px] font-black text-slate-450 uppercase tracking-widest">Daftar Upah Lembur Kustom Aktif:</div>
                            
                            {{-- Positions list --}}
                            @foreach($custom_overtime_rates['positions'] as $posId => $rate)
                                <div class="flex items-center justify-between bg-blue-50/50 border border-blue-100 px-2.5 py-1.5 rounded-xl text-[10px] font-bold">
                                    <span class="text-blue-700">💼 Jabatan: {{ optional($positions->firstWhere('id', $posId))->title ?? 'ID: '.$posId }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-slate-800 font-extrabold">Rp {{ number_format($rate, 0, ',', '.') }}/jam</span>
                                        <button type="button" wire:click="removeCustomRate('positions', '{{ $posId }}')" class="text-red-500 hover:text-red-700 border-none bg-transparent cursor-pointer font-extrabold text-xs">×</button>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Departments list --}}
                            @foreach($custom_overtime_rates['departments'] as $deptId => $rate)
                                <div class="flex items-center justify-between bg-indigo-50/50 border border-indigo-100 px-2.5 py-1.5 rounded-xl text-[10px] font-bold">
                                    <span class="text-indigo-700">🗂️ Departemen: {{ optional($departments->firstWhere('id', $deptId))->name ?? 'ID: '.$deptId }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-slate-800 font-extrabold">Rp {{ number_format($rate, 0, ',', '.') }}/jam</span>
                                        <button type="button" wire:click="removeCustomRate('departments', '{{ $deptId }}')" class="text-red-500 hover:text-red-700 border-none bg-transparent cursor-pointer font-extrabold text-xs">×</button>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Outlets list --}}
                            @if(!empty($custom_overtime_rates['outlets']))
                                @foreach($custom_overtime_rates['outlets'] as $otlId => $rate)
                                    <div class="flex items-center justify-between bg-orange-50/50 border border-orange-100 px-2.5 py-1.5 rounded-xl text-[10px] font-bold">
                                        <span class="text-orange-700">🏪 Outlet: {{ optional($outlets->firstWhere('id', $otlId))->name ?? 'ID: '.$otlId }}</span>
                                        <div class="flex items-center gap-2">
                                            <span class="text-slate-800 font-extrabold">Rp {{ number_format($rate, 0, ',', '.') }}/jam</span>
                                            <button type="button" wire:click="removeCustomRate('outlets', '{{ $otlId }}')" class="text-red-500 hover:text-red-700 border-none bg-transparent cursor-pointer font-extrabold text-xs">×</button>
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            {{-- Employees list --}}
                            @foreach($custom_overtime_rates['employees'] as $empId => $rate)
                                @php $empModel = \App\Models\Employee::with('user')->find($empId); @endphp
                                <div class="flex items-center justify-between bg-emerald-50/50 border border-emerald-100 px-2.5 py-1.5 rounded-xl text-[10px] font-bold">
                                    <span class="text-emerald-700">👤 Karyawan: {{ $empModel->user->name ?? 'ID: '.$empId }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-slate-800 font-extrabold">Rp {{ number_format($rate, 0, ',', '.') }}/jam</span>
                                        <button type="button" wire:click="removeCustomRate('employees', '{{ $empId }}')" class="text-red-500 hover:text-red-700 border-none bg-transparent cursor-pointer font-extrabold text-xs">×</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg shadow-blue-500/10 cursor-pointer">{{ $shiftId ? 'Simpan Perubahan' : 'Buat Shift' }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
