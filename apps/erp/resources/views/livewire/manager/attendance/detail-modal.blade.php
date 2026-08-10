{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- MANAGER ATTENDANCE DETAIL MODAL                            --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if($showDetailModal && $this->selectedAttendance)
@php 
    $att = $this->selectedAttendance; 
    $isLate = $att->clock_in && \App\Helpers\ShiftHelper::getLateMinutes($att->shift_name, $att->clock_in) > 0;
    $typeLabel = match($att->status) {
        'present' => '👔 Hadir WFO',
        'forgot'  => '⚠️ Lupa Absen',
        'sick'    => '🤒 Sakit',
        'leave'   => '✈️ Izin/Cuti',
        default   => $att->status,
    };
@endphp
<div style="position:fixed;inset:0;z-index:99998;display:flex;align-items:center;justify-content:center;padding:1.5rem 1rem;overflow-y:auto;" x-data="{ lightbox: null }">
    {{-- Backdrop --}}
    <div wire:click="closeDetail" style="position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(6px);transition:all 0.2s;"></div>

    {{-- Modal Body --}}
    <div style="position:relative;background:white;border-radius:24px;box-shadow:0 20px 40px -10px rgba(0,0,0,0.25);z-index:99999;border:1px solid #f1f5f9;width:100%;max-width:520px;max-height:calc(100vh - 3rem);overflow-y:auto;margin:auto;">
        {{-- Modal Header --}}
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:white;border-radius:24px 24px 0 0;z-index:10;">
            <div>
                <div style="font-size:1.05rem;font-weight:900;color:#0f172a;letter-spacing:-0.02em;">Rincian & Riwayat Absensi</div>
                <div style="font-size:0.73rem;color:#64748b;font-weight:600;margin-top:0.15rem;">
                    {{ $att->employee->user->name }} · {{ \Carbon\Carbon::parse($att->clock_in ?? $att->created_at)->translatedFormat('d F Y') }}
                </div>
            </div>
            <button wire:click="closeDetail" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-size:0.85rem;color:#475569;display:flex;align-items:center;justify-content:center;font-weight:800;transition:all 0.15s;flex-shrink:0;"
                    onmouseover="this.style.background='#e2e8f0';this.style.color='#0f172a';" onmouseout="this.style.background='#f1f5f9';this.style.color='#475569';">✕</button>
        </div>

        <div style="padding:1.25rem 1.5rem;display:flex;flex-direction:column;gap:1.25rem;">
            {{-- Info Karyawan Profile --}}
            <div style="display:flex;align-items:center;gap:1rem;background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);border-radius:16px;padding:1rem 1.25rem;border:1px solid #e2e8f0;">
                <div style="width:3.5rem;height:3.5rem;border-radius:16px;overflow:hidden;background:#e0e7ff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:1.1rem;color:#4338ca;flex-shrink:0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.05);">
                    @if($att->employee->user->profile_photo_path)
                        <img src="{{ asset('storage/'.$att->employee->user->profile_photo_path) }}" style="width:100%;height:100%;object-fit:cover;">
                    @else
                        {{ strtoupper(substr($att->employee->user->name,0,2)) }}
                    @endif
                </div>
                <div>
                    <div style="font-weight:900;color:#0f172a;font-size:1.05rem;letter-spacing:-0.02em;">{{ $att->employee->user->name }}</div>
                    <div style="font-size:0.78rem;color:#475569;font-weight:700;margin-top:0.15rem;display:flex;align-items:center;gap:0.4rem;">
                        <span>💼 {{ $att->employee->position->title ?? '-' }}</span>
                        <span style="color:#cbd5e1;">·</span>
                        <span>📍 {{ $att->outlet->name ?? $att->employee->outlet->name ?? '-' }}</span>
                    </div>
                </div>
            </div>

            {{-- Info Absensi Grid --}}
            <div>
                <div style="font-size:0.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Informasi Detail Kehadiran</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:0.6rem;">
                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Status & Tipe</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:inline-block;">{{ $typeLabel }}</span>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Nama Shift Jaga</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:inline-block;">🕒 {{ $att->shift_name ?: '-' }}</span>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Tanggal Diajukan</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:inline-block;">
                            {{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('d M Y') : \Carbon\Carbon::parse($att->created_at)->format('d M Y') }}
                        </span>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Jam Masuk (Clock In)</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:inline-block;">
                            {{ $att->clock_in ? \Carbon\Carbon::parse($att->clock_in)->format('H:i') : '-' }}
                            @if($isLate && $att->status === 'present')
                                <span style="background:#fee2e2;color:#dc2626;font-size:0.65rem;font-weight:800;padding:0.15rem 0.4rem;border-radius:4px;margin-left:0.25rem;">Telat</span>
                            @endif
                        </span>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Jam Pulang (Clock Out)</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:inline-block;">
                            {{ $att->clock_out ? \Carbon\Carbon::parse($att->clock_out)->format('H:i') : 'Belum Pulang' }}
                        </span>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Lokasi / Koordinat Absen</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:flex;align-items:center;gap:0.5rem;">
                            <span>🌐 {{ $att->lat_long ?: '-' }}</span>
                            @if($att->lat_long)
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($att->lat_long) }}" target="_blank"
                               style="background:#eff6ff;color:#2563eb;text-decoration:none;font-size:0.68rem;font-weight:800;padding:0.15rem 0.4rem;border-radius:6px;transition:all 0.15s;"
                               onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='#eff6ff'">Buka Peta ↗</a>
                            @endif
                        </span>
                    </div>

                    @if($att->overtime_hours > 0)
                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Waktu Lembur</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#10b981;margin-top:0.15rem;display:inline-block;">⚡ {{ $att->overtime_hours }} Jam ({{ $att->overtime_notes ?: '-' }})</span>
                    </div>
                    @endif
                </div>

                @if($att->notes)
                <div style="background:#fffbeb;border:1px dashed #fcd34d;border-radius:14px;padding:1rem;margin-top:0.75rem;font-size:0.82rem;font-weight:600;color:#78350f;line-height:1.4;">
                    💬 <strong>Catatan Karyawan:</strong> "{{ $att->notes }}"
                </div>
                @endif
            </div>

            {{-- VISUAL TIMELINE --}}
            <div>
                <div style="font-size:0.7rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.85rem;">Lifecycle & Audit Trail Approval</div>
                <div style="display:flex;flex-direction:column;position:relative;padding-left:0.5rem;">
                    {{-- Timeline vertical connector line --}}
                    <div style="position:absolute;left:1.5rem;top:1rem;bottom:1rem;width:2px;background:#e2e8f0;z-index:0;"></div>

                    {{-- Step 1: Clock In --}}
                    @php
                        $clockInTime = $att->clock_in ?? $att->created_at;
                    @endphp
                    <div style="display:flex;gap:1rem;align-items:flex-start;position:relative;z-index:1;margin-bottom:1rem;">
                        <div style="width:2rem;height:2rem;border-radius:50%;background:#dcfce7;border:3px solid #22c55e;display:flex;align-items:center;justify-content:center;font-size:0.85rem;flex-shrink:0;box-shadow:0 0 0 4px white;">
                            🟢
                        </div>
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:0.65rem 1rem;flex:1;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-weight:900;color:#0f172a;font-size:0.82rem;">Karyawan Melakukan Absensi</span>
                                <span style="font-size:0.7rem;color:#94a3b8;font-weight:700;">{{ \Carbon\Carbon::parse($clockInTime)->format('H:i') }}</span>
                            </div>
                            <div style="font-size:0.72rem;color:#64748b;font-weight:600;margin-top:0.25rem;">
                                Dilakukan oleh <strong>{{ $att->employee->user->name }}</strong> pada tanggal {{ \Carbon\Carbon::parse($clockInTime)->translatedFormat('d M Y') }}.
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Manager Tier 1 --}}
                    @php
                        $t1Approved = !empty($att->tier1_approved_at) || in_array($att->approval_status, ['tier1_approved','tier2_approved','rejected']);
                        $t1Name = $att->approvedByTier1?->name ?? 'Manager Toko';
                    @endphp
                    <div style="display:flex;gap:1rem;align-items:flex-start;position:relative;z-index:1;margin-bottom:1rem;">
                        <div style="width:2rem;height:2rem;border-radius:50%;{{ $t1Approved ? 'background:#dbeafe;border:3px solid #2563eb;' : 'background:#f1f5f9;border:3px solid #cbd5e1;' }}display:flex;align-items:center;justify-content:center;font-size:0.85rem;flex-shrink:0;box-shadow:0 0 0 4px white;">
                            {{ $t1Approved ? '👔' : '💤' }}
                        </div>
                        <div style="{{ $t1Approved ? 'background:#eff6ff;border:1px solid #bfdbfe;' : 'background:#f8fafc;border:1px solid #e2e8f0;' }}border-radius:14px;padding:0.65rem 1rem;flex:1;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-weight:900;color:{{ $t1Approved ? '#1d4ed8' : '#94a3b8' }};font-size:0.82rem;">Persetujuan Manager (Tier 1)</span>
                                @if($t1Approved && $att->tier1_approved_at)
                                <span style="font-size:0.7rem;color:#1d4ed8;font-weight:700;">{{ \Carbon\Carbon::parse($att->tier1_approved_at)->format('H:i') }}</span>
                                @endif
                            </div>
                            <div style="font-size:0.72rem;color:{{ $t1Approved ? '#1e40af' : '#94a3b8' }};font-weight:600;margin-top:0.25rem;">
                                @if($t1Approved)
                                    Disetujui oleh <strong>{{ $t1Name }}</strong>
                                    @if($att->tier1_approved_at)
                                        pada {{ \Carbon\Carbon::parse($att->tier1_approved_at)->translatedFormat('d M Y') }}
                                    @endif
                                @else
                                    Menunggu Review & Verifikasi Manager (Tier 1).
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Owner Tier 2 --}}
                    @php
                        $t2Approved = !empty($att->tier2_approved_at) || $att->approval_status === 'tier2_approved';
                        $t2Name = $att->approvedByTier2?->name ?? 'Direktur Utama';
                    @endphp
                    <div style="display:flex;gap:1rem;align-items:flex-start;position:relative;z-index:1;">
                        <div style="width:2rem;height:2rem;border-radius:50%;{{ $t2Approved ? 'background:#dcfce7;border:3px solid #10b981;' : 'background:#f1f5f9;border:3px solid #cbd5e1;' }}display:flex;align-items:center;justify-content:center;font-size:0.85rem;flex-shrink:0;box-shadow:0 0 0 4px white;">
                            {{ $t2Approved ? '👑' : '💤' }}
                        </div>
                        <div style="{{ $t2Approved ? 'background:#f0fdf4;border:1px solid #a7f3d0;' : 'background:#f8fafc;border:1px solid #e2e8f0;' }}border-radius:14px;padding:0.65rem 1rem;flex:1;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-weight:900;color:{{ $t2Approved ? '#047857' : '#94a3b8' }};font-size:0.82rem;">Persetujuan Final Owner (Tier 2)</span>
                                @if($t2Approved && $att->tier2_approved_at)
                                <span style="font-size:0.7rem;color:#047857;font-weight:700;">{{ \Carbon\Carbon::parse($att->tier2_approved_at)->format('H:i') }}</span>
                                @endif
                            </div>
                            <div style="font-size:0.72rem;color:{{ $t2Approved ? '#065f46' : '#94a3b8' }};font-weight:600;margin-top:0.25rem;">
                                @if($t2Approved)
                                    Disetujui final oleh <strong>{{ $t2Name }}</strong>
                                    @if($att->tier2_approved_at)
                                        pada {{ \Carbon\Carbon::parse($att->tier2_approved_at)->translatedFormat('d M Y') }}
                                    @endif
                                @else
                                    Menunggu Persetujuan Final Owner (Tier 2) agar absensi masuk ke payroll.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bukti Lampiran Media & Lightbox --}}
            <div>
                <div style="font-size:0.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Lampiran Dokumen / Bukti Visual</div>
                @php
                    $allFiles = [];
                    if($att->photo_path) $allFiles[] = ['path' => $att->photo_path, 'label' => 'Foto Clock In (Masuk)'];
                    if($att->clock_out_photo_path) $allFiles[] = ['path' => $att->clock_out_photo_path, 'label' => 'Foto Clock Out (Pulang)'];
                    if(!empty($att->proof_files)){
                        foreach($att->proof_files as $f){
                            $allFiles[] = ['path' => $f, 'label' => 'Lampiran Pendukung'];
                        }
                    }
                @endphp

                @if(count($allFiles) > 0)
                <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(130px, 1fr));gap:0.75rem;" x-data="{ lightbox: null }">
                    @foreach($allFiles as $idx => $file)
                        @php
                            $isPdf = str_ends_with(strtolower($file['path']), '.pdf');
                            $fileUrl = asset('storage/' . $file['path']);
                        @endphp
                        @if($isPdf)
                            <a href="{{ $fileUrl }}" target="_blank" style="text-decoration:none;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#fff5f5;border:1px solid #feb2b2;border-radius:14px;padding:1rem;height:120px;gap:0.4rem;">
                                <span style="font-size:1.6rem;">📄</span>
                                <span style="font-size:0.72rem;font-weight:800;color:#c53030;text-align:center;">{{ $file['label'] }} (PDF ↗)</span>
                            </a>
                        @else
                            <div style="position:relative;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;height:120px;cursor:pointer;box-shadow:0 2px 4px rgba(0,0,0,0.02);" @click="lightbox = '{{ $fileUrl }}'">
                                <img src="{{ $fileUrl }}" style="width:100%;height:100%;object-fit:cover;">
                                <div style="position:absolute;bottom:0;left:0;right:0;background:rgba(15,23,42,0.65);color:white;font-size:0.68rem;font-weight:800;padding:0.3rem 0.5rem;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    {{ $file['label'] }}
                                </div>
                            </div>
                        @endif
                    @endforeach

                    {{-- Lightbox Overlay --}}
                    <div x-show="lightbox" style="position:fixed;inset:0;background:rgba(9,9,11,0.9);z-index:999999;display:flex;align-items:center;justify-content:center;padding:1rem;" @click="lightbox = null" x-transition.opacity>
                        <div style="position:absolute;top:1rem;right:1rem;color:white;font-size:1.5rem;font-weight:900;cursor:pointer;">✕</div>
                        <img :src="lightbox" style="max-width:100%;max-height:90vh;border-radius:12px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);" @click.stop>
                    </div>
                </div>
                @else
                <div style="background:#f8fafc;border:1px dashed #e2e8f0;border-radius:14px;padding:2rem 1rem;text-align:center;font-size:0.78rem;font-weight:700;color:#94a3b8;">
                    Tidak ada lampiran media atau foto selfie dalam absensi ini.
                </div>
                @endif
            </div>

            {{-- Action buttons di level Manager --}}
            @if($att->approval_status === 'pending' || $att->approval_status === 'tier1_approved')
                <div style="display:flex;flex-direction:column;gap:0.5rem;border-top:1px solid #f1f5f9;padding-top:1.25rem;margin-top:0.5rem;" x-data="{ confirmReject: false }">
                    <template x-if="!confirmReject">
                        <div style="display:flex;gap:0.75rem;width:100%;">
                            <button @click="confirmReject = true" style="flex:1;background:#fee2e2;color:#ef4444;border:none;border-radius:16px;padding:0.8rem 1.5rem;font-size:0.85rem;font-weight:900;cursor:pointer;transition:all 0.15s;"
                                    onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fee2e2'">Tolak Pengajuan</button>
                            
                            @if($att->approval_status === 'pending')
                                <button wire:click="approve({{ $att->id }})" style="flex:1;background:#10b981;color:white;border:none;border-radius:16px;padding:0.8rem 1.5rem;font-size:0.85rem;font-weight:900;cursor:pointer;transition:all 0.15s;box-shadow:0 4px 10px rgba(16,185,129,0.15);"
                                        onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">Setujui (Teruskan)</button>
                            @endif
                        </div>
                    </template>
                    <template x-if="confirmReject">
                        <div style="background:#fff5f5;border:1px solid #fee2e2;border-radius:16px;padding:1rem;display:flex;flex-direction:column;gap:0.75rem;">
                            <label style="font-size:0.72rem;font-weight:900;color:#991b1b;text-transform:uppercase;letter-spacing:0.02em;">Alasan Penolakan Absensi (Wajib)</label>
                            <textarea wire:model="rejectReason" placeholder="Tulis alasan mengapa absensi ini ditolak..." style="width:100%;border:1px solid #fca5a5;border-radius:12px;padding:0.6rem 0.8rem;font-size:0.82rem;font-weight:600;color:#7f1d1d;outline:none;background:white;resize:none;line-height:1.4;" rows="3"></textarea>
                            @error('rejectReason') <span style="color:#ef4444;font-size:0.68rem;font-weight:800;">⚠️ {{ $message }}</span> @enderror
                            <div style="display:flex;gap:0.5rem;justify-content:end;">
                                <button @click="confirmReject = false" style="background:#f1f5f9;color:#475569;border:none;border-radius:10px;padding:0.4rem 0.8rem;font-size:0.75rem;font-weight:800;cursor:pointer;">Batal</button>
                                <button wire:click="reject({{ $att->id }})" style="background:#ef4444;color:white;border:none;border-radius:10px;padding:0.4rem 0.8rem;font-size:0.75rem;font-weight:800;cursor:pointer;">Konfirmasi Tolak</button>
                            </div>
                        </div>
                    </template>
                </div>
            @endif
        </div>
    </div>
</div>
@endif
