<div x-data="{ previewImage: null, showRollback: @entangle('showRollbackModal') }" x-effect="document.body.style.overflow = ($wire.showDetailModal || $wire.showPaymentModal || $wire.showHistoryModal || $wire.showRejectModal || $wire.showEditModal || showRollback || previewImage) ? 'hidden' : ''" class="w-full py-6">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Antrian Approval & Pembayaran Cabang</h1>
            <p class="text-xs font-semibold text-slate-500 mt-1">Review, validasi, dan bayar pengajuan biaya dari staf cabang Anda.</p>
        </div>
    </div>

    <!-- Tab Selection -->
    <div class="flex gap-2 mb-6 bg-slate-100 p-1.5 rounded-2xl max-w-xl">
        @if(!$isPaymentJob)
            <button type="button" wire:click="setTab('pending')" 
                    class="flex-1 py-2.5 rounded-xl font-bold text-xs transition-all text-center cursor-pointer {{ $activeTab === 'pending' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Menunggu Approval Manager (ACC 1)
            </button>
        @endif
        @if($isPaymentJob)
            <button type="button" wire:click="setTab('payment')" 
                    class="flex-1 py-2.5 rounded-xl font-bold text-xs transition-all text-center cursor-pointer {{ $activeTab === 'payment' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                Transfer/Bayar (Setelah ACC Owner)
            </button>
        @endif
        @if(!$isPaymentJob)
            <button type="button" wire:click="$set('showHistoryModal', true)" 
                    class="flex-1 py-2.5 rounded-xl font-bold text-xs transition-all text-center cursor-pointer text-slate-500 hover:text-slate-800 hover:bg-white/50">
                Riwayat Approval Manager Sales
            </button>
        @else
            <button type="button" wire:click="$set('showHistoryModal', true)" 
                    class="flex-1 py-2.5 rounded-xl font-bold text-xs transition-all text-center cursor-pointer text-slate-500 hover:text-slate-800 hover:bg-white/50">
                Riwayat Pembayaran
            </button>
        @endif
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-xl shadow-slate-100/40 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
            <h2 class="text-lg font-black text-slate-800 tracking-tight">
                {{ $activeTab === 'pending' ? 'Antrian Persetujuan' : 'Menunggu Proses Transfer/Bayar' }}
            </h2>
            <span class="bg-blue-50 text-blue-600 px-3 py-1 rounded-full text-[10px] font-black border border-blue-100 uppercase tracking-wider">
                {{ $pending->total() }} Pengajuan
            </span>
        </div>

        @include('livewire.manager.expense.filter-bar')

        @include('livewire.manager.expense.table')
    </div>

    @include('livewire.manager.expense.detail-modal')

    @include('livewire.manager.expense.history-modal')

    @include('livewire.manager.expense.payment-modal')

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
