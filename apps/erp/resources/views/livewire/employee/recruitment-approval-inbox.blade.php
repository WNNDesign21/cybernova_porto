<div style="padding:1.5rem;background:#f8fafc;min-height:100vh;">
    {{-- Header --}}
    <div style="margin-bottom:1.5rem;">
        <h1 style="font-size:1.5rem;font-weight:900;color:#0f172a;margin:0;">Persetujuan Karyawan Baru</h1>
        <p style="font-size:0.875rem;color:#64748b;margin:0.25rem 0 0 0;">Kotak masuk verifikasi, otorisasi, dan persetujuan rekrutmen staf baru beserta mutasi cabang penempatan.</p>
    </div>

    {{-- Session Flash --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;border-left:4px solid #10b981;color:#047857;padding:1rem;border-radius:8px;margin-bottom:1.5rem;font-weight:700;font-size:0.875rem;">
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div style="background:#fef2f2;border-left:4px solid #ef4444;color:#b91c1c;padding:1rem;border-radius:8px;margin-bottom:1.5rem;font-weight:700;font-size:0.875rem;">
            {{ session('error') }}
        </div>
    @endif

    {{-- Search Bar --}}
    <div style="background:#ffffff;border-radius:16px;padding:1rem;margin-bottom:1.25rem;box-shadow:0 1px 3px rgba(0,0,0,0.05);border:1px solid #e2e8f0;">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama calon karyawan, tiket, atau ID Karyawan..."
            style="width:100%;padding:0.65rem 1rem;border:1px solid #cbd5e1;border-radius:10px;font-size:0.875rem;outline:none;">
    </div>

    {{-- Main Tabs --}}
    <div style="display:flex;gap:0.6rem;margin-bottom:1.25rem;border-bottom:2px solid #e2e8f0;padding-bottom:0.5rem;">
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

        @if(($stepCounts['1'] ?? 0) > 0 || $stepFilter === '1')
        <button wire:click="setStepFilter('1')"
            style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === '1' ? '#0284c7' : '#cbd5e1' }};{{ $stepFilter === '1' ? 'background:#0284c7;color:white;' : 'background:white;color:#334155;' }}">
            Step 1: Reviewer ({{ $stepCounts['1'] ?? 0 }})
        </button>
        @endif

        @if(($stepCounts['2'] ?? 0) > 0 || $stepFilter === '2')
        <button wire:click="setStepFilter('2')"
            style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === '2' ? '#7e22ce' : '#cbd5e1' }};{{ $stepFilter === '2' ? 'background:#7e22ce;color:white;' : 'background:white;color:#334155;' }}">
            Step 2: Otorisasi ({{ $stepCounts['2'] ?? 0 }})
        </button>
        @endif

        @if(($stepCounts['3'] ?? 0) > 0 || $stepFilter === '3')
        <button wire:click="setStepFilter('3')"
            style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === '3' ? '#059669' : '#a7f3d0' }};{{ $stepFilter === '3' ? 'background:#059669;color:white;' : 'background:#ecfdf5;color:#047857;' }}">
            Step 3 (Final): Decision Final ({{ $stepCounts['3'] ?? 0 }})
        </button>
        @endif
    </div>

    {{-- Pending Grid --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(350px, 1fr));gap:1.5rem;">
        @forelse($pendingLogs as $log)
            @php $req = $log->approvable; @endphp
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
                        <span style="font-size:0.75rem;color:#94a3b8;">{{ $req->created_at->format('d M Y') }}</span>
                    </div>

                    <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 0.25rem 0;">{{ $req->candidate_name }}</h3>
                    <p style="font-size:0.78rem;color:#64748b;margin:0 0 0.75rem 0;">
                        ID: <strong>{{ $req->employee_code }}</strong> | Email: {{ $req->candidate_email }}
                    </p>

                    <div style="background:#f8fafc;border-radius:10px;padding:0.75rem;margin-bottom:1rem;border:1px solid #f1f5f9;font-size:0.82rem;">
                        <div><strong>Jabatan Target:</strong> {{ $req->position?->title }} ({{ $req->department?->name }})</div>
                        <div style="margin-top:0.25rem;"><strong>Mutasi Penempatan:</strong> 📍 <span style="color:#0369a1;font-weight:800;">{{ $req->outlet?->name }}</span></div>
                        <div style="margin-top:0.25rem;"><strong>Pengaju:</strong> {{ $req->employee?->user?->name ?? 'Pemohon' }}</div>
                    </div>
                </div>

                <div style="display:flex;gap:0.5rem;margin-top:0.5rem;">
                    <button wire:click="openDetailModal({{ $req->id }})" style="flex:1;background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.6rem;border-radius:10px;font-weight:800;font-size:0.8rem;cursor:pointer;">
                        Detail
                    </button>
                    <button wire:click="openRejectModal({{ $log->id }})" style="flex:1;background:#fef2f2;color:#b91c1c;border:1px solid #fca5a5;padding:0.6rem;border-radius:10px;font-weight:800;font-size:0.8rem;cursor:pointer;">
                        Tolak
                    </button>
                    <button wire:click="processApprove({{ $log->id }})" style="flex:2;background:#0f172a;color:#ffffff;border:none;padding:0.6rem;border-radius:10px;font-weight:800;font-size:0.8rem;cursor:pointer;box-shadow:0 4px 10px rgba(15,23,42,0.15);">
                        ✓ Setujui (ACC Step {{ $log->step_order }})
                    </button>
                </div>
            </div>
            @endif
        @empty
            <div style="grid-column:1 / -1;background:#ffffff;border-radius:16px;padding:3rem;text-align:center;color:#94a3b8;border:1px solid #e2e8f0;">
                Tidak ada permohonan rekrutmen karyawan baru yang sedang menunggu persetujuan Anda saat ini.
            </div>
        @endforelse
    </div>
    <div style="margin-top:1.5rem;">
        {{ $pendingLogs->links() }}
    </div>

    @else
    {{-- History Table --}}
    <div style="background:#ffffff;border-radius:16px;box-shadow:0 1px 3px rgba(0,0,0,0.05);border:1px solid #e2e8f0;overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:0.85rem;">
                <thead>
                    <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:800;font-size:0.75rem;">
                        <th style="padding:1rem;">TANGGAL</th>
                        <th style="padding:1rem;">CALON KARYAWAN</th>
                        <th style="padding:1rem;">STEP & FUNGSI</th>
                        <th style="padding:1rem;">STATUS / KEPUTUSAN</th>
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
                                <div style="font-weight:800;color:#0f172a;">{{ $hReq?->candidate_name ?? '-' }}</div>
                                <div style="font-size:0.75rem;color:#64748b;">ID: {{ $hReq?->employee_code }}</div>
                            </td>
                            <td style="padding:1rem;">
                                <div style="font-weight:700;color:#0f172a;">Step {{ $hLog->step_order }}</div>
                                <div style="font-size:0.75rem;color:#64748b;">{{ $hLog->step?->step_label ?? 'Approval' }}</div>
                            </td>
                            <td style="padding:1rem;">
                                @if($hReq && $hReq->status === 'approved')
                                    <span style="background:#dcfce7;color:#15803d;padding:0.3rem 0.65rem;border-radius:20px;font-weight:800;font-size:0.75rem;">
                                        ✅ APPROVED
                                    </span>
                                @elseif($hReq && $hReq->status === 'rejected')
                                    <span style="background:#fee2e2;color:#b91c1c;padding:0.3rem 0.65rem;border-radius:20px;font-weight:800;font-size:0.75rem;">
                                        ❌ REJECTED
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
                                @if($hLog->status !== 'skipped')
                                    <button wire:click="rollback({{ $hLog->id }})" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;padding:0.35rem 0.75rem;border-radius:8px;font-weight:700;font-size:0.78rem;cursor:pointer;margin-left:0.25rem;">
                                        ↩ Rollback
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:3rem;text-align:center;color:#94a3b8;">
                                Belum ada riwayat keputusan persetujuan rekrutmen karyawan baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:1rem;border-top:1px solid #e2e8f0;">
            {{ $historyLogs->links() }}
        </div>
    </div>
    @endif

    {{-- MODAL REJECT --}}
    @if($showRejectModal)
    <div style="position:fixed;inset:0;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);z-index:999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div style="background:#ffffff;border-radius:20px;max-width:450px;width:100%;padding:1.5rem;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 0.5rem 0;">Alasan Penolakan Rekrutmen</h3>
            <p style="font-size:0.8rem;color:#64748b;margin-bottom:1rem;">Berikan catatan/alasan penolakan pengajuan calon karyawan ini.</p>
            <textarea wire:model="rejectNotes" rows="3" placeholder="Alasan penolakan..." style="width:100%;padding:0.65rem;border:1px solid #cbd5e1;border-radius:10px;font-size:0.85rem;margin-bottom:1rem;"></textarea>
            <div style="display:flex;justify-content:flex-end;gap:0.5rem;">
                <button wire:click="$set('showRejectModal', false)" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.5rem 1rem;border-radius:8px;font-weight:700;font-size:0.8rem;cursor:pointer;">Batal</button>
                <button wire:click="submitReject" style="background:#dc2626;color:white;border:none;padding:0.5rem 1rem;border-radius:8px;font-weight:700;font-size:0.8rem;cursor:pointer;">Tolak Permohonan</button>
            </div>
        </div>
    </div>
    @endif

    {{-- MODAL DETAIL --}}
    @if($showDetailModal && $selectedRequest)
    <div style="position:fixed;inset:0;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);z-index:999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div style="background:#ffffff;border-radius:20px;max-width:700px;width:100%;max-height:85vh;overflow-y:auto;padding:1.5rem;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;border-bottom:1px solid #e2e8f0;padding-bottom:0.75rem;">
                <div>
                    <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0;">Detail Rekrutmen {{ $selectedRequest->ticket_number }}</h3>
                    <p style="font-size:0.78rem;color:#64748b;margin:0.25rem 0 0 0;">Pengaju: {{ $selectedRequest->employee?->user?->name }}</p>
                </div>
                <button wire:click="$set('showDetailModal', false)" style="background:none;border:none;font-size:1.5rem;color:#64748b;cursor:pointer;">&times;</button>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;font-size:0.85rem;margin-bottom:1.5rem;">
                <div><strong>Nama Calon:</strong> {{ $selectedRequest->candidate_name }}</div>
                <div><strong>Email:</strong> {{ $selectedRequest->candidate_email }}</div>
                <div><strong>ID Karyawan Target:</strong> {{ $selectedRequest->employee_code }}</div>
                <div><strong>Cabang Mutasi Penempatan:</strong> 📍 {{ $selectedRequest->outlet?->name }}</div>
                <div><strong>Jabatan:</strong> {{ $selectedRequest->position?->title }}</div>
                <div><strong>Departemen:</strong> {{ $selectedRequest->department?->name }}</div>
                <div><strong>NIK:</strong> {{ $selectedRequest->nik }}</div>
                <div><strong>No HP:</strong> {{ $selectedRequest->phone_number }}</div>
                <div><strong>Jenis Kelamin:</strong> {{ $selectedRequest->gender === 'male' ? 'Laki-laki' : 'Perempuan' }}</div>
                <div><strong>Status Kepegawaian:</strong> {{ ucfirst($selectedRequest->employment_status) }}</div>
                <div><strong>Tgl Masuk:</strong> {{ $selectedRequest->join_date ? \Carbon\Carbon::parse($selectedRequest->join_date)->format('d M Y') : '-' }}</div>
                <div><strong>Tempat/Tgl Lahir:</strong> {{ $selectedRequest->place_of_birth }}, {{ $selectedRequest->date_of_birth ? \Carbon\Carbon::parse($selectedRequest->date_of_birth)->format('d M Y') : '-' }}</div>
                <div style="grid-column:1 / -1;"><strong>Alamat Lengkap:</strong> {{ $selectedRequest->full_address }}</div>
            </div>

            {{-- Dokumen Upload Preview --}}
            <h4 style="font-size:0.85rem;font-weight:900;color:#0f172a;margin-bottom:0.75rem;">Berkas Dokumen Pendukung:</h4>
            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
                @if($selectedRequest->photo_path)
                    <a href="{{ Storage::url($selectedRequest->photo_path) }}" target="_blank" style="background:#f1f5f9;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;text-decoration:none;border:1px solid #cbd5e1;">🖼️ Foto Profil</a>
                @endif
                @if($selectedRequest->doc_ktp)
                    <a href="{{ Storage::url($selectedRequest->doc_ktp) }}" target="_blank" style="background:#f1f5f9;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;text-decoration:none;border:1px solid #cbd5e1;">📄 Scan KTP</a>
                @endif
                @if($selectedRequest->doc_kk)
                    <a href="{{ Storage::url($selectedRequest->doc_kk) }}" target="_blank" style="background:#f1f5f9;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;text-decoration:none;border:1px solid #cbd5e1;">📄 Scan KK</a>
                @endif
                @if($selectedRequest->doc_npwp_file)
                    <a href="{{ Storage::url($selectedRequest->doc_npwp_file) }}" target="_blank" style="background:#f1f5f9;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;text-decoration:none;border:1px solid #cbd5e1;">📄 Scan NPWP</a>
                @endif
                @if($selectedRequest->doc_contract_file)
                    <a href="{{ Storage::url($selectedRequest->doc_contract_file) }}" target="_blank" style="background:#f1f5f9;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;text-decoration:none;border:1px solid #cbd5e1;">📑 File Surat Kontrak</a>
                @endif
            </div>

            {{-- Timeline Persetujuan --}}
            <h4 style="font-size:0.85rem;font-weight:900;color:#0f172a;margin-bottom:0.75rem;">Timeline Persetujuan:</h4>
            <div style="display:flex;flex-direction:column;gap:0.5rem;margin-bottom:1.5rem;">
                @foreach($selectedRequest->approvalLogs as $log)
                    <div style="display:flex;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #f1f5f9;padding:0.6rem 0.85rem;border-radius:10px;font-size:0.8rem;">
                        <div>
                            <div style="font-weight:900;color:#0f172a;">Step {{ $log->step_order }}: {{ $log->position?->title ?? $log->approverUser?->name ?? 'Approver Spesifik' }}</div>
                            <div style="font-size:0.72rem;color:#64748b;">{{ $log->actionUser?->name ?? ($log->status === 'skipped' ? 'Auto-Skipped System' : 'Belum diproses') }}</div>
                        </div>
                        @if($log->status === 'approved')
                            <span style="color:#16a34a;font-weight:900;">✓ ACC</span>
                        @elseif($log->status === 'skipped')
                            <span style="color:#d97706;font-weight:900;">⏭️ Auto-Skipped (Pemohon)</span>
                        @elseif($log->status === 'rejected')
                            <span style="color:#dc2626;font-weight:900;">✕ Ditolak</span>
                        @else
                            <span style="color:#2563eb;font-weight:900;">⏳ Menunggu</span>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Auto Provisioning Result Status --}}
            @if($selectedRequest->status === 'approved' && $selectedRequest->createdUser)
                <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:1rem;margin-bottom:1.5rem;font-size:0.82rem;">
                    <div style="font-weight:900;color:#15803d;margin-bottom:0.25rem;">✨ Data User, Karyawan, & Mutasi Cabang Berhasil Otomatis Dibuat (Aktif):</div>
                    <div>• Akun User: <strong>{{ $selectedRequest->createdUser->name }}</strong> ({{ $selectedRequest->createdUser->email }})</div>
                    <div>• ID Karyawan: <strong>{{ $selectedRequest->createdEmployee?->employee_code }}</strong></div>
                    <div>• Status Mutasi Penempatan: 📍 <strong>{{ $selectedRequest->outlet?->name }} (Aktif)</strong></div>
                </div>
            @endif

            <div style="text-align:right;">
                <button wire:click="$set('showDetailModal', false)" style="background:#0f172a;color:white;padding:0.5rem 1.25rem;border:none;border-radius:8px;font-weight:800;font-size:0.82rem;cursor:pointer;">Tutup</button>
            </div>
        </div>
    </div>
    @endif
</div>
