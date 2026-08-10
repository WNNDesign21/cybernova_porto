<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    {{-- ─── Header ─────────────────────────────────────────────────── --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:800;margin:0;color:#0f172a;">Stock Opname Harian</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Isi laporan kas harian toko Anda setiap hari kerja.</p>
        </div>
        <button wire:click="$set('showForm', true)"
            style="background:#0f172a;color:#fff;border:none;padding:0.65rem 1.25rem;border-radius:12px;font-weight:700;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Isi Stock Opname
        </button>
    </div>

    {{-- ─── Flash messages ─────────────────────────────────────────── --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div style="background:#fef2f2;color:#991b1b;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #ef4444;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- ─── My Reports List ─────────────────────────────────────────── --}}
    <div style="background:white;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;color:#64748b;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span style="font-weight:800;font-size:0.95rem;color:#0f172a;">Riwayat Stock Opname Saya</span>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
                <thead>
                    <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                        <th style="padding:0.75rem 1rem;text-align:left;font-weight:800;color:#64748b;text-transform:uppercase;font-size:0.72rem;letter-spacing:.05em;">Tanggal Kerja</th>
                        <th style="padding:0.75rem 1rem;text-align:right;font-weight:800;color:#64748b;text-transform:uppercase;font-size:0.72rem;letter-spacing:.05em;">Total Cash</th>
                        <th style="padding:0.75rem 1rem;text-align:right;font-weight:800;color:#64748b;text-transform:uppercase;font-size:0.72rem;letter-spacing:.05em;">Hasil (Selisih)</th>
                        <th style="padding:0.75rem 1rem;text-align:center;font-weight:800;color:#64748b;text-transform:uppercase;font-size:0.72rem;letter-spacing:.05em;">Status</th>
                        <th style="padding:0.75rem 1rem;text-align:center;font-weight:800;color:#64748b;text-transform:uppercase;font-size:0.72rem;letter-spacing:.05em;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($myReports as $report)
                        @php
                            $hasilColor = (float)$report->hasil < 0 ? '#ef4444' : ((float)$report->hasil > 0 ? '#10b981' : '#64748b');
                            $statusColors = ['pending'=>'#f59e0b','reviewed'=>'#10b981','flagged'=>'#ef4444','resolved'=>'#3b82f6'];
                            $statusBg    = ['pending'=>'#fffbeb','reviewed'=>'#ecfdf5','flagged'=>'#fef2f2','resolved'=>'#eff6ff'];
                            $sColor = $statusColors[$report->status] ?? '#64748b';
                            $sBg    = $statusBg[$report->status] ?? '#f8fafc';
                        @endphp
                        <tr style="border-bottom:1px solid #f1f5f9;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                            <td style="padding:0.75rem 1rem;font-weight:700;color:#0f172a;">
                                {{ $report->work_date->format('d F Y') }}
                            </td>
                            <td style="padding:0.75rem 1rem;text-align:right;font-weight:700;color:#0f172a;">
                                Rp {{ number_format($report->total_cash, 0, ',', '.') }}
                            </td>
                            <td style="padding:0.75rem 1rem;text-align:right;font-weight:800;color:{{ $hasilColor }};">
                                {{ (float)$report->hasil >= 0 ? '+' : '' }}Rp {{ number_format($report->hasil ?? 0, 0, ',', '.') }}
                            </td>
                            <td style="padding:0.75rem 1rem;text-align:center;">
                                <span style="background:{{ $sBg }};color:{{ $sColor }};padding:0.25rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:800;">
                                    {{ $report->status_label }}
                                </span>
                            </td>
                            <td style="padding:0.75rem 1rem;text-align:center;">
                                <button wire:click="openDetail({{ $report->id }})"
                                    style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.3rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:700;cursor:pointer;">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:3rem;text-align:center;color:#94a3b8;font-style:italic;font-size:0.85rem;">
                                Belum ada laporan stock opname. Klik "Isi Stock Opname" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($myReports->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
                {{ $myReports->links() }}
            </div>
        @endif
    </div>

    {{-- ─── Form Modal ─────────────────────────────────────────────── --}}
    @if($showForm)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showForm',false)">
        <div style="background:white;border-radius:20px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.25);">
            {{-- Modal Header --}}
            <div style="padding:1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:white;z-index:10;border-radius:20px 20px 0 0;">
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:800;color:#0f172a;">📋 Isi Stock Opname Harian</h3>
                    <p style="margin:0.25rem 0 0;font-size:0.8rem;color:#64748b;">Masukkan data kas harian toko Anda hari ini.</p>
                </div>
                <button wire:click="$set('showForm',false)" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-size:1.1rem;font-weight:700;color:#64748b;">×</button>
            </div>

            {{-- Form Body --}}
            <div style="padding:1.5rem;display:flex;flex-direction:column;gap:1rem;">

                {{-- Validation errors --}}
                @if($errors->any())
                    <div style="background:#fef2f2;border:1px solid #fca5a5;padding:0.75rem 1rem;border-radius:10px;font-size:0.8rem;color:#991b1b;">
                        @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
                    </div>
                @endif

                {{-- Tanggal Kerja --}}
                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:0.4rem;">Tanggal Kerja</label>
                    <input type="date" wire:model="work_date" max="{{ date('Y-m-d') }}"
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.65rem 0.9rem;border-radius:10px;font-size:0.85rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
                </div>

                {{-- Fields vertical stack --}}
                <div style="display:flex;flex-direction:column;gap:0.85rem;">
                    @foreach([
                        ['saldo_apk_display', 'Saldo Apk MSB Min Hari Ini'],
                        ['uang_modal_display', 'Uang Modal'],
                        ['penjualan_acc_display', 'Penjualan Acc Hari Ini'],
                        ['livin_dongle_display', 'Livin DONGLE Belum Dibayar'],
                        ['livin_qr_display', 'Livin QR Belum Dibayar'],
                        ['total_beban_display', 'Total Beban Belum Dibayar'],
                        ['total_cash_display', 'Total Uang Cash Keseluruhan'],
                    ] as [$field, $label])
                    <div>
                        <label style="display:block;font-size:0.7rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:0.4rem;">{{ $label }}</label>
                        <div style="position:relative;">
                            <span style="position:absolute;left:0.75rem;top:50%;transform:translateY(-50%);font-size:0.75rem;color:#94a3b8;font-weight:700;">Rp</span>
                            <input type="text" wire:model.live.debounce.800ms="{{ $field }}" placeholder="0"
                                style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.65rem 0.75rem 0.65rem 2rem;border-radius:10px;font-size:0.85rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Preview HASIL --}}
                @php $hasilColor = $hasil_preview < 0 ? '#ef4444' : ($hasil_preview > 0 ? '#10b981' : '#64748b'); @endphp
                <div style="background:{{ $hasil_preview < 0 ? '#fef2f2' : ($hasil_preview > 0 ? '#ecfdf5' : '#f8fafc') }};border:1px solid {{ $hasil_preview < 0 ? '#fca5a5' : ($hasil_preview > 0 ? '#6ee7b7' : '#e2e8f0') }};border-radius:12px;padding:0.9rem 1rem;display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:0.8rem;font-weight:700;color:#475569;">Preview Hasil (Selisih):</span>
                    <span style="font-size:1.1rem;font-weight:900;color:{{ $hasilColor }};">
                        {{ $hasil_preview >= 0 ? '+' : '' }}Rp {{ number_format($hasil_preview, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Bukti Mutasi --}}
                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:0.4rem;">Upload Bukti Mutasi Livin (Opsional)</label>
                    <input type="file" wire:model="bukti_file" accept="image/*,application/pdf"
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.5rem 0.9rem;border-radius:10px;font-size:0.8rem;color:#475569;box-sizing:border-box;">
                    <p style="font-size:0.7rem;color:#94a3b8;margin-top:0.3rem;">Format: JPG, PNG, atau PDF. Maks. 10MB.</p>
                </div>

            </div>

            {{-- Modal Footer --}}
            <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;display:flex;gap:0.75rem;justify-content:flex-end;">
                <button wire:click="$set('showForm',false)"
                    style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.65rem 1.25rem;border-radius:10px;font-weight:700;font-size:0.85rem;cursor:pointer;">
                    Batal
                </button>
                <button wire:click="submitStockOpname" wire:loading.attr="disabled"
                    style="background:#0f172a;color:#fff;border:none;padding:0.65rem 1.5rem;border-radius:10px;font-weight:800;font-size:0.85rem;cursor:pointer;">
                    <span wire:loading.remove wire:target="submitStockOpname">Kirim Laporan</span>
                    <span wire:loading wire:target="submitStockOpname">Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ─── Detail Modal ────────────────────────────────────────────── --}}
    @if($showDetail && $detail)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="closeDetail">
        <div style="background:white;border-radius:20px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.25);">
            <div style="padding:1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:white;z-index:10;border-radius:20px 20px 0 0;">
                <h3 style="margin:0;font-size:1rem;font-weight:800;color:#0f172a;">Detail Stock Opname — {{ $detail->work_date->format('d F Y') }}</h3>
                <button wire:click="closeDetail" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-weight:700;color:#64748b;">×</button>
            </div>
            <div style="padding:1.5rem;display:flex;flex-direction:column;gap:0.75rem;">
                @php
                    $rows = [
                        ['Uang Modal', $detail->uang_modal],
                        ['Saldo Apk MSB', $detail->saldo_apk],
                        ['Penjualan Acc', $detail->penjualan_acc],
                        ['Livin DONGLE', $detail->livin_dongle],
                        ['Livin QR', $detail->livin_qr],
                        ['Total Beban', $detail->total_beban],
                        ['Total Uang Cash', $detail->total_cash],
                    ];
                    $hasilColor = (float)$detail->hasil < 0 ? '#ef4444' : ((float)$detail->hasil > 0 ? '#10b981' : '#64748b');
                @endphp
                @foreach($rows as [$lbl, $val])
                <div style="display:flex;justify-content:space-between;padding:0.5rem 0;border-bottom:1px solid #f8fafc;">
                    <span style="font-size:0.8rem;color:#64748b;font-weight:600;">{{ $lbl }}</span>
                    <span style="font-size:0.85rem;font-weight:800;color:#0f172a;">Rp {{ number_format($val, 0, ',', '.') }}</span>
                </div>
                @endforeach
                <div style="display:flex;justify-content:space-between;padding:0.75rem 0.9rem;background:{{ (float)$detail->hasil < 0 ? '#fef2f2' : '#ecfdf5' }};border-radius:10px;margin-top:0.5rem;">
                    <span style="font-size:0.85rem;font-weight:800;color:#475569;">HASIL (Selisih)</span>
                    <span style="font-size:1rem;font-weight:900;color:{{ $hasilColor }};">{{ (float)$detail->hasil >= 0 ? '+' : '' }}Rp {{ number_format($detail->hasil ?? 0, 0, ',', '.') }}</span>
                </div>

                @if($detail->bukti_mutasi_url)
                <div style="padding:0.75rem;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;">
                    <p style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;margin:0 0 0.5rem;">Bukti Mutasi</p>
                    @if(str_starts_with($detail->bukti_mutasi_url, 'http'))
                        <a href="{{ $detail->bukti_mutasi_url }}" target="_blank" style="color:#3b82f6;font-size:0.8rem;font-weight:700;text-decoration:none;">🔗 Buka File Bukti</a>
                    @else
                        <a href="{{ asset('storage/' . $detail->bukti_mutasi_url) }}" target="_blank" style="color:#3b82f6;font-size:0.8rem;font-weight:700;text-decoration:none;">🔗 Lihat Bukti</a>
                    @endif
                </div>
                @endif

                @if($detail->owner_notes)
                <div style="padding:0.75rem;background:#f8fafc;border-radius:10px;border-left:3px solid #3b82f6;">
                    <p style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;margin:0 0 0.4rem;">Catatan Owner</p>
                    <p style="font-size:0.85rem;color:#0f172a;margin:0;font-weight:500;">{{ $detail->owner_notes }}</p>
                </div>
                @endif
            </div>
            <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;">
                <button wire:click="closeDetail" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.65rem 1.25rem;border-radius:10px;font-weight:700;font-size:0.85rem;cursor:pointer;">Tutup</button>
            </div>
        </div>
    </div>
    @endif

</div>
