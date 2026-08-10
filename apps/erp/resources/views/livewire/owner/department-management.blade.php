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
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Manajemen Departemen</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Kelola struktur departemen organisasi dan hirarki penempatan karyawan.</p>
        </div>
        <div class="flex items-center gap-2">
            @if(auth()->user()->isOwner())
            <button wire:click="openSettingModal" class="bg-slate-100 hover:bg-slate-200 text-slate-700 p-3 rounded-2xl text-xs font-extrabold transition-all border border-slate-200 cursor-pointer flex items-center gap-1.5 justify-center">
                ⚙️ <span>Setting Akses</span>
            </button>
            @endif
            @if(auth()->user()->hasPageAction('department_mgmt', 'create'))
            <button wire:click="openModal" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center gap-1.5 justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                <span>Tambah Departemen</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Stats Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Departemen</div>
            <div class="text-2xl font-black text-slate-800">{{ $departments->total() }}</div>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Jabatan</div>
            <div class="text-2xl font-black text-blue-600">{{ \App\Models\Position::count() }}</div>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Karyawan Aktif</div>
            <div class="text-2xl font-black text-emerald-600">{{ \App\Models\Employee::where('is_active', true)->count() }}</div>
        </div>
    </div>

    {{-- List Table --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-5 border-b border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h4 class="text-xs font-black text-slate-400 uppercase tracking-wider">Daftar Departemen</h4>
            <div class="relative w-full sm:w-[300px]">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input wire:model.live="search" type="text" placeholder="Cari nama departemen..."
                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5">Departemen</th>
                        <th class="py-3.5 px-4">Daftar Jabatan</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Karyawan</th>
                        <th class="py-3.5 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($departments as $dept)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-4 px-5">
                            <div class="font-black text-slate-800 text-sm">{{ $dept->name }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $dept->positions()->count() }} Jabatan Terkait</div>
                        </td>
                        <td class="py-4 px-4 text-slate-600">
                            <div class="flex gap-1.5 flex-wrap">
                                @forelse($dept->positions as $pos)
                                    <span class="text-[9px] bg-slate-100 text-slate-600 px-2.5 py-1 rounded-lg border border-slate-200 font-extrabold">{{ $pos->title }}</span>
                                @empty
                                    <span class="text-[10px] text-slate-300 font-semibold italic">Tidak ada jabatan terkait</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="py-4 px-4 text-center text-slate-700 font-black">
                            {{ $dept->employees()->count() }} Karyawan
                        </td>
                        <td class="py-4 px-5">
                            <div class="flex items-center justify-center gap-2">
                                <button wire:click="showDetail({{ $dept->id }})" class="bg-slate-50 hover:bg-slate-100 border border-slate-200/60 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center text-slate-500" title="Detail & Hierarki">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                @if(auth()->user()->hasPageAction('department_mgmt', 'edit'))
                                <button wire:click="edit({{ $dept->id }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-100 hover:border-blue-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                @endif
                                @if(auth()->user()->hasPageAction('department_mgmt', 'delete'))
                                <button wire:confirm="Yakin ingin menghapus departemen ini?" wire:click="delete({{ $dept->id }})" class="bg-red-50 hover:bg-red-100 text-red-500 border border-red-100 hover:border-red-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-16 text-center text-slate-400">
                            <div class="text-3xl mb-2">📁</div>
                            <p class="font-bold">Belum ada data departemen ditemukan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="p-4 border-t border-slate-100">
            {{ $departments->links() }}
        </div>
    </div>

    {{-- CREATE/EDIT MODAL --}}
    @if($isModalOpen)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[480px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-black text-slate-900">{{ $departmentId ? 'Edit Departemen' : 'Tambah Departemen Baru' }}</h3>
                <button wire:click="closeModal" class="bg-transparent border-none text-slate-400 hover:text-slate-600 cursor-pointer p-1"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>

            <form wire:submit.prevent="save" class="p-6 space-y-6">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Departemen</label>
                    <input wire:model="name" type="text" placeholder="Contoh: DEP FINANCE" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                    @error('name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>

                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg shadow-blue-500/10 cursor-pointer">{{ $departmentId ? 'Simpan Perubahan' : 'Buat Departemen' }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- DETAIL & HIERARCHY MODAL --}}
    @if($isDetailModalOpen && $selectedDepartment)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[550px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50 flex-shrink-0">
                <div class="text-left">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Detail Departemen</h3>
                    <p class="text-[10px] font-bold text-slate-400">Nama: {{ $selectedDepartment->name }}</p>
                </div>
                <button wire:click="closeDetailModal" class="bg-transparent border-none text-slate-400 hover:text-slate-600 cursor-pointer p-1"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>

            <div class="p-6 space-y-6 overflow-y-auto flex-1">
                {{-- Hierarchy View --}}
                <div>
                    <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-3">Struktur Jabatan & Karyawan</span>
                    <div class="space-y-4">
                        @forelse($selectedDepartment->positions as $pos)
                            <div class="border border-slate-100 rounded-2xl bg-slate-50/50 p-4">
                                <div class="flex justify-between items-center mb-2.5 pb-2 border-b border-slate-100">
                                    <span class="font-extrabold text-slate-800 text-xs flex items-center gap-1.5">
                                        <i data-lucide="shield" class="w-3.5 h-3.5 text-blue-600"></i>
                                        {{ $pos->title }}
                                    </span>
                                    <span class="text-[9px] bg-blue-50 text-blue-600 border border-blue-100 font-extrabold px-2 py-0.5 rounded-full">{{ $pos->employees()->count() }} Karyawan</span>
                                </div>
                                <div class="space-y-2">
                                    @forelse($pos->employees as $emp)
                                        <div class="flex items-center justify-between bg-white border border-slate-200/50 p-2.5 rounded-xl text-[11px] font-semibold text-slate-700">
                                            <span class="font-black text-slate-800">{{ $emp->user->name }}</span>
                                            <span class="text-[9px] text-slate-400 font-mono">{{ $emp->outlet->name ?? 'Headquarters' }}</span>
                                        </div>
                                    @empty
                                        <div class="text-[10px] text-slate-300 font-bold italic py-1">Tidak ada karyawan di jabatan ini.</div>
                                    @endforelse
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8 text-slate-400 font-bold">Belum ada jabatan yang ditugaskan ke departemen ini.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex-shrink-0">
                <button wire:click="closeDetailModal" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Tutup</button>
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
                        ⚙️ Pengaturan Akses Kontekstual Halaman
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
</div>
