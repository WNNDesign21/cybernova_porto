<div
    style="background: white; border-radius: 28px; border: 1px solid #f1f5f9; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.01);">
    <div
        style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h3 style="font-size: 1.1rem; font-weight: 800; margin: 0; color: #0f172a;">⚙️ Pengaturan Target KPI Produk
            </h3>
            <p style="color: #64748b; font-size: 0.8rem; margin-top: 0.15rem;">Kelola target item produk IPOS, filter
                kata kunci, dan target nominal bulanan per karyawan.</p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button wire:click="exportProductTargetsData"
                style="background: #10b981; color: white; border: none; padding: 0.55rem 0.85rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                📊 Download Data KPI (Excel)
            </button>
            <button wire:click="downloadProductTargetTemplate"
                style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 0.55rem 0.85rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                📥 Unduh Template Excel
            </button>
            <button wire:click="openImportKpiModal"
                style="background: #0284c7; color: white; border: none; padding: 0.55rem 0.85rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                onmouseover="this.style.background='#0369a1'" onmouseout="this.style.background='#0284c7'">
                📤 Import Target KPI
            </button>
            <button wire:click="openAddTargetModal"
                style="background: #3b82f6; color: white; border: none; padding: 0.55rem 1rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                ➕ Tambah Target Produk
            </button>
        </div>
    </div>

    {{-- Filter & Search Panel untuk Pengaturan Target --}}
    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1.25rem; align-items: center;">
        <div style="position: relative; flex: 1; min-width: 260px;">
            <span
                style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); font-size: 0.85rem; color: #94a3b8;">🔍</span>
            <input type="text" wire:model.live.debounce.300ms="searchTarget"
                placeholder="Cari target atau kata kunci produk..."
                style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem 0.55rem 2.25rem; font-size: 0.8rem; font-weight: 600; color: #334155; outline: none; background: #f8fafc; transition: all 0.15s;"
                onfocus="this.style.border='1px solid #3b82f6';this.style.background='white';"
                onblur="this.style.border='1px solid #e2e8f0';this.style.background='#f8fafc';">
        </div>
        <div
            style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.5rem 0.75rem;">
            <span style="font-size: 0.75rem; color: #64748b; font-weight: 800;">Periode:</span>
            <select wire:model.live="filterTargetMonth"
                style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                @for($i = 1; $i <= 12; $i++)
                    <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <select wire:model.live="filterTargetYear"
                style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                @for($i = now()->year; $i >= now()->year - 5; $i--)
                    <option value="{{ $i }}">{{ $i }}</option>
                @endfor
            </select>
        </div>
    </div>

    <div
        style="overflow-x: auto; border-radius: 16px; border: 1px solid #f1f5f9; background: white; margin-bottom: 1.5rem;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
            <thead>
                <tr
                    style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                    <th style="padding: 1rem 1.25rem;">Nama Target</th>
                    <th style="padding: 1rem 1.25rem;">Lingkup Target</th>
                    <th style="padding: 1rem 1.25rem;">Kata Kunci Produk (IPOS)</th>
                    <th style="padding: 1rem 1.25rem; text-align: right;">Target Qty</th>
                    <th style="padding: 1rem 1.25rem; text-align: right;">Target Nominal</th>
                    <th style="padding: 1rem 1.25rem; text-align: center;">Bulan Periode</th>
                    <th style="padding: 1rem 1.25rem;">Skema Cashback</th>
                    <th style="padding: 1rem 1.25rem; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody style="font-weight: 600; color: #334155;">
                @forelse($settingProductTargets as $pt)
                    <tr style="border-bottom: 1px solid #f8fafc; transition: all 0.15s;" class="hover-row">
                        <td style="padding: 0.85rem 1.25rem; font-weight: 800; color: #0f172a;">{{ $pt->target_name }}</td>
                        <td style="padding: 0.85rem 1.25rem;">
                            @php
                                $otIds = is_array($pt->outlets_json) ? $pt->outlets_json : ($pt->scope_outlet_id ? [$pt->scope_outlet_id] : []);
                                $posIds = is_array($pt->positions_json) ? $pt->positions_json : ($pt->scope_position_id ? [$pt->scope_position_id] : []);
                                $empIds = is_array($pt->employees_json) ? $pt->employees_json : ($pt->scope_employee_id ? [$pt->scope_employee_id] : []);

                                $otCodes = !empty($otIds) ? $outlets->whereIn('id', array_map('intval', $otIds))->pluck('code')->implode(', ') : null;
                                $posTitles = !empty($posIds) ? $positions->whereIn('id', array_map('intval', $posIds))->pluck('title')->implode(', ') : null;
                                $empNames = !empty($empIds) ? $employees->whereIn('id', array_map('intval', $empIds))->pluck('employee_code')->implode(', ') : null;
                            @endphp

                            @if(empty($otCodes) && empty($posTitles) && empty($empNames))
                                <span style="background: #f8fafc; color: #64748b; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #e2e8f0; text-transform: uppercase;">Global</span>
                            @else
                                @if(!empty($otCodes))
                                    <span style="background: #fff7ed; color: #c2410c; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #ffedd5; display: inline-block; margin-bottom: 0.15rem;">Cabang: {{ $otCodes }}</span>
                                @endif
                                @if(!empty($posTitles))
                                    <span style="background: #f0fdf4; color: #166534; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #bbf7d0; display: inline-block; margin-bottom: 0.15rem;">Jabatan: {{ $posTitles }}</span>
                                @endif
                                @if(!empty($empNames))
                                    <span style="background: #fdf2f8; color: #be185d; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #fce7f3; display: inline-block; margin-bottom: 0.15rem;">Staf: {{ $empNames }}</span>
                                @endif
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.25rem;">
                            @foreach(explode(',', $pt->product_keywords) as $kw)
                                <span
                                    style="background: #f1f5f9; color: #475569; font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 6px; margin-right: 0.25rem; display: inline-block; margin-bottom: 0.25rem;">
                                    {{ trim($kw) }}
                                </span>
                            @endforeach
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #059669;">
                            {{ number_format($pt->target_qty, 0, ',', '.') }} pcs</td>
                        <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #2563eb;">Rp
                            {{ number_format($pt->target_amount, 0, ',', '.') }}</td>
                        <td style="padding: 0.85rem 1.25rem; text-align: center;">
                            <span
                                style="background: #eff6ff; color: #1d4ed8; font-size: 0.7rem; font-weight: 800; padding: 0.25rem 0.6rem; border-radius: 8px;">
                                {{ \Carbon\Carbon::parse($pt->period_month . '-01')->translatedFormat('F Y') }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.25rem;">
                            @if(($pt->cashback_type ?? 'none') === 'none')
                                <span style="color: #94a3b8; font-size: 0.7rem;">Tidak ada cashback</span>
                            @elseif($pt->cashback_type === 'flat_per_qty')
                                <div style="font-size: 0.72rem; color: #0f172a;">
                                    <strong>Rp {{ number_format($pt->cashback_flat_value, 0, ',', '.') }}</strong> / pcs
                                    @if($pt->cashback_limit > 0)
                                        <div style="font-size: 0.62rem; color: #ef4444; font-weight: 700; margin-top: 0.1rem;">Max:
                                            Rp {{ number_format($pt->cashback_limit, 0, ',', '.') }}</div>
                                    @endif
                                </div>
                            @elseif($pt->cashback_type === 'pct_of_amount')
                                <div style="font-size: 0.72rem; color: #0f172a;">
                                    <strong>{{ (float) $pt->cashback_pct_value }}%</strong> dari penjualan
                                    @if($pt->cashback_limit > 0)
                                        <div style="font-size: 0.62rem; color: #ef4444; font-weight: 700; margin-top: 0.1rem;">Max:
                                            Rp {{ number_format($pt->cashback_limit, 0, ',', '.') }}</div>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td
                            style="padding: 0.85rem 1.25rem; text-align: center; display: flex; gap: 0.5rem; justify-content: center; align-items: center;">
                            <button wire:click="editProductTarget({{ $pt->id }})"
                                style="background: #f59e0b; color: white; border: none; padding: 0.35rem 0.7rem; border-radius: 8px; font-size: 0.7rem; font-weight: 800; cursor: pointer; transition: all 0.2s;">
                                Edit
                            </button>
                            <button wire:click="deleteProductTarget({{ $pt->id }})"
                                onclick="confirm('Apakah Anda yakin ingin menghapus target produk ini?') || event.stopImmediatePropagation()"
                                style="background: #ef4444; color: white; border: none; padding: 0.35rem 0.7rem; border-radius: 8px; font-size: 0.7rem; font-weight: 800; cursor: pointer; transition: all 0.2s;">
                                Hapus
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 3rem 1.25rem; text-align: center; color: #94a3b8;">
                            Belum ada target produk yang dikonfigurasi untuk bulan periode terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MODAL FORM --}}
    @if($showSettingModal)
        <div
            style="position: fixed; inset: 0; background: rgba(15,23,42,0.4); backdrop-filter: blur(4px); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
            <div style="background: white; border-radius: 28px; max-width: 850px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.15); border: 1px solid #f1f5f9; padding: 1.75rem; margin-top: auto; margin-bottom: auto;"
                class="animate-scale-up">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <h4 style="font-size: 1.15rem; font-weight: 900; margin: 0; color: #0f172a;">
                        {{ $isEditMode ? 'Edit Target & Cashback KPI' : 'Tambah Target & Cashback KPI' }}
                    </h4>
                    <button wire:click="closeSettingModal"
                        style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
                </div>

                <form wire:submit.prevent="saveProductTarget" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label
                            style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Nama
                            Target</label>
                        <input type="text" wire:model="settingTargetName" placeholder="Contoh: Voucher Indosat" required
                            style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                    </div>

                    {{-- Grid 2 Kolom: Multi Select Cabang & Multi Select Jabatan --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        {{-- Multi Select Dropdown Pilih Cabang/Outlet --}}
                        <div>
                            <label
                                style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">
                                Pilih Cabang / Outlet (Multi-Select)
                            </label>
                            <select wire:model="settingScopeOutletIds" multiple
                                style="width: 100%; height: 95px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.4rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                @foreach($outlets as $ot)
                                    <option value="{{ $ot->id }}">[{{ $ot->code }}] {{ $ot->name }}</option>
                                @endforeach
                            </select>
                            <span style="font-size: 0.65rem; color: #94a3b8;">* Kosongkan jika berlaku untuk semua
                                cabang.</span>
                        </div>

                        {{-- Multi Select Dropdown Pilih Jabatan / Role --}}
                        <div>
                            <label
                                style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">
                                Pilih Jabatan / Role (Multi-Select)
                            </label>
                            <select wire:model="settingScopePositionIds" multiple
                                style="width: 100%; height: 95px; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.4rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                @foreach($positions as $pos)
                                    <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                @endforeach
                            </select>
                            <span style="font-size: 0.65rem; color: #94a3b8;">* Kosongkan jika berlaku untuk semua
                                jabatan.</span>
                        </div>
                    </div>

                    {{-- Pilihan Sumber Data Target (IPOS Produk / Otomax / Tarik Tunai) --}}
                    <div>
                        <label
                            style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Pilihan
                            Sumber Data Target</label>
                        <select wire:model.live="settingDataSource"
                            style="width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 700; color: #0f172a; outline: none; background: white;">
                            <option value="ipos">🛒 IPOS Produk</option>
                            <option value="otomax">📱 Otomax</option>
                            <option value="tarik_tunai">💸 Tarik Tunai</option>
                        </select>
                    </div>

                    {{-- Tombol Utama: Cari & Pilih Barang --}}
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 14px; padding: 0.75rem 1rem;">
                        <div>
                            <span style="font-size: 0.8rem; font-weight: 800; color: #0f172a; display: block;">Katalog &
                                Pencarian Barang</span>
                            <span style="font-size: 0.72rem; color: #64748b;">Klik tombol di samping untuk membuka pop-up
                                pencarian barang berdasarkan Nama / Kode.</span>
                        </div>
                        <button type="button" wire:click="openProductSelectorModal"
                            style="background: #3b82f6; color: white; border: none; padding: 0.55rem 1.15rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                            onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                            🔍 Cari & Pilih Barang
                        </button>
                    </div>

                    {{-- Tabel Produk Terpilih (Kriteria Target) --}}
                    <div>
                        <label
                            style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.35rem;">Produk
                            Terpilih (Kriteria Target)</label>
                        <div style="border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; background: white;">
                            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.78rem;">
                                <thead>
                                    <tr
                                        style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 0.7rem; font-weight: 900; text-transform: uppercase;">
                                        <th style="padding: 0.6rem 0.85rem; width: 140px;">Kode Produk</th>
                                        <th style="padding: 0.6rem 0.85rem;">Nama Produk</th>
                                        <th style="padding: 0.6rem 0.85rem; width: 100px; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody style="font-weight: 600; color: #334155;">
                                    @forelse($selectedProductItems as $index => $item)
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="padding: 0.6rem 0.85rem; font-weight: 800; color: #3b82f6;">
                                                {{ $item['code'] ?? '-' }}
                                            </td>
                                            <td style="padding: 0.6rem 0.85rem; font-weight: 700; color: #0f172a;">
                                                {{ $item['name'] ?? '-' }}
                                            </td>
                                            <td style="padding: 0.6rem 0.85rem; text-align: center;">
                                                <button type="button" wire:click="removeSelectedProductItem({{ $index }})"
                                                    style="background: #fee2e2; color: #ef4444; border: none; padding: 0.3rem 0.6rem; border-radius: 8px; font-size: 0.7rem; font-weight: 800; cursor: pointer;">
                                                    🗑️ Hapus
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3"
                                                style="padding: 1.25rem; text-align: center; color: #94a3b8; font-size: 0.75rem;">
                                                Belum ada produk yang dipilih. Klik tombol <strong>🔍 Cari & Pilih
                                                    Barang</strong> di atas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <input type="hidden" wire:model="settingKeywords" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div>
                            <label
                                style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Target
                                Qty (pcs)</label>
                            <input type="number" wire:model.live="settingTargetQty" min="0" required
                                style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                        </div>
                        <div>
                            <label
                                style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Target
                                Rupiah (Rp)</label>
                            <input type="number" step="0.01" wire:model.live="settingTargetAmount" min="0" required
                                style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                        </div>
                    </div>

                    {{-- Live Simulator & Breakdown Transparansi Target --}}
                    @php
                        $selectedOutletIdsArr = array_filter(array_map('intval', (array) ($settingScopeOutletIds ?? [])));
                        $activeEmpQuery = \App\Models\Employee::where('is_active', true);
                        if ($settingScopeType === 'outlet' && !empty($selectedOutletIdsArr)) {
                            $activeEmpQuery->whereIn('outlet_id', $selectedOutletIdsArr);
                        }
                        $totalActiveEmps = max(1, $activeEmpQuery->count());
                        $totalOutlets = max(1, \App\Models\Outlet::count());

                        // Jika lingkup Global, pembagi per cabang dihitung rata-rata karyawan per cabang (sama persis dengan Halaman Utama Recap KPI)
                        if ($settingScopeType === 'global' || empty($selectedOutletIdsArr)) {
                            $countActiveEmps = max(1, (int) round($totalActiveEmps / $totalOutlets));
                            $scopeText = "Rata-rata ~{$countActiveEmps} Karyawan / Cabang";
                        } else {
                            $countActiveEmps = $totalActiveEmps;
                            $scopeText = "{$countActiveEmps} Karyawan Aktif Cabang Terpilih";
                        }

                        $numQty = (float) ($settingTargetQty ?? 0);
                        $numAmount = (float) ($settingTargetAmount ?? 0);
                        $flatBonus = (float) ($settingCashbackFlatValue ?? 0);
                        $pctBonus = (float) ($settingCashbackPctValue ?? 0);
                    @endphp

                    <div
                        style="background: linear-gradient(135deg, #f0fdf4, #ecfdf5); border: 1.5px solid #a7f3d0; border-radius: 16px; padding: 1rem; margin-top: 0.15rem;">
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span
                                style="font-size: 0.75rem; font-weight: 900; color: #065f46; text-transform: uppercase; tracking-wider: 0.05em;">⚡
                                Live Simulator & Breakdown Target</span>
                            <span
                                style="background: #10b981; color: white; font-size: 0.65rem; font-weight: 900; padding: 0.15rem 0.5rem; border-radius: 99px;">
                                👥 {{ $scopeText }}
                            </span>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.75rem;">
                            {{-- Target Qty Info --}}
                            <div
                                style="background: white; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem;">
                                <div
                                    style="font-size: 0.68rem; font-weight: 800; color: #059669; text-transform: uppercase;">
                                    🏷️ Target QTY (Personal)</div>
                                <div style="font-size: 0.95rem; font-weight: 900; color: #0f172a; margin-top: 0.1rem;">
                                    {{ number_format($numQty) }} pcs <span
                                        style="font-size: 0.65rem; font-weight: 700; color: #64748b;">/ orang</span>
                                </div>
                                <div style="font-size: 0.65rem; color: #475569; margin-top: 0.2rem; line-height: 1.2;">
                                    * Dibebankan murni per individu (TIDAK DIBAGI).
                                </div>
                            </div>

                            {{-- Target Nominal Info --}}
                            <div
                                style="background: white; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.65rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div
                                        style="font-size: 0.68rem; font-weight: 800; color: #0284c7; text-transform: uppercase;">
                                        🏬 Target Nominal (Cabang)</div>
                                    <button type="button" wire:click="openTargetDetailModal"
                                        style="background: #0284c7; color: white; border: none; padding: 0.15rem 0.45rem; border-radius: 6px; font-size: 0.6rem; font-weight: 900; cursor: pointer; transition: all 0.15s;"
                                        onmouseover="this.style.background='#0369a1'"
                                        onmouseout="this.style.background='#0284c7'">
                                        🔍 Rincian Per Cabang
                                    </button>
                                </div>
                                <div style="font-size: 0.95rem; font-weight: 900; color: #0f172a; margin-top: 0.1rem;">
                                    Rp
                                    {{ number_format($numAmount > 0 ? ($numAmount / $countActiveEmps) : 0, 0, ',', '.') }}
                                    <span style="font-size: 0.65rem; font-weight: 700; color: #64748b;">/ orang</span>
                                </div>
                                <div style="font-size: 0.65rem; color: #475569; margin-top: 0.2rem; line-height: 1.2;">
                                    * Target Toko Rp {{ number_format($numAmount, 0, ',', '.') }} dibagi
                                    {{ $countActiveEmps }} karyawan per cabang tempat bertugas.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label
                            style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">Bulan
                            Periode</label>
                        <input type="month" wire:model="settingPeriod" required
                            style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-weight: 600; outline: none; background: #f8fafc;">
                    </div>

                    {{-- Cashback Settings Section --}}
                    <div style="border-top: 1px dashed #e2e8f0; padding-top: 0.75rem; margin-top: 0.25rem;">
                        <label
                            style="font-size: 0.75rem; font-weight: 900; color: #0f172a; text-transform: uppercase; display: block; margin-bottom: 0.5rem; tracking-wider: 0.05em;">🎁
                            Insentif / Cashback Karyawan</label>

                        <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <label
                                style="font-size: 0.75rem; font-weight: 700; color: #334155; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                <input type="radio" wire:model.live="settingCashbackType" value="none"
                                    style="cursor: pointer;">
                                Tidak ada cashback
                            </label>
                            <label
                                style="font-size: 0.75rem; font-weight: 700; color: #334155; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                <input type="radio" wire:model.live="settingCashbackType" value="flat_per_qty"
                                    style="cursor: pointer;">
                                Nilai Rupiah per Pcs (Flat)
                            </label>
                            <label
                                style="font-size: 0.75rem; font-weight: 700; color: #334155; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                <input type="radio" wire:model.live="settingCashbackType" value="pct_of_amount"
                                    style="cursor: pointer;">
                                Persentase dari Uang Penjualan (%)
                            </label>
                        </div>

                        @if($settingCashbackType !== 'none')
                            <div
                                style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; background: #f8fafc; border: 1px solid #f1f5f9; padding: 0.75rem; border-radius: 12px; margin-bottom: 0.25rem;">
                                @if($settingCashbackType === 'flat_per_qty')
                                    <div>
                                        <label
                                            style="font-size: 0.68rem; font-weight: 800; color: #475569; display: block; margin-bottom: 0.25rem;">Rupiah
                                            per Pcs (Rp)</label>
                                        <input type="number" wire:model="settingCashbackFlatValue" min="0" required
                                            style="width: 100%; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                    </div>
                                @endif

                                @if($settingCashbackType === 'pct_of_amount')
                                    <div>
                                        <label
                                            style="font-size: 0.68rem; font-weight: 800; color: #475569; display: block; margin-bottom: 0.25rem;">Persentase
                                            (%)</label>
                                        <input type="number" step="0.01" wire:model="settingCashbackPctValue" min="0" required
                                            style="width: 100%; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                    </div>
                                @endif

                                <div>
                                    <label
                                        style="font-size: 0.68rem; font-weight: 800; color: #ef4444; display: block; margin-bottom: 0.25rem;">Batas
                                        Max Bonus (Rp)</label>
                                    <input type="number" wire:model="settingCashbackLimit" min="0" placeholder="0 = tanpa batas"
                                        required
                                        style="width: 100%; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.6rem; font-size: 0.78rem; font-weight: 600; outline: none; background: white;">
                                </div>
                            </div>
                        @endif
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.5rem;">
                        <button type="button" wire:click="closeSettingModal"
                            style="background: #f1f5f9; color: #475569; border: none; padding: 0.55rem 1.15rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer;">Batal</button>
                        <button type="submit"
                            style="background: #3b82f6; color: white; border: none; padding: 0.55rem 1.35rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer;">Simpan
                            Target</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL POP-UP KATALOG & PENCARIAN PRODUK --}}
    @if($showProductSelectorModal)
        <div
            style="position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(8px); z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 1.5rem; overflow-y: auto;">
            <div style="background: white; border-radius: 28px; max-width: 900px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid #e2e8f0; padding: 1.75rem; max-height: 85vh; display: flex; flex-direction: column;"
                class="animate-scale-up">

                {{-- Header Modal --}}
                <div
                    style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9; margin-bottom: 1rem;">
                    <div>
                        <h3 style="font-size: 1.15rem; font-weight: 900; color: #0f172a; margin: 0;">
                            🔍 Katalog & Pencarian Barang ({{ strtoupper($settingDataSource) }})
                        </h3>
                        <p style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem; font-weight: 600;">
                            Cari produk berdasarkan <strong>Nama Produk</strong> atau <strong>Kode Produk</strong>, lalu
                            klik tombol <strong>[+ Pilih]</strong>.
                        </p>
                    </div>
                    <button type="button" wire:click="closeProductSelectorModal"
                        style="background: #f1f5f9; border: none; border-radius: 99px; width: 2.25rem; height: 2.25rem; font-size: 1.25rem; font-weight: 800; cursor: pointer; color: #64748b;">&times;</button>
                </div>

                {{-- Search Bar Filter --}}
                <div style="margin-bottom: 1rem; position: relative;">
                    <span
                        style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); font-size: 0.9rem; color: #94a3b8;">🔍</span>
                    <input type="text" wire:model.live.debounce.300ms="productSelectorSearch"
                        placeholder="Ketik nama produk atau kode produk untuk memfilter..."
                        style="width: 100%; border: 2px solid #3b82f6; border-radius: 14px; padding: 0.75rem 0.85rem 0.75rem 2.5rem; font-size: 0.85rem; font-weight: 700; outline: none; background: #f8fafc; color: #0f172a;">
                </div>

                {{-- Tabel Katalog Produk --}}
                <div style="overflow-y: auto; flex: 1; border-radius: 16px; border: 1px solid #f1f5f9; background: white;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
                        <thead>
                            <tr
                                style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.72rem; font-weight: 900; text-transform: uppercase;">
                                <th style="padding: 0.85rem 1rem; width: 130px;">Kode Produk</th>
                                <th style="padding: 0.85rem 1rem;">Nama Produk</th>
                                <th style="padding: 0.85rem 1rem; width: 120px;">Jenis</th>
                                <th style="padding: 0.85rem 1rem; width: 160px;">Kategori / Merek</th>
                                <th style="padding: 0.85rem 1rem; width: 100px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody style="font-weight: 600; color: #334155;">
                            @php
                                $searchQuery = trim($productSelectorSearch);
                                $source = $settingDataSource ?? 'ipos';

                                $catalogs = \App\Models\ProductCatalog::query()
                                    ->when($source === 'ipos', function ($q) {
                                        $q->where(function ($sub) {
                                            $sub->where('source_type', 'ipos')
                                                ->orWhereNull('source_type')
                                                ->orWhere('source_type', '');
                                        });
                                    })
                                    ->when($source === 'otomax', function ($q) {
                                        $q->where(function ($sub) {
                                            $sub->where('source_type', 'otomax')
                                                ->orWhere('item_name', 'like', '%otomax%')
                                                ->orWhere('item_name', 'like', '%pulsa%')
                                                ->orWhere('category', 'like', '%otomax%')
                                                ->orWhere('category', 'like', '%pulsa%');
                                        });
                                    })
                                    ->when($source === 'tarik_tunai', function ($q) {
                                        $q->where(function ($sub) {
                                            $sub->where('source_type', 'tarik_tunai')
                                                ->orWhere('item_name', 'like', '%tarik%')
                                                ->orWhere('item_name', 'like', '%tunai%')
                                                ->orWhere('category', 'like', '%tarik%');
                                        });
                                    })
                                    ->when($searchQuery !== '', function ($q) use ($searchQuery) {
                                        $q->where(function ($sub) use ($searchQuery) {
                                            $sub->where('item_name', 'like', '%' . $searchQuery . '%')
                                                ->orWhere('item_code', 'like', '%' . $searchQuery . '%')
                                                ->orWhere('category', 'like', '%' . $searchQuery . '%');
                                        });
                                    })
                                    ->orderBy('item_name', 'asc')
                                    ->limit(30)
                                    ->get();
                            @endphp

                            @forelse($catalogs as $p)
                                <tr style="border-bottom: 1px solid #f8fafc; transition: background 0.15s;"
                                    onmouseover="this.style.background='#f1f5f9'"
                                    onmouseout="this.style.background='transparent'">
                                    <td style="padding: 0.75rem 1rem; font-weight: 800; color: #3b82f6;">
                                        {{ $p->item_code }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0f172a;">
                                        {{ $p->item_name }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem; color: #64748b; font-size: 0.75rem;">
                                        {{ $p->item_type ?? 'Produk' }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem; color: #64748b; font-size: 0.75rem;">
                                        {{ $p->category ?? '-' }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem; text-align: center;">
                                        <button type="button"
                                            wire:click="chooseProductItem('{{ addslashes($p->item_code) }}', '{{ addslashes($p->item_name) }}', '{{ addslashes($p->item_type ?? 'Produk') }}', '{{ addslashes($p->category ?? '-') }}')"
                                            style="background: #10b981; color: white; border: none; padding: 0.45rem 0.85rem; border-radius: 10px; font-size: 0.75rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;">
                                            ➕ Pilih
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        style="padding: 2rem; text-align: center; color: #94a3b8; font-size: 0.8rem;">
                                        Tidak ada produk yang cocok dengan pencarian
                                        <strong>"{{ $productSelectorSearch }}"</strong>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Footer Modal --}}
                <div style="display: flex; justify-content: flex-end; margin-top: 1.25rem;">
                    <button type="button" wire:click="closeProductSelectorModal"
                        style="background: #0f172a; color: white; border: none; padding: 0.6rem 1.5rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer;">
                        Tutup Katalog
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>