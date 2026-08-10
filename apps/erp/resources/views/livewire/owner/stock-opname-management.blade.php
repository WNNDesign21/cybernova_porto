<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    {{-- ─── Header ─────────────────────────────────────────────────── --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:800;margin:0;color:#0f172a;">Manajemen Stock Opname</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Tinjau laporan kas harian dari seluruh cabang.</p>
        </div>
        <button wire:click="exportExcel"
            style="background:#ffffff;color:#475569;border:1px solid #cbd5e1;padding:0.65rem 1.25rem;border-radius:12px;font-weight:700;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);"
            onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='#ffffff'">
            <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export Excel (.xlsx)
        </button>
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
            ['Menunggu', $stats['pending'], '#f59e0b', '#fffbeb'],
            ['Perlu Tindak Lanjut', $stats['flagged'], '#ef4444', '#fef2f2'],
            ['Sudah Ditinjau', $stats['reviewed'], '#10b981', '#ecfdf5'],
            ['Selesai', $stats['resolved'], '#3b82f6', '#eff6ff'],
            ['Total Negatif', $stats['deficit'], '#8b5cf6', '#f5f3ff'],
        ] as [$label, $count, $color, $bg])
        <div style="background:{{ $bg }};border:1px solid {{ $color }}30;border-radius:14px;padding:1.1rem 1.25rem;cursor:pointer;" wire:click="$set('filterStatus', '{{ strtolower($label === 'Total Negatif' ? '' : (array_search($label, ['Menunggu','Perlu Tindak Lanjut','Sudah Ditinjau','Selesai']) !== false ? ['pending','flagged','reviewed','resolved'][array_search($label, ['Menunggu','Perlu Tindak Lanjut','Sudah Ditinjau','Selesai'])] : '')) }}')">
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

    {{-- ─── Reports Table ────────────────────────────────────────────── --}}
    <div style="background:white;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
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
                                        style="background:#0f172a;color:#fff;border:none;padding:0.35rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:700;cursor:pointer;">
                                        Tinjau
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

            {{-- Modal Footer — Action Buttons --}}
            <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;display:flex;gap:0.75rem;flex-wrap:wrap;justify-content:flex-end;">
                <button wire:click="deleteReport({{ $detail->id }})"
                        wire:confirm="Yakin ingin menghapus laporan stock opname ini secara permanen?"
                        style="background:#fef2f2;color:#ef4444;border:1px solid #fee2e2;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;margin-right:auto;">
                    🗑 Hapus Laporan
                </button>
                <button wire:click="closeDetail" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">Tutup</button>

                @if(in_array($detail->status, ['pending', 'flagged']))
                    <button wire:click="markReviewed" style="background:#10b981;color:#fff;border:none;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">
                        ✓ Tandai Sudah Ditinjau
                    </button>
                    <button wire:click="markFlagged" style="background:#ef4444;color:#fff;border:none;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">
                        🚩 Perlu Tindak Lanjut
                    </button>
                @endif

                @if($detail->status === 'flagged')
                    <button wire:click="markResolved" style="background:#3b82f6;color:#fff;border:none;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">
                        ✅ Tandai Selesai
                    </button>
                @endif

                @if(in_array($detail->status, ['reviewed', 'resolved']))
                    <button wire:click="markFlagged" style="background:#f59e0b;color:#fff;border:none;padding:0.6rem 1rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">
                        ↩ Ubah ke Perlu Tindak Lanjut
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif

</div>
