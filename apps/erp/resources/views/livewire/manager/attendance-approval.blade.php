<div>
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-4 sm:p-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Antrean Persetujuan Absensi (Tier 1)</h2>
                <p class="text-xs font-semibold text-slate-400 mt-1">Daftar absensi seluruh karyawan yang menunggu persetujuan Manager / HRD.</p>
            </div>
            @if($isAuthorized)
            <div class="bg-blue-50 text-blue-600 px-4 py-2 rounded-2xl text-xs font-black self-start">
                {{ count($this->pendingAttendances) }} Menunggu
            </div>
            @endif
        </div>

        @include('livewire.manager.attendance.filter-bar')

        @if(session()->has('notify'))
            <div class="px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs border flex justify-between items-center {{ session('notify')['type'] === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                <span>{{ session('notify')['message'] }}</span>
                <button onclick="this.parentElement.remove()" class="bg-transparent border-none font-black cursor-pointer px-2 text-sm">✕</button>
            </div>
        @endif

        @if(!$isAuthorized)
            <div class="text-center py-16 border-2 border-dashed border-red-200 rounded-3xl bg-red-50/20">
                <div class="w-14 h-14 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <h3 class="text-sm font-black text-slate-800 mb-1">Akses Terbatas</h3>
                <p class="text-xs text-slate-400 max-w-[280px] mx-auto leading-relaxed">Anda tidak memiliki izin otorisasi untuk mengelola dan menyetujui absensi karyawan. Silakan hubungi Owner untuk mengatur akses.</p>
            </div>
        @elseif(count($this->pendingAttendances) > 0)
            <!-- Bulk Action Control Panel -->
            @if($activeTab !== 'history' && $isAuthorized)
            <div class="mb-6 bg-slate-50 border border-slate-200/50 p-4 rounded-3xl flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-4 flex-wrap">
                    <label class="flex items-center gap-2 text-xs font-black text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model.live="selectAll" class="w-4.5 h-4.5 text-blue-600 border-slate-350 rounded focus:ring-blue-500 cursor-pointer">
                        <span>Pilih Semua Halaman Ini</span>
                    </label>
                    <span class="text-xs text-slate-400 font-bold">({{ count($selectedIds) }} terpilih)</span>
                </div>

                @if(count($selectedIds) > 0)
                <div class="flex items-center gap-3 w-full md:w-auto flex-wrap animate-in fade-in duration-200">
                    <input type="text" wire:model.live="bulkNote" placeholder="Catatan terpilih (opsional)..." class="flex-1 md:flex-initial bg-white border border-slate-200 px-4 py-2 rounded-2xl text-xs font-bold text-slate-700 outline-none focus:border-blue-500 placeholder:text-slate-400 w-full md:w-64">
                    
                    <button wire:click="bulkApprove" class="bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2.5 rounded-2xl text-xs font-black transition-all shadow-md shadow-emerald-500/10 cursor-pointer">
                        Setujui Terpilih
                    </button>
                    
                    <button wire:click="bulkReject" wire:confirm="Yakin ingin menolak semua absensi yang dipilih?" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2.5 rounded-2xl text-xs font-black transition-all shadow-md shadow-red-500/10 cursor-pointer">
                        Tolak Terpilih
                    </button>
                </div>
                @endif
            </div>
            @endif

            <div class="att-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.25rem;">
                @foreach($this->pendingAttendances as $attendance)
                    @include('livewire.manager.attendance.table-row')
                @endforeach
            </div>
            
            <div class="mt-6">
                {{ $this->pendingAttendances->links(data: ['scrollTo' => false]) }}
            </div>
        @else
            <div class="text-center py-16 border-2 border-dashed border-slate-200 rounded-3xl bg-slate-50/50">
                <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-sm font-black text-slate-800 mb-1">Semua Bersih!</h3>
                <p class="text-xs text-slate-400 max-w-[280px] mx-auto leading-relaxed">Tidak ada absensi yang menunggu persetujuan Anda saat ini.</p>
            </div>
        @endif
        
    </div>

    {{-- Lightbox overlay --}}
    <div id="ms-lightbox"
         onclick="this.style.display='none'"
         style="display:none;position:fixed;inset:0;z-index:9999999;background:rgba(0,0,0,0.92);backdrop-filter:blur(6px);align-items:center;justify-content:center;cursor:zoom-out;">
        <button onclick="document.getElementById('ms-lightbox').style.display='none'"
                style="position:absolute;top:1.25rem;right:1.25rem;background:rgba(255,255,255,0.15);border:none;color:white;font-size:1.5rem;width:2.5rem;height:2.5rem;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px);">&times;</button>
        <img id="ms-lightbox-img"
             style="max-width:92vw;max-height:90vh;border-radius:12px;object-fit:contain;box-shadow:0 30px 60px rgba(0,0,0,0.5);user-select:none;"
             onclick="event.stopPropagation()"
             alt="Preview">
    </div>
    <script>
    function msLightbox(src) {
        var lb = document.getElementById('ms-lightbox');
        var img = document.getElementById('ms-lightbox-img');
        img.src = src;
        lb.style.display = 'flex';
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var lb = document.getElementById('ms-lightbox');
            if (lb) lb.style.display = 'none';
        }
    });
    </script>

    @include('livewire.manager.attendance.detail-modal')
</div>
