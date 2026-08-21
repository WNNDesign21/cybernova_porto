<div style="background: white; border-radius: 28px; border: 1px solid #f1f5f9; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.01);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h3 style="font-size: 1.1rem; font-weight: 800; margin: 0; color: #0f172a;">🎯 Pengaturan Target Jenis dan Merek Barang</h3>
            <p style="color: #64748b; font-size: 0.8rem; margin-top: 0.15rem;">Kelola target jenis/merek barang IPOS & Otomax, multi-select cabang/jabatan, dan batas insentif bonus.</p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button wire:click="exportCategoryBrandTargetsData" 
                    style="background: #059669; color: white; border: none; padding: 0.55rem 0.85rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">
                📊 Download Data KPI (Excel)
            </button>
            <button wire:click="downloadCategoryBrandTargetTemplate" 
                    style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 0.55rem 0.85rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                📥 Unduh Template Excel
            </button>
            <button wire:click="openImportKpiModal" 
                    style="background: #0284c7; color: white; border: none; padding: 0.55rem 0.85rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                📤 Import Target KPI
            </button>
            <button wire:click="openOutletProductModal(null)" 
                    style="background: #10b981; color: white; border: none; padding: 0.55rem 1rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                ➕ Tambah Target Jenis / Merek
            </button>
        </div>
    </div>

    {{-- Filter Periode Bulan / Tahun --}}
    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1.25rem; align-items: center;">
        <div style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.5rem 0.75rem;">
            <span style="font-size: 0.75rem; color: #64748b; font-weight: 800;">Periode Target:</span>
            <select wire:model.live="outletFilterMonth" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                @for($i = 1; $i <= 12; $i++)
                    <option value="{{ $i }}" {{ ($outletFilterMonth ?? now()->month) == $i ? 'selected' : '' }}>{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <select wire:model.live="outletFilterYear" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                @for($i = now()->year; $i >= now()->year - 5; $i--)
                    <option value="{{ $i }}" {{ ($outletFilterYear ?? now()->year) == $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </select>
        </div>
    </div>

    <div style="overflow-x: auto; border-radius: 16px; border: 1px solid #f1f5f9; background: white; margin-bottom: 1.5rem;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                    <th style="padding: 1rem 1.25rem;">Periode</th>
                    <th style="padding: 1rem 1.25rem;">Judul Target</th>
                    <th style="padding: 1rem 1.25rem;">Lingkup Target</th>
                    <th style="padding: 1rem 1.25rem;">Sumber Data</th>
                    <th style="padding: 1rem 1.25rem;">Nama Jenis / Merek</th>
                    <th style="padding: 1rem 1.25rem; text-align: right;">Target Qty & Nominal</th>
                    <th style="padding: 1rem 1.25rem;">Skema Bonus & Batas Max</th>
                    <th style="padding: 1rem 1.25rem; text-align: center;">Growth</th>
                    <th style="padding: 1rem 1.25rem; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody style="font-weight: 600; color: #334155;">
                @php
                    $allTargets = \App\Models\OutletProductTarget::where('target_month', \Carbon\Carbon::create($outletFilterYear ?? now()->year, (int)($outletFilterMonth ?? now()->month), 1)->toDateString())->get();
                @endphp
                @forelse($allTargets as $pt)
                    <tr style="border-bottom: 1px solid #f8fafc; transition: all 0.15s;" class="hover-row">
                        <td style="padding: 0.85rem 1.25rem; vertical-align: top;">
                            <span style="background: #f1f5f9; color: #334155; font-size: 0.75rem; font-weight: 800; padding: 0.25rem 0.55rem; border-radius: 8px; border: 1px solid #e2e8f0; display: inline-block;">
                                📅 {{ \Carbon\Carbon::parse($pt->target_month)->translatedFormat('F Y') }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.25rem; vertical-align: top;">
                            <div style="font-weight: 900; color: #0f172a; font-size: 0.85rem;">{{ $pt->title_target ?? '-' }}</div>
                        </td>
                        <td style="padding: 0.85rem 1.25rem; vertical-align: top;">
                            {{-- Outlet Badge --}}
                            <div style="margin-bottom: 0.35rem;">
                                @if(!empty($pt->outlets_json))
                                    @foreach($pt->outlets_json as $oid)
                                        @php $oObj = $outlets->firstWhere('id', $oid); @endphp
                                        <span style="background: #fff7ed; color: #c2410c; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #ffedd5; display: inline-block; margin-right: 0.2rem; margin-bottom: 0.2rem;">
                                            🏢 {{ $oObj->code ?? '?' }}
                                        </span>
                                    @endforeach
                                @else
                                    <span style="background: #f1f5f9; color: #475569; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #e2e8f0; text-transform: uppercase;">
                                        🌐 Semua Cabang
                                    </span>
                                @endif
                            </div>

                            {{-- Position Badge --}}
                            <div style="margin-bottom: 0.35rem;">
                                @if(!empty($pt->positions_json))
                                    @foreach($pt->positions_json as $pid)
                                        @php $pObj = $positions->firstWhere('id', $pid); @endphp
                                        <span style="background: #f0fdf4; color: #166534; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #bbf7d0; display: inline-block; margin-right: 0.2rem;">
                                            👤 {{ $pObj->title ?? '?' }}
                                        </span>
                                    @endforeach
                                @else
                                    <span style="background: #f8fafc; color: #64748b; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #e2e8f0; text-transform: uppercase;">
                                        Semua Jabatan
                                    </span>
                                @endif
                            </div>

                            {{-- Employee Badge --}}
                            @if(!empty($pt->employees_json))
                                <div>
                                    @foreach($pt->employees_json as $eid)
                                        @php $eObj = $employees->firstWhere('id', $eid); @endphp
                                        <span style="background: #fdf2f8; color: #be185d; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #fce7f3; display: inline-block; margin-right: 0.2rem;">
                                            ⭐ {{ $eObj->user->name ?? '?' }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.25rem; vertical-align: top;">
                            <span style="font-size: 0.65rem; font-weight: 800; padding: 0.2rem 0.5rem; border-radius: 6px; text-transform: uppercase; {{ $pt->data_source === 'otomax' ? 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;' : ($pt->data_source === 'ipos' ? 'background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;' : 'background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;') }}">
                                📡 {{ strtoupper($pt->data_source ?? 'all') }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.25rem; vertical-align: top;">
                            <span style="font-size: 0.62rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; text-transform: uppercase; margin-right: 0.3rem; {{ $pt->target_type === 'brand' ? 'background: #f3e8ff; color: #7e22ce;' : 'background: #d1fae5; color: #047857;' }}">
                                {{ $pt->target_type === 'brand' ? 'Merek' : 'Jenis' }}
                            </span>
                            <div style="font-weight: 800; color: #0f172a; margin-top: 0.25rem; display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                @if(!empty($pt->items_json))
                                    @foreach($pt->items_json as $itm)
                                        <span style="background: #f1f5f9; color: #334155; font-size: 0.7rem; font-weight: 800; padding: 0.15rem 0.45rem; border-radius: 6px;">
                                            {{ $itm }}
                                        </span>
                                    @endforeach
                                @else
                                    <span>{{ $pt->target_name }}</span>
                                @endif
                            </div>
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: right; vertical-align: top;">
                            <div style="font-weight: 800; color: #059669;">{{ number_format($pt->target_qty, 0, ',', '.') }} pcs</div>
                            <div style="font-weight: 800; color: #2563eb; font-size: 0.75rem; margin-top: 0.15rem;">Rp {{ number_format($pt->target_amount, 0, ',', '.') }}</div>
                        </td>
                        <td style="padding: 0.85rem 1.25rem; vertical-align: top;">
                            @if($pt->bonus_per_qty > 0)
                                <div style="font-size: 0.72rem; color: #0f172a;">
                                    Bonus Pcs: <strong>Rp {{ number_format($pt->bonus_per_qty, 0, ',', '.') }}</strong>/pcs
                                    @if($pt->max_bonus_qty_amount > 0)
                                        <span style="color: #ef4444; font-size: 0.65rem; font-weight: 800;"> (Max Rp {{ number_format($pt->max_bonus_qty_amount, 0, ',', '.') }})</span>
                                    @endif
                                </div>
                            @endif
                            @if($pt->bonus_pct_amount > 0)
                                <div style="font-size: 0.72rem; color: #0f172a; margin-top: 0.2rem;">
                                    Bonus Nominal: <strong>{{ $pt->bonus_pct_amount }}%</strong>
                                    @if($pt->max_bonus_pct_amount > 0)
                                        <span style="color: #ef4444; font-size: 0.65rem; font-weight: 800;"> (Max Rp {{ number_format($pt->max_bonus_pct_amount, 0, ',', '.') }})</span>
                                    @endif
                                </div>
                            @endif
                            @if($pt->bonus_per_qty <= 0 && $pt->bonus_pct_amount <= 0 && $pt->bonus_flat_amount <= 0)
                                <span style="color: #94a3b8; font-size: 0.7rem;">Tidak ada bonus</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: center; vertical-align: top;">
                            <span style="background: #eff6ff; color: #1d4ed8; font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.5rem; border-radius: 6px;">
                                +{{ $pt->growth_pct }}%
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: center; vertical-align: top;">
                            <div style="display: flex; gap: 0.4rem; justify-content: center; align-items: center;">
                                <button wire:click="editOutletProductTarget({{ $pt->id }})" 
                                        style="background: #f59e0b; color: white; border: none; padding: 0.35rem 0.7rem; border-radius: 8px; font-size: 0.7rem; font-weight: 800; cursor: pointer;">
                                    Edit
                                </button>
                                <button wire:click="deleteOutletProductTarget({{ $pt->id }})" 
                                        onclick="confirm('Apakah Anda yakin ingin menghapus target ini?') || event.stopImmediatePropagation()"
                                        style="background: #ef4444; color: white; border: none; padding: 0.35rem 0.7rem; border-radius: 8px; font-size: 0.7rem; font-weight: 800; cursor: pointer;">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 3rem 1.25rem; text-align: center; color: #94a3b8;">
                            Belum ada target jenis atau merek barang yang dikonfigurasi untuk periode terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MODAL FORM EDIT / TAMBAH TARGET --}}
    @if($showOutletProductModal)
        <div style="position: fixed; inset: 0; background: rgba(15,23,42,0.4); backdrop-filter: blur(4px); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
            <div style="background: white; border-radius: 28px; max-width: 850px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.15); border: 1px solid #f1f5f9; padding: 1.75rem; margin-top: auto; margin-bottom: auto;" class="animate-scale-up">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <h4 style="font-size: 1.15rem; font-weight: 900; margin: 0; color: #0f172a;">
                        {{ $editingOutletProductId ? 'Edit Target Jenis / Merek' : 'Tambah Target Jenis / Merek' }}
                    </h4>
                    <button wire:click="$set('showOutletProductModal', false)" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
                </div>

                <form wire:submit.prevent="saveOutletProductTarget" style="display: flex; flex-direction: column; gap: 1rem;">
                    
                    {{-- Judul Target --}}
                    <div>
                        <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Judul Target *</label>
                        <input type="text" wire:model="outletTitleTarget" required placeholder="Contoh: Target Penjualan Anti Gores Juli 2026"
                               style="width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 700; color: #0f172a; outline: none; background: white;">
                    </div>

                    {{-- Grid 2 Kolom: Sumber Data & Cabang / Jabatan --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        {{-- Multi Select Dropdown Pilih Cabang/Outlet --}}
                        <div>
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">
                                Pilih Cabang / Outlet (Multi-Select)
                            </label>
                            <select wire:model="outletTargetOutletIds" multiple style="width: 100%; height: 95px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.4rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                @foreach($outlets as $o)
                                    <option value="{{ $o->id }}">[{{ $o->code }}] {{ $o->name }}</option>
                                @endforeach
                            </select>
                            <span style="font-size: 0.65rem; color: #94a3b8;">* Kosongkan jika berlaku untuk semua cabang.</span>
                        </div>

                        {{-- Multi Select Dropdown Pilih Jabatan --}}
                        <div>
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">
                                Target Jabatan / Role (Multi-Select)
                            </label>
                            <select wire:model="outletTargetPositionIds" multiple style="width: 100%; height: 95px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.4rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                @foreach($positions as $p)
                                    <option value="{{ $p->id }}">{{ $p->title }}</option>
                                @endforeach
                            </select>
                            <span style="font-size: 0.65rem; color: #94a3b8;">* Kosongkan jika berlaku untuk semua jabatan.</span>
                        </div>
                    </div>

                    {{-- Dropdown Tipe Target & Item Master Katalog --}}
                    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 0.75rem;">
                        <div>
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Tipe Target *</label>
                            <select wire:model.live="outletProductType" required style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc; cursor: pointer;">
                                <option value="category">Jenis Barang</option>
                                <option value="brand">Merek Barang</option>
                            </select>
                        </div>

                        <div style="position: relative;">
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">
                                Pilih {{ $outletProductType === 'brand' ? 'Merek' : 'Jenis' }} Barang (Multi-Select) *
                            </label>

                            {{-- Loading Overlay saat Sumber Data atau Tipe Target diubah --}}
                            <div wire:loading.flex wire:target="outletDataSource, outletProductType" 
                                 style="position: absolute; inset: 0; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(2px); z-index: 20; align-items: center; justify-content: center; border-radius: 12px; border: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 0.5rem; color: #3b82f6; font-weight: 800; font-size: 0.75rem;">
                                    <svg style="animation: spin 1s linear infinite; width: 1.1rem; height: 1.1rem;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span>Memuat {{ $outletProductType === 'brand' ? 'Merek' : 'Jenis' }}...</span>
                                </div>
                            </div>

                            @if($outletProductType === 'brand')
                                <select wire:model="outletTargetItems" multiple required style="width: 100%; height: 90px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.4rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                    @foreach($catalogBrands as $b)
                                        <option value="{{ $b }}">{{ $b }}</option>
                                    @endforeach
                                </select>
                            @else
                                <select wire:model="outletTargetItems" multiple required style="width: 100%; height: 90px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.4rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                    @foreach($catalogCategories as $c)
                                        <option value="{{ $c }}">{{ $c }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <span style="font-size: 0.65rem; color: #94a3b8; display: block; margin-top: 0.15rem;">* Tahan Ctrl/Cmd untuk memilih lebih dari 1.</span>
                            @error('outletTargetItems') <span style="color: #ef4444; font-size: 0.7rem;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Target Qty, Nominal & Growth --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
                        <div>
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Target Qty (pcs)</label>
                            <input type="number" wire:model.live="outletProductQty" min="0" required
                                   style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                        </div>
                        <div>
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Target Rupiah (Rp)</label>
                            <input type="number" step="0.01" wire:model.live="outletProductAmount" min="0" required
                                   style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                        </div>
                        <div>
                            <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Growth (%)</label>
                            <input type="number" step="0.01" wire:model="outletProductGrowth" min="0" required
                                   style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                        </div>
                    </div>

                    {{-- Live Simulator & Breakdown Transparansi Target --}}
                    @php
                        $selectedOutletIdsArr = array_filter(array_map('intval', (array)$outletTargetOutletIds));
                        $activeEmpQuery = \App\Models\Employee::where('is_active', true);
                        if (!empty($selectedOutletIdsArr)) {
                            $activeEmpQuery->whereIn('outlet_id', $selectedOutletIdsArr);
                        }
                        $totalActiveEmps = max(1, $activeEmpQuery->count());
                        $totalOutlets = max(1, \App\Models\Outlet::count());

                        if (empty($selectedOutletIdsArr)) {
                            $countActiveEmps = max(1, (int) round($totalActiveEmps / $totalOutlets));
                            $scopeText = "Rata-rata ~{$countActiveEmps} Karyawan / Cabang";
                        } else {
                            $countActiveEmps = $totalActiveEmps;
                            $scopeText = "{$countActiveEmps} Karyawan Aktif Cabang Terpilih";
                        }
                        
                        $numQty = (float) ($outletProductQty ?? 0);
                        $numAmount = (float) ($outletProductAmount ?? 0);
                        $flatBonus = (float) ($outletBonusFlatAmount ?? 0);
                        $bonusPerQty = (float) ($outletBonusPerQty ?? 0);
                    @endphp

                    <div style="background: linear-gradient(135deg, #f0fdf4, #ecfdf5); border: 1.5px solid #a7f3d0; border-radius: 16px; padding: 1rem; margin-top: 0.25rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-size: 0.75rem; font-weight: 900; color: #065f46; text-transform: uppercase; tracking-wider: 0.05em;">⚡ Live Simulator & Breakdown Distribusi Target</span>
                            <span style="background: #10b981; color: white; font-size: 0.65rem; font-weight: 900; padding: 0.15rem 0.5rem; border-radius: 99px;">
                                👥 {{ $scopeText }}
                            </span>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.75rem;">
                            {{-- Target Qty Info --}}
                            <div style="background: white; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem;">
                                <div style="font-size: 0.68rem; font-weight: 800; color: #059669; text-transform: uppercase;">🏷️ Target QTY (Personal)</div>
                                <div style="font-size: 0.95rem; font-weight: 900; color: #0f172a; margin-top: 0.1rem;">
                                    {{ number_format($numQty) }} pcs <span style="font-size: 0.65rem; font-weight: 700; color: #64748b;">/ orang</span>
                                </div>
                                <div style="font-size: 0.65rem; color: #475569; margin-top: 0.2rem; line-height: 1.2;">
                                    * Dibebankan murni per individu (TIDAK DIBAGI karyawan).
                                    @if($bonusPerQty > 0)
                                        <br><strong style="color: #047857;">Est. Bonus: Rp {{ number_format($numQty * $bonusPerQty, 0, ',', '.') }} / orang</strong>
                                    @endif
                                </div>
                            </div>

                            {{-- Target Nominal Info --}}
                            <div style="background: white; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div style="font-size: 0.68rem; font-weight: 800; color: #0284c7; text-transform: uppercase;">🏬 Target Nominal (Cabang)</div>
                                    <button type="button" wire:click="openTargetDetailModal" 
                                            style="background: #0284c7; color: white; border: none; padding: 0.15rem 0.45rem; border-radius: 6px; font-size: 0.6rem; font-weight: 900; cursor: pointer; transition: all 0.15s;"
                                            onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                                        🔍 Rincian Per Cabang
                                    </button>
                                </div>
                                <div style="font-size: 0.95rem; font-weight: 900; color: #0f172a; margin-top: 0.1rem;">
                                    Rp {{ number_format($numAmount > 0 ? ($numAmount / $countActiveEmps) : 0, 0, ',', '.') }} <span style="font-size: 0.65rem; font-weight: 700; color: #64748b;">/ orang</span>
                                </div>
                                <div style="font-size: 0.65rem; color: #475569; margin-top: 0.2rem; line-height: 1.2;">
                                    * Target Toko Rp {{ number_format($numAmount, 0, ',', '.') }} dibagi {{ $countActiveEmps }} karyawan per cabang tempat bertugas.
                                    @if($flatBonus > 0)
                                        <br><strong style="color: #0369a1;">Est. Max Bonus: Rp {{ number_format($flatBonus / $countActiveEmps, 0, ',', '.') }} / orang</strong>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Skema 1: Bonus Per Pcs & Max Bonus Pcs --}}
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.85rem; margin-top: 0.25rem;">
                        <label style="font-size: 0.75rem; font-weight: 900; color: #0f172a; text-transform: uppercase; display: block; margin-bottom: 0.5rem;">📦 1. Bonus Per Pcs (Satuan) & Batas Maksimal</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label style="font-size: 0.68rem; font-weight: 800; color: #475569; display: block; margin-bottom: 0.25rem;">Bonus / Pcs (Rp)</label>
                                <input type="number" wire:model="outletBonusPerQty" min="0" required
                                       style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                            </div>
                            <div>
                                <label style="font-size: 0.68rem; font-weight: 800; color: #ef4444; display: block; margin-bottom: 0.25rem;">🔒 Max Bonus Pcs (Rp)</label>
                                <input type="number" wire:model="outletMaxBonusQtyAmount" min="0" placeholder="0 = tanpa batas" required
                                       style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                            </div>
                        </div>
                    </div>

                    {{-- Skema 2: Bonus Nominal % & Max Bonus Nominal --}}
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.85rem;">
                        <label style="font-size: 0.75rem; font-weight: 900; color: #0f172a; text-transform: uppercase; display: block; margin-bottom: 0.5rem;">💰 2. Bonus Nominal (%) & Batas Maksimal</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label style="font-size: 0.68rem; font-weight: 800; color: #475569; display: block; margin-bottom: 0.25rem;">Bonus Omset (%)</label>
                                <input type="number" step="0.01" wire:model="outletBonusPctAmount" min="0" required
                                       style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                            </div>
                            <div>
                                <label style="font-size: 0.68rem; font-weight: 800; color: #ef4444; display: block; margin-bottom: 0.25rem;">🔒 Max Bonus Nominal (Rp)</label>
                                <input type="number" wire:model="outletMaxBonusPctAmount" min="0" placeholder="0 = tanpa batas" required
                                       style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                        <button type="button" wire:click="$set('showOutletProductModal', false)"
                                style="flex: 1; background: #f1f5f9; color: #475569; border: none; padding: 0.55rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer;">
                            Batal
                        </button>
                        <button type="submit"
                                style="flex: 2; background: #10b981; color: white; border: none; padding: 0.55rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer;">
                            Simpan Target
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

