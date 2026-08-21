<div x-data="{ photoLightbox: null }">
    @if(session()->has('success'))
        <div class="bg-emerald-500 text-white px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs flex justify-between items-center shadow-lg shadow-emerald-500/10">
            <span>✓ {{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none text-white font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif

    {{-- Header & Navigation Tabs --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Daftar Karyawan</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Total: {{ $employees->total() }} karyawan terdaftar</p>
        </div>

        <div class="flex items-center gap-3 self-start md:self-auto">
            @if(auth()->user()->hasAccess('mgmt_employees', 'edit'))
            <button wire:click="exportExcel" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-emerald-500/10 cursor-pointer flex items-center gap-1.5 justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Ekspor Excel</span>
            </button>
            @if(auth()->user()->isOwner() || auth()->user()->role === 'DEP DIREKTUR')
            <button wire:click="openModal" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center gap-1.5 justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                <span>Tambah Karyawan (Owner)</span>
            </button>
            @endif
            @endif
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex items-center gap-2 p-1.5 bg-slate-100/80 backdrop-blur-md rounded-2xl border border-slate-200/60 overflow-x-auto mb-6">
        <button wire:click="setTab('active')" 
                class="px-4 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'active' ? 'bg-white text-emerald-600 shadow-sm shadow-emerald-500/10' : 'text-slate-500 hover:text-slate-900' }}">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Karyawan Aktif</span>
        </button>
        <button wire:click="setTab('inactive')" 
                class="px-4 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'inactive' ? 'bg-white text-amber-600 shadow-sm shadow-amber-500/10' : 'text-slate-500 hover:text-slate-900' }}">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            <span>Karyawan Non Aktif</span>
        </button>
        <button wire:click="setTab('deleted')" 
                class="px-4 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'deleted' ? 'bg-white text-rose-600 shadow-sm shadow-rose-500/10' : 'text-slate-500 hover:text-slate-900' }}">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <span>Karyawan Dihapus</span>
        </button>
        <button wire:click="setTab('hidden')" 
                class="px-4 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'hidden' ? 'bg-white text-slate-800 shadow-sm shadow-slate-900/10' : 'text-slate-500 hover:text-slate-900' }}">
            <span class="w-2 h-2 rounded-full bg-slate-600"></span>
            <span>Karyawan Sembunyikan</span>
        </button>
    </div>

    @include('livewire.owner.employee.filter-bar')

    @include('livewire.owner.employee.table')

    @include('livewire.owner.employee.detail-modal')

    @include('livewire.owner.employee.form-modal')

    @include('livewire.owner.employee.success-modal')

    @include('livewire.owner.employee.documents-modal')

    @include('livewire.owner.employee.confirm-modal')

    {{-- ===== LIGHTBOX FOTO FULL SCREEN ===== --}}
    <div x-show="photoLightbox"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click.self="photoLightbox = null"
         @keydown.escape.window="photoLightbox = null"
         style="position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,0.92);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:1.5rem;">

        {{-- Close button --}}
        <button @click="photoLightbox = null"
                style="position:absolute;top:1.25rem;right:1.25rem;background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);color:white;width:2.75rem;height:2.75rem;border-radius:50%;font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:800;backdrop-filter:blur(6px);transition:background 0.15s;"
                onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">✕</button>

        {{-- Image --}}
        <img :src="photoLightbox"
             @click.stop
             style="max-width:90vw;max-height:88vh;border-radius:20px;object-fit:contain;box-shadow:0 30px 60px -15px rgba(0,0,0,0.8);border:2px solid rgba(255,255,255,0.08);"
             alt="Foto Karyawan">

        {{-- Hint text --}}
        <p style="position:absolute;bottom:1.5rem;left:50%;transform:translateX(-50%);color:rgba(255,255,255,0.4);font-size:0.72rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;white-space:nowrap;">Klik di luar foto atau tekan ESC untuk menutup</p>
    </div>
</div>
