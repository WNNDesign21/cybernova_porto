<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;" x-data="{ lightboxImg: null }">

    {{-- Top Title Banner (Mirroring Expense Inbox) --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.75rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:900;margin:0;color:#0f172a;letter-spacing:-0.02em;">Persetujuan & Pembayaran Pembelian</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Kotak masuk verifikasi pengadaan barang cabang, otorisasi anggaran Owner, dan pencairan kas oleh Staf Payment.</p>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:0.9rem 1.25rem;border-radius:14px;margin-bottom:1.5rem;font-weight:700;font-size:0.85rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.5rem;box-shadow:0 2px 8px rgba(16,185,129,0.1);">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;color:#10b981;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div style="background:#fef2f2;color:#991b1b;padding:0.9rem 1.25rem;border-radius:14px;margin-bottom:1.5rem;font-weight:700;font-size:0.85rem;border:1px solid #ef4444;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;color:#ef4444;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- Tabs --}}
    <div style="display:flex;gap:0.6rem;margin-bottom:1.5rem;border-bottom:2px solid #e2e8f0;padding-bottom:0.5rem;overflow-x:auto;">
        @if($isVerifierRole)
        <button wire:click="$set('activeTab', 'pending')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;{{ $activeTab === 'pending' ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.15);' : 'background:#f8fafc;color:#64748b;' }}">
            <span>📝 Antrean Verifikasi ({{ $pendingVerifikasi->count() }})</span>
        </button>
        @endif

        @if($isPaymentRole || $isDelegatedPayment || Auth::user()->isOwner())
        <button wire:click="$set('activeTab', 'payment')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;{{ $activeTab === 'payment' ? 'background:#059669;color:#ffffff;box-shadow:0 4px 12px rgba(5,150,105,0.25);' : 'background:#f8fafc;color:#64748b;' }}">
            <span>💳 Antrean Pembayaran (Payment) ({{ $pendingPembayaran->count() }})</span>
        </button>
        @endif

        <button wire:click="$set('activeTab', 'history')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;{{ $activeTab === 'history' ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.15);' : 'background:#f8fafc;color:#64748b;' }}">
            <span>📜 Riwayat Persetujuan & Pembayaran</span>
        </button>
    </div>

    {{-- ── TAB 1: Antrean Verifikasi (Manager / Owner) ── --}}
    @if($activeTab === 'pending')
    {{-- Multi-Select Toolbar --}}
    @if($pendingVerifikasi->count() > 0)
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
        <div style="display:flex;align-items:center;gap:0.6rem;background:white;padding:0.45rem 0.95rem;border-radius:12px;border:1px solid #e2e8f0;box-shadow:0 1px 4px rgba(0,0,0,0.02);">
            <label style="display:flex;align-items:center;gap:0.45rem;font-size:0.8rem;font-weight:800;color:#0f172a;cursor:pointer;user-select:none;">
                <input type="checkbox" wire:model.live="selectAll" style="width:1.1rem;height:1.1rem;accent-color:#0f172a;cursor:pointer;border-radius:4px;">
                Pilih Semua
            </label>
            @if(count($selectedLogIds) > 0)
                <span style="background:#e0f2fe;color:#0369a1;font-size:0.75rem;font-weight:900;padding:0.15rem 0.55rem;border-radius:6px;border:1px solid #bae6fd;">
                    {{ count($selectedLogIds) }} Terpilih
                </span>
            @endif
        </div>
    </div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(380px, 1fr));gap:1.5rem;" x-data="{ lightboxImg: null }">
        @forelse($pendingVerifikasi as $log)
            @php 
                $pr = $log->approvable; 
                $attachUrl = $pr?->attachment_url ? asset('storage/' . $pr->attachment_url) : null;
                $isPdf = $attachUrl && str_ends_with(strtolower($pr->attachment_url), '.pdf');
                $isSelected = in_array($log->id, $selectedLogIds, true);
            @endphp
            @if($pr)
            <div style="background:white;border-radius:20px;border:2px solid {{ $isSelected ? '#0f172a' : '#e2e8f0' }};padding:1.5rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:{{ $isSelected ? '0 8px 24px rgba(15,23,42,0.12)' : '0 4px 14px rgba(0,0,0,0.03)' }};transition:all 0.2s;">
                <div>
                    {{-- Header Tiket & Step & Checkbox --}}
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.85rem;">
                        <div style="display:flex;align-items:flex-start;gap:0.6rem;">
                            <input type="checkbox" wire:click="toggleSelectLog({{ $log->id }})" {{ $isSelected ? 'checked' : '' }}
                                style="width:1.2rem;height:1.2rem;accent-color:#0f172a;cursor:pointer;margin-top:0.15rem;border-radius:4px;">
                            <div>
                                <span style="background:#e0f2fe;color:#0369a1;padding:0.25rem 0.65rem;border-radius:8px;font-weight:900;font-size:0.75rem;border:1px solid #bae6fd;">
                                    Step {{ $log->step_order }}: {{ $log->step?->step_label ?: 'Verifikasi Anggaran' }}
                                </span>
                                @if($pr->urgency === 'urgent' || $pr->urgency === 'high')
                                    <span style="background:#fee2e2;color:#dc2626;padding:0.2rem 0.5rem;border-radius:8px;font-weight:900;font-size:0.68rem;text-transform:uppercase;margin-left:0.25rem;">
                                        🔥 {{ $pr->urgency }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <span style="font-size:0.72rem;color:#64748b;font-weight:700;background:#f8fafc;padding:0.25rem 0.5rem;border-radius:6px;border:1px solid #f1f5f9;">
                            {{ $pr->ticket_number }}
                        </span>
                    </div>

                    {{-- Nama Barang --}}
                    <h3 style="margin:0 0 0.35rem;font-size:1.15rem;font-weight:900;color:#0f172a;line-height:1.3;">
                        {{ $pr->item_name }}
                    </h3>

                    {{-- Info Pengaju & Cabang --}}
                    <div style="font-size:0.8rem;color:#475569;font-weight:600;margin-bottom:0.85rem;background:#f8fafc;padding:0.6rem 0.85rem;border-radius:10px;border:1px solid #f1f5f9;">
                        <div>👤 Pengaju: <strong style="color:#0f172a;">{{ $pr->employee?->user?->name ?? 'Karyawan' }}</strong> @if($pr->employee?->position)<span style="color:#64748b;font-weight:700;">({{ $pr->employee->position->title }})</span>@endif</div>
                        <div style="margin-top:0.2rem;">📍 Cabang: <strong style="color:#0369a1;">{{ $pr->outlet?->name ?? 'Global' }}</strong></div>
                    </div>

                    {{-- Total Tagihan Display --}}
                    <div style="background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:14px;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-size:0.78rem;font-weight:800;color:#64748b;">Estimasi Biaya:</span>
                        <span style="font-size:1.25rem;font-weight:900;color:#0f172a;letter-spacing:-0.02em;">Rp {{ number_format($pr->total_price, 0, ',', '.') }}</span>
                    </div>

                    {{-- Lampiran Bukti / Brosur Pengajuan dengan Lightbox Zoom Popup --}}
                    <div style="margin-bottom:1.25rem;">
                        <div style="font-size:0.75rem;font-weight:800;color:#475569;margin-bottom:0.4rem;display:flex;align-items:center;justify-content:space-between;">
                            <span>📎 Lampiran Dokumen/Brosur:</span>
                        </div>
                        @if($attachUrl)
                            @if($isPdf)
                                <a href="{{ $attachUrl }}" target="_blank" style="display:flex;align-items:center;gap:0.5rem;background:#f8fafc;border:1px dashed #cbd5e1;padding:0.6rem;border-radius:10px;text-decoration:none;color:#0f172a;font-size:0.78rem;font-weight:700;">
                                    📄 Dokumen Brosur (PDF) ↗
                                </a>
                            @else
                                <div style="position:relative;width:100%;height:130px;border-radius:10px;overflow:hidden;border:1px solid #cbd5e1;background:#000;cursor:pointer;" @click.stop="lightboxImg = '{{ $attachUrl }}'">
                                    <img src="{{ $attachUrl }}" alt="Lampiran" style="width:100%;height:100%;object-fit:cover;opacity:0.9;transition:opacity 0.2s;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.9'">
                                    <div style="position:absolute;bottom:6px;right:6px;background:rgba(15,23,42,0.75);backdrop-filter:blur(4px);color:white;padding:0.2rem 0.5rem;border-radius:6px;font-size:0.68rem;font-weight:800;display:flex;align-items:center;gap:0.25rem;">
                                        🔍 Klik untuk Zoom
                                    </div>
                                </div>
                            @endif
                        @else
                            <div style="background:#f8fafc;border:1px dashed #cbd5e1;padding:0.65rem;border-radius:10px;text-align:center;color:#94a3b8;font-size:0.75rem;font-weight:700;">
                                Tidak melampirkan file brosur
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div style="display:flex;flex-direction:column;gap:0.6rem;border-top:1px solid #f1f5f9;padding-top:1rem;">
                    <div style="display:flex;gap:0.5rem;">
                        <button type="button" wire:click="openDetail({{ $pr->id }})"
                            style="flex:1;background:#f8fafc;color:#334155;border:1px solid #cbd5e1;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.3rem;">
                            🔍 Detail Lengkap
                        </button>
                        <button type="button" wire:click="openRejectModal({{ $log->id }})"
                            style="flex:1;background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.3rem;">
                            ✕ Tolak
                        </button>
                        <button type="button" wire:click="openRollbackModal({{ $pr->id }}, {{ $log->id }})"
                            style="flex:1;background:#fffbeb;color:#b45309;border:1.5px solid #fde68a;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.3rem;">
                            ↩ Rollback
                        </button>
                    </div>

                    <button wire:click="process({{ $log->id }}, 'approve')" wire:confirm="Setujui permohonan pembelian ini?"
                        style="width:100%;background:#0f172a;color:#ffffff;border:none;padding:0.7rem;border-radius:10px;font-size:0.85rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.5rem;box-shadow:0 4px 12px rgba(15,23,42,0.15);">
                        ✓ Setujui (ACC Step {{ $log->step_order }})
                    </button>
                </div>
            </div>
            @endif
        @empty
            <div style="grid-column:1/-1;background:white;border-radius:20px;border:1px solid #e2e8f0;padding:3.5rem;text-align:center;color:#94a3b8;font-style:italic;">
                Tidak ada pengajuan pembelian yang sedang menunggu persetujuan Anda saat ini.
            </div>
        @endforelse

        {{-- LIGHTBOX OVERLAY UNTUK ZOOM FOTO (POPUPS IN-PAGE) --}}
        <template x-if="lightboxImg">
            <div style="position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,0.85);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:1.5rem;" @click.self="lightboxImg = null">
                <div style="position:relative;max-width:90vw;max-height:90vh;">
                    <button @click="lightboxImg = null" style="position:absolute;top:-40px;right:0;background:none;border:none;color:white;font-size:2.5rem;cursor:pointer;font-weight:bold;">&times;</button>
                    <img :src="lightboxImg" style="max-width:90vw;max-height:85vh;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);object-fit:contain;">
                </div>
            </div>
        </template>
    </div>

    {{-- FLOATING ACTION BAR FOR MULTI-SELECT BATCH ACTIONS --}}
    @if(count($selectedLogIds) > 0)
        @php
            $totalSelectedAmount = $pendingVerifikasi->whereIn('id', $selectedLogIds)->sum(fn($l) => (float)($l->approvable?->total_price ?? 0));
        @endphp
        <div style="position:fixed;bottom:1.5rem;left:50%;transform:translateX(-50%);z-index:45;background:#0f172a;color:white;padding:0.85rem 1.5rem;border-radius:20px;box-shadow:0 20px 40px rgba(15,23,42,0.35);display:flex;align-items:center;gap:1.5rem;border:1px solid #334155;max-width:90vw;flex-wrap:wrap;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:1rem;">
                <div style="background:#1e293b;padding:0.4rem 0.85rem;border-radius:12px;border:1px solid #334155;display:flex;align-items:center;gap:0.4rem;">
                    <span style="font-size:1.1rem;">🎯</span>
                    <div>
                        <div style="font-size:0.85rem;font-weight:900;color:white;">{{ count($selectedLogIds) }} Item Terpilih</div>
                        <div style="font-size:0.72rem;color:#94a3b8;font-weight:700;">Total: <strong style="color:#10b981;">Rp {{ number_format($totalSelectedAmount, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:0.5rem;">
                <button type="button" wire:click="openBatchRejectModal"
                    style="background:#ef4444;color:white;border:none;padding:0.6rem 1rem;border-radius:12px;font-size:0.8rem;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:0.35rem;">
                    ✕ Tolak Semua ({{ count($selectedLogIds) }})
                </button>
                <button type="button" wire:click="executeBatchApprove" wire:confirm="Setujui semua {{ count($selectedLogIds) }} item pengajuan yang dipilih?"
                    style="background:#10b981;color:white;border:none;padding:0.6rem 1.25rem;border-radius:12px;font-size:0.8rem;font-weight:900;cursor:pointer;display:flex;align-items:center;gap:0.35rem;box-shadow:0 4px 12px rgba(16,185,129,0.3);">
                    ✓ Setujui Semua ({{ count($selectedLogIds) }})
                </button>
            </div>
        </div>
    @endif
    @endif

    {{-- ── TAB 2: Antrean Pembayaran (Khusus Staf Payment & Delegasi) ── --}}
    @if($activeTab === 'payment')
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(380px, 1fr));gap:1.5rem;" x-data="{ lightboxImg: null }">
        @forelse($pendingPembayaran as $log)
            @php 
                $pr = $log->approvable; 
                $attachUrl = $pr?->attachment_url ? asset('storage/' . $pr->attachment_url) : null;
                $isPdf = $attachUrl && str_ends_with(strtolower($pr->attachment_url), '.pdf');
            @endphp
            @if($pr)
            <div style="background:#f0fdf4;border-radius:20px;border:2px solid #86efac;padding:1.5rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 6px 20px rgba(16,185,129,0.06);transition:all 0.2s;">
                <div>
                    {{-- Header Tiket & Step Payment --}}
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.85rem;">
                        <span style="background:#ecfdf5;color:#047857;padding:0.25rem 0.65rem;border-radius:8px;font-weight:900;font-size:0.75rem;border:1px solid #a7f3d0;">
                            💳 Step {{ $log->step_order }}: Pencairan Kas Payment
                        </span>
                        <span style="font-size:0.72rem;color:#64748b;font-weight:700;background:white;padding:0.25rem 0.5rem;border-radius:6px;border:1px solid #e2e8f0;">
                            {{ $pr->ticket_number }}
                        </span>
                    </div>

                    {{-- Nama Barang --}}
                    <h3 style="margin:0 0 0.35rem;font-size:1.15rem;font-weight:900;color:#0f172a;line-height:1.3;">
                        {{ $pr->item_name }}
                    </h3>

                    {{-- Info Toko & Pengaju --}}
                    <div style="font-size:0.8rem;color:#475569;font-weight:600;margin-bottom:0.85rem;background:white;padding:0.6rem 0.85rem;border-radius:10px;border:1px solid #e2e8f0;">
                        <div>👤 Diajukan: <strong style="color:#0f172a;">{{ $pr->employee?->user?->name ?? 'Karyawan' }}</strong></div>
                        <div style="margin-top:0.2rem;">📍 Cabang: <strong style="color:#0369a1;">{{ $pr->outlet?->name ?? 'Global' }}</strong></div>
                    </div>

                    {{-- Tagihan Nominal --}}
                    <div style="background:white;border:1.5px solid #a7f3d0;padding:0.75rem 1rem;border-radius:14px;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-size:0.78rem;font-weight:800;color:#065f46;">Total Tagihan Kas:</span>
                        <span style="font-size:1.3rem;font-weight:900;color:#059669;letter-spacing:-0.02em;">Rp {{ number_format($pr->total_price, 0, ',', '.') }}</span>
                    </div>

                    @if($attachUrl)
                        <div style="margin-bottom:1.25rem;">
                            <div style="font-size:0.72rem;font-weight:800;color:#065f46;margin-bottom:0.35rem;">📎 Dokumen Pengajuan:</div>
                            @if($isPdf)
                                <a href="{{ $attachUrl }}" target="_blank" style="display:inline-block;font-size:0.75rem;font-weight:800;color:#0369a1;text-decoration:none;background:white;border:1px solid #cbd5e1;padding:0.35rem 0.75rem;border-radius:8px;">
                                    📄 Buka PDF ↗
                                </a>
                            @else
                                <div style="position:relative;width:100%;height:100px;border-radius:10px;overflow:hidden;border:1px solid #a7f3d0;background:#000;cursor:pointer;" @click.stop="lightboxImg = '{{ $attachUrl }}'">
                                    <img src="{{ $attachUrl }}" alt="Lampiran" style="width:100%;height:100%;object-fit:cover;">
                                    <div style="position:absolute;bottom:4px;right:4px;background:rgba(0,0,0,0.7);color:white;padding:0.15rem 0.4rem;border-radius:4px;font-size:0.65rem;font-weight:800;">
                                        🔍 Zoom
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Payment Actions --}}
                <div style="display:flex;flex-direction:column;gap:0.6rem;border-top:1px solid #bbf7d0;padding-top:1rem;">
                    <div style="display:flex;gap:0.5rem;">
                        <button type="button" wire:click="openDetail({{ $pr->id }})"
                            style="flex:1;background:white;color:#334155;border:1px solid #cbd5e1;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;">
                            🔍 Detail Lengkap
                        </button>
                        <button type="button" wire:click="openRollbackModal({{ $pr->id }}, {{ $log->id }})"
                            style="flex:1;background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;">
                            ↩ Rollback
                        </button>
                    </div>
                    <button wire:click="openPaymentModal({{ $log->id }})"
                        style="width:100%;background:#059669;color:#ffffff;border:none;padding:0.75rem;border-radius:10px;font-size:0.85rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.5rem;box-shadow:0 4px 14px rgba(5,150,105,0.25);">
                        💳 Bayar & Upload Bukti Transfer
                    </button>
                </div>
            </div>
            @endif
        @empty
            <div style="grid-column:1/-1;background:white;border-radius:20px;border:1px solid #e2e8f0;padding:3.5rem;text-align:center;color:#94a3b8;font-style:italic;">
                Tidak ada antrean pembayaran pembelian saat ini.
            </div>
        @endforelse

        {{-- LIGHTBOX OVERLAY UNTUK ZOOM FOTO PAYMENT --}}
        <template x-if="lightboxImg">
            <div style="position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,0.85);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:1.5rem;" @click.self="lightboxImg = null">
                <div style="position:relative;max-width:90vw;max-height:90vh;">
                    <button @click="lightboxImg = null" style="position:absolute;top:-40px;right:0;background:none;border:none;color:white;font-size:2.5rem;cursor:pointer;font-weight:bold;">&times;</button>
                    <img :src="lightboxImg" style="max-width:90vw;max-height:85vh;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);object-fit:contain;">
                </div>
            </div>
        </template>
    </div>
    @endif

    {{-- ── TAB 3: Riwayat Persetujuan & Pembayaran ── --}}
    @if($activeTab === 'history')
    <div style="background:white;border-radius:20px;border:1px solid #e2e8f0;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,0.02);">
        <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
            <thead>
                <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                    <th style="padding:0.85rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">No. Tiket</th>
                    <th style="padding:0.85rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Barang & Outlet</th>
                    <th style="padding:0.85rem 1rem;text-align:right;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Nominal</th>
                    <th style="padding:0.85rem 1rem;text-align:center;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Status Flow</th>
                    <th style="padding:0.85rem 1rem;text-align:center;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($historyLogs as $log)
                    @php $pr = $log->approvable; @endphp
                    @if($pr)
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:0.85rem 1rem;font-weight:800;color:#0f172a;">
                            <div>{{ $pr->ticket_number }}</div>
                            <div style="font-size:0.7rem;color:#94a3b8;font-weight:600;">{{ $log->action_at ? \Carbon\Carbon::parse($log->action_at)->translatedFormat('d M Y, H:i') : '-' }}</div>
                        </td>
                        <td style="padding:0.85rem 1rem;">
                            <div style="font-weight:800;color:#0f172a;">{{ $pr->item_name }}</div>
                            <div style="font-size:0.72rem;color:#64748b;">📍 {{ $pr->outlet?->name ?? 'Global' }} • {{ $pr->employee?->user?->name ?? '-' }}</div>
                        </td>
                        <td style="padding:0.85rem 1rem;text-align:right;font-weight:800;color:#0f172a;">
                            Rp {{ number_format($pr->total_price, 0, ',', '.') }}
                        </td>
                        <td style="padding:0.85rem 1rem;text-align:center;">
                            @if($pr->status === 'paid')
                                <span style="background:#ecfdf5;color:#047857;padding:0.25rem 0.6rem;border-radius:8px;font-weight:900;font-size:0.72rem;">
                                    ✅ LUNAS (PAID)
                                </span>
                            @elseif($log->status === 'approved')
                                <span style="background:#e0f2fe;color:#0369a1;padding:0.25rem 0.6rem;border-radius:8px;font-weight:800;font-size:0.72rem;">
                                    DISETUJUI STEP {{ $log->step_order }}
                                </span>
                            @elseif($log->status === 'rejected')
                                <span style="background:#fee2e2;color:#dc2626;padding:0.25rem 0.6rem;border-radius:8px;font-weight:800;font-size:0.72rem;">
                                    ❌ DITOLAK
                                </span>
                            @endif
                        </td>
                        <td style="padding:0.85rem 1rem;text-align:center;">
                            <div style="display:flex;gap:0.4rem;justify-content:center;align-items:center;">
                                <button wire:click="openDetail({{ $pr->id }})"
                                    style="background:#f1f5f9;color:#475569;border:none;padding:0.35rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                    Detail
                                </button>
                                @if(in_array($log->status, ['approved', 'rejected']) && $pr->status !== 'paid')
                                <button wire:click="openRollbackModal({{ $pr->id }}, {{ $log->id }})"
                                    style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.35rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                    ↩ Rollback
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="5" style="padding:3.5rem;text-align:center;color:#94a3b8;font-style:italic;">Belum ada riwayat persetujuan atau pembayaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:1rem;">
            {{ $historyLogs->links() }}
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL PENOLAKAN SATUAN (REJECT MODAL)                        --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($showRejectModal)
    <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="$set('showRejectModal', false)" style="position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);"></div>
        <div style="position:relative;z-index:100000;background:white;border-radius:20px;padding:1.75rem;max-width:440px;width:100%;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1.25rem;">
                <div style="width:2.5rem;height:2.5rem;border-radius:12px;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:1.25rem;">
                    ✕
                </div>
                <div>
                    <h3 style="margin:0;font-size:1.05rem;font-weight:900;color:#0f172a;">Tolak Pengajuan Pembelian</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.75rem;color:#64748b;">Berikan alasan penolakan untuk pengaju</p>
                </div>
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.72rem;font-weight:800;color:#475569;margin-bottom:0.35rem;text-transform:uppercase;">Alasan Penolakan</label>
                <textarea wire:model="rejectNotes" rows="3" placeholder="Tuliskan alasan penolakan secara jelas..."
                    style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.65rem 0.85rem;border-radius:12px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;"></textarea>
            </div>

            <div style="display:flex;gap:0.75rem;">
                <button type="button" wire:click="$set('showRejectModal', false)"
                    style="flex:1;background:#f1f5f9;color:#475569;border:none;padding:0.7rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="confirmReject"
                    style="flex:1;background:#ef4444;color:white;border:none;padding:0.7rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 12px rgba(239,68,68,0.3);">
                    Konfirmasi Tolak
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL PENOLAKAN MASSAL (BATCH REJECT MODAL)                  --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($showBatchRejectModal)
    <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="$set('showBatchRejectModal', false)" style="position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);"></div>
        <div style="position:relative;z-index:100000;background:white;border-radius:20px;padding:1.75rem;max-width:450px;width:100%;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1.25rem;">
                <div style="width:2.5rem;height:2.5rem;border-radius:12px;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:1.25rem;">
                    ✕
                </div>
                <div>
                    <h3 style="margin:0;font-size:1.05rem;font-weight:900;color:#0f172a;">Tolak {{ count($selectedLogIds) }} Pengajuan Massal</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.75rem;color:#64748b;">Seluruh item terpilih akan ditolak sekaligus</p>
                </div>
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.72rem;font-weight:800;color:#475569;margin-bottom:0.35rem;text-transform:uppercase;">Alasan Penolakan Massal</label>
                <textarea wire:model="batchRejectNotes" rows="3" placeholder="Tuliskan alasan penolakan..."
                    style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.65rem 0.85rem;border-radius:12px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;"></textarea>
            </div>

            <div style="display:flex;gap:0.75rem;">
                <button type="button" wire:click="$set('showBatchRejectModal', false)"
                    style="flex:1;background:#f1f5f9;color:#475569;border:none;padding:0.7rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="executeBatchReject"
                    style="flex:1;background:#ef4444;color:white;border:none;padding:0.7rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 12px rgba(239,68,68,0.3);">
                    Konfirmasi Tolak Semua
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL OPSI ROLLBACK (1 STEP ATAU KE PENGAJU)                 --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($showRollbackModal)
    <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="$set('showRollbackModal', false)" style="position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);"></div>
        <div style="position:relative;z-index:100000;background:white;border-radius:24px;padding:2rem;max-width:480px;width:100%;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1.25rem;">
                <div style="width:2.75rem;height:2.75rem;border-radius:14px;background:#fef3c7;color:#d97706;display:flex;align-items:center;justify-content:center;font-size:1.35rem;">
                    ↩
                </div>
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:900;color:#0f172a;">Opsi Rollback Pengajuan</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#64748b;">Pilih jenis pengembalian status pengajuan</p>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:0.75rem;margin-bottom:1.25rem;">
                <label style="display:flex;align-items:flex-start;gap:0.75rem;background:{{ $rollbackType === 'one_step' ? '#f0fdf4' : '#f8fafc' }};border:1.5px solid {{ $rollbackType === 'one_step' ? '#10b981' : '#e2e8f0' }};padding:0.85rem 1rem;border-radius:14px;cursor:pointer;">
                    <input type="radio" wire:model.live="rollbackType" value="one_step" style="accent-color:#10b981;margin-top:0.2rem;">
                    <div>
                        <div style="font-weight:900;font-size:0.85rem;color:#0f172a;">↩ Mundur 1 Step Sebelumnya</div>
                        <div style="font-size:0.75rem;color:#64748b;margin-top:0.15rem;">Mengembalikan status pending ke approver step sebelumnya.</div>
                    </div>
                </label>

                <label style="display:flex;align-items:flex-start;gap:0.75rem;background:{{ $rollbackType === 'to_creator' ? '#eff6ff' : '#f8fafc' }};border:1.5px solid {{ $rollbackType === 'to_creator' ? '#3b82f6' : '#e2e8f0' }};padding:0.85rem 1rem;border-radius:14px;cursor:pointer;">
                    <input type="radio" wire:model.live="rollbackType" value="to_creator" style="accent-color:#3b82f6;margin-top:0.2rem;">
                    <div>
                        <div style="font-weight:900;font-size:0.85rem;color:#0f172a;">⏪ Kembalikan Penuh ke Pengaju (Step 1)</div>
                        <div style="font-size:0.75rem;color:#64748b;margin-top:0.15rem;">Mereset seluruh tahapan persetujuan kembali ke awal (Step 1).</div>
                    </div>
                </label>
            </div>

            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.72rem;font-weight:800;color:#475569;margin-bottom:0.35rem;text-transform:uppercase;">Alasan / Catatan Rollback</label>
                <textarea wire:model="rollbackReason" rows="2" placeholder="Tuliskan catatan rollback..."
                    style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.65rem 0.85rem;border-radius:12px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;"></textarea>
            </div>

            <div style="display:flex;gap:0.75rem;">
                <button type="button" wire:click="$set('showRollbackModal', false)"
                    style="flex:1;background:#f1f5f9;color:#475569;border:none;padding:0.75rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="confirmRollback"
                    style="flex:1;background:#0f172a;color:white;border:none;padding:0.75rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 14px rgba(15,23,42,0.25);">
                    ✓ Jalankan Rollback
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL PEMBAYARAN & PENCAIRAN KAS (SAMA DENGAN APPROVALS/EXPENSE) --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($showPaymentModal)
    @php
        $targetPr = $paymentTargetId ? \App\Models\PurchaseRequest::with('employee')->find($paymentTargetId) : null;
    @endphp
    <div style="position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,0.65);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:1rem;"
        x-data="{
            compressAndUpload(event) {
                const file = event.target.files[0];
                if (!file) return;

                if (!file.type.startsWith('image/')) {
                    @this.upload('paymentProofFile', file);
                    return;
                }

                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = (e) => {
                    const img = new Image();
                    img.src = e.target.result;
                    img.onload = () => {
                        const MAX_WIDTH = 1200;
                        const MAX_HEIGHT = 1200;
                        let width = img.width;
                        let height = img.height;

                        if (width > height) {
                            if (width > MAX_WIDTH) {
                                height *= MAX_WIDTH / width;
                                width = MAX_WIDTH;
                            }
                        } else {
                            if (height > MAX_HEIGHT) {
                                width *= MAX_HEIGHT / height;
                                height = MAX_HEIGHT;
                            }
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob((blob) => {
                            if (!blob) {
                                @this.upload('paymentProofFile', file);
                                return;
                            }
                            const compressedFile = new File([blob], file.name || 'payment_proof.jpg', {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            @this.upload('paymentProofFile', compressedFile);
                            event.target.value = '';
                        }, 'image/jpeg', 0.80);
                    };
                };
            }
        }">
        <div style="background:white;border-radius:24px;width:100%;max-width:500px;padding:1.75rem;box-shadow:0 25px 60px rgba(0,0,0,0.3);max-height:90vh;overflow-y:auto;">
            {{-- Modal Header --}}
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.75rem;">
                <div>
                    <h3 style="margin:0;font-size:1.15rem;font-weight:900;color:#0f172a;">Proses Pembayaran & Pencairan Pembelian</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#64748b;font-weight:600;">Selesaikan alur verifikasi & bukti pencairan kas pembelian.</p>
                </div>
                <button type="button" wire:click="closePaymentModal" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
            </div>

            @if($paymentStep === 1)
                {{-- Step 1: Select Payment Method --}}
                <div style="display:flex;flex-direction:column;gap:0.75rem;margin-bottom:1.5rem;">
                    <label style="font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Pilih Metode / Sumber Kas Pembayaran:</label>

                    <button type="button" wire:click="selectPaymentMethod('kas_beban')"
                        style="text-align:left;padding:0.9rem 1.1rem;background:#f8fafc;border:1.5px solid #cbd5e1;border-radius:14px;font-weight:800;font-size:0.88rem;color:#0f172a;cursor:pointer;display:flex;justify-content:space-between;align-items:center;transition:all 0.2s;">
                        <span>💵 Kas Beban Perusahaan</span>
                        <span style="font-size:0.9rem;color:#94a3b8;">→</span>
                    </button>

                    @foreach(['bca' => 'Kas Bank BCA', 'mandiri' => 'Kas Bank Mandiri', 'bni' => 'Kas Bank BNI'] as $key => $label)
                        <button type="button" wire:click="selectPaymentMethod('{{ $key }}')"
                            style="text-align:left;padding:0.9rem 1.1rem;background:#f8fafc;border:1.5px solid #cbd5e1;border-radius:14px;font-weight:800;font-size:0.88rem;color:#0f172a;cursor:pointer;display:flex;justify-content:space-between;align-items:center;transition:all 0.2s;">
                            <span>🏦 {{ $label }}</span>
                            <span style="font-size:0.9rem;color:#94a3b8;">→</span>
                        </button>
                    @endforeach
                </div>
            @else
                {{-- Step 2: Form & Verification --}}
                <div style="display:flex;flex-direction:column;gap:1.25rem;margin-bottom:1.5rem;">
                    {{-- Metode Terpilih --}}
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:12px;display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;">Metode Dipilih:</div>
                            <div style="font-weight:900;font-size:0.88rem;color:#0f172a;">
                                {{ $paymentMethod === 'kas_beban' ? 'Kas Beban Perusahaan' : 'Kas Bank ' . strtoupper($paymentMethod) }}
                            </div>
                        </div>
                        <button type="button" wire:click="$set('paymentStep', 1)" style="background:white;border:1px solid #cbd5e1;padding:0.35rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:800;color:#0284c7;cursor:pointer;">
                            Ubah
                        </button>
                    </div>

                    @if($paymentMethod === 'kas_beban')
                        {{-- Kas Beban WA Step 1: Kirim ke Admin Saldo --}}
                        <div style="border:1.5px solid {{ $waKirimSent ? '#a7f3d0' : '#cbd5e1' }};background:{{ $waKirimSent ? '#ecfdf5' : '#ffffff' }};padding:0.9rem;border-radius:14px;">
                            <div style="font-size:0.8rem;font-weight:800;color:#0f172a;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.4rem;">
                                <span style="background:{{ $waKirimSent ? '#059669' : '#64748b' }};color:white;width:1.35rem;height:1.35rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:0.72rem;font-weight:900;">1</span>
                                Kirim WA ke Admin Saldo
                            </div>
                            <div style="display:flex;gap:0.5rem;padding-left:1.75rem;align-items:center;">
                                <a href="{{ $targetPr ? $targetPr->whatsapp_kirim_url : '#' }}" target="_blank"
                                     style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:0.3rem;">
                                     📲 Buka WhatsApp
                                </a>
                                @if(!$waKirimSent)
                                    <button type="button" wire:click="confirmWaKirim" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-weight:800;cursor:pointer;">
                                        Sudah Kirim
                                    </button>
                                @else
                                    <span style="font-size:0.78rem;font-weight:900;color:#059669;display:flex;align-items:center;gap:0.2rem;">✓ Terkonfirmasi</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Bukti & Catatan --}}
                    <div style="border:1.5px solid {{ ($paymentProofFile || $existingPaymentProof || $paymentNotes) ? '#a7f3d0' : '#cbd5e1' }};background:{{ ($paymentProofFile || $existingPaymentProof || $paymentNotes) ? '#ecfdf5' : '#ffffff' }};padding:0.9rem;border-radius:14px;">
                        <div style="font-size:0.8rem;font-weight:800;color:#0f172a;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.4rem;">
                            <span style="background:{{ ($paymentProofFile || $existingPaymentProof || $paymentNotes) ? '#059669' : '#64748b' }};color:white;width:1.35rem;height:1.35rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:0.72rem;font-weight:900;">
                                {{ $paymentMethod === 'kas_beban' ? '2' : '1' }}
                            </span>
                            Lampirkan Bukti & Catatan
                        </div>

                        <div style="padding-left:1.75rem;display:flex;flex-direction:column;gap:0.75rem;">
                            <div>
                                <label style="display:block;font-size:0.7rem;font-weight:800;color:#64748b;margin-bottom:0.3rem;">Bukti Gambar / PDF (Opsional)</label>

                                @if($paymentProofFile)
                                    <div style="position:relative;width:6.5rem;height:6.5rem;border-radius:10px;border:1px solid #cbd5e1;overflow:hidden;margin-bottom:0.4rem;background:#f8fafc;display:flex;align-items:center;justify-content:center;">
                                        @if(in_array(strtolower($paymentProofFile->getClientOriginalExtension()), ['jpg','jpeg','png','webp']))
                                            <img src="{{ $paymentProofFile->temporaryUrl() }}" style="width:100%;height:100%;object-fit:cover;">
                                        @else
                                            <span style="font-size:0.72rem;font-weight:800;color:#ef4444;">PDF Berkas</span>
                                        @endif
                                        <button type="button" wire:click="$set('paymentProofFile', null)" style="position:absolute;top:2px;right:2px;background:#ef4444;color:white;border:none;border-radius:50%;width:1.25rem;height:1.25rem;cursor:pointer;font-weight:900;font-size:0.7rem;">×</button>
                                    </div>
                                @endif

                                <div style="display:flex;align-items:center;gap:0.5rem;">
                                    <label for="purchasePaymentProofInput" style="background:#0284c7;color:white;padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-weight:800;cursor:pointer;display:inline-block;">
                                        📎 {{ $paymentProofFile ? 'Ubah File' : 'Pilih File Bukti' }}
                                    </label>
                                    <input id="purchasePaymentProofInput" type="file" @change="compressAndUpload($event)" style="display:none;" accept="image/*,application/pdf">
                                    <div wire:loading wire:target="paymentProofFile" style="font-size:0.75rem;color:#0284c7;font-weight:800;">Mengunggah...</div>
                                </div>
                            </div>

                            <div>
                                <label style="display:block;font-size:0.7rem;font-weight:800;color:#64748b;margin-bottom:0.3rem;">No. Referensi / Rekening Tujuan (Opsional)</label>
                                <input type="text" wire:model.live="paymentProofText" placeholder="Contoh: BCA 889102839 a/n CV Toko Maju"
                                    style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                            </div>

                            <div>
                                <label style="display:block;font-size:0.7rem;font-weight:800;color:#64748b;margin-bottom:0.3rem;">Catatan Pembayaran (Wajib)</label>
                                <textarea wire:model.live="paymentNotes" placeholder="Contoh: Selesai di-transfer via M-Banking / Kasir..." rows="2"
                                    style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;font-family:inherit;"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- WA Konfirmasi Karyawan Pengaju --}}
                    <div style="border:1.5px solid {{ $waKonfirmasiSent ? '#a7f3d0' : '#cbd5e1' }};background:{{ $waKonfirmasiSent ? '#ecfdf5' : '#ffffff' }};padding:0.9rem;border-radius:14px;">
                        <div style="font-size:0.8rem;font-weight:800;color:#0f172a;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.4rem;">
                            <span style="background:{{ $waKonfirmasiSent ? '#059669' : '#64748b' }};color:white;width:1.35rem;height:1.35rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:0.72rem;font-weight:900;">
                                {{ $paymentMethod === 'kas_beban' ? '3' : '2' }}
                            </span>
                            Kirim WA Konfirmasi ke Pengaju
                        </div>
                        <div style="display:flex;gap:0.5rem;padding-left:1.75rem;align-items:center;">
                            <a href="{{ $targetPr ? $targetPr->whatsapp_konfirmasi_url : '#' }}" target="_blank"
                                style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:0.3rem;">
                                📲 Buka WA Konfirmasi
                            </a>
                            @if(!$waKonfirmasiSent)
                                <button type="button" wire:click="confirmWaKonfirmasi" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-weight:800;cursor:pointer;">
                                    Sudah Kirim
                                </button>
                            @else
                                <span style="font-size:0.78rem;font-weight:900;color:#059669;display:flex;align-items:center;gap:0.2rem;">✓ Terkonfirmasi</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @error('paymentProofFile') 
                <span style="font-size:0.75rem;color:#ef4444;font-weight:800;display:block;margin-bottom:0.5rem;">{{ $message }}</span> 
            @enderror
            @error('paymentNotes') 
                <span style="font-size:0.75rem;color:#ef4444;font-weight:800;display:block;margin-bottom:0.5rem;">{{ $message }}</span> 
            @enderror

            {{-- Footer Buttons --}}
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;border-top:1px solid #f1f5f9;padding-top:1rem;">
                <button type="button" wire:click="closePaymentModal"
                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.6rem 1.1rem;border-radius:10px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                @if($paymentStep === 2)
                    @php
                        $waCondition = ($paymentMethod === 'kas_beban' ? ($waKirimSent && $waKonfirmasiSent) : $waKonfirmasiSent);
                        $hasFileOrNotes = ($paymentProofFile || $existingPaymentProof || !empty(trim($paymentNotes)) || !empty(trim($paymentProofText)));
                        $canSubmit = $waCondition && $hasFileOrNotes;
                    @endphp
                    <button type="button" wire:click="submitPayment" wire:loading.attr="disabled"
                        style="padding:0.6rem 1.35rem;border-radius:10px;font-weight:900;font-size:0.85rem;cursor:pointer;border:none;{{ $canSubmit ? 'background:#059669;color:white;box-shadow:0 4px 12px rgba(5,150,105,0.25);' : 'background:#cbd5e1;color:#94a3b8;cursor:not-allowed;' }}"
                        @if(!$canSubmit) disabled @endif>
                        ✓ Simpan & Cairkan Dana (Lunas)
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- MODAL DETAIL PEMBELIAN SANGAT LENGKAP                       --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @if($showDetailModal && $selectedPurchase)
    <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="closeDetail" style="position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(6px);"></div>
        <div style="position:relative;z-index:100000;background:white;border-radius:24px;padding:2rem;max-width:620px;width:100%;box-shadow:0 30px 60px -15px rgba(0,0,0,0.3);border:1px solid #f1f5f9;max-height:90vh;overflow-y:auto;">
            {{-- Detail Header --}}
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;padding-bottom:1rem;border-bottom:1px solid #f1f5f9;">
                <div>
                    <span style="font-size:0.72rem;background:#e0f2fe;color:#0369a1;padding:0.2rem 0.5rem;border-radius:6px;font-weight:900;">{{ $selectedPurchase->ticket_number }}</span>
                    <h3 style="margin:0.4rem 0 0;font-size:1.25rem;font-weight:900;color:#0f172a;">{{ $selectedPurchase->item_name }}</h3>
                </div>
                <button wire:click="closeDetail" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;font-weight:800;cursor:pointer;font-size:1.1rem;color:#64748b;">&times;</button>
            </div>

            {{-- Data Grid Sesuai Form Isian Standar Pengajuan Pembelian --}}
            @php
                $notes = $selectedPurchase->notes ?? '';
                $supplier = '';
                $iposNo = '';
                $cleanNotes = $notes;

                if (preg_match('/\[Suplier:\s*([^\]]+)\]/', $notes, $matches)) {
                    $supplier = trim($matches[1]);
                    $cleanNotes = trim(str_replace($matches[0], '', $cleanNotes));
                }

                if (preg_match('/\(No\.\s*IPOS:\s*([^)]+)\)/i', $notes, $matchesIpos)) {
                    $iposNo = trim($matchesIpos[1]);
                    $cleanNotes = trim(str_replace($matchesIpos[0], '', $cleanNotes));
                }

                if (!$supplier && str_starts_with($selectedPurchase->item_name, 'Pembelian - ')) {
                    $supplier = trim(substr($selectedPurchase->item_name, 12));
                }
            @endphp

            <div style="display:flex;flex-direction:column;gap:0.85rem;margin-bottom:1.25rem;">
                {{-- 1. Baris: Tanggal Pemakaian & No. IPOS --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:14px;border:1px solid #f1f5f9;">
                        <div style="font-size:0.65rem;color:#94a3b8;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">Tanggal Pemakaian</div>
                        <div style="font-size:0.88rem;font-weight:800;color:#0f172a;margin-top:0.2rem;">
                            {{ \Carbon\Carbon::parse($selectedPurchase->created_at)->translatedFormat('d F Y') }}
                        </div>
                    </div>
                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:14px;border:1px solid #f1f5f9;">
                        <div style="font-size:0.65rem;color:#94a3b8;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">No. IPOS</div>
                        <div style="font-size:0.88rem;font-weight:800;color:{{ $iposNo ? '#0f172a' : '#94a3b8' }};margin-top:0.2rem;">
                            {{ $iposNo ?: '-' }}
                        </div>
                    </div>
                </div>

                {{-- 2. Baris: Nominal Pengeluaran --}}
                <div style="background:#f0fdf4;padding:0.85rem 1rem;border-radius:14px;border:1.5px solid #bbf7d0;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:0.65rem;color:#166534;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">Nominal Pengeluaran</div>
                        <div style="font-size:1.35rem;font-weight:900;color:#059669;margin-top:0.1rem;">
                            Rp {{ number_format($selectedPurchase->total_price, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                {{-- 3. Baris: Nama Suplier --}}
                <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:14px;border:1px solid #f1f5f9;">
                    <div style="font-size:0.65rem;color:#94a3b8;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">Nama Suplier</div>
                    <div style="font-size:0.92rem;font-weight:800;color:#0f172a;margin-top:0.2rem;">
                        🏢 {{ $supplier ?: ($selectedPurchase->item_name ?: '-') }}
                    </div>
                </div>

                {{-- 4. Baris: Info Karyawan & Cabang / Alokasi Unit --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:14px;border:1px solid #f1f5f9;">
                        <div style="font-size:0.65rem;color:#94a3b8;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">Cabang / Alokasi Unit</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0369a1;margin-top:0.2rem;">
                            📍 {{ $selectedPurchase->outlet?->name ?? 'Global' }}
                        </div>
                    </div>
                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:14px;border:1px solid #f1f5f9;">
                        <div style="font-size:0.65rem;color:#94a3b8;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">Karyawan Pengaju</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.2rem;">
                            👤 {{ $selectedPurchase->employee?->user?->name ?? '-' }}
                            @if($selectedPurchase->employee?->position)
                                <span style="font-size:0.7rem;color:#64748b;font-weight:600;display:block;">({{ $selectedPurchase->employee->position->title }})</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 5. Baris: Catatan --}}
                <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:14px;border:1px solid #f1f5f9;">
                    <div style="font-size:0.65rem;color:#94a3b8;font-weight:900;text-transform:uppercase;letter-spacing:0.04em;">Catatan</div>
                    <div style="font-size:0.85rem;font-weight:600;color:#334155;margin-top:0.25rem;line-height:1.4;">
                        {{ $cleanNotes ?: '-' }}
                    </div>
                </div>
            </div>

            {{-- Lampiran Dokumen / Foto Pengajuan dengan Visual Preview & Zoom --}}
            @if($selectedPurchase->attachment_url)
            <div style="margin-bottom:1.25rem;background:#f8fafc;padding:0.9rem 1rem;border-radius:14px;border:1px solid #e2e8f0;">
                <div style="font-size:0.68rem;color:#64748b;font-weight:800;text-transform:uppercase;margin-bottom:0.6rem;display:flex;justify-content:space-between;align-items:center;">
                    <span>📎 Lampiran Dokumen / Brosur Pengajuan</span>
                </div>
                @php
                    $detailAttach = asset('storage/' . $selectedPurchase->attachment_url);
                    $detailIsPdf = str_ends_with(strtolower($selectedPurchase->attachment_url), '.pdf');
                @endphp
                @if($detailIsPdf)
                    <a href="{{ $detailAttach }}" target="_blank"
                       style="display:inline-flex;align-items:center;gap:0.5rem;background:#e0f2fe;color:#0369a1;padding:0.65rem 1rem;border-radius:10px;font-size:0.8rem;font-weight:800;text-decoration:none;border:1px solid #bae6fd;">
                        📄 Buka Berkas PDF Pengajuan ↗
                    </a>
                @else
                    <div style="position:relative;width:100%;max-height:220px;height:180px;border-radius:12px;overflow:hidden;border:1.5px solid #cbd5e1;background:#0f172a;cursor:pointer;"
                         @click.stop="lightboxImg = '{{ $detailAttach }}'">
                        <img src="{{ $detailAttach }}" alt="Lampiran Pengajuan" style="width:100%;height:100%;object-fit:cover;opacity:0.92;transition:opacity 0.2s;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.92'">
                        <div style="position:absolute;bottom:8px;right:8px;background:rgba(15,23,42,0.85);backdrop-filter:blur(4px);color:white;padding:0.3rem 0.65rem;border-radius:8px;font-size:0.72rem;font-weight:800;display:flex;align-items:center;gap:0.35rem;box-shadow:0 2px 8px rgba(0,0,0,0.3);">
                            🔍 Klik untuk Memperbesar Foto
                        </div>
                    </div>
                @endif
            </div>
            @endif

            {{-- Riwayat Step Audit Trail Lengkap --}}
            <div style="background:#f8fafc;padding:1rem;border-radius:14px;margin-bottom:1.25rem;border:1px solid #e2e8f0;">
                <div style="font-size:0.72rem;font-weight:900;color:#0f172a;text-transform:uppercase;margin-bottom:0.6rem;letter-spacing:0.04em;">
                    📋 Histori Otorisasi & Step Approval
                </div>
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    @foreach($selectedPurchase->approvalLogs as $aLog)
                        <div style="background:white;padding:0.6rem 0.85rem;border-radius:10px;border:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;font-size:0.78rem;">
                            <div>
                                <strong style="color:#0f172a;">Step {{ $aLog->step_order }}: {{ $aLog->position?->title ?? 'Approver' }}</strong>
                                <div style="font-size:0.7rem;color:#64748b;">
                                    Status: <strong style="color:{{ $aLog->status === 'approved' ? '#047857' : ($aLog->status === 'rejected' ? '#dc2626' : '#0284c7') }};">{{ strtoupper($aLog->status) }}</strong>
                                    @if($aLog->actionUser) • Oleh: {{ $aLog->actionUser->name }} @endif
                                    @if($aLog->action_at) • {{ \Carbon\Carbon::parse($aLog->action_at)->translatedFormat('d M Y H:i') }} @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Status Pencairan Kas (Jika sudah Paid) --}}
            @if($selectedPurchase->paid_at)
            <div style="background:#ecfdf5;border:1.5px solid #a7f3d0;padding:1rem;border-radius:14px;margin-bottom:1.25rem;">
                <div style="font-weight:900;font-size:0.85rem;color:#065f46;margin-bottom:0.25rem;">✅ Telah Dicairkan & Dibayar (Paid)</div>
                <div style="font-size:0.78rem;color:#047857;font-weight:700;">
                    Dibayar oleh: <strong>{{ $selectedPurchase->payer?->name ?? 'Staf Payment' }}</strong> pada {{ \Carbon\Carbon::parse($selectedPurchase->paid_at)->translatedFormat('d F Y, H:i') }}
                </div>
                @if($selectedPurchase->payment_proof_file)
                    <div style="margin-top:0.65rem;">
                        @if(str_starts_with($selectedPurchase->payment_proof_file, 'text:'))
                            <span style="font-size:0.78rem;color:#065f46;font-weight:800;">Ref Transfer: {{ substr($selectedPurchase->payment_proof_file, 5) }}</span>
                        @else
                            @php
                                $paidProofUrl = asset('storage/' . $selectedPurchase->payment_proof_file);
                            @endphp
                            <div style="position:relative;width:120px;height:80px;border-radius:8px;overflow:hidden;border:1.5px solid #10b981;background:#0f172a;cursor:pointer;"
                                 @click.stop="lightboxImg = '{{ $paidProofUrl }}'">
                                <img src="{{ $paidProofUrl }}" alt="Bukti Transfer" style="width:100%;height:100%;object-fit:cover;">
                                <div style="position:absolute;bottom:3px;right:3px;background:rgba(0,0,0,0.7);color:white;padding:0.1rem 0.35rem;border-radius:4px;font-size:0.62rem;font-weight:800;">
                                    🔍 Zoom
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
            @endif

            {{-- Action Buttons in Detail Modal --}}
            <div style="display:flex;gap:0.75rem;margin-top:1rem;">
                @if($selectedPurchase->status !== 'paid')
                    <button type="button" wire:click="openRollbackModal({{ $selectedPurchase->id }}, null)"
                        style="flex:1;background:#fffbeb;color:#b45309;border:1.5px solid #fde68a;padding:0.75rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.4rem;">
                        ↩ Opsi Rollback (1 Step / Ke Pengaju)
                    </button>
                @endif
                <button wire:click="closeDetail"
                    style="flex:1;background:#0f172a;color:white;border:none;padding:0.75rem;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;">
                    Tutup Detail
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- GLOBAL IN-PAGE LIGHTBOX IMAGE ZOOM MODAL                     --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <template x-if="lightboxImg">
        <div style="position:fixed;inset:0;z-index:9999999;background:rgba(15,23,42,0.9);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:1.5rem;" @click.self="lightboxImg = null">
            <div style="position:relative;max-width:92vw;max-height:92vh;display:flex;flex-direction:column;align-items:center;">
                <button @click="lightboxImg = null"
                    style="position:absolute;top:-45px;right:0;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);color:white;width:2.5rem;height:2.5rem;border-radius:50%;font-size:1.5rem;cursor:pointer;font-weight:bold;display:flex;align-items:center;justify-content:center;transition:background 0.2s;"
                    onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.15)'">
                    &times;
                </button>
                <img :src="lightboxImg" style="max-width:90vw;max-height:85vh;border-radius:16px;box-shadow:0 25px 60px -12px rgba(0,0,0,0.75);object-fit:contain;border:2px solid rgba(255,255,255,0.1);">
                <div style="margin-top:0.75rem;color:#94a3b8;font-size:0.75rem;font-weight:700;">Klik area gelap di luar gambar atau tombol silang untuk menutup</div>
            </div>
        </div>
    </template>

</div>
