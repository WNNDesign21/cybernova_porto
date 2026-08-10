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
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Manajemen Jabatan</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Kelola struktur posisi, standar gaji, dan konfigurasi KPI.</p>
        </div>
        @if(auth()->user()->hasAccess('mgmt_positions', 'edit'))
        <button wire:click="openModal" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center gap-1.5 justify-center self-start">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            <span>Tambah Jabatan</span>
        </button>
        @endif
    </div>

    {{-- Stats Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Jabatan</div>
            <div class="text-2xl font-black text-slate-800">{{ $positions->total() }}</div>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Karyawan Aktif</div>
            <div class="text-2xl font-black text-blue-600">{{ \App\Models\Employee::where('is_active', true)->count() }}</div>
        </div>
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Avg. Base Salary</div>
            <div class="text-2xl font-black text-emerald-600">
                @php
                    $allPos = \App\Models\Position::all();
                    $total = 0; $validCount = 0;
                    foreach ($allPos as $p) {
                        try {
                            $val = $p->base_salary;
                            if (is_numeric($val)) { $total += (float)$val; $validCount++; }
                        } catch (\Throwable $e) {}
                    }
                    $avg = $validCount > 0 ? ($total / $validCount) : 0;
                @endphp
                Rp {{ number_format($avg/1000, 0) }}K
            </div>
        </div>
    </div>

    {{-- List Table --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-5 border-b border-slate-100 bg-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h4 class="text-xs font-black text-slate-400 uppercase tracking-wider">Daftar Jabatan</h4>
            <div class="relative w-full sm:w-[300px]">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input wire:model.live="search" type="text" placeholder="Cari nama jabatan..."
                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5">Jabatan</th>
                        <th class="py-3.5 px-4">Gaji Pokok</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Tunjangan</th>
                        <th class="py-3.5 px-4 hidden md:table-cell">KPI Points</th>
                        <th class="py-3.5 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($positions as $pos)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-4 px-5">
                            <div class="font-black text-slate-800">{{ $pos->title }}</div>
                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                @if($pos->department)
                                    <span class="text-[9px] bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded-full font-black border border-indigo-100">{{ $pos->department->name }}</span>
                                @else
                                    <span class="text-[9px] bg-slate-50 text-slate-400 px-2 py-0.5 rounded-full font-bold border border-slate-200">Tanpa Departemen</span>
                                @endif
                                <span class="text-[10px] text-slate-400 font-semibold">• {{ $pos->employees()->count() }} Karyawan</span>
                            </div>
                        </td>
                        @php
                            try { $bs = (float)$pos->base_salary; } catch (\Throwable $e) { $bs = 0; }
                            try { $ma = (float)$pos->meal_allw; } catch (\Throwable $e) { $ma = 0; }
                            try { $ta = (float)$pos->transport_allw; } catch (\Throwable $e) { $ta = 0; }
                        @endphp
                        <td class="py-4 px-4 text-slate-700 font-bold">Rp {{ number_format($bs, 0, ',', '.') }}</td>
                        <td class="py-4 px-4 text-slate-600 hidden sm:table-cell">
                            <div>Makan: <span class="text-emerald-600 font-bold">Rp {{ number_format($ma, 0, ',', '.') }}</span></div>
                            <div class="mt-0.5">Trans: <span class="text-blue-600 font-bold">Rp {{ number_format($ta, 0, ',', '.') }}</span></div>
                        </td>
                        <td class="py-4 px-4 hidden md:table-cell">
                            <div class="flex gap-1.5 flex-wrap">
                                @foreach($pos->kpi_config_json ?? [] as $key => $val)
                                    @php
                                        $label = (is_array($val) && isset($val['label'])) ? $val['label'] : ucfirst($key);
                                        $weight = (is_array($val) && isset($val['weight'])) ? $val['weight'] : $val;
                                    @endphp
                                    <span class="text-[9px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full font-black border border-blue-100">{{ $label }} ({{ $weight }}%)</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-4 px-5">
                            <div class="flex items-center justify-center gap-2">
                                <button wire:click="viewEmployees({{ $pos->id }})" class="bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 text-emerald-600 px-3 py-1.5 rounded-xl font-extrabold text-[10px] transition-all cursor-pointer" title="Lihat Karyawan">
                                    Lihat Karyawan
                                </button>
                                <button wire:click="showDetail({{ $pos->id }})" class="bg-slate-50 hover:bg-slate-100 border border-slate-200/60 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center text-slate-500" title="Detail">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                @if(auth()->user()->hasAccess('mgmt_positions', 'edit'))
                                <button wire:click="edit({{ $pos->id }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-100 hover:border-blue-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                @endif
                                @if(auth()->user()->hasAccess('mgmt_positions', 'full'))
                                <button wire:confirm="Yakin ingin menghapus jabatan ini?" wire:click="delete({{ $pos->id }})" class="bg-red-50 hover:bg-red-100 text-red-500 border border-red-100 hover:border-red-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-16 text-center text-slate-400">
                            <div class="text-3xl mb-2">📁</div>
                            <p class="font-bold">Belum ada data jabatan ditemukan.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="p-4 border-t border-slate-100">
            {{ $positions->links() }}
        </div>
    </div>

    {{-- CREATE/EDIT MODAL --}}
    @if($isModalOpen)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[700px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-black text-slate-900">{{ $positionId ? 'Edit Jabatan' : 'Tambah Jabatan Baru' }}</h3>
                <button wire:click="closeModal" class="bg-transparent border-none text-slate-400 hover:text-slate-600 cursor-pointer p-1"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>

            <form wire:submit.prevent="save" class="p-6 space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-1">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Jabatan</label>
                        <input wire:model="title" type="text" placeholder="Contoh: Manager Operasional" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        @error('title') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-1">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Departemen</label>
                        <select wire:model="department_id" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                            <option value="">-- Tanpa Departemen --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                        @error('department_id') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Gaji Pokok (Monthly)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-black text-slate-400 text-xs">Rp</span>
                            <input wire:model="base_salary" type="number" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                        </div>
                        @error('base_salary') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-3 gap-3 sm:col-span-2">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tunj. Makan</label>
                            <input wire:model="meal_allw" type="number" placeholder="0" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tunj. Transport</label>
                            <input wire:model="transport_allw" type="number" placeholder="0" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tunj. Jabatan</label>
                            <input wire:model="position_allw" type="number" placeholder="0" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                        </div>
                    </div>

                    <div class="sm:col-span-2 border-t border-slate-100 pt-6 space-y-4">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider flex justify-between items-center">
                            <span>Konfigurasi KPI</span>
                            <span class="text-slate-400 font-semibold normal-case">Total Bobot: {{ collect($kpi_config)->sum('weight') }}%</span>
                        </label>
                        
                        <div class="flex gap-3">
                            <input wire:model="tempKpiLabel" type="text" placeholder="Label KPI (Contoh: Kedisiplinan)" class="flex-2 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                            <input wire:model="tempKpiWeight" type="number" placeholder="Bobot %" class="flex-1 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                            <button type="button" wire:click="addKpi" class="bg-slate-950 hover:bg-slate-900 text-white px-5 rounded-2xl font-black text-xs cursor-pointer transition-all">Tambah</button>
                        </div>

                        <div class="flex flex-col gap-2.5 max-h-[150px] overflow-y-auto pr-1">
                            @foreach($kpi_config as $index => $kpi)
                            <div class="flex justify-between items-center bg-slate-50 border border-slate-200/50 p-3 rounded-2xl">
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-slate-800 text-xs">{{ $kpi['label'] }}</span>
                                    <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full text-[10px] font-black border border-blue-100">{{ $kpi['weight'] }}%</span>
                                </div>
                                <button type="button" wire:click="removeKpi({{ $index }})" class="bg-transparent border-none text-red-500 hover:text-red-600 cursor-pointer font-black text-sm px-2">✕</button>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg shadow-blue-500/10 cursor-pointer">{{ $positionId ? 'Simpan Perubahan' : 'Buat Jabatan' }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- DETAIL MODAL --}}
    @if($isDetailModalOpen)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[480px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-black text-slate-900">Detail Jabatan</h3>
                <button wire:click="closeDetailModal" class="bg-transparent border-none text-slate-400 hover:text-slate-600 cursor-pointer p-1"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>

            <div class="p-6 space-y-6">
                <div class="text-center">
                    <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </div>
                    <h4 class="font-black text-slate-800 text-sm">{{ $title }}</h4>
                    <p class="text-[10px] text-slate-400 font-bold mt-1">Standard Jabatan & Payroll</p>
                </div>

                <div class="space-y-3.5">
                    <div class="flex justify-between items-center text-xs font-semibold py-2.5 border-b border-slate-100">
                        <span class="text-slate-400">Departemen</span>
                        @if($department_id && $selectedDept = \App\Models\Department::find($department_id))
                            <span class="font-black text-indigo-600">{{ $selectedDept->name }}</span>
                        @else
                            <span class="font-bold text-slate-400 italic">Tanpa Departemen</span>
                        @endif
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold py-2.5 border-b border-slate-100">
                        <span class="text-slate-400">Gaji Pokok</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($base_salary, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold py-2.5 border-b border-slate-100">
                        <span class="text-slate-400">Uang Makan</span>
                        <span class="font-black text-emerald-600">Rp {{ number_format($meal_allw, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold py-2.5 border-b border-slate-100">
                        <span class="text-slate-400">Uang Transport</span>
                        <span class="font-black text-blue-600">Rp {{ number_format($transport_allw, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs font-semibold py-2.5 border-b border-slate-100">
                        <span class="text-slate-400">Tunjangan Jabatan</span>
                        <span class="font-black text-indigo-600">Rp {{ number_format($position_allw, 0, ',', '.') }}</span>
                    </div>

                    <div class="pt-4">
                        <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-3">Konfigurasi Penilaian KPI</span>
                        <div class="flex flex-col gap-2">
                            @foreach($kpi_config as $key => $val)
                                @php
                                    $label = (is_array($val) && isset($val['label'])) ? $val['label'] : ucfirst($key);
                                    $weight = (is_array($val) && isset($val['weight'])) ? $val['weight'] : $val;
                                @endphp
                                <div class="flex justify-between items-center text-xs font-semibold bg-slate-50 border border-slate-200/50 px-4 py-2.5 rounded-2xl">
                                    <span class="text-slate-600">{{ $label }}</span>
                                    <span class="font-black text-blue-600">{{ $weight }}%</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button wire:click="viewEmployees({{ $positionId }})" class="flex-1 bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 text-emerald-600 py-3 rounded-2xl font-black text-xs transition-colors cursor-pointer flex items-center justify-center gap-1.5">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <span>Lihat Karyawan</span>
                    </button>
                    <button wire:click="closeDetailModal" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 py-3 rounded-2xl font-black text-xs transition-colors cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- POSITION EMPLOYEES MODAL --}}
    @if($isEmployeesModalOpen && $employeesPosition)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 py-8 px-4 md:py-12 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0" wire:click="closeEmployeesModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[440px] my-auto shadow-2xl overflow-hidden max-h-[85vh] flex flex-col">
            <!-- Header Modal -->
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50 flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div class="text-left">
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Daftar Karyawan</h3>
                        <p class="text-[10px] font-bold text-slate-400">Jabatan: {{ $employeesPosition->title }}</p>
                    </div>
                </div>
                <button wire:click="closeEmployeesModal" class="text-slate-400 hover:text-slate-600 transition-colors cursor-pointer border-none bg-transparent flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-6 space-y-3.5">
                @forelse($employeesPosition->employees as $emp)
                <div class="p-3.5 rounded-2xl border border-slate-100 hover:border-slate-200 bg-slate-50/30 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <div class="text-left">
                            <h4 class="text-xs font-extrabold text-slate-800">{{ $emp->user->name }}</h4>
                            <p class="text-[9px] font-bold text-slate-400 mt-0.5">
                                {{ $emp->employee_code ?: $emp->nik ?: '-' }} • <span class="text-slate-500">{{ $emp->outlet->name ?? 'Tanpa Outlet' }}</span>
                            </p>
                        </div>
                    </div>
                    <div>
                        @if($emp->is_active)
                        <span class="text-emerald-600 font-extrabold text-[8px] bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                            <span class="w-1 h-1 bg-emerald-500 rounded-full"></span>
                            <span>AKTIF</span>
                        </span>
                        @else
                        <span class="text-slate-500 font-extrabold text-[8px] bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                            <span class="w-1 h-1 bg-slate-400 rounded-full"></span>
                            <span>NONAKTIF</span>
                        </span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="py-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-slate-50 border border-slate-100 flex items-center justify-center mx-auto mb-3 text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <span class="text-xs font-semibold text-slate-400 block">Tidak ada karyawan di jabatan ini.</span>
                </div>
                @endforelse
            </div>

            <!-- Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex-shrink-0">
                <button wire:click="closeEmployeesModal" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
    @endif
</div>
