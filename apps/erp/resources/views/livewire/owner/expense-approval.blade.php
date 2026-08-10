<div x-data="{ showModal: @entangle('showDetailModal'), previewImage: null, showRollback: @entangle('showRollbackModal') }" x-effect="document.body.style.overflow = (showModal || previewImage || showRollback) ? 'hidden' : ''">
    <!-- Tab Switcher & Per Page Selector -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div class="inline-flex gap-1 bg-slate-100 p-1.5 rounded-2xl border border-slate-200/50">
            <button wire:click="$set('activeTab', 'pending')" 
                    class="px-5 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'pending' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Menunggu Approval Owner (ACC)
            </button>
            <button wire:click="$set('activeTab', 'takeover_pending')" 
                    class="px-5 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'takeover_pending' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Menunggu Approval Manager
            </button>
            <button wire:click="$set('activeTab', 'payment_pending')" 
                    class="px-5 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'payment_pending' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Menunggu Proses Bayar
            </button>
            <button wire:click="$set('activeTab', 'history')" 
                    class="px-5 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'history' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Riwayat Selesai (Paid)
            </button>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs font-bold text-slate-400">Tampilkan:</span>
            <select wire:model.live="perPage" class="bg-white border border-slate-200 px-3.5 py-2 rounded-2xl text-xs font-black text-slate-700 outline-none focus:ring-4 focus:ring-blue-500/10 transition-all cursor-pointer shadow-sm">
                <option value="6">6 Data</option>
                <option value="12">12 Data</option>
                <option value="24">24 Data</option>
                <option value="48">48 Data</option>
            </select>
        </div>
    </div>
    <!-- Filter & Search Bar -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6 bg-white border border-slate-200/60 p-4.5 rounded-3xl shadow-sm">
        <div>
            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Pencarian Pintar</label>
            <div class="relative">
                <input type="text" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari No.IPOS, Deskripsi..." 
                       class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-9 pr-4 py-2.5 rounded-2xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400">
                <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
            </div>
        </div>
        <div>
            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Jenis Beban</label>
            <select wire:model.live="filterCategoryCode" 
                    class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none transition-all cursor-pointer">
                <option value="">Semua Jenis</option>
                @foreach($categories as $category)
                    <option value="{{ $category->code }}">{{ $category->code }} - {{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Merek Beban</label>
            <select wire:model.live="filterBrandCode" 
                    class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none transition-all cursor-pointer">
                <option value="">Semua Merek</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->code }}">{{ $brand->code }} - {{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Beban Kas</label>
            <select wire:model.live="filterPaymentSource" 
                    class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none transition-all cursor-pointer">
                <option value="">Semua Beban Kas</option>
                @foreach($paymentSources as $source)
                    <option value="{{ $source }}">{{ $source }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Atur Tampilan</label>
            <select wire:model.live="perPage" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none transition-all cursor-pointer">
                <option value="6">6 Data</option>
                <option value="12">12 Data</option>
                <option value="24">24 Data</option>
                <option value="48">48 Data</option>
            </select>
        </div>
    </div>
    <!-- Flash Messages -->
    @if (session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs flex items-center gap-2 shadow-sm animate-in fade-in duration-200">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs flex items-center gap-2 shadow-sm animate-in fade-in duration-200">
            <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Tab Contents -->
    @if ($activeTab === 'pending' || $activeTab === 'takeover_pending')
        @include('livewire.owner.expense.pending-tab')
    @elseif ($activeTab === 'payment_pending')
        @include('livewire.owner.expense.payment-pending-tab')
    @else
        @include('livewire.owner.expense.history-tab')
    @endif

    <!-- Modals -->
    @include('livewire.owner.expense.detail-modal')

    <!-- Full Image Preview Modal -->
    <div x-show="previewImage" 
         x-transition.opacity 
         class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" 
         @click="previewImage = null"
         x-cloak>
        <div class="relative max-w-4xl max-h-[90vh] bg-white rounded-3xl p-2 shadow-2xl" @click.stop>
            <button class="absolute top-4 right-4 bg-slate-900/60 hover:bg-slate-950 text-white rounded-full p-2 cursor-pointer transition-all z-10" @click="previewImage = null">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
            <img :src="previewImage" class="max-w-full max-h-[85vh] rounded-2xl object-contain">
        </div>
    </div>
</div>
