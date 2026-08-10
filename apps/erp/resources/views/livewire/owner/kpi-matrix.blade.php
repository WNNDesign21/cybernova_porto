<div>
    <div style="font-family: 'Plus Jakarta Sans', sans-serif; color: #1e293b;">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
        <style>
            .hover-row:hover {
                background-color: #f8fafc !important;
            }
            .animate-fade-in {
                animation: fadeIn 0.15s ease-out forwards;
            }
            .animate-scale-up {
                animation: scaleUp 0.15s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
            }
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes scaleUp {
                from { transform: scale(0.97); opacity: 0; }
                to { transform: scale(1); opacity: 1; }
            }
        </style>

        {{-- Toast Notification --}}
        @if (session()->has('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
                 style="position: fixed; top: 1.5rem; right: 1.5rem; background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 1rem 1.5rem; border-radius: 16px; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); z-index: 9999; transition: all 0.3s;"
                 class="animate-fade-in-down">
                <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                {{ session('success') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
                 style="position: fixed; top: 1.5rem; right: 1.5rem; background: #fef2f2; border: 1px solid #f87171; color: #991b1b; padding: 1rem 1.5rem; border-radius: 16px; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); z-index: 9999; transition: all 0.3s;"
                 class="animate-fade-in-down">
                <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Dynamic Header & Navigation --}}
        <div style="background: white; border-radius: 28px; border: 1px solid #f1f5f9; padding: 1.75rem; margin-bottom: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.01);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <h1 style="font-size: 1.4rem; font-weight: 900; color: #0f172a; margin: 0; letter-spacing: -0.02em; display: flex; align-items: center; gap: 0.5rem;">
                        📊 Analisis KPI Periode
                    </h1>
                    <p style="color: #64748b; font-size: 0.825rem; margin-top: 0.25rem; font-weight: 600;">
                        Monitoring pencapaian KPI penjualan harian per cabang dan karyawan secara akurat.
                    </p>
                </div>
                
                {{-- Tab Mode Navigation & Main Setting Akses --}}
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                    @php
                        $user = auth()->user();
                        $userPos = $user && $user->employee ? $user->employee->position : null;
                        $posTitle = strtolower(trim($userPos->title ?? ''));
                        $userRole = strtolower(trim($user->role ?? ''));

                        $isTopManagement = $userRole === 'owner' 
                            || str_contains($userRole, 'direktur') 
                            || str_contains($userRole, 'manager') 
                            || str_contains($posTitle, 'owner') 
                            || str_contains($posTitle, 'direktur') 
                            || str_contains($posTitle, 'manager') 
                            || str_contains($posTitle, 'manajer');

                        $canManageAccess = $isTopManagement || ($userPos && $userPos->can_manage_access);
                        $canManageProductTargets = $isTopManagement || ($userPos && $userPos->can_manage_product_targets);
                        $canManageBrandTargets = $isTopManagement || ($userPos && $userPos->can_manage_brand_targets);
                    @endphp

                    @if($canManageAccess)
                        <button wire:click="openAccessModal" 
                                style="border: none; padding: 0.6rem 1.1rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; background: #0f172a; color: white; display: flex; align-items: center; gap: 0.35rem;"
                                onmouseover="this.style.background='#1e293b'" onmouseout="this.style.background='#0f172a'">
                            ⚙️ Setting Hak Akses KPI
                        </button>
                    @endif

                    <div style="display: flex; gap: 0.5rem; background: #f8fafc; padding: 0.35rem; border-radius: 16px; border: 1px solid #f1f5f9;">
                        <button wire:click="$set('kpiMode', 'recap')" 
                                style="border: none; padding: 0.6rem 1.25rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $kpiMode === 'recap' ? 'background: #3b82f6; color: white; box-shadow: 0 4px 6px -1px rgba(59,130,246,0.2);' : 'background: transparent; color: #64748b;' }}">
                            📊 Analisis KPI Periode
                        </button>

                        @if($canManageProductTargets)
                            <button wire:click="$set('kpiMode', 'setting')" 
                                    style="border: none; padding: 0.6rem 1.25rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $kpiMode === 'setting' ? 'background: #3b82f6; color: white; box-shadow: 0 4px 6px -1px rgba(59,130,246,0.2);' : 'background: transparent; color: #64748b;' }}">
                                ⚙️ Pengaturan Target Produk
                            </button>
                        @endif

                        @if($canManageBrandTargets)
                            <button wire:click="$set('kpiMode', 'outlet_product_target')" 
                                    style="border: none; padding: 0.6rem 1.25rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $kpiMode === 'outlet_product_target' ? 'background: #3b82f6; color: white; box-shadow: 0 4px 6px -1px rgba(59,130,246,0.2);' : 'background: transparent; color: #64748b;' }}">
                                🎯 Pengaturan Target Jenis dan Merek
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            @if($kpiMode === 'recap')
                {{-- Filter Bar Utama --}}
                @include('livewire.owner.kpi.filter-bar')
            @endif
        </div>

        {{-- Global Loading Pop-Up Modal ketika Ada Action / Button Diklik --}}
        <div wire:loading.flex style="position: fixed; inset: 0; background: rgba(15,23,42,0.4); backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 20px; padding: 1.5rem 2rem; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 1rem;" class="animate-scale-up">
                <svg style="animation: spin 1s linear infinite; width: 2rem; height: 2rem; color: #3b82f6;" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <div>
                    <span style="font-size: 0.9rem; font-weight: 800; color: #0f172a; display: block;">Memuat Data...</span>
                    <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Mohon tunggu sebentar, sistem sedang memproses.</span>
                </div>
            </div>
        </div>

        <div style="position: relative;">
            {{-- Mode & Tab Loading Overlay (Lazy Load saat Klik Tab Target & Mode) --}}
            <div wire:loading.flex wire:target="setTargetType, kpiMode, targetType, period, selectedYear, filterFromMonth, filterToMonth, filterFromYear, filterToYear, filterFromDate, filterToDate, selectedOutletId, selectedPositionId, search, page, perPage, previousPage, nextPage, setPage, sortBy" 
                 style="position: absolute; inset: 0; background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(4px); z-index: 50; align-items: center; justify-content: center; border-radius: 28px; min-height: 300px;">
                <div style="background: white; padding: 1rem 2rem; border-radius: 16px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 0.85rem; color: #3b82f6; font-weight: 800; font-size: 0.9rem;">
                    <svg style="animation: spin 1s linear infinite; width: 1.5rem; height: 1.5rem;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>⚡ Memuat & Mengolah Data KPI...</span>
                </div>
            </div>

            @if($kpiMode === 'recap')
                <div style="display: grid; grid-template-columns: 1fr; gap: 2rem;">
                    {{-- Section 1: Ringkasan Bulanan Semua Karyawan --}}
                    @include('livewire.owner.kpi.recap-table')

                    {{-- Section 2: Rincian Harian Karyawan (Detail Modal) --}}
                    @include('livewire.owner.kpi.detail-modal')
                </div>
            @elseif($kpiMode === 'setting')
                {{-- Section 3: Pengaturan Target KPI Produk Baru --}}
                @include('livewire.owner.kpi.kpi-setting')
            @elseif($kpiMode === 'outlet_product_target')
                {{-- Section 4: Pengaturan Target Jenis dan Merek Barang --}}
                @include('livewire.owner.kpi.outlet-product-setting')
            @endif
        </div>

        {{-- MODAL SETTING HAK AKSES & SCOPE VISIBILITAS KPI (GLOBAL LEVEL) --}}
        @if($showAccessModal)
        <div style="position: fixed; inset: 0; background: rgba(15,23,42,0.4); backdrop-filter: blur(4px); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
            <div style="background: white; border-radius: 24px; max-width: 580px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.15); border: 1px solid #f1f5f9; padding: 1.5rem; margin-top: auto; margin-bottom: auto;" class="animate-scale-up">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <div>
                        <h4 style="font-size: 1.1rem; font-weight: 900; margin: 0; color: #0f172a;">⚙️ Setting Hak Akses & Scope Visibilitas KPI</h4>
                        <p style="font-size: 0.72rem; color: #64748b; margin-top: 0.15rem; font-weight: 600;">Atur cakupan data KPI yang dapat dilihat oleh masing-masing Jabatan/Role.</p>
                    </div>
                    <button wire:click="closeAccessModal" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
                </div>

                <form wire:submit.prevent="saveAccessSettings" style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <div style="max-height: 380px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.75rem; padding-right: 0.25rem;">
                        @foreach($positions as $pos)
                            <div style="background: #f8fafc; padding: 0.85rem; border-radius: 16px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 0.65rem;">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div>
                                        <span style="font-size: 0.85rem; font-weight: 900; color: #0f172a;">{{ $pos->title }}</span>
                                        <span style="font-size: 0.65rem; color: #64748b; font-weight: 600; display: block;">Scope Visibilitas Data KPI:</span>
                                    </div>
                                    <select wire:model="positionAccessScopes.{{ $pos->id }}" 
                                            style="border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.35rem 0.6rem; font-size: 0.75rem; font-weight: 800; color: #0f172a; outline: none; background: white; cursor: pointer;">
                                        <option value="personal">🔒 Hanya Data Diri Sendiri</option>
                                        <option value="outlet">🏪 Hanya Data 1 Outlet/Cabang Jaga</option>
                                        <option value="all">🌐 Keseluruhan Data (All Outlets)</option>
                                    </select>
                                </div>
                                <div style="display: flex; gap: 0.85rem; flex-wrap: wrap; pt: 0.4rem; border-t: 1px dashed #e2e8f0; font-size: 0.7rem; font-weight: 700; color: #334155;">
                                    <label style="display: flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                        <input type="checkbox" wire:model="positionCanManageAccess.{{ $pos->id }}" style="border-radius: 4px; cursor: pointer;">
                                        <span>⚙️ Akses Setting Hak Akses</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                        <input type="checkbox" wire:model="positionCanManageProductTargets.{{ $pos->id }}" style="border-radius: 4px; cursor: pointer;">
                                        <span>⚙️ Tab Target Produk</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                        <input type="checkbox" wire:model="positionCanManageBrandTargets.{{ $pos->id }}" style="border-radius: 4px; cursor: pointer;">
                                        <span>🎯 Tab Target Jenis & Merek</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                        <button type="button" wire:click="closeAccessModal"
                                style="flex: 1; background: #f1f5f9; color: #475569; border: none; padding: 0.55rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer;">
                            Batal
                        </button>
                        <button type="submit"
                                style="flex: 2; background: #0f172a; color: white; border: none; padding: 0.55rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer;">
                            Simpan Hak Akses
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        {{-- Modal 2: Detail Penjaga Harian --}}
        @include('livewire.owner.kpi.guards-modal')

        {{-- MODAL POP-UP RINCIAN PRESISI TARGET PER CABANG & KARYAWAN --}}
        @if($showTargetDetailModal)
        <div style="position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(8px); z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 1.5rem; overflow-y: auto;">
            <div style="background: white; border-radius: 28px; max-width: 850px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid #e2e8f0; padding: 1.75rem; margin-top: auto; margin-bottom: auto; max-height: 85vh; display: flex; flex-direction: column;" class="animate-scale-up">
                
                {{-- Modal Header --}}
                <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9; margin-bottom: 1rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="background: #e0f2fe; color: #0284c7; font-size: 1.1rem; padding: 0.35rem 0.65rem; border-radius: 12px; font-weight: 900;">🏬</span>
                            <h3 style="font-size: 1.15rem; font-weight: 900; color: #0f172a; margin: 0;">Rincian Presisi Pembagian Target Per Cabang & Karyawan</h3>
                        </div>
                        <p style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem; font-weight: 600;">
                            Klik salah satu baris cabang di bawah ini untuk melihat daftar nama karyawan aktif beserta persentase porsi target & bonusnya.
                        </p>
                    </div>
                    <button type="button" wire:click="closeTargetDetailModal" style="background: #f1f5f9; border: none; border-radius: 99px; width: 2.25rem; height: 2.25rem; font-size: 1.25rem; font-weight: 800; cursor: pointer; color: #64748b; display: flex; align-items: center; justify-content: center;">&times;</button>
                </div>

                {{-- Modal Body Table --}}
                <div style="overflow-y: auto; flex: 1; border-radius: 16px; border: 1px solid #f1f5f9; background: white;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.7rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.05em;">
                                <th style="padding: 0.85rem 1rem;">Nama Cabang / Outlet</th>
                                <th style="padding: 0.85rem 1rem; text-align: center;">Jumlah Karyawan</th>
                                <th style="padding: 0.85rem 1rem; text-align: right;">Target Nominal Toko</th>
                                <th style="padding: 0.85rem 1rem; text-align: right;">Beban Target / Orang</th>
                                <th style="padding: 0.85rem 1rem; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody style="font-weight: 600; color: #334155;">
                            @php
                                $selectedIds = array_filter(array_map('intval', (array) ($kpiMode === 'setting' 
                                    ? ($settingScopeType === 'outlet' ? ($settingScopeOutletIds ?? []) : []) 
                                    : ($outletTargetOutletIds ?? []))));

                                $outletsQuery = \App\Models\Outlet::orderBy('code');
                                if (!empty($selectedIds)) {
                                    $outletsQuery->whereIn('id', $selectedIds);
                                }
                                $allOutletsList = $outletsQuery->get();

                                $activeEmpsGrouped = \App\Models\Employee::with('user', 'position')
                                    ->where('is_active', true)
                                    ->get()
                                    ->groupBy('outlet_id');
                                    
                                $targetAmountVal = (float) ($kpiMode === 'setting' ? ($settingTargetAmount ?? 0) : ($outletProductAmount ?? 0));
                                $bonusFlatVal = (float) ($kpiMode === 'setting' ? ($settingCashbackFlatValue ?? 0) : ($outletBonusFlatAmount ?? 0));
                            @endphp

                            @foreach($allOutletsList as $ot)
                                @php
                                    $emps = $activeEmpsGrouped->get($ot->id, collect());
                                    $empCount = max(1, $emps->count());
                                    $targetPerPerson = $targetAmountVal > 0 ? ($targetAmountVal / $empCount) : 0;
                                    $bonusPerPerson = $bonusFlatVal > 0 ? ($bonusFlatVal / $empCount) : 0;
                                    $isSelected = ($selectedDetailOutletId === $ot->id);
                                @endphp

                                <tr wire:click="selectDetailOutlet({{ $ot->id }})"
                                    style="border-bottom: 1px solid #f8fafc; cursor: pointer; transition: all 0.15s; {{ $isSelected ? 'background: #f0f9ff;' : '' }}" 
                                    class="hover-row">
                                    <td style="padding: 0.85rem 1rem;">
                                        <div style="font-weight: 900; color: #0f172a; font-size: 0.85rem;">
                                            [{{ $ot->code }}] {{ $ot->name }}
                                        </div>
                                    </td>
                                    <td style="padding: 0.85rem 1rem; text-align: center;">
                                        <span style="background: #e0f2fe; color: #0369a1; font-size: 0.72rem; font-weight: 900; padding: 0.2rem 0.55rem; border-radius: 8px;">
                                            👥 {{ $emps->count() }} Orang
                                        </span>
                                    </td>
                                    <td style="padding: 0.85rem 1rem; text-align: right; font-weight: 800; color: #475569;">
                                        Rp {{ number_format($targetAmountVal, 0, ',', '.') }}
                                    </td>
                                    <td style="padding: 0.85rem 1rem; text-align: right;">
                                        <div style="font-weight: 900; color: #0284c7; font-size: 0.85rem;">
                                            Rp {{ number_format($targetPerPerson, 0, ',', '.') }} <span style="font-size: 0.65rem; color: #64748b;">/ orang</span>
                                        </div>
                                        @if($bonusPerPerson > 0)
                                            <div style="font-size: 0.65rem; color: #059669; font-weight: 800;">
                                                Est. Bonus: Rp {{ number_format($bonusPerPerson, 0, ',', '.') }} / orang
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 0.85rem 1rem; text-align: center;">
                                        <button type="button" style="background: #f1f5f9; color: #334155; border: none; padding: 0.25rem 0.55rem; border-radius: 6px; font-size: 0.7rem; font-weight: 800; cursor: pointer;">
                                            {{ $isSelected ? '▲ Sembunyikan' : '▼ Lihat Karyawan' }}
                                        </button>
                                    </td>
                                </tr>

                                {{-- Sub-Row Detail Daftar Nama Karyawan Presisi --}}
                                @if($isSelected)
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                    <td colspan="5" style="padding: 1rem 1.25rem;">
                                        <div style="background: white; border: 1px solid #cbd5e1; border-radius: 14px; padding: 0.85rem;">
                                            <div style="font-size: 0.72rem; font-weight: 900; color: #0284c7; text-transform: uppercase; margin-bottom: 0.5rem; display: flex; items-center; justify-content: space-between;">
                                                <span>📋 Daftar Karyawan Bertugas di Cabang [{{ $ot->code }}] {{ $ot->name }} (Prorata 1/{{ $empCount }})</span>
                                                <span style="color: #64748b;">Total: {{ $emps->count() }} Personil</span>
                                            </div>
                                            
                                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 0.5rem;">
                                                @forelse($emps as $e)
                                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.55rem 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                                                        <div>
                                                            <div style="font-weight: 900; color: #0f172a; font-size: 0.78rem;">{{ $e->user->name ?? '-' }}</div>
                                                            <div style="font-size: 0.65rem; color: #64748b; font-weight: 700;">{{ $e->position->title ?? 'Staf' }}</div>
                                                        </div>
                                                        <div style="text-align: right;">
                                                            <span style="background: #f0fdf4; color: #166534; font-size: 0.65rem; font-weight: 900; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #bbf7d0;">
                                                                Rp {{ number_format($targetPerPerson, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @empty
                                                    <div style="font-size: 0.72rem; color: #94a3b8; font-style: italic;">
                                                        Tidak ada karyawan aktif bertugas di cabang ini.
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Modal Footer --}}
                <div style="display: flex; justify-content: flex-end; margin-top: 1.25rem;">
                    <button type="button" wire:click="closeTargetDetailModal" 
                            style="background: #0f172a; color: white; border: none; padding: 0.6rem 1.5rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer;">
                        Tutup Rincian
                    </button>
                </div>
            </div>
        </div>
        @endif

        {{-- MODAL BULK IMPORT TARGET KPI --}}
        @if($showImportKpiModal)
        <div style="position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(8px); z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 1.5rem; overflow-y: auto;">
            <div style="background: white; border-radius: 28px; max-width: 580px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid #e2e8f0; padding: 1.75rem;" class="animate-scale-up">
                
                {{-- Modal Header --}}
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9; margin-bottom: 1.25rem;">
                    <div>
                        <h3 style="font-size: 1.15rem; font-weight: 900; color: #0f172a; margin: 0;">📤 Bulk Import Target KPI</h3>
                        <p style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem; font-weight: 600;">Unggah file CSV untuk mengimpor data target secara massal.</p>
                    </div>
                    <button type="button" wire:click="closeImportKpiModal" style="background: #f1f5f9; border: none; border-radius: 99px; width: 2.25rem; height: 2.25rem; font-size: 1.25rem; font-weight: 800; cursor: pointer; color: #64748b;">&times;</button>
                </div>

                <form wire:submit.prevent="processKpiImport">
                    {{-- Select Target Type --}}
                    <div style="margin-bottom: 1.25rem;">
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #334155; margin-bottom: 0.4rem;">Tipe Target KPI</label>
                        <select wire:model.live="importTargetType" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #0f172a; outline: none; background: #f8fafc;">
                            <option value="product">⚙️ Target Produk (Per SKU / Keywords Produk)</option>
                            <option value="category_brand">🎯 Target Jenis & Merek Barang (Kategori / Brand)</option>
                        </select>
                    </div>

                    {{-- Periode Month & Year --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1.25rem;">
                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #334155; margin-bottom: 0.4rem;">Bulan Target</label>
                            <select wire:model="importTargetMonth" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #0f172a; outline: none; background: white;">
                                @for($i = 1; $i <= 12; $i++)
                                    <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #334155; margin-bottom: 0.4rem;">Tahun Target</label>
                            <select wire:model="importTargetYear" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #0f172a; outline: none; background: white;">
                                @for($i = now()->year; $i >= now()->year - 3; $i--)
                                    <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    {{-- File Upload --}}
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; color: #334155; margin-bottom: 0.4rem;">File Excel Template Target (.xls / .xlsx / .csv)</label>
                        <input type="file" wire:model="importFile" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" style="width: 100%; border: 2px dashed #cbd5e1; border-radius: 14px; padding: 1rem; font-size: 0.8rem; background: #f8fafc; cursor: pointer;">
                        @error('importFile') <span style="color: #ef4444; font-size: 0.75rem; font-weight: 700; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    {{-- Action Buttons --}}
                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                        <button type="button" wire:click="closeImportKpiModal" style="background: #f1f5f9; color: #475569; border: none; padding: 0.65rem 1.25rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer;">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" style="background: #0284c7; color: white; border: none; padding: 0.65rem 1.5rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem;">
                            <span wire:loading.remove>🚀 Proses Import</span>
                            <span wire:loading>Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
