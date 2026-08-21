<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    {{-- ─── Header ─────────────────────────────────────────────────── --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:800;margin:0;color:#0f172a;">Rekapitulasi Stock Opname Harian</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Ringkasan dan pemantauan status laporan kas harian dari seluruh cabang.</p>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem;">
            {{-- Toggle View Mode --}}
            <div style="background:#f1f5f9;padding:0.25rem;border-radius:12px;display:flex;align-items:center;gap:0.25rem;border:1px solid #e2e8f0;">
                <button wire:click="$set('viewMode', 'grid')"
                    style="padding:0.45rem 0.85rem;border-radius:9px;border:none;font-size:0.8rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:0.4rem;transition:all 0.2s;{{ $viewMode === 'grid' ? 'background:#ffffff;color:#0f172a;box-shadow:0 1px 3px rgba(0,0,0,0.1);' : 'background:transparent;color:#64748b;' }}">
                    <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    Grid
                </button>
                <button wire:click="$set('viewMode', 'table')"
                    style="padding:0.45rem 0.85rem;border-radius:9px;border:none;font-size:0.8rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:0.4rem;transition:all 0.2s;{{ $viewMode === 'table' ? 'background:#ffffff;color:#0f172a;box-shadow:0 1px 3px rgba(0,0,0,0.1);' : 'background:transparent;color:#64748b;' }}">
                    <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    Tabel
                </button>
            </div>

            <button wire:click="exportExcel"
                style="background:#ffffff;color:#475569;border:1px solid #cbd5e1;padding:0.65rem 1.25rem;border-radius:12px;font-weight:700;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);"
                onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='#ffffff'">
                <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Excel
            </button>
        </div>
    </div>

    {{-- ─── Flash --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #10b981;">✓ {{ session('success') }}</div>
    @endif
    @if(session()->has('error'))
        <div style="background:#fef2f2;color:#991b1b;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #ef4444;">⚠ {{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div style="background:#fef2f2;color:#991b1b;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-size:0.8rem;border:1px solid #fca5a5;">
            @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    {{-- ─── Stats Cards ─────────────────────────────────────────────── --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:1rem;margin-bottom:2rem;">
        @foreach([
            ['Semua Laporan', $stats['pending'] + $stats['flagged'] + $stats['reviewed'] + $stats['resolved'], '#0f172a', '#f8fafc'],
            ['Dalam Pengajuan', $stats['pending'], '#f59e0b', '#fffbeb'],
            ['Perlu Revisi', $stats['flagged'], '#ef4444', '#fef2f2'],
            ['Sudah Ditinjau / Selesai', $stats['reviewed'] + $stats['resolved'], '#10b981', '#ecfdf5'],
            ['Total Negatif', $stats['deficit'], '#8b5cf6', '#f5f3ff'],
        ] as [$label, $count, $color, $bg])
        <div style="background:{{ $bg }};border:1px solid {{ $color }}30;border-radius:14px;padding:1.1rem 1.25rem;cursor:pointer;" wire:click="$set('filterStatus', '{{ strtolower($label === 'Total Negatif' ? '' : ($label === 'Semua Laporan' ? '' : ($label === 'Dalam Pengajuan' ? 'pending' : ($label === 'Perlu Revisi' ? 'flagged' : 'reviewed')))) }}')">
            <div style="font-size:1.5rem;font-weight:900;color:{{ $color }};">{{ number_format($count) }}</div>
            <div style="font-size:0.72rem;font-weight:700;color:#64748b;margin-top:0.2rem;">{{ $label }}</div>
        </div>
        @endforeach
    </div>

    {{-- ─── Filters ─────────────────────────────────────────────────── --}}
    <div style="background:white;border:1px solid #e2e8f0;border-radius:14px;padding:1.25rem;margin-bottom:1.5rem;display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
        <div style="flex:1;min-width:160px;">
            <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:0.35rem;">Outlet / Cabang</label>
            <select wire:model.live="filterOutlet" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.6rem 0.8rem;border-radius:8px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;">
                <option value="">Semua Cabang</option>
                @foreach($outlets as $outlet)
                    <option value="{{ $outlet->id }}">{{ $outlet->code }} - {{ $outlet->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:1;min-width:140px;">
            <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:0.35rem;">Bulan</label>
            <input type="month" wire:model.live="filterMonth" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.6rem 0.8rem;border-radius:8px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
        </div>
        <div style="flex:1;min-width:140px;">
            <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:0.35rem;">Tanggal Spesifik</label>
            <input type="date" wire:model.live="filterDate" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.6rem 0.8rem;border-radius:8px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
        </div>
        <div style="flex:1;min-width:140px;">
            <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:0.35rem;">Status</label>
            <select wire:model.live="filterStatus" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.6rem 0.8rem;border-radius:8px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;">
                <option value="">Semua Status</option>
                <option value="pending">Menunggu Tinjauan</option>
                <option value="reviewed">Sudah Ditinjau</option>
                <option value="flagged">Perlu Tindak Lanjut</option>
                <option value="resolved">Selesai</option>
            </select>
        </div>
        <button wire:click="$set('filterOutlet','');$set('filterDate','');$set('filterMonth','');$set('filterStatus','pending')"
            style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.6rem 1rem;border-radius:8px;font-weight:700;font-size:0.8rem;cursor:pointer;white-space:nowrap;">
            Reset
        </button>
    </div>

    {{-- ─── Reports Display (Grid vs Table) ────────────────────────── --}}
    @if($viewMode === 'grid')
        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:1.25rem;margin-bottom:1.5rem;">
            @forelse($reports as $report)
                @php
                    $hasilVal = (float)($report->hasil ?? 0);
                    $hasilColor = $hasilVal < 0 ? '#ef4444' : ($hasilVal > 0 ? '#10b981' : '#64748b');
                    $statusColors = ['pending'=>'#d97706','reviewed'=>'#059669','flagged'=>'#dc2626','resolved'=>'#2563eb'];
                    $statusBg    = ['pending'=>'#fffbeb','reviewed'=>'#ecfdf5','flagged'=>'#fef2f2','resolved'=>'#eff6ff'];
                    $statusBorder= ['pending'=>'#fde68a','reviewed'=>'#a7f3d0','flagged'=>'#fecaca','resolved'=>'#bfdbfe'];
                    $sColor = $statusColors[$report->status] ?? '#64748b';
                    $sBg    = $statusBg[$report->status] ?? '#f8fafc';
                    $sBorder = $statusBorder[$report->status] ?? '#e2e8f0';
                    $cardBg = $hasilVal < -500000 ? '#fff5f5' : '#ffffff';
                    $cardBorder = $hasilVal < -500000 ? '#fca5a5' : '#e2e8f0';
                @endphp
                <div style="background:{{ $cardBg }};border:1px solid {{ $cardBorder }};border-radius:16px;padding:1.25rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 2px 4px rgba(0,0,0,0.02);transition:all 0.2s;"
                     onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 16px rgba(0,0,0,0.06)';"
                     onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 2px 4px rgba(0,0,0,0.02)';">
                    
                    <div>
                        {{-- Card Header: Badges --}}
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;gap:0.5rem;">
                            <span style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.2rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:50%;">
                                {{ $report->outlet?->code ?? 'N/A' }}
                            </span>
                            <span style="background:{{ $sBg }};color:{{ $sColor }};border:1px solid {{ $sBorder }};padding:0.2rem 0.55rem;border-radius:6px;font-size:0.68rem;font-weight:800;">
                                {{ $report->status_label }}
                            </span>
                        </div>

                        {{-- Main Info: Karyawan & Tanggal --}}
                        <div style="margin-bottom:1rem;">
                            <div style="font-weight:800;font-size:0.95rem;color:#0f172a;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $report->employee?->user?->name }}">
                                {{ $report->employee?->user?->name ?? 'Karyawan Tidak Diketahui' }}
                            </div>
                            <div style="display:flex;align-items:center;gap:0.4rem;margin-top:0.3rem;color:#64748b;font-size:0.75rem;font-weight:600;">
                                <svg style="width:0.85rem;height:0.85rem;color:#94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                {{ $report->work_date->format('d/m/Y') }}
                                @if($report->outlet?->name)
                                    <span style="color:#cbd5e1;">•</span>
                                    <span style="color:#64748b;font-size:0.72rem;">{{ $report->outlet->name }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Big Nominal Highlight --}}
                        <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:12px;padding:0.85rem 1rem;margin-bottom:1rem;text-align:center;">
                            <div style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.2rem;">
                                Hasil (Selisih Kas)
                            </div>
                            <div style="font-size:1.25rem;font-weight:900;color:{{ $hasilColor }};">
                                {{ $hasilVal >= 0 ? '+' : '' }}Rp {{ number_format($hasilVal, 0, ',', '.') }}
                            </div>
                            @if($hasilVal < 0)
                                <div style="font-size:0.68rem;color:#ef4444;font-weight:700;margin-top:0.25rem;">
                                    ⚠ Defisit Kas
                                </div>
                            @endif
                        </div>

                        {{-- Ringkasan Kas --}}
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.75rem;padding:0.35rem 0.25rem;border-top:1px dashed #e2e8f0;margin-bottom:1rem;">
                            <span style="color:#64748b;font-weight:600;">Total Cash:</span>
                            <span style="font-weight:800;color:#0f172a;">Rp {{ number_format($report->total_cash, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div style="display:flex;gap:0.5rem;margin-top:0.5rem;padding-top:0.75rem;border-top:1px solid #f1f5f9;">
                        <button wire:click="openDetail({{ $report->id }})"
                            style="flex:1;background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.5rem;border-radius:99px;font-size:0.75rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.35rem;"
                            onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                            <svg style="width:0.85rem;height:0.85rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Detail Laporan
                        </button>
                        <button wire:click="deleteReport({{ $report->id }})"
                            wire:confirm="Yakin ingin menghapus laporan stock opname ini secara permanen?"
                            style="background:#fef2f2;color:#ef4444;border:1px solid #fee2e2;padding:0.5rem 0.75rem;border-radius:9px;font-size:0.75rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;"
                            onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                            <svg style="width:0.85rem;height:0.85rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>

                </div>
            @empty
                <div style="grid-column:1/-1;background:white;border-radius:16px;border:1px solid #e2e8f0;padding:3rem;text-align:center;color:#94a3b8;font-style:italic;">
                    Tidak ada laporan stock opname yang ditemukan.
                </div>
            @endforelse
        </div>

        @if($reports->hasPages())
            <div style="background:white;border-radius:12px;border:1px solid #e2e8f0;padding:1rem 1.5rem;margin-bottom:1.5rem;">
                {{ $reports->links() }}
            </div>
        @endif
    @else
        {{-- ─── Reports Table ────────────────────────────────────────────── --}}
        <div style="background:white;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;margin-bottom:1.5rem;">
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:2px solid #e2e8f0;">
                            <th style="padding:0.85rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Tgl. Kerja</th>
                            <th style="padding:0.85rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Karyawan</th>
                            <th style="padding:0.85rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Outlet</th>
                            <th style="padding:0.85rem 1rem;text-align:right;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Total Cash</th>
                            <th style="padding:0.85rem 1rem;text-align:right;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Hasil</th>
                            <th style="padding:0.85rem 1rem;text-align:center;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Status</th>
                            <th style="padding:0.85rem 1rem;text-align:center;font-weight:800;color:#64748b;font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                            @php
                                $hasilVal = (float)($report->hasil ?? 0);
                                $hasilColor = $hasilVal < 0 ? '#ef4444' : ($hasilVal > 0 ? '#10b981' : '#64748b');
                                $statusColors = ['pending'=>'#f59e0b','reviewed'=>'#10b981','flagged'=>'#ef4444','resolved'=>'#3b82f6'];
                                $statusBg    = ['pending'=>'#fffbeb','reviewed'=>'#ecfdf5','flagged'=>'#fef2f2','resolved'=>'#eff6ff'];
                                $sColor = $statusColors[$report->status] ?? '#64748b';
                                $sBg    = $statusBg[$report->status] ?? '#f8fafc';
                                $rowBg = $hasilVal < -500000 ? '#fff5f5' : 'transparent';
                            @endphp
                            <tr style="border-bottom:1px solid #f1f5f9;background:{{ $rowBg }};" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='{{ $rowBg }}'">
                                <td style="padding:0.75rem 1rem;font-weight:700;color:#0f172a;">{{ $report->work_date->format('d/m/Y') }}</td>
                                <td style="padding:0.75rem 1rem;">
                                    <div style="font-weight:700;color:#0f172a;">{{ $report->employee?->user?->name ?? '-' }}</div>
                                    <div style="font-size:0.72rem;color:#94a3b8;">{{ $report->employee?->employee_code ?? '' }}</div>
                                </td>
                                <td style="padding:0.75rem 1rem;">
                                    <div style="font-weight:600;color:#475569;font-size:0.8rem;">{{ $report->outlet?->code ?? '-' }}</div>
                                    <div style="font-size:0.72rem;color:#94a3b8;">{{ $report->outlet?->name ?? '' }}</div>
                                </td>
                                <td style="padding:0.75rem 1rem;text-align:right;font-weight:700;color:#0f172a;">Rp {{ number_format($report->total_cash, 0, ',', '.') }}</td>
                                <td style="padding:0.75rem 1rem;text-align:right;font-weight:800;color:{{ $hasilColor }};">
                                    {{ $hasilVal >= 0 ? '+' : '' }}Rp {{ number_format($hasilVal, 0, ',', '.') }}
                                </td>
                                <td style="padding:0.75rem 1rem;text-align:center;">
                                    <span style="background:{{ $sBg }};color:{{ $sColor }};padding:0.25rem 0.6rem;border-radius:6px;font-size:0.7rem;font-weight:800;">{{ $report->status_label }}</span>
                                </td>
                                <td style="padding:0.75rem 1rem;text-align:center;">
                                    <div style="display:inline-flex;gap:0.35rem;justify-content:center;align-items:center;">
                                        <button wire:click="openDetail({{ $report->id }})"
                                            style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.35rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                            Detail
                                        </button>
                                        <button wire:click="deleteReport({{ $report->id }})"
                                            wire:confirm="Yakin ingin menghapus laporan stock opname ini secara permanen?"
                                            style="background:#ef4444;color:#fff;border:none;padding:0.35rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:700;cursor:pointer;">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding:3rem;text-align:center;color:#94a3b8;font-style:italic;">Tidak ada laporan stock opname yang ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reports->hasPages())
                <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
                    {{ $reports->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- ─── Detail & Review Modal ───────────────────────────────────── --}}
    @if($detail)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.6);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="closeDetail">
        <div style="background:white;border-radius:20px;width:100%;max-width:580px;max-height:92vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.3);">
            {{-- Modal Header --}}
            @php
                $hasilVal = (float)($detail->hasil ?? 0);
                $hasilColor = $hasilVal < 0 ? '#ef4444' : ($hasilVal > 0 ? '#10b981' : '#64748b');
            @endphp
            <div style="padding:1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:flex-start;position:sticky;top:0;background:white;z-index:10;border-radius:20px 20px 0 0;">
                <div>
                    <h3 style="margin:0;font-size:1rem;font-weight:800;color:#0f172a;">
                        Tinjauan Stock Opname — {{ $detail->work_date->format('d F Y') }}
                    </h3>
                    <p style="margin:0.25rem 0 0;font-size:0.8rem;color:#64748b;">
                        {{ $detail->employee?->user?->name ?? '-' }} •
                        {{ $detail->outlet?->name ?? '-' }}
                    </p>
                </div>
                <button wire:click="closeDetail" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-weight:700;color:#64748b;flex-shrink:0;">×</button>
            </div>

            {{-- Modal Body --}}
            <div style="padding:1.5rem;display:flex;flex-direction:column;gap:0.75rem;">
                {{-- Numbers table --}}
                @foreach([
                    ['Uang Modal', $detail->uang_modal, false],
                    ['Saldo Apk MSB Min Hari Ini', $detail->saldo_apk, false],
                    ['Penjualan Acc Hari Ini', $detail->penjualan_acc, false],
                    ['Livin Mercent DONGLE', $detail->livin_dongle, false],
                    ['Livin Mercent QR', $detail->livin_qr, false],
                    ['Total Beban', $detail->total_beban, false],
                    ['Total Uang Cash Keseluruhan', $detail->total_cash, true],
                ] as [$lbl, $val, $bold])
                <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid #f8fafc;">
                    <span style="font-size:0.82rem;color:#64748b;font-weight:{{ $bold ? '800' : '600' }};">{{ $lbl }}</span>
                    <span style="font-size:{{ $bold ? '0.95rem' : '0.85rem' }};font-weight:800;color:#0f172a;">Rp {{ number_format($val, 0, ',', '.') }}</span>
                </div>
                @endforeach

                {{-- HASIL card --}}
                <div style="background:{{ $hasilVal < 0 ? '#fef2f2' : '#ecfdf5' }};border:2px solid {{ $hasilVal < 0 ? '#fca5a5' : '#6ee7b7' }};border-radius:12px;padding:1rem 1.25rem;display:flex;justify-content:space-between;align-items:center;margin-top:0.5rem;">
                    <div>
                        <div style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;">HASIL (Selisih Kas)</div>
                        @if($hasilVal < 0)
                        <div style="font-size:0.7rem;color:#ef4444;font-weight:600;margin-top:0.2rem;">⚠ Defisit — perlu klarifikasi</div>
                        @endif
                    </div>
                    <span style="font-size:1.35rem;font-weight:900;color:{{ $hasilColor }};">
                        {{ $hasilVal >= 0 ? '+' : '' }}Rp {{ number_format($hasilVal, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Bukti Mutasi --}}
                @if($detail->bukti_mutasi_url)
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:0.75rem 1rem;">
                    <div style="font-size:0.7rem;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:0.5rem;">Bukti Mutasi</div>
                    @if(str_starts_with($detail->bukti_mutasi_url, 'http'))
                        <a href="{{ $detail->bukti_mutasi_url }}" target="_blank" style="color:#3b82f6;font-size:0.82rem;font-weight:700;text-decoration:none;">🔗 Buka Link Bukti Mutasi</a>
                    @else
                        <a href="{{ asset('storage/' . $detail->bukti_mutasi_url) }}" target="_blank" style="color:#3b82f6;font-size:0.82rem;font-weight:700;text-decoration:none;">🔗 Lihat Bukti File</a>
                    @endif
                </div>
                @endif

                {{-- Submitted at --}}
                <div style="font-size:0.72rem;color:#94a3b8;text-align:right;">
                    Dikirim: {{ $detail->created_at->format('d/m/Y H:i') }} •
                    Status saat ini: <strong>{{ $detail->status_label }}</strong>
                </div>

                {{-- Riwayat Revisi & Perubahan --}}
                @if($detail->revisions && $detail->revisions->count() > 1)
                <div style="margin-top:0.75rem;padding-top:0.75rem;border-top:1px dashed #e2e8f0;">
                    <p style="font-size:0.75rem;font-weight:800;color:#0f172a;text-transform:uppercase;letter-spacing:.05em;margin:0 0 0.75rem;display:flex;align-items:center;gap:0.4rem;">
                        <svg style="width:1rem;height:1rem;color:#3b82f6;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Riwayat Perubahan (Revisi Karyawan)
                    </p>
                    <div style="display:flex;flex-direction:column;gap:0.6rem;">
                        @php
                            $revisionsList = $detail->revisions->sortBy('version')->values();
                        @endphp
                        @foreach($revisionsList as $idx => $rev)
                            @if($idx > 0)
                                @php
                                    $prevRev = $revisionsList[$idx - 1];
                                    $changes = $rev->getChangesComparedTo($prevRev);
                                @endphp
                                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:0.75rem;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.4rem;">
                                        <span style="font-weight:800;font-size:0.75rem;background:#e0f2fe;color:#0369a1;padding:0.15rem 0.5rem;border-radius:6px;">
                                            Versi {{ $rev->version }} ({{ $rev->action_type === 'revision' ? 'Revisi' : $rev->action_type }})
                                        </span>
                                        <span style="font-size:0.7rem;color:#94a3b8;font-weight:600;">
                                            {{ $rev->created_at ? $rev->created_at->format('d/m/Y H:i') : '' }} oleh {{ $rev->user?->name ?? 'User' }}
                                        </span>
                                    </div>
                                    @if(count($changes) > 0)
                                        <div style="display:flex;flex-direction:column;gap:0.25rem;margin-top:0.4rem;">
                                            @foreach($changes as $ch)
                                                <div style="font-size:0.75rem;color:#334155;background:white;padding:0.35rem 0.6rem;border-radius:6px;border:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                                                    <span style="font-weight:700;color:#475569;">{{ $ch['label'] }}</span>
                                                    <span style="font-weight:700;color:#0f172a;">
                                                        <span style="color:#ef4444;text-decoration:line-through;margin-right:0.3rem;">{{ $ch['old'] }}</span>
                                                        ➔
                                                        <span style="color:#10b981;margin-left:0.3rem;">{{ $ch['new'] }}</span>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p style="font-size:0.72rem;color:#94a3b8;margin:0;font-style:italic;">Tidak ada nilai angka yang berubah pada revisi ini.</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Owner Notes --}}
                <div style="margin-top:0.5rem;">
                    <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:0.4rem;">Catatan / Komentar Owner</label>
                    <textarea wire:model="ownerNotes" rows="3" placeholder="Tulis catatan, instruksi, atau pertanyaan ke karyawan..."
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 0.9rem;border-radius:10px;font-size:0.85rem;font-weight:500;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;"></textarea>
                </div>

                @if($detail->reviewer)
                <div style="font-size:0.72rem;color:#94a3b8;padding:0.5rem 0.75rem;background:#f8fafc;border-radius:8px;">
                    Ditinjau oleh: <strong>{{ $detail->reviewer->name }}</strong> pada {{ $detail->reviewed_at?->format('d/m/Y H:i') }}
                </div>
                @endif
            </div>

            {{-- Modal Footer — Action Buttons (Read-Only Detail with optional link to Approvals) --}}
            <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;display:flex;gap:0.75rem;flex-wrap:wrap;justify-content:flex-end;align-items:center;">
                <button wire:click="deleteReport({{ $detail->id }})"
                        wire:confirm="Yakin ingin menghapus laporan stock opname ini secara permanen?"
                        style="background:#fef2f2;color:#ef4444;border:1px solid #fee2e2;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;margin-right:auto;">
                    🗑 Hapus Laporan
                </button>

                <button wire:click="closeDetail" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.6rem 1.25rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">Tutup</button>

                @php
                    $isApprover = false;
                    $user = auth()->user();
                    $posId = $user?->employee?->position_id;
                    $activeLog = $detail->approvalLogs->where('status', 'pending')->first();
                    if ($activeLog) {
                        if ($activeLog->approver_user_id == $user->id || ($posId && $activeLog->approver_position_id == $posId)) {
                            $isApprover = true;
                        }
                    }
                @endphp

                @if($isApprover && !in_array($detail->status, ['reviewed', 'resolved']))
                    <a href="/approvals/stock-opname" style="background:#0f172a;color:#ffffff;padding:0.6rem 1.25rem;border-radius:10px;font-weight:800;font-size:0.8rem;text-decoration:none;display:inline-flex;align-items:center;gap:0.4rem;">
                        ⚡ Buka di Halaman Persetujuan
                    </a>
                @endif
            </div>
        </div>
    </div>
    @endif

</div>
