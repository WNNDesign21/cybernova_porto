<div style="background: white; border-radius: 28px; border: 1px solid #f1f5f9; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.01);">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <div>
            <h3 style="font-size: 1.1rem; font-weight: 800; margin: 0; color: #0f172a;">Ringkasan Target Periode ({{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }})</h3>
            <p style="color: #64748b; font-size: 0.8rem; margin-top: 0.15rem;">Akumulasi target nominal dan penjualan riil seluruh karyawan.</p>
        </div>
        <div class="flex items-center gap-3 flex-wrap w-full sm:w-auto">
            {{-- Unduh Excel --}}
            <button wire:click="downloadExcel" 
                    style="background: #059669; color: white; border: none; padding: 0.55rem 1rem; border-radius: 12px; font-size: 0.78rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">
                <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Unduh Excel</span>
            </button>

            {{-- Limit Select --}}
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-size: 0.7rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Tampilkan</label>
                <select wire:model.live="perPage" 
                        style="background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.78rem; font-weight: 800; color: #334155; padding: 0.5rem 1.5rem 0.5rem 0.75rem; border-radius: 12px; cursor: pointer; outline: none;">
                    <option value="10">10 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="100">100 Baris</option>
                    <option value="200">200 Baris</option>
                    <option value="500">500 Baris</option>
                    <option value="1000">1000 Baris</option>
                </select>
            </div>

            {{-- Fitur Cari --}}
            <div class="relative w-full sm:w-[260px]">
                <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.95rem;">🔍</span>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama karyawan / cabang..."
                       style="width: 100%; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem 0.55rem 2.25rem; font-size: 0.8rem; font-weight: 600; color: #334155; outline: none; background: #f8fafc; transition: all 0.15s;"
                       onfocus="this.style.border='1px solid #3b82f6';this.style.background='white';this.style.boxShadow='0 0 0 3px rgba(59,130,246,0.1)'"
                       onblur="this.style.border='1px solid #e2e8f0';this.style.background='#f8fafc';this.style.boxShadow='none'">
            </div>
        </div>
    </div>

    <div style="position: relative; overflow-x: auto; border-radius: 16px; border: 1px solid #f1f5f9; background: white; margin-bottom: 1.5rem;">
        {{-- Local Inline Loading Overlay (Terhubung ke setTargetType & filter lainnya) --}}
        <div wire:loading.flex wire:target="setTargetType, targetType, period, selectedYear, filterFromMonth, filterToMonth, filterFromYear, filterToYear, filterFromDate, filterToDate, selectedOutletId, selectedPositionId, search, page, perPage, previousPage, nextPage, setPage, sortBy" 
             style="position: absolute; inset: 0; background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(3px); z-index: 50; align-items: center; justify-content: center; border-radius: 16px;">
            <div style="background: white; padding: 0.85rem 1.5rem; border-radius: 14px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 0.75rem; color: #3b82f6; font-weight: 800; font-size: 0.85rem;">
                <svg style="animation: spin 1s linear infinite; width: 1.35rem; height: 1.35rem;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>⚡ Memuat data KPI...</span>
            </div>
        </div>
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                    <th wire:click="sortBy('name')" style="padding: 1rem 1.25rem; cursor: pointer; user-select: none;">
                        Karyawan {!! $sortField === 'name' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                    </th>
                    <th wire:click="sortBy('outlet')" style="padding: 1rem 1.25rem; cursor: pointer; user-select: none;" class="hidden md:table-cell">
                        Cabang Utama {!! $sortField === 'outlet' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                    </th>
                    <th style="padding: 1rem 1.25rem; user-select: none;" class="hidden md:table-cell">
                        Cabang Penjualan (Kontribusi)
                    </th>
                    {{-- QTY Columns (Hanya dirender jika melihat produk target dinamis) --}}
                    @if(!in_array($targetType, ['all', 'otomax', 'ipos', 'tarik_tunai', 'wook', 'anti_gores'], true))
                        <th wire:click="sortBy('total_kpi_qty')" style="padding: 1rem 1.25rem; text-align: right; cursor: pointer; user-select: none;" class="hidden lg:table-cell">
                            Target Qty {!! $sortField === 'total_kpi_qty' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                        </th>
                        <th wire:click="sortBy('total_sales_qty')" style="padding: 1rem 1.25rem; text-align: right; cursor: pointer; user-select: none;" class="hidden lg:table-cell">
                            Realisasi Qty {!! $sortField === 'total_sales_qty' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                        </th>
                        <th wire:click="sortBy('result_qty_diff')" style="padding: 1rem 1.25rem; text-align: right; cursor: pointer; user-select: none;" class="hidden lg:table-cell">
                            Selisih Qty {!! $sortField === 'result_qty_diff' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                        </th>
                    @endif
                    {{-- Nominal Columns --}}
                    <th wire:click="sortBy('total_kpi')" style="padding: 1rem 1.25rem; text-align: right; cursor: pointer; user-select: none;" class="hidden sm:table-cell">
                        Target KPI {!! $sortField === 'total_kpi' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                    </th>
                    <th wire:click="sortBy('total_sales')" style="padding: 1rem 1.25rem; text-align: right; cursor: pointer; user-select: none;">
                        Penjualan {!! $sortField === 'total_sales' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                    </th>
                    <th wire:click="sortBy('achievement_pct')" style="padding: 1rem 1.25rem; text-align: center; cursor: pointer; user-select: none;">
                        Capai (%) {!! $sortField === 'achievement_pct' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                    </th>
                    @if(str_starts_with($targetType, 'pt_'))
                        <th style="padding: 1rem 1.25rem; text-align: right;">Estimasi Cashback</th>
                    @endif
                    <th wire:click="sortBy('result_diff')" style="padding: 1rem 1.25rem; text-align: right; cursor: pointer; user-select: none;" class="hidden sm:table-cell">
                        Hasil {!! $sortField === 'result_diff' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' !!}
                    </th>
                    <th style="padding: 1rem 1.25rem; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody style="font-weight: 600; color: #334155;">
                @forelse($recapData as $row)
                    @php
                        $photoUrl = $row['employee']->user->profile_photo_path 
                            ? \Storage::url($row['employee']->user->profile_photo_path) 
                            : 'https://ui-avatars.com/api/?name=' . urlencode($row['employee']->user->name) . '&background=e0e7ff&color=4338ca&bold=true';
                    @endphp
                    <tr style="border-bottom: 1px solid #f8fafc; transition: all 0.15s; {{ $selectedEmployeeId == $row['employee']->id ? 'background: #f8fafc;' : '' }}" 
                        class="hover-row"
                        wire:key="emp-row-{{ $row['employee']->id }}">
                        <td style="padding: 0.85rem 1.25rem; display: flex; align-items: center; gap: 0.75rem;">
                            <img src="{{ $photoUrl }}" alt="{{ $row['employee']->user->name }}" style="width: 2.25rem; height: 2.25rem; border-radius: 12px; object-fit: cover; border: 2px solid #f1f5f9;">
                            <div>
                                <div style="font-weight: 800; color: #0f172a;">{{ $row['employee']->user->name }}</div>
                                <div style="font-size: 0.7rem; color: #94a3b8; font-weight: 700;">{{ $row['employee']->employee_code }}</div>
                            </div>
                        </td>
                        <td style="padding: 0.85rem 1.25rem;" class="hidden md:table-cell">
                            <span style="background: #eff6ff; color: #1d4ed8; font-size: 0.7rem; font-weight: 800; padding: 0.25rem 0.6rem; border-radius: 8px; border: 1px solid #dbeafe;">
                                {{ $row['outlet_code'] }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.25rem;" class="hidden md:table-cell">
                            @php
                                $empId = $row['employee']->id;
                                $contribOutlets = $employeeOutletsMap[$empId] ?? [];
                            @endphp
                            @if(!empty($contribOutlets))
                                <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                    @foreach($contribOutlets as $cOt)
                                        <span style="background: #f0fdf4; color: #166534; font-size: 0.68rem; font-weight: 800; padding: 0.2rem 0.55rem; border-radius: 6px; border: 1px solid #bbf7d0;">
                                            {{ $cOt }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;">-</span>
                            @endif
                        </td>
                        {{-- Qty Cells (Hanya dirender jika melihat produk target dinamis) --}}
                        @if(!in_array($targetType, ['all', 'otomax', 'ipos', 'tarik_tunai', 'wook', 'anti_gores'], true))
                            <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #475569;" class="hidden lg:table-cell">
                                {{ number_format($row['total_kpi_qty'], 0, ',', '.') }} pcs
                            </td>
                            <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #0f172a;" class="hidden lg:table-cell">
                                {{ $row['total_sales_qty'] > 0 ? number_format($row['total_sales_qty'], 0, ',', '.') : '-' }}
                            </td>
                            <td style="padding: 0.85rem 1.25rem; text-align: right;" class="hidden lg:table-cell">
                                @if($row['total_kpi_qty'] > 0 || $row['total_sales_qty'] > 0)
                                    @php $qtyDiff = $row['result_qty_diff'] ?? ($row['total_sales_qty'] - $row['total_kpi_qty']); @endphp
                                    @if($qtyDiff >= 0)
                                        <span style="color: #059669; font-weight: 800;">
                                            +{{ number_format($qtyDiff, 0, ',', '.') }} pcs
                                        </span>
                                    @else
                                        <span style="color: #ef4444; font-weight: 800;">
                                            {{ number_format($qtyDiff, 0, ',', '.') }} pcs
                                        </span>
                                    @endif
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                        @endif
                        {{-- Nominal Cells --}}
                        <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #475569;" class="hidden sm:table-cell">
                            Rp {{ number_format($row['total_kpi'], 0, ',', '.') }}
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #0f172a;">
                            Rp {{ number_format($row['total_sales'], 0, ',', '.') }}
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: center;">
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                                <span style="font-weight: 800; color: {{ $row['achievement_pct'] >= 100 ? '#10b981' : ($row['achievement_pct'] >= 75 ? '#f59e0b' : '#ef4444') }};">
                                    {{ number_format($row['achievement_pct'], 1, ',', '.') }}%
                                </span>
                                <div style="width: 70px; background-color: #f1f5f9; height: 5px; border-radius: 9999px; overflow: hidden;">
                                    <div style="background-color: {{ $row['achievement_pct'] >= 100 ? '#10b981' : ($row['achievement_pct'] >= 75 ? '#f59e0b' : '#ef4444') }}; width: {{ min($row['achievement_pct'], 100) }}%; height: 100%; border-radius: 9999px;"></div>
                                </div>
                            </div>
                        </td>
                        {{-- Cell Estimasi Cashback --}}
                        @if(str_starts_with($targetType, 'pt_'))
                            <td style="padding: 0.85rem 1.25rem; text-align: right;">
                                @if(isset($row['estimated_cashback']) && $row['estimated_cashback'] > 0)
                                    <span style="background: #d1fae5; color: #065f46; font-size: 0.72rem; font-weight: 900; padding: 0.25rem 0.5rem; border-radius: 8px; border: 1px solid #a7f3d0;">
                                        Rp {{ number_format($row['estimated_cashback'], 0, ',', '.') }}
                                    </span>
                                @else
                                    <span style="color: #94a3b8; font-size: 0.72rem;">Rp 0</span>
                                @endif
                            </td>
                        @endif
                        <td style="padding: 0.85rem 1.25rem; text-align: right;" class="hidden sm:table-cell">
                            @if($row['result_diff'] >= 0)
                                <span style="color: #059669; font-weight: 800;">
                                    +Rp {{ number_format($row['result_diff'], 0, ',', '.') }}
                                </span>
                            @else
                                <span style="color: #dc2626; font-weight: 800;">
                                    -Rp {{ number_format(abs($row['result_diff']), 0, ',', '.') }}
                                </span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.25rem; text-align: center;">
                            <button wire:click="selectEmployee({{ $row['employee']->id }})" 
                                    style="background: #0f172a; color: white; border: none; padding: 0.5rem 1rem; border-radius: 10px; font-size: 0.75rem; font-weight: 800; cursor: pointer; transition: all 0.2s;"
                                    onmouseover="this.style.background='#1e293b'" onmouseout="this.style.background='#0f172a'">
                                Lihat Rincian
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="padding: 3rem; text-align: center; color: #94a3b8; font-weight: 700;">
                            Tidak ada data karyawan ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Custom Premium Pagination Controls --}}
    @if($totalPages > 1)
    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; flex-wrap: wrap; gap: 0.75rem;">
        <div style="font-size: 0.78rem; font-weight: 700; color: #64748b;">
            Menampilkan data <span style="color: #0f172a;">{{ min(($page - 1) * $perPage + 1, $totalItems) }}</span> - <span style="color: #0f172a;">{{ min($page * $perPage, $totalItems) }}</span> dari total <span style="color: #0f172a;">{{ $totalItems }}</span> entries.
        </div>
        <div style="display: flex; align-items: center; gap: 0.25rem;">
            {{-- Previous Button --}}
            <button wire:click="previousPage" 
                    {{ $page === 1 ? 'disabled' : '' }}
                    style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.85rem; font-size: 0.75rem; font-weight: 800; background: {{ $page === 1 ? '#f8fafc' : 'white' }}; color: {{ $page === 1 ? '#cbd5e1' : '#475569' }}; cursor: {{ $page === 1 ? 'not-allowed' : 'pointer' }}; transition: all 0.15s;">
                Sebelumnya
            </button>

            {{-- Page Numbers --}}
            @foreach(range(1, $totalPages) as $p)
                <button wire:click="setPage({{ $p }})"
                        style="border: 1px solid {{ $page === $p ? '#0f172a' : '#e2e8f0' }}; border-radius: 10px; min-width: 2.25rem; height: 2.25rem; font-size: 0.78rem; font-weight: 800; background: {{ $page === $p ? '#0f172a' : 'white' }}; color: {{ $page === $p ? 'white' : '#475569' }}; cursor: pointer; transition: all 0.15s;">
                    {{ $p }}
                </button>
            @endforeach

            {{-- Next Button --}}
            <button wire:click="nextPage({{ $totalPages }})" 
                    {{ $page === $totalPages ? 'disabled' : '' }}
                    style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.85rem; font-size: 0.75rem; font-weight: 800; background: {{ $page === $totalPages ? '#f8fafc' : 'white' }}; color: {{ $page === $totalPages ? '#cbd5e1' : '#475569' }}; cursor: {{ $page === $totalPages ? 'not-allowed' : 'pointer' }}; transition: all 0.15s;">
                Selanjutnya
            </button>
        </div>
    </div>
    @endif
</div>
