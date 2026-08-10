<div class="space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Toast Notification -->
    @if (session()->has('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
             class="fixed top-6 right-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-3.5 rounded-2xl font-bold text-xs flex items-center gap-2 shadow-lg z-50 transition-all duration-300">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
             class="fixed top-6 right-6 bg-red-50 border border-red-200 text-red-700 px-5 py-3.5 rounded-2xl font-bold text-xs flex items-center gap-2 shadow-lg z-50 transition-all duration-300">
            <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- User Role Info Alert -->
    <div class="bg-slate-50 border border-slate-200 p-4 rounded-3xl flex flex-wrap items-center justify-between gap-3 text-[11px] font-bold text-slate-600 shadow-sm">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
            <span>Informasi Otoritas Sesi Anda:</span>
        </div>
        <div class="flex items-center gap-5 flex-wrap">
            <div>
                User: <span class="text-slate-800 font-extrabold">{{ auth()->user()->name }}</span>
            </div>
            <div>
                Role: <span class="text-slate-800 font-extrabold">{{ strtoupper(auth()->user()->role) }}</span>
            </div>
            <div>
                Posisi: <span class="text-slate-800 font-extrabold">{{ auth()->user()->employee?->position?->title ?? 'Tidak Ada' }}</span>
            </div>
            <div class="flex items-center gap-1">
                Akses: 
                @if($this->isHrd())
                    <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2.5 py-0.5 rounded-full text-[10px]">Pencatat (HRD)</span>
                @endif
                @if($this->isSalesManager())
                    <span class="bg-amber-50 text-amber-700 border border-amber-100 px-2.5 py-0.5 rounded-full text-[10px]">Sales Manager (Persetujuan 1)</span>
                @endif
                @if($this->isDirector())
                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2.5 py-0.5 rounded-full text-[10px]">Direktur/Owner (Persetujuan Final)</span>
                @endif
                @if(!$this->isHrd() && !$this->isSalesManager() && !$this->isDirector())
                    <span class="bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-0.5 rounded-full text-[10px]">Tidak Memiliki Otoritas</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Mutasi Cabang Karyawan</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Kelola riwayat penugasan dan perpindahan outlet karyawan secara tertib dan historis.</p>
        </div>
        
        @if($this->canUserRecordAny())
            <button wire:click="openAddModal" 
                    class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-3 rounded-2xl font-black text-xs cursor-pointer transition-all shadow-md shadow-slate-950/15 flex items-center justify-center gap-2 self-stretch md:self-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>Catat Mutasi Baru</span>
            </button>
        @endif
    </div>

    <!-- Tab Switching -->
    <div class="flex items-center gap-2 border-b border-slate-100 pb-px flex-wrap">
        <button wire:click="setTab('all')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none {{ $activeTab === 'all' ? 'border-slate-950 text-slate-950' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            📋 Semua Mutasi
        </button>
        <button wire:click="setTab('pending_sales_manager')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none flex items-center gap-2 {{ $activeTab === 'pending_sales_manager' ? 'border-slate-950 text-slate-950' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            ⏳ Menunggu Manager Sales
            @if($pendingSalesManagerCount > 0)
                <span class="bg-amber-100 text-amber-800 text-[10px] font-extrabold px-2 py-0.5 rounded-full shadow-sm">{{ $pendingSalesManagerCount }}</span>
            @endif
        </button>
        <button wire:click="setTab('pending_director')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none flex items-center gap-2 {{ $activeTab === 'pending_director' ? 'border-slate-950 text-slate-950' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            🔵 Menunggu Direktur
            @if($pendingDirectorCount > 0)
                <span class="bg-blue-100 text-blue-800 text-[10px] font-extrabold px-2 py-0.5 rounded-full shadow-sm">{{ $pendingDirectorCount }}</span>
            @endif
        </button>
        <button wire:click="setTab('approved')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none {{ $activeTab === 'approved' ? 'border-slate-950 text-slate-950' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            ✅ Disetujui
        </button>
        <button wire:click="setTab('rejected')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none {{ $activeTab === 'rejected' ? 'border-slate-950 text-slate-950' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            ❌ Ditolak
        </button>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm space-y-3">
        {{-- Row 1: Search + Outlet --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="relative">
                <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama karyawan atau NIK..." 
                       class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-10 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>
            <select wire:model.live="filterOutlet" 
                    class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                <option value="">Semua Outlet / Cabang</option>
                @foreach($outlets as $outlet)
                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                @endforeach
            </select>
        </div>
        {{-- Row 2: Status Persetujuan + Tipe Mutasi --}}
        <div class="grid grid-cols-1 {{ $activeTab === 'all' ? 'md:grid-cols-2' : 'md:grid-cols-1' }} gap-3">
            @if($activeTab === 'all')
            <select wire:model.live="filterStatus"
                    class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                <option value="">Semua Status Persetujuan</option>
                <option value="pending_sales_manager">⏳ Menunggu Sales Manager</option>
                <option value="pending_director">🔵 Menunggu Direktur</option>
                <option value="approved">✅ Disetujui</option>
                <option value="rejected">❌ Ditolak</option>
                <option value="rollback_hrd">↩️ Rollback ke HRD</option>
            </select>
            @endif
            <select wire:model.live="filterType"
                    class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                <option value="">Semua Tipe Mutasi</option>
                <option value="permanent">Permanen (SK Penempatan)</option>
                <option value="backup">Backup (Sementara)</option>
            </select>
        </div>
    </div>

    <!-- Mutations History Table -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-4 px-6">Karyawan</th>
                        <th class="py-4 px-5">Cabang Penempatan</th>
                        <th class="py-4 px-5">Tanggal Mulai</th>
                        <th class="py-4 px-5">Tanggal Selesai</th>
                        <th class="py-4 px-5">Status Persetujuan</th>
                        <th class="py-4 px-5">Catatan Alasan / Keputusan</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                    @forelse($mutations as $row)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl overflow-hidden bg-slate-100 text-slate-800 flex items-center justify-center font-black text-xs flex-shrink-0 shadow-sm border border-slate-200/50">
                                        @if($row->employee->user && $row->employee->user->profile_photo_path)
                                            <img src="{{ asset('storage/' . $row->employee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                                        @else
                                            {{ substr($row->employee->user->name ?? $row->employee->employee_code, 0, 1) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-black text-slate-800">{{ $row->employee->user->name ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $row->employee->employee_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-5">
                                <div class="flex flex-col gap-1 items-start">
                                    @if($row->mutation_type === 'permanent')
                                        <span class="bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-blue-100">
                                            {{ $row->outlet->code ?? '-' }} - {{ $row->outlet->name ?? '-' }}
                                        </span>
                                    @else
                                        <span class="bg-orange-50 text-orange-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-orange-100">
                                            {{ $row->outlet->code ?? '-' }} - {{ $row->outlet->name ?? '-' }}
                                        </span>
                                    @endif
                                    
                                    @if($row->doc_sk)
                                        <a href="{{ asset('storage/' . $row->doc_sk) }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-[9px] font-extrabold text-blue-600 hover:text-blue-800">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            <span>Dokumen SK</span>
                                        </a>
                                    @endif

                                    @php
                                        $isApproved = $row->status === 'approved';
                                        $today = now()->startOfDay();
                                        $startDate = $row->start_date ? $row->start_date->startOfDay() : $today;
                                        $endDate = $row->end_date ? $row->end_date->startOfDay() : null;
                                        
                                        $isActive = false;
                                        $isScheduled = false;
                                        $isHistory = false;

                                        if ($startDate->gt($today)) {
                                            $isScheduled = true;
                                        } elseif ($endDate && $endDate->lt($today)) {
                                            $isHistory = true;
                                        } else {
                                            $isActive = true;
                                        }
                                    @endphp

                                    @if($isApproved)
                                        @if($row->mutation_type === 'backup')
                                            @if($isActive)
                                                <span class="bg-orange-50 text-orange-700 px-2 py-0.5 rounded-full text-[8px] font-bold border border-orange-200 uppercase tracking-wider shadow-sm">Aktif: Sedang Backup</span>
                                            @elseif($isScheduled)
                                                <span class="bg-fuchsia-50 text-fuchsia-700 px-2 py-0.5 rounded-full text-[8px] font-bold border border-fuchsia-200 uppercase tracking-wider">Terjadwal: Akan Backup</span>
                                            @else
                                                <span class="bg-slate-50 text-slate-400 px-2 py-0.5 rounded-full text-[8px] font-bold border border-slate-200 uppercase tracking-wider">Riwayat: Backup Selesai</span>
                                            @endif
                                        @else
                                            @if($isActive)
                                                <span class="bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded-full text-[8px] font-bold border border-emerald-200 uppercase tracking-wider shadow-sm">Aktif: Cabang Utama</span>
                                            @elseif($isScheduled)
                                                <span class="bg-purple-50 text-purple-700 px-2 py-0.5 rounded-full text-[8px] font-bold border border-purple-200 uppercase tracking-wider">Terjadwal: Pindah Permanen</span>
                                            @else
                                                <span class="bg-slate-50 text-slate-400 px-2 py-0.5 rounded-full text-[8px] font-bold border border-slate-200 uppercase tracking-wider">Riwayat: Selesai</span>
                                            @endif
                                        @endif
                                    @else
                                        @if($row->mutation_type === 'backup')
                                            <span class="bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full text-[8px] font-bold border border-slate-200 uppercase tracking-wider">Backup (Pending)</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full text-[8px] font-bold border border-slate-200 uppercase tracking-wider">Permanen (Pending)</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-5 font-mono text-slate-600">
                                <span>{{ $row->start_date ? $row->start_date->translatedFormat('d M Y') : '-' }}</span>
                            </td>
                            <td class="py-4 px-5 font-mono text-slate-600">
                                @if($row->end_date)
                                    {{ $row->end_date->translatedFormat('d M Y') }}
                                @else
                                    <span class="text-slate-300 font-sans italic font-bold">Saat Ini (Active)</span>
                                @endif
                            </td>
                            <td class="py-4 px-5">
                                @if($row->status === 'pending_sales_manager')
                                    <span class="bg-amber-50 text-amber-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-amber-100 uppercase tracking-wider">Awaiting Sales Manager</span>
                                @elseif($row->status === 'pending_director')
                                    <span class="bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-blue-100 uppercase tracking-wider">Awaiting Direktur</span>
                                @elseif($row->status === 'approved')
                                    <span class="bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-emerald-100 uppercase tracking-wider">Disetujui</span>
                                @elseif($row->status === 'rejected')
                                    <span class="bg-rose-50 text-rose-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-rose-100 uppercase tracking-wider">Ditolak</span>
                                @elseif($row->status === 'rollback_hrd')
                                    <span class="bg-purple-50 text-purple-700 px-2.5 py-1 rounded-full text-[9px] font-black border border-purple-100 uppercase tracking-wider">Rollback ke HRD</span>
                                @else
                                    <span class="bg-slate-100 text-slate-500 px-2.5 py-1 rounded-full text-[9px] font-black border border-slate-200/50 uppercase tracking-wider">{{ $row->status }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-slate-500 max-w-[200px] truncate" title="{{ $row->notes }}">
                                <div class="space-y-1 text-[10px]">
                                    @if($row->notes)
                                        <div><span class="font-bold text-slate-400">HRD:</span> {{ $row->notes }}</div>
                                    @endif
                                    @if($row->sales_manager_notes)
                                        <div class="text-amber-600"><span class="font-bold text-amber-700">SM:</span> {{ $row->sales_manager_notes }}</div>
                                    @endif
                                    @if($row->director_notes)
                                        <div class="text-blue-600"><span class="font-bold text-blue-700">Dir:</span> {{ $row->director_notes }}</div>
                                    @endif
                                    @if(!$row->notes && !$row->sales_manager_notes && !$row->director_notes)
                                        <span class="text-slate-300 italic">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <div class="flex flex-col items-end gap-2">
                                    <!-- Aksi HRD: Edit & Delete -->
                                    @if($this->isHrd() && in_array($row->status, ['pending', 'rollback_hrd', 'rejected']))
                                        <div class="flex items-center gap-1.5">
                                            <button wire:click="editMutation({{ $row->id }})" 
                                                    class="bg-slate-50 hover:bg-slate-100 border border-slate-200 p-2 rounded-xl text-slate-500 hover:text-slate-800 transition-all cursor-pointer"
                                                    title="Koreksi/Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <button onclick="confirm('Apakah Anda yakin ingin menghapus log mutasi ini?') || event.stopImmediatePropagation()" 
                                                    wire:click="deleteMutation({{ $row->id }})" 
                                                    class="bg-red-50 hover:bg-red-100 border border-red-100 hover:border-red-200 p-2 rounded-xl text-red-600 transition-all cursor-pointer"
                                                    title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    @endif

                                    <!-- Aksi Owner: Rollback Mutasi yang Sudah Disetujui -->
                                    @if($this->isDirector() && $row->status === 'approved')
                                        <button onclick="confirm('Apakah Anda yakin ingin membatalkan mutasi yang sudah disetujui ini?') || event.stopImmediatePropagation()" 
                                                wire:click="rollbackApproved({{ $row->id }})" 
                                                class="bg-purple-50 hover:bg-purple-100 border border-purple-100 hover:border-purple-200 px-3 py-1.5 rounded-xl text-purple-700 font-extrabold text-[9px] transition-all cursor-pointer flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                                            <span>Batalkan Mutasi</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center text-slate-400 font-bold">
                                Belum ada riwayat mutasi cabang karyawan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($mutations->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $mutations->links() }}
            </div>
        @endif
    </div>

    <!-- Modal 1: Catat Mutasi Baru -->
    @if($showAddModal)
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 flex items-center justify-center p-4">
            <div class="bg-white w-full rounded-3xl border border-slate-100 overflow-hidden shadow-2xl flex flex-col animate-in fade-in zoom-in-95 duration-200" style="max-width: 420px; max-height: 90vh;">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
                    <h3 class="text-xs font-black text-slate-950">Catat Mutasi Cabang Baru</h3>
                    <button wire:click="closeAddModal" class="text-slate-400 hover:text-slate-600 cursor-pointer text-lg font-bold">&times;</button>
                </div>
                
                <form wire:submit.prevent="saveMutation" class="flex flex-col flex-1 overflow-hidden" enctype="multipart/form-data">
                    <div class="p-5 space-y-4 overflow-y-auto flex-1">
                        <!-- Pilih Karyawan -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Pilih Karyawan</label>
                            <select wire:model.live="employee_id" 
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                <option value="">-- Pilih Karyawan --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->user->name ?? '-' }} ({{ $emp->employee_code }})</option>
                                @endforeach
                            </select>
                            @error('employee_id') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Cabang Saat Ini (Display Only) -->
                        @if($employee_id)
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cabang Saat Ini</label>
                                <input type="text" value="{{ $current_outlet_name }}" disabled 
                                       class="w-full bg-slate-100 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-500 cursor-not-allowed">
                            </div>
                        @endif

                        <!-- Pilih Cabang Baru -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tipe Penugasan</label>
                            <div class="flex gap-4 mb-3">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" wire:model.live="mutation_type" value="permanent" class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 focus:ring-blue-500">
                                    <span class="text-xs font-bold text-slate-700">Permanen</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" wire:model.live="mutation_type" value="backup" class="w-4 h-4 text-orange-500 bg-slate-100 border-slate-300 focus:ring-orange-500">
                                    <span class="text-xs font-bold text-slate-700">Backup (Sementara)</span>
                                </label>
                            </div>
                            @error('mutation_type') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cabang Penempatan Baru</label>
                            <select wire:model.live="new_outlet_id" 
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                <option value="">-- Pilih Cabang Baru --</option>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                            @error('new_outlet_id') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Upload Berkas SK untuk Permanen -->
                        @if($mutation_type === 'permanent')
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Upload Dokumen SK (Wajib) *</label>
                                <input type="file" wire:model.live="doc_sk" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Format JPG/PNG/PDF. Maksimal 10MB.</p>
                                @error('doc_sk') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <!-- Tanggal Mulai Mutasi -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Mulai Berlaku</label>
                            <input type="date" wire:model.live="start_date" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                            @error('start_date') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tanggal Selesai Mutasi -->
                        @if($mutation_type === 'backup')
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Selesai Backup (Wajib)</label>
                                <input type="date" wire:model.live="end_date" 
                                       class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                @error('end_date') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <!-- Catatan Alasan -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Catatan / Alasan Mutasi</label>
                            <textarea wire:model.live="notes" placeholder="Contoh: Rolling penempatan berkala / Promosi jabatan..." rows="3"
                                      class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                            @error('notes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex justify-end gap-2.5 p-5 border-t border-slate-100 flex-shrink-0 bg-slate-50">
                        <button type="button" wire:click="closeAddModal" 
                                class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-2xl font-bold cursor-pointer transition-all">
                            Batal
                        </button>
                        <button type="submit" 
                                class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-2.5 rounded-2xl font-black cursor-pointer transition-all shadow-md shadow-slate-950/10">
                            Simpan Mutasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal 2: Edit Riwayat Mutasi -->
    @if($showEditModal)
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 flex items-center justify-center p-4">
            <div class="bg-white w-full rounded-3xl border border-slate-100 overflow-hidden shadow-2xl flex flex-col animate-in fade-in zoom-in-95 duration-200" style="max-width: 420px; max-height: 90vh;">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
                    <h3 class="text-xs font-black text-slate-950">Koreksi Riwayat Mutasi</h3>
                    <button wire:click="closeEditModal" class="text-slate-400 hover:text-slate-600 cursor-pointer text-lg font-bold">&times;</button>
                </div>
                
                <form wire:submit.prevent="updateMutation" class="flex flex-col flex-1 overflow-hidden" enctype="multipart/form-data">
                    <div class="p-5 space-y-4 overflow-y-auto flex-1">
                        <!-- Nama Karyawan (Display Only) -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Karyawan</label>
                            <input type="text" value="{{ $editingEmployeeName }}" disabled 
                                   class="w-full bg-slate-100 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-500 cursor-not-allowed">
                        </div>

                        <!-- Pilih Cabang -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tipe Penugasan</label>
                            <div class="flex gap-4 mb-3">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" wire:model.live="edit_mutation_type" value="permanent" class="w-4 h-4 text-blue-600 bg-slate-100 border-slate-300 focus:ring-blue-500">
                                    <span class="text-xs font-bold text-slate-700">Permanen</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" wire:model.live="edit_mutation_type" value="backup" class="w-4 h-4 text-orange-500 bg-slate-100 border-slate-300 focus:ring-orange-500">
                                    <span class="text-xs font-bold text-slate-700">Backup (Sementara)</span>
                                </label>
                            </div>
                            @error('edit_mutation_type') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror

                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cabang Penempatan</label>
                            <select wire:model.live="edit_outlet_id" 
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                            @error('edit_outlet_id') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Upload Berkas SK untuk Permanen -->
                        @if($edit_mutation_type === 'permanent')
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Upload Dokumen SK (Wajib) *</label>
                                @if($existing_doc_sk)
                                    <div class="mb-2 flex items-center gap-2 bg-blue-50 border border-blue-100 p-2 rounded-xl text-[10px] text-blue-700">
                                        <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span>Sudah ada dokumen SK. Unggah baru untuk mengganti.</span>
                                    </div>
                                @endif
                                <input type="file" wire:model.live="edit_doc_sk" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Format JPG/PNG/PDF. Maksimal 10MB.</p>
                                @error('edit_doc_sk') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <!-- Tanggal Mulai -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Mulai Berlaku</label>
                            <input type="date" wire:model.live="edit_start_date" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                            @error('edit_start_date') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tanggal Selesai (Optional) -->
                        @if($edit_mutation_type === 'backup')
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Selesai Backup (Wajib)</label>
                                <input type="date" wire:model.live="edit_end_date" 
                                       class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                @error('edit_end_date') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <!-- Catatan Alasan -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Catatan / Alasan Mutasi</label>
                            <textarea wire:model.live="edit_notes" placeholder="Catatan/Alasan..." rows="3"
                                      class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                            @error('edit_notes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex justify-end gap-2.5 p-5 border-t border-slate-100 flex-shrink-0 bg-slate-50">
                        <button type="button" wire:click="closeEditModal" 
                                class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-2xl font-bold cursor-pointer transition-all">
                            Batal
                        </button>
                        <button type="submit" 
                                class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-2.5 rounded-2xl font-black cursor-pointer transition-all shadow-md shadow-slate-950/10">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
