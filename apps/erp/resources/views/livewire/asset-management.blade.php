@php
use App\Services\AssetPermissionService;
use App\Models\Asset;
@endphp
<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">

    {{-- HEADER --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Manajemen Aset</h1>
            <p class="text-sm font-semibold text-slate-500 mt-1">Kelola, tracking, dan pantau seluruh aset PT Mitra Subur Berkah.</p>
        </div>
        <div class="flex items-center gap-2">
            @if(count($this->expiringAssets) > 0)
            <div class="relative group">
                <button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-amber-50 border-2 border-amber-400 text-amber-700 font-black text-xs animate-bounce">
                    <span class="inline-block w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                    ⚠️ {{ count($this->expiringAssets) }} Jatuh Tempo
                </button>
                <div class="absolute right-0 top-12 z-50 w-80 bg-white border border-amber-100 rounded-2xl shadow-2xl p-4 hidden group-hover:block">
                    <p class="text-xs font-black text-amber-800 uppercase tracking-widest mb-3">Aset Akan Jatuh Tempo</p>
                    @foreach($this->expiringAssets as $exp)
                    <div class="flex items-center justify-between py-2 border-b border-slate-50 last:border-0">
                        <div>
                            <p class="text-xs font-bold text-slate-800">{{ $exp['asset']->name }}</p>
                            <p class="text-[10px] text-slate-500">{{ $exp['field_label'] }}: {{ $exp['date'] }}</p>
                        </div>
                        <span class="text-[10px] font-black {{ $exp['days_left'] <= 7 ? 'text-rose-600' : 'text-amber-600' }} bg-{{ $exp['days_left'] <= 7 ? 'rose' : 'amber' }}-50 px-2 py-1 rounded-lg">
                            {{ $exp['days_left'] }} hari
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
            @if(AssetPermissionService::can('can_create'))
            <button wire:click="openAssetForm()" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-black text-sm transition-all shadow-lg shadow-emerald-500/20 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Tambah Aset
            </button>
            @endif
        </div>
    </div>

    {{-- FLASH MESSAGES --}}
    @if(session()->has('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl px-5 py-3.5 mb-4 text-sm font-bold flex items-center gap-2">
        ✅ {{ session('success') }}
    </div>
    @endif
    @if(session()->has('error'))
    <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl px-5 py-3.5 mb-4 text-sm font-bold flex items-center gap-2">
        ❌ {{ session('error') }}
    </div>
    @endif

    {{-- TAB NAVIGATION --}}
    <div class="flex gap-1 bg-slate-100 p-1.5 rounded-2xl border border-slate-200/50 mb-6 overflow-x-auto">
        <button wire:click="$set('activeTab','dashboard')" class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'dashboard' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            📊 Dashboard
        </button>
        <button wire:click="$set('activeTab','assets')" class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'assets' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            🗃️ Daftar Aset
        </button>
        @if(AssetPermissionService::can('can_assign') || AssetPermissionService::can('can_return'))
        <button wire:click="$set('activeTab','assign')" class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'assign' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            🔄 Serah Terima
        </button>
        @endif
        @if(AssetPermissionService::can('can_manage_categories'))
        <button wire:click="$set('activeTab','categories')" class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'categories' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            🏷️ Kategori & Schema
        </button>
        @endif
        @if(AssetPermissionService::can('can_manage_permissions'))
        <button wire:click="$set('activeTab','permissions')" class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'permissions' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            🔐 Pengaturan Akses
        </button>
        @endif
        @if(AssetPermissionService::can('can_view_all'))
        <button wire:click="$set('activeTab','history')" class="whitespace-nowrap px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'history' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            📋 Riwayat & Audit
        </button>
        @endif
    </div>

    {{-- =============================== TAB: DASHBOARD =============================== --}}
    @if($activeTab === 'dashboard')
    @php $stats = $this->dashboardStats; @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['label' => 'Total Aset', 'value' => $stats['total'], 'color' => 'blue', 'icon' => '📦'],
            ['label' => 'Digunakan', 'value' => $stats['in_use'], 'color' => 'emerald', 'icon' => '🟢'],
            ['label' => 'Kondisi Buruk', 'value' => $stats['poor_condition'], 'color' => 'rose', 'icon' => '⚠️'],
            ['label' => 'Tersedia', 'value' => $stats['available'], 'color' => 'slate', 'icon' => '✅'],
        ] as $card)
        <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm shadow-slate-100/50">
            <span class="text-2xl">{{ $card['icon'] }}</span>
            <p class="text-2xl font-extrabold text-slate-800 mt-2">{{ $card['value'] }}</p>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ $card['label'] }}</p>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        @foreach([
            ['label' => 'Perbaikan', 'value' => $stats['maintenance'], 'color' => 'amber'],
            ['label' => 'Pensiun', 'value' => $stats['retired'], 'color' => 'slate'],
            ['label' => 'Hilang', 'value' => $stats['lost'], 'color' => 'rose'],
        ] as $card)
        <div class="bg-white border border-slate-100 rounded-2xl p-4 flex items-center gap-4 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-{{ $card['color'] }}-50 flex items-center justify-center">
                <span class="text-{{ $card['color'] }}-600 font-black text-sm">{{ $card['value'] }}</span>
            </div>
            <p class="text-xs font-bold text-slate-600">{{ $card['label'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Jatuh Tempo --}}
    @if(count($this->expiringAssets) > 0)
    <div class="bg-amber-50 border border-amber-200 rounded-3xl p-5">
        <h3 class="text-xs font-black text-amber-800 uppercase tracking-widest mb-4">⏰ Aset Mendekati Jatuh Tempo</h3>
        <div class="space-y-3">
            @foreach($this->expiringAssets as $exp)
            <div class="bg-white rounded-2xl p-4 flex items-center justify-between">
                <div>
                    <p class="text-sm font-black text-slate-800">{{ $exp['asset']->name }}
                        <span class="text-[10px] font-bold text-slate-400 ml-2">{{ $exp['asset']->asset_code }}</span>
                    </p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $exp['field_label'] }}: <strong>{{ $exp['date'] }}</strong></p>
                </div>
                <span class="text-xs font-black px-3 py-1.5 rounded-xl {{ $exp['days_left'] <= 7 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                    {{ $exp['days_left'] }} hari lagi
                </span>
            </div>
            @endforeach
        </div>
    </div>
    @endif
    @endif

    {{-- =============================== TAB: DAFTAR ASET =============================== --}}
    @if($activeTab === 'assets')
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6">
        {{-- Filter Bar --}}
        <div class="flex flex-wrap gap-3 mb-5">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama, kode, serial..." class="flex-1 min-w-[200px] bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
            <select wire:model.live="filterCategory" class="bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                <option value="">Semua Kategori</option>
                @foreach($this->allCategories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                <option value="">Semua Status</option>
                <option value="available">Tersedia</option>
                <option value="in_use">Digunakan</option>
                <option value="maintenance">Perbaikan</option>
                <option value="retired">Pensiun</option>
                <option value="lost">Hilang</option>
            </select>
            <select wire:model.live="filterCondition" class="bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                <option value="">Semua Kondisi</option>
                <option value="excellent">Sangat Baik</option>
                <option value="good">Baik</option>
                <option value="fair">Cukup</option>
                <option value="poor">Buruk</option>
            </select>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Kode Aset</th>
                        <th class="text-left py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Nama</th>
                        <th class="text-left py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Kategori</th>
                        <th class="text-left py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Status</th>
                        <th class="text-left py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Kondisi</th>
                        <th class="text-left py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Pemegang</th>
                        <th class="text-right py-3 px-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->assets as $asset)
                    @php $holder = $asset->currentHolder; @endphp
                    <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                        <td class="py-3 px-3">
                            <span class="inline-flex items-center px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg font-black text-[10px] tracking-widest">{{ $asset->asset_code }}</span>
                        </td>
                        <td class="py-3 px-3">
                            <p class="font-bold text-slate-800">{{ $asset->name }}</p>
                            @if($asset->brand)<p class="text-[10px] text-slate-400">{{ $asset->brand }}</p>@endif
                        </td>
                        <td class="py-3 px-3">
                            <span class="text-slate-600 font-semibold">{{ $asset->category?->name ?? '-' }}</span>
                        </td>
                        <td class="py-3 px-3">
                            @php $sc = $asset->status_color; @endphp
                            <span class="inline-flex px-2.5 py-1 rounded-xl text-[10px] font-black bg-{{ $sc }}-100 text-{{ $sc }}-700">
                                {{ $asset->status_label }}
                            </span>
                        </td>
                        <td class="py-3 px-3">
                            @php $cc = match($asset->condition) { 'excellent','good' => 'emerald', 'fair' => 'amber', 'poor' => 'rose', default => 'slate' }; @endphp
                            <span class="inline-flex px-2.5 py-1 rounded-xl text-[10px] font-black bg-{{ $cc }}-50 text-{{ $cc }}-700">
                                {{ $asset->condition_label }}
                            </span>
                        </td>
                        <td class="py-3 px-3">
                            @if($holder)
                            <p class="font-bold text-slate-700">{{ $holder->employee?->user?->name ?? '-' }}</p>
                            <p class="text-[10px] text-slate-400">Sejak {{ $holder->assigned_at?->format('d M Y') }}</p>
                            @else
                            <span class="text-slate-400 text-[10px]">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <button wire:click="openDetail({{ $asset->id }})" class="p-1.5 rounded-xl hover:bg-blue-50 text-slate-400 hover:text-blue-600 transition-colors cursor-pointer" title="Detail">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                                @if(AssetPermissionService::can('can_edit'))
                                <button wire:click="openAssetForm({{ $asset->id }})" class="p-1.5 rounded-xl hover:bg-amber-50 text-slate-400 hover:text-amber-600 transition-colors cursor-pointer" title="Edit">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                                @endif
                                @if(AssetPermissionService::can('can_assign') && $asset->status === 'available')
                                <button wire:click="openAssignForm({{ $asset->id }})" class="p-1.5 rounded-xl hover:bg-emerald-50 text-slate-400 hover:text-emerald-600 transition-colors cursor-pointer" title="Serahkan">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01"/></svg>
                                </button>
                                @endif
                                @if(AssetPermissionService::can('can_print_qr'))
                                <button wire:click="openPrintLabel({{ $asset->id }})" class="p-1.5 rounded-xl hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer" title="Cetak Label">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="py-12 text-center text-slate-400 text-sm font-semibold">Tidak ada aset ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $this->assets->links() }}</div>
    </div>
    @endif

    {{-- =============================== TAB: SERAH TERIMA =============================== --}}
    @if($activeTab === 'assign')
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Form Assign --}}
        @if(AssetPermissionService::can('can_assign'))
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6">
            <h3 class="text-sm font-black text-slate-800 mb-5">📤 Serahkan Aset ke Karyawan</h3>
            <div class="space-y-4">
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Pilih Aset</label>
                    <select wire:model="assignAssetId" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                        <option value="0">-- Pilih Aset Tersedia --</option>
                        @foreach(Asset::where('status','available')->with('category')->orderBy('name')->get() as $a)
                        <option value="{{ $a->id }}">{{ $a->asset_code }} — {{ $a->name }} ({{ $a->category?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Karyawan Penerima</label>
                    <select wire:model="assignEmployeeId" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                        <option value="0">-- Pilih Karyawan --</option>
                        @foreach($this->employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->user?->name ?? 'Karyawan #'.$emp->id }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Kondisi Saat Serah</label>
                        <select wire:model="assignConditionOut" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none">
                            <option value="excellent">Sangat Baik</option>
                            <option value="good">Baik</option>
                            <option value="fair">Cukup</option>
                            <option value="poor">Buruk</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Tanggal Serah</label>
                        <input wire:model="assignedAt" type="datetime-local" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Catatan</label>
                    <textarea wire:model="assignNotes" rows="2" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500"></textarea>
                </div>
                <button wire:click="assignAsset" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-black text-sm transition-all cursor-pointer">
                    📤 Serahkan Aset
                </button>
            </div>
        </div>
        @endif

        {{-- Daftar Assignment Aktif --}}
        <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6">
            <h3 class="text-sm font-black text-slate-800 mb-5">📋 Aset Sedang Digunakan</h3>
            <div class="space-y-3">
                @forelse($this->activeAssignments as $assign)
                <div class="flex items-start justify-between p-3.5 bg-slate-50 rounded-2xl">
                    <div>
                        <p class="text-xs font-black text-slate-800">{{ $assign->asset?->name }}</p>
                        <p class="text-[10px] text-slate-500">{{ $assign->asset?->asset_code }}</p>
                        <p class="text-[10px] font-bold text-blue-600 mt-0.5">👤 {{ $assign->employee?->user?->name ?? '-' }}</p>
                        <p class="text-[10px] text-slate-400">Sejak {{ $assign->assigned_at?->format('d M Y') }}</p>
                    </div>
                    @if(AssetPermissionService::can('can_return'))
                    <button wire:click="openReturnForm({{ $assign->id }})" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-[10px] font-black transition-all cursor-pointer">
                        📥 Tarik
                    </button>
                    @endif
                </div>
                @empty
                <p class="text-sm text-slate-400 text-center py-8 font-semibold">Tidak ada aset yang sedang digunakan.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $this->activeAssignments->links() }}</div>
        </div>
    </div>
    @endif

    {{-- =============================== TAB: KATEGORI =============================== --}}
    @if($activeTab === 'categories')
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-sm font-black text-slate-800">🏷️ Kategori Aset & Schema Builder</h3>
            <button wire:click="openCategoryForm()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl text-xs font-black transition-all cursor-pointer">
                + Tambah Kategori
            </button>
        </div>
        <div class="space-y-3">
            @forelse($this->allCategories as $cat)
            <div class="flex items-center justify-between p-4 border border-slate-100 rounded-2xl hover:border-slate-200 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-{{ $cat->color ?? 'slate' }}-100 flex items-center justify-center text-lg">
                        {{ match($cat->icon) { 'car' => '🚗', 'laptop' => '💻', 'phone' => '📱', 'printer' => '🖨️', default => '📦' } }}
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-800">{{ $cat->name }}</p>
                        <p class="text-[10px] text-slate-400">{{ count($cat->custom_schema ?? []) }} custom fields · {{ $cat->assets()->count() }} aset</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button wire:click="toggleCategoryActive({{ $cat->id }})" class="px-3 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                    </button>
                    <button wire:click="openCategoryForm({{ $cat->id }})" class="p-1.5 rounded-xl hover:bg-amber-50 text-slate-400 hover:text-amber-600 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </button>
                    <button wire:click="deleteCategory({{ $cat->id }})" class="p-1.5 rounded-xl hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>
            @empty
            <p class="text-sm text-slate-400 text-center py-8">Belum ada kategori. Klik "Tambah Kategori" untuk memulai.</p>
            @endforelse
        </div>
    </div>
    @endif

    {{-- =============================== TAB: PERMISSIONS =============================== --}}
    @if($activeTab === 'permissions')
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="text-sm font-black text-slate-800">🔐 Pengaturan Akses Manajemen Aset</h3>
                <p class="text-xs text-slate-400 mt-1">Konfigurasi hak akses per jabatan secara granular. Perubahan berlaku segera.</p>
            </div>
            <div class="flex gap-2">
                <button wire:click="addPermissionRow" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-2xl text-xs font-black transition-all cursor-pointer">
                    + Jabatan Baru
                </button>
                <button wire:click="savePermissionMatrix" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl text-xs font-black transition-all cursor-pointer">
                    💾 Simpan Semua
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-[10px]">
                <thead>
                    <tr class="border-b border-slate-100">
                        <th class="text-left py-3 px-2 font-black text-slate-500 uppercase tracking-widest min-w-[140px]">Jabatan</th>
                        @foreach(['can_view_all' => 'Lihat Semua', 'can_view_own' => 'Lihat Sendiri', 'can_create' => 'Tambah', 'can_edit' => 'Edit', 'can_assign' => 'Serah Terima', 'can_return' => 'Tarik Kembali', 'can_retire' => 'Pensiun', 'can_manage_categories' => 'Kelola Kategori', 'can_manage_permissions' => 'Kelola Akses', 'can_print_qr' => 'Cetak QR', 'can_export' => 'Export'] as $key => $label)
                        <th class="text-center py-3 px-2 font-black text-slate-500 uppercase tracking-widest">{{ $label }}</th>
                        @endforeach
                        <th class="text-center py-3 px-2 font-black text-slate-500 uppercase tracking-widest">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($permissionMatrix as $i => $row)
                    <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                        <td class="py-3 px-2">
                            @if($row['id'])
                            <span class="font-black text-slate-800">{{ $row['position_name'] }}</span>
                            @else
                            <input wire:model="permissionMatrix.{{ $i }}.position_name" type="text" placeholder="Nama Jabatan" class="w-full bg-slate-50 border border-blue-300 px-2 py-1.5 rounded-xl text-[10px] font-semibold outline-none">
                            @endif
                        </td>
                        @foreach(['can_view_all', 'can_view_own', 'can_create', 'can_edit', 'can_assign', 'can_return', 'can_retire', 'can_manage_categories', 'can_manage_permissions', 'can_print_qr', 'can_export'] as $perm)
                        <td class="py-3 px-2 text-center">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="permissionMatrix.{{ $i }}.{{ $perm }}" class="sr-only peer">
                                <div class="w-7 h-4 bg-slate-200 peer-focus:ring-2 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-500"></div>
                            </label>
                        </td>
                        @endforeach
                        <td class="py-3 px-2 text-center">
                            @if(!$row['id'])
                            <button wire:click="saveNewPermissionRow({{ $i }})" class="px-2 py-1 bg-blue-50 text-blue-600 rounded-lg font-black cursor-pointer hover:bg-blue-100">Simpan</button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- =============================== TAB: HISTORY =============================== --}}
    @if($activeTab === 'history')
    <div class="bg-white border border-slate-100 rounded-3xl shadow-sm p-6">
        <div class="flex flex-wrap gap-3 mb-5">
            <input wire:model.live.debounce.300ms="historySearch" type="text" placeholder="Cari aset..." class="flex-1 min-w-[200px] bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
            <select wire:model.live="historyEvent" class="bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-sm font-semibold outline-none">
                <option value="">Semua Event</option>
                <option value="created">Dibuat</option>
                <option value="assigned">Serah Terima</option>
                <option value="returned">Pengembalian</option>
                <option value="edited">Edit</option>
                <option value="status_changed">Ubah Status</option>
                <option value="retired">Pensiun</option>
            </select>
        </div>
        <div class="relative">
            <div class="absolute left-5 top-0 bottom-0 w-px bg-slate-100"></div>
            <div class="space-y-4 pl-12">
                @forelse($this->histories as $hist)
                <div class="relative">
                    <div class="absolute -left-7 w-8 h-8 rounded-full bg-white border-2 border-slate-200 flex items-center justify-center text-sm">
                        {{ $hist->event_icon }}
                    </div>
                    <div class="bg-slate-50 rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-1">
                            <p class="text-xs font-black text-slate-800">{{ $hist->event_label }}</p>
                            <span class="text-[10px] text-slate-400">{{ $hist->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-600 mb-1">{{ $hist->description }}</p>
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] font-bold text-slate-500">📦 {{ $hist->asset?->name ?? '-' }}
                                <span class="text-slate-300 ml-1">{{ $hist->asset?->asset_code }}</span>
                            </span>
                            <span class="text-[10px] text-slate-400">👤 {{ $hist->user?->name ?? 'Sistem' }}</span>
                        </div>
                    </div>
                </div>
                @empty
                <p class="text-sm text-slate-400 py-8 text-center">Tidak ada riwayat ditemukan.</p>
                @endforelse
            </div>
        </div>
        <div class="mt-4">{{ $this->histories->links() }}</div>
    </div>
    @endif

    {{-- =============================== MODAL: ASSET FORM =============================== --}}
    @if($showAssetModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-slate-100 sticky top-0 bg-white rounded-t-3xl z-10">
                <h3 class="text-base font-black text-slate-800">{{ $editingAssetId ? '✏️ Edit Aset' : '✨ Tambah Aset Baru' }}</h3>
                <button wire:click="$set('showAssetModal', false)" class="p-2 hover:bg-slate-100 rounded-xl cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Kategori Aset *</label>
                        <select wire:model.live="assetCategoryId" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                            <option value="0">-- Pilih Kategori --</option>
                            @foreach($this->categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('assetCategoryId')<span class="text-xs text-red-500 font-bold">{{ $message }}</span>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Nama Aset *</label>
                        <input wire:model="assetName" type="text" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="Cth: Laptop MacBook Pro M3">
                        @error('assetName')<span class="text-xs text-red-500 font-bold">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Merek</label>
                        <input wire:model="assetBrand" type="text" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="Apple, Yamaha, HP...">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">No. Seri / IMEI</label>
                        <input wire:model="assetSerial" type="text" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="Serial number...">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Status</label>
                        <select wire:model="assetStatus" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none">
                            <option value="available">Tersedia</option>
                            <option value="in_use">Digunakan</option>
                            <option value="maintenance">Perbaikan</option>
                            <option value="lost">Hilang</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Kondisi</label>
                        <select wire:model="assetCondition" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none">
                            <option value="excellent">Sangat Baik</option>
                            <option value="good">Baik</option>
                            <option value="fair">Cukup</option>
                            <option value="poor">Buruk</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Tanggal Pembelian</label>
                        <input wire:model="assetPurchaseDate" type="date" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Harga Perolehan (Rp)</label>
                        <input wire:model="assetPurchasePrice" type="number" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="0">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Lokasi Penyimpanan</label>
                        <input wire:model="assetLocation" type="text" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="Gudang, Outlet A, Ruang IT...">
                    </div>
                </div>

                {{-- Dynamic Fields --}}
                @if($assetCategoryId && count($this->dynamicSchema) > 0)
                <div class="border-t border-slate-100 pt-4">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">📋 Spesifikasi Tambahan</p>
                    <div class="space-y-3">
                        @foreach($this->dynamicSchema as $field)
                        <div>
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">
                                {{ $field['label'] }} {{ $field['required'] ? '*' : '' }}
                            </label>
                            @if($field['type'] === 'select')
                            <select wire:model="dynamicValues.{{ $field['key'] }}" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500">
                                <option value="">-- Pilih --</option>
                                @foreach(is_array($field['options']) ? $field['options'] : explode(',', $field['options'] ?? '') as $opt)
                                <option value="{{ trim($opt) }}">{{ trim($opt) }}</option>
                                @endforeach
                            </select>
                            @elseif($field['type'] === 'textarea')
                            <textarea wire:model="dynamicValues.{{ $field['key'] }}" rows="2" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500"></textarea>
                            @elseif($field['type'] === 'boolean')
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="dynamicValues.{{ $field['key'] }}" class="w-4 h-4 rounded">
                                <span class="text-sm font-semibold text-slate-600">Ya</span>
                            </label>
                            @else
                            <input wire:model="dynamicValues.{{ $field['key'] }}" type="{{ $field['type'] === 'currency' || $field['type'] === 'number' ? 'number' : $field['type'] }}" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="{{ $field['label'] }}...">
                            @endif
                            @error('dynamicValues.'.$field['key'])<span class="text-xs text-red-500 font-bold">{{ $message }}</span>@enderror
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Catatan</label>
                    <textarea wire:model="assetNotes" rows="2" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="Catatan tambahan..."></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button wire:click="$set('showAssetModal', false)" class="flex-1 py-3 border border-slate-200 text-slate-600 rounded-2xl font-black text-sm cursor-pointer hover:bg-slate-50">
                        Batal
                    </button>
                    <button wire:click="saveAsset" class="flex-1 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl font-black text-sm transition-all cursor-pointer">
                        💾 Simpan Aset
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- =============================== MODAL: RETURN =============================== --}}
    @if($showReturnModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-6">
            <h3 class="text-base font-black text-slate-800 mb-5">📥 Proses Pengembalian Aset</h3>
            <div class="space-y-4">
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Kondisi Saat Dikembalikan</label>
                    <select wire:model="returnConditionIn" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none">
                        <option value="excellent">Sangat Baik</option>
                        <option value="good">Baik</option>
                        <option value="fair">Cukup</option>
                        <option value="poor">Buruk (Masuk Perbaikan)</option>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Catatan Pengembalian</label>
                    <textarea wire:model="returnNotes" rows="2" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500"></textarea>
                </div>
                <div class="flex gap-3">
                    <button wire:click="$set('showReturnModal', false)" class="flex-1 py-3 border border-slate-200 text-slate-600 rounded-2xl font-black text-sm cursor-pointer hover:bg-slate-50">Batal</button>
                    <button wire:click="returnAsset" class="flex-1 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-black text-sm transition-all cursor-pointer">📥 Konfirmasi Kembali</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- =============================== MODAL: CATEGORY FORM =============================== --}}
    @if($showCategoryModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-slate-100 sticky top-0 bg-white z-10 rounded-t-3xl">
                <h3 class="text-base font-black text-slate-800">{{ $editingCategoryId ? '✏️ Edit Kategori' : '✨ Tambah Kategori' }}</h3>
                <button wire:click="$set('showCategoryModal', false)" class="p-2 hover:bg-slate-100 rounded-xl cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-5">
                <div class="grid grid-cols-3 gap-4">
                    <div class="col-span-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Nama Kategori *</label>
                        <input wire:model="catName" type="text" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none focus:border-blue-500" placeholder="Kendaraan, Elektronik...">
                        @error('catName')<span class="text-xs text-red-500 font-bold">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Ikon</label>
                        <select wire:model="catIcon" class="w-full bg-slate-50 border border-slate-200 px-4 py-3 rounded-2xl text-sm font-semibold outline-none">
                            <option value="box">📦 Box</option>
                            <option value="car">🚗 Kendaraan</option>
                            <option value="laptop">💻 Laptop</option>
                            <option value="phone">📱 Handphone</option>
                            <option value="printer">🖨️ Printer</option>
                            <option value="tool">🔧 Alat</option>
                        </select>
                    </div>
                </div>

                {{-- Schema Builder --}}
                <div class="border-t border-slate-100 pt-4">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-black text-slate-600">⚙️ Custom Fields Schema</p>
                        <button wire:click="addCustomField" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-xl text-[10px] font-black transition-all cursor-pointer">
                            + Tambah Field
                        </button>
                    </div>
                    <div class="space-y-3">
                        @forelse($catSchema as $i => $field)
                        <div class="flex items-start gap-2 p-3 bg-slate-50 rounded-2xl">
                            <div class="flex flex-col gap-1 mt-1">
                                <button wire:click="moveFieldUp({{ $i }})" class="p-0.5 hover:bg-slate-200 rounded cursor-pointer text-slate-400 text-[10px]">▲</button>
                                <button wire:click="moveFieldDown({{ $i }})" class="p-0.5 hover:bg-slate-200 rounded cursor-pointer text-slate-400 text-[10px]">▼</button>
                            </div>
                            <div class="flex-1 grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div>
                                    <label class="text-[9px] font-black text-slate-400 uppercase">Label</label>
                                    <input wire:model="catSchema.{{ $i }}.label" type="text" class="w-full mt-0.5 bg-white border border-slate-200 px-2.5 py-2 rounded-xl text-xs font-semibold outline-none focus:border-blue-500" placeholder="Nama Field">
                                </div>
                                <div>
                                    <label class="text-[9px] font-black text-slate-400 uppercase">Tipe</label>
                                    <select wire:model="catSchema.{{ $i }}.type" class="w-full mt-0.5 bg-white border border-slate-200 px-2.5 py-2 rounded-xl text-xs font-semibold outline-none">
                                        <option value="text">Teks</option>
                                        <option value="number">Angka</option>
                                        <option value="currency">Nominal (Rp)</option>
                                        <option value="date">Tanggal</option>
                                        <option value="select">Pilihan</option>
                                        <option value="textarea">Paragraf</option>
                                        <option value="boolean">Ya/Tidak</option>
                                    </select>
                                </div>
                                @if(($field['type'] ?? '') === 'select')
                                <div>
                                    <label class="text-[9px] font-black text-slate-400 uppercase">Opsi (pisah koma)</label>
                                    <input wire:model="catSchema.{{ $i }}.options" type="text" class="w-full mt-0.5 bg-white border border-slate-200 px-2.5 py-2 rounded-xl text-xs font-semibold outline-none focus:border-blue-500" placeholder="A, B, C">
                                </div>
                                @elseif(($field['type'] ?? '') === 'date')
                                <div>
                                    <label class="text-[9px] font-black text-slate-400 uppercase">Notif. H- (hari)</label>
                                    <input wire:model="catSchema.{{ $i }}.notify_before_days" type="number" class="w-full mt-0.5 bg-white border border-slate-200 px-2.5 py-2 rounded-xl text-xs font-semibold outline-none focus:border-blue-500" placeholder="30">
                                </div>
                                @else
                                <div></div>
                                @endif
                                <div class="flex items-end justify-between gap-2">
                                    <label class="flex items-center gap-1.5 cursor-pointer mt-4">
                                        <input type="checkbox" wire:model="catSchema.{{ $i }}.required" class="w-3.5 h-3.5 rounded">
                                        <span class="text-[10px] font-black text-slate-500">Wajib</span>
                                    </label>
                                    <button wire:click="removeCustomField({{ $i }})" class="p-1.5 hover:bg-rose-50 text-rose-400 hover:text-rose-600 rounded-xl transition-colors cursor-pointer mt-3">✕</button>
                                </div>
                            </div>
                        </div>
                        @empty
                        <p class="text-xs text-slate-400 text-center py-4">Klik "+ Tambah Field" untuk mulai membuat custom fields.</p>
                        @endforelse
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button wire:click="$set('showCategoryModal', false)" class="flex-1 py-3 border border-slate-200 text-slate-600 rounded-2xl font-black text-sm cursor-pointer hover:bg-slate-50">Batal</button>
                    <button wire:click="saveCategory" class="flex-1 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl font-black text-sm transition-all cursor-pointer">💾 Simpan Kategori</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- =============================== MODAL: DETAIL PANEL =============================== --}}
    @if($showDetailPanel && $this->selectedAsset)
    @php $det = $this->selectedAsset; $holder = $det->currentHolder; @endphp
    <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-slate-100 sticky top-0 bg-white z-10 rounded-t-3xl">
                <div>
                    <h3 class="text-base font-black text-slate-800">{{ $det->name }}</h3>
                    <span class="text-[10px] font-bold text-slate-400 tracking-widest">{{ $det->asset_code }}</span>
                </div>
                <button wire:click="$set('showDetailPanel', false)" class="p-2 hover:bg-slate-100 rounded-xl cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-5">
                {{-- Status & Kondisi --}}
                @php $sc = $det->status_color; $cc = match($det->condition) { 'excellent','good' => 'emerald', 'fair' => 'amber', 'poor' => 'rose', default => 'slate' }; @endphp
                <div class="flex gap-2">
                    <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-{{ $sc }}-100 text-{{ $sc }}-700">{{ $det->status_label }}</span>
                    <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-{{ $cc }}-50 text-{{ $cc }}-700">{{ $det->condition_label }}</span>
                    <span class="px-3 py-1.5 rounded-xl text-xs font-black bg-slate-100 text-slate-600">{{ $det->category?->name }}</span>
                </div>

                {{-- Info Grid --}}
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div><p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Merek</p><p class="font-bold text-slate-700">{{ $det->brand ?? '-' }}</p></div>
                    <div><p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">No. Seri</p><p class="font-bold text-slate-700">{{ $det->serial_number ?? '-' }}</p></div>
                    <div><p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Tgl. Beli</p><p class="font-bold text-slate-700">{{ $det->purchase_date?->format('d M Y') ?? '-' }}</p></div>
                    <div><p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Nilai Aset</p><p class="font-bold text-slate-700">{{ $det->purchase_price ? 'Rp '.number_format($det->purchase_price,0,',','.') : '-' }}</p></div>
                    <div><p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Lokasi</p><p class="font-bold text-slate-700">{{ $det->location ?? '-' }}</p></div>
                    <div><p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Pemegang Saat Ini</p><p class="font-bold text-slate-700">{{ $holder?->employee?->user?->name ?? 'Tidak ada' }}</p></div>
                </div>

                {{-- Dynamic Specs --}}
                @if($det->specifications && count($det->specifications) > 0 && $det->category?->custom_schema)
                <div class="border-t border-slate-100 pt-4">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-3">Spesifikasi</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach($det->category->custom_schema as $field)
                        @php $val = $det->specifications[$field['key']] ?? '-'; @endphp
                        <div>
                            <p class="text-[9px] font-black text-slate-400 uppercase">{{ $field['label'] }}</p>
                            <p class="text-xs font-bold text-slate-700">{{ $val }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Assignment History --}}
                <div class="border-t border-slate-100 pt-4">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-3">Riwayat Pemegang</p>
                    <div class="space-y-2">
                        @forelse($det->assignments->sortByDesc('assigned_at') as $asgn)
                        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                            <div>
                                <p class="text-xs font-bold text-slate-800">{{ $asgn->employee?->user?->name ?? '-' }}</p>
                                <p class="text-[10px] text-slate-400">{{ $asgn->assigned_at?->format('d M Y') }} — {{ $asgn->returned_at?->format('d M Y') ?? 'Sekarang' }}</p>
                            </div>
                            <span class="text-[10px] px-2 py-1 rounded-lg font-black {{ $asgn->returned_at ? 'bg-slate-100 text-slate-500' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $asgn->returned_at ? 'Selesai' : 'Aktif' }}
                            </span>
                        </div>
                        @empty
                        <p class="text-xs text-slate-400 text-center py-2">Belum pernah diserahkan.</p>
                        @endforelse
                    </div>
                </div>

                {{-- QR Code --}}
                @if($det->qr_code_path && AssetPermissionService::can('can_print_qr'))
                <div class="border-t border-slate-100 pt-4 text-center">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-3">QR Code</p>
                    <div class="inline-block bg-white border-2 border-slate-100 rounded-2xl p-4">
                        <img src="{{ asset('storage/'.$det->qr_code_path) }}" class="w-24 h-24 object-contain" alt="QR {{ $det->asset_code }}">
                    </div>
                    <p class="text-[10px] text-slate-400 mt-2 font-bold">{{ $det->asset_code }}</p>
                    <button wire:click="openPrintLabel({{ $det->id }})" class="mt-3 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-black transition-all cursor-pointer">
                        🖨️ Cetak Label
                    </button>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- =============================== MODAL: PRINT LABEL =============================== --}}
    @if($showPrintModal && $printAssetId)
    @php $printAsset = \App\Models\Asset::with('category')->find($printAssetId); @endphp
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm">
            <div class="flex items-center justify-between p-5 border-b border-slate-100">
                <h3 class="text-sm font-black text-slate-800">🖨️ Preview Label Aset</h3>
                <button wire:click="$set('showPrintModal', false)" class="p-2 hover:bg-slate-100 rounded-xl cursor-pointer">✕</button>
            </div>
            <div class="p-5">
                {{-- Print Preview --}}
                <div id="printLabel" class="border-2 border-slate-200 rounded-2xl p-5 text-center bg-white">
                    @if($printAsset?->qr_code_path)
                    <img src="{{ asset('storage/'.$printAsset->qr_code_path) }}" class="w-32 h-32 object-contain mx-auto mb-3" alt="QR Code">
                    @endif
                    <p class="text-xl font-extrabold text-slate-800 tracking-widest">{{ $printAsset?->asset_code }}</p>
                    <p class="text-sm font-bold text-slate-600 mt-1">{{ $printAsset?->name }}</p>
                    <p class="text-xs font-semibold text-slate-400 mt-0.5">{{ $printAsset?->category?->name }}</p>
                    <p class="text-[10px] text-slate-300 mt-3 font-bold">PT Mitra Subur Berkah</p>
                </div>
                <button onclick="window.print()" class="w-full mt-4 py-3 bg-slate-800 hover:bg-slate-900 text-white rounded-2xl font-black text-sm transition-all cursor-pointer">
                    🖨️ Print Label
                </button>
            </div>
        </div>
    </div>
    @endif

</div>

<style>
@media print {
    body > *:not(#printLabel) { display: none !important; }
    #printLabel { display: block !important; border: 2px solid #000; padding: 20px; text-align: center; }
}
</style>
