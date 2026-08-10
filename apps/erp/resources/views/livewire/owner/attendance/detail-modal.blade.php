{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- PREMIUM DETAIL MODAL                                       --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if($showDetailModal && $this->selectedAttendance)
@php 
    $att = $this->selectedAttendance; 
    $isLate = $att->clock_in && \App\Helpers\ShiftHelper::getLateMinutes($att->shift_name, $att->clock_in) > 0;
    
    $rule = \App\Models\AttendanceRule::where('rule_code', $att->rule_code)->first();
    $workflows = $rule ? $rule->workflows()->orderBy('step_number')->get() : collect();
    
    $step1 = $workflows->where('step_number', 1)->first();
    $step2 = $workflows->where('step_number', 2)->first();
    
    $roleMap = [
        'hrd' => 'HRD',
        'manager' => 'Manager',
        'owner' => 'Owner',
    ];
    
    $tier1Role = $step1 ? ($roleMap[$step1->approver_role] ?? ucfirst($step1->approver_role)) : 'Manager';
    $tier2Role = $step2 ? ($roleMap[$step2->approver_role] ?? ucfirst($step2->approver_role)) : 'Owner';
    $typeLabel = match($att->status) {
        'present' => '👔 Hadir',
        'forgot'  => '⚠️ Lupa Absen',
        'sick'    => '🤒 Sakit',
        'leave'   => '✈️ Izin/Cuti',
        'dayoff'  => '🏖️ Libur',
        default   => $att->status,
    };
@endphp
<div x-data="{ lightbox: null }" style="position:fixed;inset:0;z-index:99998;display:flex;align-items:center;justify-content:center;padding:1.5rem 1rem;overflow-y:auto;">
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
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($att->lat_long) }}" target="_blank" style="color:#2563eb;text-decoration:underline;font-size:0.75rem;">Peta ↗</a>
                            @endif
                        </span>
                    </div>

                    <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;">
                        <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;">Perhitungan Gaji Harian</span>
                        <span style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;display:inline-block;">
                            💵 {{ $att->daily_wage_amount > 0 ? 'Rp '.number_format($att->daily_wage_amount, 0, ',', '.') : 'Gaji Bulanan / Tanpa Upah Harian' }}
                        </span>
                    </div>

                </div>
            </div>

            {{-- Audit Logs Workflow Tracking --}}
            <div>
                <div style="font-size:0.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Workflow Persetujuan Bertingkat</div>
                <div style="display:flex;flex-direction:column;gap:0.85rem;position:relative;padding-left:1.5rem;border-left:2px solid #e2e8f0;margin-left:0.5rem;">
                    
                    {{-- Tier 1 --}}
                    <div style="position:relative;">
                        <span style="position:absolute;left:-1.92rem;top:0.1rem;width:12px;height:12px;border-radius:50%;border:2px solid white;box-shadow:0 0 0 2px {{ $att->tier1_approved_at ? '#10b981' : ($att->approval_status === 'rejected' ? '#ef4444' : '#e2e8f0') }};background:{{ $att->tier1_approved_at ? '#10b981' : ($att->approval_status==='rejected'? '#ef4444':'white') }};"></span>
                        <div style="font-size:0.8rem;font-weight:800;color:#334155;">Persetujuan Tier 1 ({{ $tier1Role }})</div>
                        <div style="font-size:0.72rem;color:#64748b;font-weight:600;margin-top:0.15rem;">
                            @if($att->tier1_approved_at)
                                ✅ Disetujui oleh: <strong style="color:#0f172a;">{{ $att->tier1Approver->name ?? 'System' }}</strong> pada {{ \Carbon\Carbon::parse($att->tier1_approved_at)->translatedFormat('d M Y H:i') }}
                            @elseif($att->approval_status === 'rejected' && !$att->tier1_approved_at)
                                ❌ Ditolak oleh Manager/Owner pada {{ \Carbon\Carbon::parse($att->updated_at)->translatedFormat('d M Y H:i') }}
                            @else
                                ⏳ Menunggu verifikasi Manager / HRD
                            @endif
                        </div>
                    </div>

                    {{-- Tier 2 --}}
                    <div style="position:relative;">
                        <span style="position:absolute;left:-1.92rem;top:0.1rem;width:12px;height:12px;border-radius:50%;border:2px solid white;box-shadow:0 0 0 2px {{ $att->tier2_approved_at ? '#10b981' : ($att->approval_status === 'rejected' && $att->tier1_approved_at ? '#ef4444' : '#e2e8f0') }};background:{{ $att->tier2_approved_at ? '#10b981' : ($att->approval_status==='rejected' && $att->tier1_approved_at? '#ef4444':'white') }};"></span>
                        <div style="font-size:0.8rem;font-weight:800;color:#334155;">Persetujuan Tier 2 ({{ $tier2Role }})</div>
                        <div style="font-size:0.72rem;color:#64748b;font-weight:600;margin-top:0.15rem;">
                            @if($att->tier2_approved_at)
                                👑 Disetujui final oleh: <strong style="color:#0f172a;">{{ $att->tier2Approver->name ?? 'Owner' }}</strong> pada {{ \Carbon\Carbon::parse($att->tier2_approved_at)->translatedFormat('d M Y H:i') }}
                            @elseif($att->approval_status === 'rejected' && $att->tier1_approved_at)
                                ❌ Ditolak final oleh Owner pada {{ \Carbon\Carbon::parse($att->updated_at)->translatedFormat('d M Y H:i') }}
                            @else
                                ⏳ Menunggu keputusan final Owner (Direktur)
                            @endif
                        </div>
                    </div>

                </div>
            </div>

            {{-- Lampiran & Catatan --}}
            @if($att->notes)
            <div style="background:#f8fafc;border-radius:14px;padding:0.85rem 1rem;border:1px solid #f1f5f9;">
                <span style="display:block;font-size:0.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.02em;margin-bottom:0.25rem;">Catatan Pengajuan Karyawan</span>
                <p style="font-size:0.8rem;color:#475569;font-weight:600;margin:0;line-height:1.4;">{{ $att->notes }}</p>
            </div>
            @endif

            {{-- Audit Logs Take Over Notes --}}
            @if($att->takeover_by)
            <div style="background:#fffbeb;border-radius:14px;padding:0.85rem 1rem;border:1px solid #fde68a;">
                <span style="display:block;font-size:0.68rem;font-weight:800;color:#b45309;text-transform:uppercase;letter-spacing:0.02em;margin-bottom:0.25rem;">⚡ CATATAN AUDIT: TAKE OVER DIRECT BY OWNER</span>
                <p style="font-size:0.8rem;color:#78350f;font-weight:700;margin:0;line-height:1.4;">
                    Persetujuan Tier 1 diambil alih langsung oleh <strong>{{ $att->takeoverApprover->name ?? 'Owner' }}</strong> pada {{ \Carbon\Carbon::parse($att->takeover_at)->translatedFormat('d M Y H:i') }}.
                </p>
            </div>
            @endif

            {{-- Bukti Berkas Lampiran / Proof Images --}}
            @php
                $proofFiles = [];
                if ($att->photo_path) {
                    $proofFiles[] = $att->photo_path;
                }
                if ($att->clock_out_photo_path) {
                    $proofFiles[] = $att->clock_out_photo_path;
                }
                $arr = $att->getProofImages();
                if (count($arr) > 0) {
                    $proofFiles = array_merge($proofFiles, $arr);
                }
                $proofFiles = array_unique($proofFiles);
            @endphp
            @if(count($proofFiles) > 0)
            <div>
                <div style="font-size:0.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Lampiran Dokumen / Foto Bukti</div>
                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
                    @foreach($proofFiles as $index => $file)
                        <div style="flex:1;min-width:180px;border-radius:20px;overflow:hidden;border:1px solid #e2e8f0;background:#f8fafc;position:relative;box-shadow:0 4px 6px -1px rgba(0,0,0,0.02);"
                             onmouseover="this.querySelector('.zoom-overlay-proof-{{ $index }}').style.opacity='1'"
                             onmouseout="this.querySelector('.zoom-overlay-proof-{{ $index }}').style.opacity='0'">
                            @if(str_ends_with(strtolower($file), '.pdf'))
                                <div style="height:130px;width:100%;background:#fee2e2;display:flex;align-items:center;justify-content:center;">
                                    <svg class="w-12 h-12 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                </div>
                                <div class="zoom-overlay-proof-{{ $index }}" style="position:absolute;inset:0;background:rgba(15,23,42,0.4);display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity 0.2s;">
                                    <a href="{{ asset('storage/'.$file) }}" target="_blank" style="color:white;background:#ef4444;padding:0.4rem 0.8rem;border-radius:10px;font-size:0.75rem;font-weight:800;text-decoration:none;">Buka PDF ↗</a>
                                </div>
                            @else
                                <div style="height:130px;width:100%;cursor:zoom-in;" @click="lightbox='{{ asset('storage/'.$file) }}'">
                                    <img src="{{ asset('storage/'.$file) }}" style="width:100%;height:100%;object-fit:cover;" alt="Bukti Lampiran">
                                </div>
                                <div class="zoom-overlay-proof-{{ $index }}" style="position:absolute;inset:0;background:rgba(15,23,42,0.4);display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity 0.2s;pointer-events:none;">
                                    <span style="color:white;background:rgba(255,255,255,0.25);padding:0.4rem 0.8rem;border-radius:10px;font-size:0.75rem;font-weight:800;backdrop-filter:blur(4px);">🔍 Zoom Lampiran</span>
                                </div>
                            @endif
                            <div style="text-align:center;font-size:0.75rem;font-weight:800;color:#475569;padding:0.5rem;background:white;border-top:1px solid #f1f5f9;">
                                📄 Bukti (Berkas {{ $index + 1 }})
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Fullscreen Lightbox Overlay --}}
                <div x-show="lightbox"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click.self="lightbox=null"
                     @keydown.escape.window="lightbox=null"
                     style="position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,0.95);display:flex;align-items:center;justify-content:center;padding:1rem;"
                     x-cloak>
                    <button @click="lightbox=null"
                        style="position:absolute;top:1.5rem;right:1.5rem;background:rgba(255,255,255,0.15);border:none;color:white;width:3rem;height:3rem;border-radius:50%;font-size:1.3rem;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:800;backdrop-filter:blur(6px);transition:background 0.15s;"
                        onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.15)'">✕</button>
                    <img :src="lightbox"
                         style="max-width:94vw;max-height:94vh;border-radius:24px;object-fit:contain;box-shadow:0 30px 60px -15px rgba(0,0,0,0.8);"
                         alt="Bukti Absen Fullscreen">
                </div>
            </div>
            @endif

            {{-- Keterangan Approval/Rejection --}}
            @if($att->approval_status === 'tier1_approved')
            <div style="margin-bottom:1rem;display:flex;flex-direction:column;gap:0.4rem;padding-top:0.75rem;border-top:1px solid #f1f5f9;">
                <label style="font-size:0.75rem;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:0.05em;">Keterangan Persetujuan / Penolakan</label>
                <textarea wire:model="notes" placeholder="Berikan keterangan (Opsional untuk Setuju, Wajib untuk Tolak)..."
                          style="width:100%;border:1px solid #e2e8f0;border-radius:12px;padding:0.75rem;font-size:0.82rem;font-weight:600;color:#334155;outline:none;background:#f8fafc;resize:vertical;min-height:70px;"></textarea>
                @error('notes')
                    <span style="color:#ef4444;font-size:0.75rem;font-weight:700;margin-top:0.1rem;">⚠️ {{ $message }}</span>
                @enderror
            </div>
            @endif

            {{-- Riwayat Perubahan (Revisions) --}}
            @if($att->revisions->isNotEmpty())
            <div style="margin-top:0.5rem;padding-top:1rem;border-top:1px solid #f1f5f9;">
                <div style="font-size:0.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Riwayat Perubahan Absensi</div>
                <div style="display:flex;flex-direction:column;gap:0.6rem;">
                    @foreach($att->revisions as $index => $rev)
                        <div style="background:#f8fafc;border:1px solid #f1f5f9;border-radius:14px;padding:0.75rem 1rem;display:flex;justify-content:space-between;align-items:center;gap:0.75rem;">
                            <div style="flex:1;">
                                <div style="font-size:0.78rem;font-weight:800;color:#0f172a;">
                                    Versi {{ $att->revisions->count() - $index }} ({{ match($rev->status) {
                                        'present' => 'Hadir',
                                        'forgot'  => 'Lupa Absen',
                                        'sick'    => 'Sakit',
                                        'leave'   => 'Izin/Cuti',
                                        'dayoff'  => 'Libur',
                                        default   => $rev->status
                                    } }})
                                </div>
                                <div style="font-size:0.7rem;color:#64748b;font-weight:600;margin-top:0.15rem;line-height:1.3;">
                                    Shift: {{ $rev->shift_name ?: '-' }} · Masuk: {{ $rev->clock_in ? \Carbon\Carbon::parse($rev->clock_in)->format('H:i') : '-' }} · Pulang: {{ $rev->clock_out ? \Carbon\Carbon::parse($rev->clock_out)->format('H:i') : '-' }}
                                    @if($rev->notes)
                                        <div style="color:#475569;font-style:italic;margin-top:0.1rem;font-size:0.68rem;">"{{ $rev->notes }}"</div>
                                    @endif
                                </div>
                                <div style="font-size:0.65rem;color:#94a3b8;font-weight:700;margin-top:0.2rem;text-transform:uppercase;">
                                    Diedit oleh: {{ $rev->editor->name ?? 'Sistem' }} · {{ \Carbon\Carbon::parse($rev->created_at)->translatedFormat('d M Y H:i') }}
                                </div>
                            </div>
                            <button wire:click="rollbackRevision({{ $rev->id }})" 
                                    wire:confirm="Apakah Anda yakin ingin me-rollback data absensi ke versi ini?"
                                    style="background:#0f172a;color:white;border:none;border-radius:8px;padding:0.4rem 0.75rem;font-size:0.68rem;font-weight:800;cursor:pointer;flex-shrink:0;transition:all 0.15s;"
                                    onmouseover="this.style.background='#4f46e5'" onmouseout="this.style.background='#0f172a'">
                                ↩️ Rollback
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Action Buttons --}}
            <div style="display:flex;gap:0.75rem;padding-top:0.75rem;border-top:1px solid #f1f5f9;">
                @if($att->approval_status === 'tier1_approved')
                    <button wire:click="reject({{ $att->id }})"
                            wire:confirm="Tolak absensi ini? Gaji hari ini akan hangus."
                            style="flex:1;background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;border-radius:16px;padding:0.9rem;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.15s;"
                            onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                        ❌ Tolak Absensi
                    </button>
                    <button wire:click="approve({{ $att->id }})"
                            wire:confirm="Setujui final? Gaji karyawan akan dihitung penuh hari ini."
                            style="flex:2;background:#0f172a;color:white;border:none;border-radius:16px;padding:0.9rem;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.15s;box-shadow:0 10px 15px -3px rgba(15,23,42,0.25);"
                            onmouseover="this.style.background='#10b981';this.style.boxShadow='0 10px 15px -3px rgba(16,185,129,0.25)';"
                            onmouseout="this.style.background='#0f172a';this.style.boxShadow='0 10px 15px -3px rgba(15,23,42,0.25)';">
                        ✅ Setujui Final (Tier 2)
                    </button>
                @elseif(in_array($att->approval_status, ['tier2_approved','rejected']))
                    <button wire:click="cancelApproval({{ $att->id }})"
                            wire:confirm="Batalkan persetujuan dan kembalikan ke antrean?"
                            style="flex:1;background:#f8fafc;color:#64748b;border:1px solid #cbd5e1;border-radius:16px;padding:0.9rem;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.15s;"
                            onmouseover="this.style.background='#f1f5f9';this.style.color='#1e293b';"
                            onmouseout="this.style.background='#f8fafc';this.style.color='#64748b';">
                        ↩️ Batalkan Persetujuan Final
                    </button>
                @else
                    {{-- Pending Manager: Show Take Over button --}}
                    <div style="flex:1;display:flex;flex-direction:column;gap:0.5rem;">
                        <div style="text-align:center;color:#94a3b8;font-size:0.75rem;font-weight:700;padding:0.6rem 1rem;background:#f8fafc;border-radius:12px;border:1px dashed #e2e8f0;">
                            🔒 Menunggu persetujuan {{ $att->pending_approver_role === 'hrd' ? 'HRD' : 'Manager' }} (Tier 1)
                        </div>
                        <button wire:click="initiateTakeover({{ $att->id }})"
                                style="width:100%;background:linear-gradient(135deg,#f59e0b,#d97706);color:white;border:none;border-radius:16px;padding:0.75rem;font-weight:800;font-size:0.82rem;cursor:pointer;transition:all 0.15s;box-shadow:0 4px 12px -2px rgba(245,158,11,0.4);"
                                onmouseover="this.style.opacity='0.88'" onmouseout="this.style.opacity='1'">
                            ⚡ Take Over Approval (Langsung oleh Owner/Direktur)
                        </button>
                    </div>
                @endif
            </div>

        </div>{{-- end modal body --}}
    </div>{{-- end modal wrapper --}}
</div>
@endif
