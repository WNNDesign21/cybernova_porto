{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- MANAGER ATTENDANCE FILTER BAR                              --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if($isAuthorized)
<!-- Main Tabs -->
<div class="flex bg-slate-100 p-1 rounded-2xl border border-slate-200/50 mb-6 max-w-xl">
    <button type="button" wire:click="$set('activeTab', 'pending')" 
            class="flex-1 text-center py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'pending' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
        📝 Antrean Absen ({{ $this->allPendingCount }})
    </button>
    <button type="button" wire:click="$set('activeTab', 'dayoff')" 
            class="flex-1 text-center py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'dayoff' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
        🌴 Antrean Libur ({{ $this->dayoffPendingCount }})
    </button>
    <button type="button" wire:click="$set('activeTab', 'history')" 
            class="flex-1 text-center py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'history' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
        📜 Riwayat Approval ({{ $this->historyCount }})
    </button>
</div>

<!-- Sub-filters / Context-dependent filters -->
@if($activeTab === 'pending')
    <div class="flex gap-2 mb-6 border-b border-slate-100 pb-4">
        <button wire:click="$set('filterOvertime', false)" type="button" class="px-4 py-2.5 rounded-2xl text-[11px] font-black transition-all cursor-pointer {{ !$filterOvertime ? 'bg-slate-950 text-white shadow-md' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800' }}">
            Semua Kehadiran
        </button>
        <button wire:click="$set('filterOvertime', true)" type="button" class="px-4 py-2.5 rounded-2xl text-[11px] font-black transition-all cursor-pointer {{ $filterOvertime ? 'bg-slate-950 text-white shadow-md' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800' }}">
            ⚡ Pengajuan Lembur ({{ $this->overtimePendingCount }})
        </button>
    </div>
@elseif($activeTab === 'history')
    <div class="flex gap-2 mb-6 border-b border-slate-100 pb-4">
        <button wire:click="$set('historyFilter', 'all')" type="button" class="px-4 py-2.5 rounded-2xl text-[11px] font-black transition-all cursor-pointer {{ $historyFilter === 'all' ? 'bg-slate-950 text-white shadow-md' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800' }}">
            Semua Riwayat
        </button>
        <button wire:click="$set('historyFilter', 'approved')" type="button" class="px-4 py-2.5 rounded-2xl text-[11px] font-black transition-all cursor-pointer {{ $historyFilter === 'approved' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/10' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800' }}">
            ✅ Disetujui
        </button>
        <button wire:click="$set('historyFilter', 'rejected')" type="button" class="px-4 py-2.5 rounded-2xl text-[11px] font-black transition-all cursor-pointer {{ $historyFilter === 'rejected' ? 'bg-red-600 text-white shadow-md shadow-red-500/10' : 'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800' }}">
            ❌ Ditolak
        </button>
    </div>
@endif

<!-- Filters & Search Section -->
<div class="p-5 border border-slate-100 rounded-3xl bg-slate-50/50 mb-6 flex flex-wrap items-center justify-between gap-4">
    <!-- Search Input -->
    <div class="relative flex-1 min-w-[280px] max-w-sm">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm">🔍</span>
        <input type="text" wire:model.live.debounce.300ms="searchTerm" placeholder="Cari nama karyawan..."
               class="w-full border border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 text-xs font-semibold text-slate-700 bg-white outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
    </div>

    <!-- Month/Year Filter -->
    <div class="flex gap-2 items-center">
        <select wire:model.live="filterMonth" class="border border-slate-200 rounded-2xl px-3 py-2.5 text-xs font-bold text-slate-650 bg-white outline-none cursor-pointer">
            @foreach(range(1,12) as $m)
                <option value="{{ $m }}">{{ \Carbon\Carbon::create(null,$m,1)->translatedFormat('F') }}</option>
            @endforeach
        </select>
        <select wire:model.live="filterYear" class="border border-slate-200 rounded-2xl px-3 py-2.5 text-xs font-bold text-slate-650 bg-white outline-none cursor-pointer">
            @foreach(range(\Carbon\Carbon::now()->year-2,\Carbon\Carbon::now()->year+1) as $y)
                <option value="{{ $y }}">{{ $y }}</option>
            @endforeach
        </select>
    </div>

    <!-- Department Filter -->
    <div>
        <select wire:model.live="filterDepartment" class="border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-650 bg-white outline-none cursor-pointer">
            <option value="">Semua Departemen</option>
            @foreach($departments as $dept)
                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
            @endforeach
        </select>
    </div>

    <!-- Shift Filter -->
    <div>
        <select wire:model.live="filterShift" class="border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-650 bg-white outline-none cursor-pointer max-w-[220px]">
            <option value="">Semua Shift</option>
            @foreach($shifts as $sh)
                <option value="{{ $sh->shift_name }}">{{ $sh->shift_name }}</option>
            @endforeach
        </select>
    </div>

    <!-- Date Range Filter -->
    <div class="flex gap-2 items-center text-xs font-bold text-slate-400">
        <input type="date" wire:model.live="filterFromDate" class="border border-slate-200 rounded-2xl px-3 py-2 text-xs font-semibold text-slate-700 bg-white outline-none">
        <span>s/d</span>
        <input type="date" wire:model.live="filterToDate" class="border border-slate-200 rounded-2xl px-3 py-2 text-xs font-semibold text-slate-700 bg-white outline-none">
    </div>

    <!-- Limit Per Page -->
    <div class="flex items-center gap-1.5">
        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Tampilkan:</span>
        <select wire:model.live="perPage" class="border border-slate-200 rounded-2xl px-3 py-2.5 text-xs font-bold text-slate-650 bg-white outline-none cursor-pointer">
            <option value="9">9 Data</option>
            <option value="20">20 Data</option>
            <option value="50">50 Data</option>
            <option value="100">100 Data</option>
        </select>
    </div>
</div>
@endif
