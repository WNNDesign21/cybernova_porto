<div>
    {{-- ===== SESSION FLASH ===== --}}
    @if(session()->has('success'))
        <div style="background:#dcfce7;color:#15803d;padding:0.75rem 1.25rem;border-radius:12px;margin-bottom:1.5rem;font-weight:700;font-size:0.85rem;display:flex;justify-content:space-between;align-items:center;">
            <span>✓ {{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" style="background:none;border:none;color:#15803d;font-weight:900;cursor:pointer;">✕</button>
        </div>
    @endif
    @if(session()->has('error'))
        <div style="background:#fee2e2;color:#b91c1c;padding:0.75rem 1.25rem;border-radius:12px;margin-bottom:1.5rem;font-weight:700;font-size:0.85rem;">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    {{-- ===== HEADER ===== --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:900;color:#0f172a;margin:0;">Persetujuan Stok Opname Harian</h2>
            <p style="font-size:0.82rem;color:#64748b;margin:0.25rem 0 0 0;">Kotak masuk verifikasi dan otorisasi berjenjang laporan stok opname harian cabang.</p>
        </div>
    </div>

    {{-- ===== SEARCH BAR ===== --}}
    <div style="background:#ffffff;border-radius:14px;padding:0.75rem 1rem;border:1px solid #e2e8f0;margin-bottom:1.5rem;">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama karyawan atau nama outlet..."
            style="width:100%;border:none;outline:none;font-size:0.85rem;color:#0f172a;background:transparent;">
    </div>

    {{-- ===== TAB HEADER ===== --}}
    <div style="display:flex;gap:0.75rem;margin-bottom:1.5rem;border-bottom:2px solid #f1f5f9;padding-bottom:0.75rem;">
        <button wire:click="$set('activeTab', 'pending')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;{{ $activeTab === 'pending' ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.15);' : 'background:#f8fafc;color:#64748b;' }}">
            Menunggu Persetujuan ({{ $pendingLogs->total() }})
        </button>
        <button wire:click="$set('activeTab', 'history')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;{{ $activeTab === 'history' ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.15);' : 'background:#f8fafc;color:#64748b;' }}">
            Riwayat Persetujuan Saya
        </button>
    </div>

    @if($activeTab === 'pending')
    {{-- Sub-Filter Step Tabs --}}
    <div style="display:flex;gap:0.5rem;margin-bottom:1.25rem;flex-wrap:wrap;align-items:center;">
        <span style="font-size:0.75rem;font-weight:800;color:#64748b;margin-right:0.25rem;">Filter Tahap Step:</span>
        <button wire:click="setStepFilter('all')"
            style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === 'all' ? '#0f172a' : '#cbd5e1' }};{{ $stepFilter === 'all' ? 'background:#0f172a;color:white;' : 'background:white;color:#334155;' }}">
            Semua Antrean ({{ array_sum($stepCounts) }})
        </button>

        @foreach($stepCounts as $stNum => $stCnt)
            <button wire:click="setStepFilter('{{ $stNum }}')"
                style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === (string)$stNum ? '#0284c7' : '#cbd5e1' }};{{ $stepFilter === (string)$stNum ? 'background:#0284c7;color:white;' : 'background:white;color:#334155;' }}">
                Step {{ $stNum }} ({{ $stCnt }})
            </button>
        @endforeach
    </div>

    {{-- Pending Grid --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(350px, 1fr));gap:1.5rem;">
        @forelse($pendingLogs as $log)
            @php 
                $req = $log->approvable; 
                $hasLock = Cache::get('so_lock_' . $log->approvable_id);
            @endphp
            @if($req)
            <div style="background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;box-shadow:0 4px 12px rgba(0,0,0,0.03);padding:1.25rem;display:flex;flex-direction:column;justify-content:space-between;transition:all 0.2s;">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.75rem;">
                        <div>
                            <span style="background:#e0f2fe;color:#0369a1;font-weight:800;font-size:0.72rem;padding:0.25rem 0.65rem;border-radius:20px;display:inline-block;">
                                {{ $log->step?->step_label ?? ('Step ' . $log->step_order . ' Approval') }}
                            </span>
                            @if($log->step?->is_final_step)
                                <span style="background:#dcfce7;color:#15803d;font-weight:800;font-size:0.72rem;padding:0.25rem 0.65rem;border-radius:20px;display:inline-block;margin-left:0.25rem;">
                                    Final Step
                                </span>
                            @endif
                        </div>
                        <span style="font-size:0.75rem;color:#94a3b8;">{{ $req->work_date ? \Carbon\Carbon::parse($req->work_date)->format('d M Y') : '-' }}</span>
                    </div>

                    <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 0.25rem 0;">📍 {{ $req->outlet?->name }}</h3>
                    <p style="font-size:0.78rem;color:#64748b;margin:0 0 0.75rem 0;">
                        Pengaju: <strong>{{ $req->employee?->user?->name ?? 'Staf Toko' }}</strong>
                    </p>

                    <div style="background:#f8fafc;border-radius:10px;padding:0.75rem;margin-bottom:1rem;border:1px solid #f1f5f9;font-size:0.82rem;">
                        <div><strong>Total Uang Modal:</strong> Rp {{ number_format((float)$req->uang_modal, 0, ',', '.') }}</div>
                        <div style="margin-top:0.25rem;"><strong>Penjualan Acc:</strong> Rp {{ number_format((float)$req->penjualan_acc, 0, ',', '.') }}</div>
                        <div style="margin-top:0.25rem;">
                            <strong>Hasil Selisih:</strong> 
                            <span style="font-weight:900;color:{{ (float)$req->hasil < 0 ? '#dc2626' : ((float)$req->hasil > 0 ? '#16a34a' : '#0284c7') }}">
                                Rp {{ number_format((float)$req->hasil, 0, ',', '.') }}
                                ({{ $req->hasil_status_attribute ?? ($req->hasil < 0 ? 'Defisit' : 'Surplus') }})
                            </span>
                        </div>
                    </div>

                    @if($hasLock && $hasLock['user_id'] != Auth::id())
                        <div style="background:#fef3c7;border:1px solid #fcd34d;color:#92400e;padding:0.5rem;border-radius:8px;font-size:0.75rem;font-weight:700;margin-bottom:0.75rem;">
                            🔒 Sedang ditinjau oleh {{ $hasLock['user_name'] }} ({{ $hasLock['position'] }})
                        </div>
                    @endif
                </div>

                <div style="display:flex;gap:0.5rem;margin-top:0.75rem;pt:0.75rem;border-top:1px solid #f1f5f9;">
                    <button wire:click="openDetailModal({{ $req->id }})"
                        style="flex:1;background:#f1f5f9;color:#334155;border:none;padding:0.5rem;border-radius:8px;font-weight:800;font-size:0.78rem;cursor:pointer;text-align:center;">
                        Detail & Review
                    </button>
                    @if(!$hasLock || $hasLock['user_id'] == Auth::id())
                        <button wire:click="openFlaggedModal({{ $log->id }})"
                            style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;padding:0.5rem 0.75rem;border-radius:8px;font-weight:800;font-size:0.78rem;cursor:pointer;">
                            Revisi
                        </button>
                        <button wire:click="processApprove({{ $log->id }})"
                            style="background:#0f172a;color:#ffffff;border:none;padding:0.5rem 0.85rem;border-radius:8px;font-weight:800;font-size:0.78rem;cursor:pointer;">
                            ✓ ACC
                        </button>
                    @endif
                </div>
            </div>
            @endif
        @empty
            <div style="grid-column:1 / -1;background:#ffffff;border-radius:16px;padding:3rem;text-align:center;color:#94a3b8;border:1px dashed #cbd5e1;">
                <p style="font-weight:700;font-size:0.9rem;margin:0;">Tidak ada permohonan stok opname harian yang menunggu persetujuan Anda saat ini.</p>
            </div>
        @endforelse
    </div>
    <div style="margin-top:1.5rem;">
        {{ $pendingLogs->links() }}
    </div>

    @else
    {{-- History Table --}}
    <div style="background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
        <table style="width:100%;border-collapse:collapse;text-align:left;font-size:0.82rem;">
            <thead>
                <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#64748b;font-weight:800;font-size:0.75rem;text-transform:uppercase;">
                    <th style="padding:1rem;">TANGGAL TINDAKAN</th>
                    <th style="padding:1rem;">OUTLET & PENGAJU</th>
                    <th style="padding:1rem;">SELISIH (HASIL)</th>
                    <th style="padding:1rem;">STATUS LAPORAN</th>
                    <th style="padding:1rem;text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($historyLogs as $hLog)
                    @php $hReq = $hLog->approvable; @endphp
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:1rem;">
                            <div>{{ $hLog->action_at ? \Carbon\Carbon::parse($hLog->action_at)->format('d M Y H:i') : '-' }}</div>
                        </td>
                        <td style="padding:1rem;">
                            <div style="font-weight:800;color:#0f172a;">📍 {{ $hReq?->outlet?->name ?? '-' }}</div>
                            <div style="font-size:0.75rem;color:#64748b;">Pengaju: {{ $hReq?->employee?->user?->name }}</div>
                        </td>
                        <td style="padding:1rem;">
                            <div style="font-weight:900;color:{{ (float)($hReq?->hasil ?? 0) < 0 ? '#dc2626' : ((float)($hReq?->hasil ?? 0) > 0 ? '#16a34a' : '#0284c7') }}">
                                Rp {{ number_format((float)($hReq?->hasil ?? 0), 0, ',', '.') }}
                            </div>
                        </td>
                        <td style="padding:1rem;">
                            @if($hReq && in_array($hReq->status, ['reviewed', 'resolved']))
                                <span style="background:#dcfce7;color:#15803d;padding:0.3rem 0.65rem;border-radius:20px;font-weight:800;font-size:0.75rem;">
                                    ✅ {{ strtoupper($hReq->status_label) }}
                                </span>
                            @elseif($hReq && $hReq->status === 'flagged')
                                <span style="background:#fef3c7;color:#b45309;padding:0.3rem 0.65rem;border-radius:20px;font-weight:800;font-size:0.75rem;">
                                    ⚠️ PERLU REVISI
                                </span>
                            @elseif($hReq && $hReq->status === 'rejected')
                                <span style="background:#fee2e2;color:#b91c1c;padding:0.3rem 0.65rem;border-radius:20px;font-weight:800;font-size:0.75rem;">
                                    ❌ DITOLAK
                                </span>
                            @else
                                @php
                                    $pendingLog = $hReq?->approvalLogs->where('status', 'pending')->first();
                                    $approverLabel = $pendingLog?->position?->title ?? $pendingLog?->approverUser?->name ?? $pendingLog?->step?->step_label ?? 'Approver';
                                @endphp
                                <span style="background:#eff6ff;color:#1d4ed8;padding:0.3rem 0.65rem;border-radius:20px;font-weight:800;font-size:0.75rem;">
                                    ⏳ Step {{ $hReq?->current_step_order ?? $hLog->step_order }} Pending [{{ $approverLabel }}]
                                </span>
                            @endif
                        </td>
                        <td style="padding:1rem;text-align:right;">
                            @if($hReq)
                                <button wire:click="openDetailModal({{ $hReq->id }})" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.35rem 0.75rem;border-radius:8px;font-weight:700;font-size:0.78rem;cursor:pointer;">
                                    Detail
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding:3rem;text-align:center;color:#94a3b8;">
                            Belum ada riwayat keputusan persetujuan stok opname harian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:1rem;">
            {{ $historyLogs->links() }}
        </div>
    </div>
    @endif

    {{-- ===== MODAL DETAIL & REVIEW ===== --}}
    @if($showDetailModal && $selectedReport)
    <div style="position:fixed;inset:0;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;z-index:999;padding:1rem;">
        <div style="background:#ffffff;border-radius:20px;max-width:640px;width:100%;max-height:90vh;overflow-y:auto;padding:1.5rem;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);">
            
            @if($activeLock)
                <div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:12px;font-weight:800;font-size:0.82rem;margin-bottom:1rem;">
                    🔒 MODAL TERKUNCI: Laporan ini sedang ditinjau oleh {{ $activeLock['user_name'] }} ({{ $activeLock['position'] }}) sejak {{ $activeLock['locked_at'] }}. Anda tidak dapat memprosesnya saat ini.
                </div>
            @endif

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;border-bottom:1px solid #e2e8f0;padding-bottom:0.75rem;">
                <div>
                    <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0;">Detail Stock Opname 📍 {{ $selectedReport->outlet?->name }}</h3>
                    <p style="font-size:0.78rem;color:#64748b;margin:0.25rem 0 0 0;">Tanggal Kerja: {{ $selectedReport->work_date ? \Carbon\Carbon::parse($selectedReport->work_date)->format('d M Y') : '-' }} | Pengaju: {{ $selectedReport->employee?->user?->name }}</p>
                </div>
                <button wire:click="closeDetailModal" style="background:none;border:none;font-size:1.5rem;color:#64748b;cursor:pointer;">&times;</button>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;font-size:0.85rem;margin-bottom:1.5rem;background:#f8fafc;padding:1rem;border-radius:12px;border:1px solid #f1f5f9;">
                <div><strong>Uang Modal:</strong> Rp {{ number_format((float)$selectedReport->uang_modal, 0, ',', '.') }}</div>
                <div><strong>Saldo Aplikasi:</strong> Rp {{ number_format((float)$selectedReport->saldo_apk, 0, ',', '.') }}</div>
                <div><strong>Penjualan Acc:</strong> Rp {{ number_format((float)$selectedReport->penjualan_acc, 0, ',', '.') }}</div>
                <div><strong>Livin Dongle:</strong> Rp {{ number_format((float)$selectedReport->livin_dongle, 0, ',', '.') }}</div>
                <div><strong>Livin QR:</strong> Rp {{ number_format((float)$selectedReport->livin_qr, 0, ',', '.') }}</div>
                <div><strong>Total Beban:</strong> Rp {{ number_format((float)$selectedReport->total_beban, 0, ',', '.') }}</div>
                <div><strong>Total Cash:</strong> Rp {{ number_format((float)$selectedReport->total_cash, 0, ',', '.') }}</div>
                <div>
                    <strong>Hasil Selisih:</strong> 
                    <span style="font-weight:900;color:{{ (float)$selectedReport->hasil < 0 ? '#dc2626' : ((float)$selectedReport->hasil > 0 ? '#16a34a' : '#0284c7') }}">
                        Rp {{ number_format((float)$selectedReport->hasil, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            @if($selectedReport->bukti_mutasi_url)
                <div style="margin-bottom:1.5rem;">
                    <strong style="font-size:0.82rem;color:#0f172a;display:block;margin-bottom:0.5rem;">Bukti Mutasi / Lampiran:</strong>
                    <a href="{{ asset('storage/' . $selectedReport->bukti_mutasi_url) }}" target="_blank" style="background:#f1f5f9;color:#0369a1;padding:0.5rem 0.85rem;border-radius:8px;font-size:0.8rem;font-weight:800;text-decoration:none;border:1px solid #bae6fd;display:inline-block;">
                        📄 Lihat Lampiran Bukti Mutasi
                    </a>
                </div>
            @endif
            {{-- Riwayat Perubahan Versi & Revisi --}}
            @if($selectedReport->revisions && $selectedReport->revisions->count() > 0)
                <div style="margin-bottom:1.5rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:1rem;">
                    <h4 style="font-size:0.85rem;font-weight:900;color:#0f172a;margin:0 0 0.75rem 0;display:flex;align-items:center;gap:0.4rem;">
                        <svg style="width:1rem;height:1rem;color:#3b82f6;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Riwayat Perubahan Versi & Revisi ({{ $selectedReport->revisions->count() }} Versi)
                    </h4>
                    <div style="display:flex;flex-direction:column;gap:0.6rem;">
                        @php
                            $revisionsList = $selectedReport->revisions->sortBy('version')->values();
                        @endphp
                        @foreach($revisionsList as $idx => $rev)
                            @php
                                $prevRev = $idx > 0 ? $revisionsList[$idx - 1] : null;
                                $changes = $rev->getChangesComparedTo($prevRev);
                            @endphp
                            <div style="background:white;border:1px solid #e2e8f0;border-radius:10px;padding:0.75rem;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.35rem;">
                                    <span style="font-weight:800;font-size:0.72rem;background:#e0f2fe;color:#0369a1;padding:0.15rem 0.5rem;border-radius:6px;">
                                        Versi {{ $rev->version }} ({{ $rev->action_type === 'revision' ? 'Revisi Karyawan' : ($rev->action_type === 'initial' ? 'Laporan Awal' : ($rev->action_type === 'flagged' ? 'Perlu Tindak Lanjut' : $rev->action_type)) }})
                                    </span>
                                    <span style="font-size:0.68rem;color:#94a3b8;font-weight:600;">
                                        {{ $rev->created_at ? $rev->created_at->format('d/m/Y H:i') : '' }} oleh {{ $rev->user?->name ?? 'User' }}
                                    </span>
                                </div>
                                @if($rev->owner_notes)
                                    <div style="font-size:0.72rem;color:#92400e;background:#fffbeb;border:1px solid #fde68a;padding:0.3rem 0.5rem;border-radius:6px;margin-bottom:0.35rem;font-weight:600;">
                                        💬 <strong>Catatan Revisi:</strong> {{ $rev->owner_notes }}
                                    </div>
                                @endif
                                @if(count($changes) > 0)
                                    <div style="display:flex;flex-direction:column;gap:0.2rem;margin-top:0.3rem;">
                                        @foreach($changes as $ch)
                                            <div style="font-size:0.72rem;color:#334155;background:#f8fafc;padding:0.25rem 0.5rem;border-radius:6px;border:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                                                <span style="font-weight:700;color:#475569;">{{ $ch['label'] }}</span>
                                                <span style="font-weight:700;color:#0f172a;">
                                                    <span style="color:#ef4444;text-decoration:line-through;margin-right:0.3rem;">{{ $ch['old'] }}</span>
                                                    ➔
                                                    <span style="color:#10b981;margin-left:0.3rem;">{{ $ch['new'] }}</span>
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Timeline Persetujuan --}}
            <h4 style="font-size:0.85rem;font-weight:900;color:#0f172a;margin-bottom:0.75rem;">Timeline Persetujuan:</h4>
            <div style="display:flex;flex-direction:column;gap:0.5rem;margin-bottom:1.5rem;">
                @foreach($selectedReport->approvalLogs as $log)
                    <div style="display:flex;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #f1f5f9;padding:0.6rem 0.85rem;border-radius:10px;font-size:0.8rem;">
                        <div>
                            <div style="font-weight:900;color:#0f172a;">Step {{ $log->step_order }}: {{ $log->position?->title ?? $log->approverUser?->name ?? 'Approver Spesifik' }}</div>
                            <div style="font-size:0.72rem;color:#64748b;">{{ $log->actionUser?->name ?? ($log->status === 'skipped' ? 'Auto-Skipped System' : 'Belum diproses') }}</div>
                        </div>
                        @if($log->status === 'approved')
                            <span style="color:#16a34a;font-weight:900;">✓ ACC</span>
                        @elseif($log->status === 'skipped')
                            <span style="color:#d97706;font-weight:900;">⏭️ Auto-Skipped</span>
                        @elseif($log->status === 'flagged')
                            <span style="color:#b45309;font-weight:900;">⚠️ Perlu Revisi</span>
                        @elseif($log->status === 'rejected')
                            <span style="color:#dc2626;font-weight:900;">✕ Ditolak</span>
                        @else
                            <span style="color:#2563eb;font-weight:900;">⏳ Menunggu</span>
                        @endif
                    </div>
                @endforeach
            </div>

            <div style="text-align:right;display:flex;gap:0.5rem;justify-content:flex-end;">
                <button wire:click="closeDetailModal" style="background:#f1f5f9;color:#475569;padding:0.5rem 1.25rem;border:none;border-radius:8px;font-weight:800;font-size:0.82rem;cursor:pointer;">Tutup</button>
                @php $activeLog = $selectedReport->approvalLogs->where('status', 'pending')->first(); @endphp
                @if($activeLog && !$activeLock)
                    <button wire:click="openFlaggedModal({{ $activeLog->id }})" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;padding:0.5rem 1rem;border-radius:8px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                        ⚠️ Perlu Revisi
                    </button>
                    <button wire:click="processApprove({{ $activeLog->id }})" style="background:#0f172a;color:white;padding:0.5rem 1.25rem;border:none;border-radius:8px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                        ✓ ACC Laporan Ini
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- ===== MODAL REVISI / FLAGGED ===== --}}
    @if($showFlaggedModal)
    <div style="position:fixed;inset:0;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;z-index:1000;padding:1rem;">
        <div style="background:#ffffff;border-radius:20px;max-width:480px;width:100%;padding:1.5rem;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);">
            <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 0.5rem 0;">Catatan Perlu Tindak Lanjut / Revisi</h3>
            <p style="font-size:0.8rem;color:#64748b;margin:0 0 1rem 0;">Berikan alasan atau instruksi revisi yang harus diperbaiki oleh karyawan pengaju.</p>

            <textarea wire:model="flaggedNotes" rows="3" placeholder="Masukkan catatan perbaikan..."
                style="width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:0.75rem;font-size:0.85rem;outline:none;margin-bottom:1rem;resize:vertical;"></textarea>
            @error('flaggedNotes') <span style="color:#dc2626;font-size:0.75rem;font-weight:700;display:block;margin-top:-0.5rem;margin-bottom:1rem;">{{ $message }}</span> @enderror

            <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                <button wire:click="$set('showFlaggedModal', false)" style="background:#f1f5f9;color:#475569;padding:0.5rem 1.25rem;border:none;border-radius:8px;font-weight:800;font-size:0.82rem;cursor:pointer;">Batal</button>
                <button wire:click="submitFlagged" style="background:#b45309;color:white;padding:0.5rem 1.25rem;border:none;border-radius:8px;font-weight:800;font-size:0.82rem;cursor:pointer;">Kirim Instruksi Revisi</button>
            </div>
        </div>
    </div>
    @endif
</div>
