@php
    $statusConfig = match($attendance->approval_status) {
        'pending'        => ['bg'=>'#fef9c3','txt'=>'#854d0e','label'=>'Menunggu Manager (T1)','dot'=>'#f59e0b'],
        'tier1_approved' => ['bg'=>'#dbeafe','txt'=>'#1d4ed8','label'=>'Menunggu Owner (T2)','dot'=>'#2563eb'],
        'tier2_approved' => ['bg'=>'#dcfce7','txt'=>'#15803d','label'=>'Disetujui Final','dot'=>'#10b981'],
        'rejected'       => ['bg'=>'#fee2e2','txt'=>'#dc2626','label'=>'Ditolak','dot'=>'#ef4444'],
        default          => ['bg'=>'#f1f5f9','txt'=>'#64748b','label'=>$attendance->approval_status,'dot'=>'#94a3b8'],
    };
    $typeLabel = match($attendance->status) {
        'present' => '👔 Hadir',
        'forgot'  => $attendance->request_type === 'out' ? '📤 Lupa Absen Pulang' : ($attendance->request_type === 'in' ? '📥 Lupa Absen Masuk' : '⚠️ Lupa Absen'),
        'sick'    => '🤒 Sakit',
        'leave'   => '✈️ Izin/Cuti',
        'dayoff'  => '🏖️ Libur',
        default   => $attendance->status,
    };
    $isLate = $attendance->clock_in && \App\Helpers\ShiftHelper::getLateMinutes($attendance->shift_name, $attendance->clock_in) > 0;

    // Resolve ALL card thumbnails (lazy, all non-pdf proofs)
    $cardThumbs = [];
    $hasPdfOnly = false;
    if ($attendance->photo_path) {
        $cardThumbs[] = asset('storage/'.$attendance->photo_path);
    }
    if ($attendance->clock_out_photo_path) {
        $cardThumbs[] = asset('storage/'.$attendance->clock_out_photo_path);
    }
    $proofArr = method_exists($attendance, 'getProofImages') ? $attendance->getProofImages() : ($attendance->proof_files ?? []);
    if (count($proofArr) > 0) {
        $imgCount = 0;
        foreach ($proofArr as $fp) {
            if (str_ends_with(strtolower($fp), '.pdf')) {
                $hasPdfOnly = true;
            } else {
                $cardThumbs[] = asset('storage/'.$fp);
                $imgCount++;
            }
        }
        $hasPdfOnly = $hasPdfOnly && $imgCount === 0;
    }
    $cardThumbs = array_unique($cardThumbs);
    $hasThumb = count($cardThumbs) > 0;
@endphp

<div wire:key="att-card-{{ $attendance->id }}"
     style="background:white;border-radius:20px;border:1.5px solid #cbd5e1;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 4px 16px rgba(0,0,0,0.10);transition:box-shadow 0.15s,border-color 0.15s;"
     onmouseover="this.style.boxShadow='0 10px 30px rgba(0,0,0,0.16)';this.style.borderColor='#94a3b8'"
     onmouseout="this.style.boxShadow='0 4px 16px rgba(0,0,0,0.10)';this.style.borderColor='#cbd5e1'">

     {{-- Proof Thumbnails Strip (Unified 220px Height for Perfect Grid Alignment) --}}
     <div style="position:relative;height:220px;background:#f8fafc;flex-shrink:0;overflow:hidden;border-bottom:1px solid #f1f5f9;display:flex;flex-direction:column;">
         {{-- Checkbox Pemilih --}}
         @if($activeTab !== 'history' && $isAuthorized)
         <input type="checkbox" wire:model.live="selectedIds" value="{{ $attendance->id }}"
                style="position:absolute;top:0.5rem;left:0.5rem;z-index:20;width:1.25rem;height:1.25rem;cursor:pointer;border-radius:4px;accent-color:#2563eb;">
         @endif

         {{-- Overlay Badges: Status (Top Right) & Type (Top Left) --}}
         <span style="position:absolute;top:0.5rem;left:{{ ($activeTab !== 'history' && $isAuthorized) ? '2.25rem' : '0.5rem' }};z-index:10;background:rgba(15,23,42,0.8);color:white;font-size:0.62rem;font-weight:800;padding:0.2rem 0.5rem;border-radius:6px;backdrop-filter:blur(4px);box-shadow:0 2px 4px rgba(0,0,0,0.1);">{{ $typeLabel }}</span>
         
         <div style="position:absolute;top:0.5rem;right:0.5rem;z-index:10;background:{{ $statusConfig['bg'] }};color:{{ $statusConfig['txt'] }};padding:0.2rem 0.55rem;border-radius:6px;font-size:0.6rem;font-weight:800;display:flex;align-items:center;gap:0.3rem;box-shadow:0 2px 4px rgba(0,0,0,0.05);border:1px solid rgba(0,0,0,0.04);">
             <span style="width:5px;height:5px;border-radius:50%;background:{{ $statusConfig['dot'] }};display:inline-block;"></span>
             {{ $statusConfig['label'] }}
         </div>

         @if($hasThumb)
             @if(count($cardThumbs) === 1)
                 <div style="width:100%;height:220px;cursor:zoom-in;" onclick="msLightbox('{{ $cardThumbs[0] }}')">
                     <img src="{{ $cardThumbs[0] }}" loading="lazy" decoding="async"
                          style="width:100%;height:100%;object-fit:cover;transition:transform 0.25s;"
                          onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'"
                          alt="Bukti Absen 1">
                 </div>
             @else
                 <div style="width:100%;height:220px;overflow:hidden;cursor:zoom-in;position:relative;" onclick="msLightbox('{{ $cardThumbs[0] }}')">
                     <img src="{{ $cardThumbs[0] }}" loading="lazy" decoding="async"
                          style="width:100%;height:100%;object-fit:cover;transition:transform 0.25s;"
                          onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'"
                          alt="Bukti Absen 1">
                     <span style="position:absolute;bottom:0.3rem;right:0.3rem;background:rgba(15,23,42,0.72);color:white;font-size:0.58rem;font-weight:800;padding:0.15rem 0.35rem;border-radius:4px;backdrop-filter:blur(4px);">📎 {{ count($cardThumbs) }}</span>
                     {{-- Strip thumbnail overlay --}}
                     <div style="position:absolute;bottom:0;left:0;right:0;display:flex;gap:0.25rem;padding:0.25rem;overflow-x:auto;background:rgba(15,23,42,0.55);height:45px;box-sizing:border-box;scrollbar-width:none;backdrop-filter:blur(2px);">
                         @foreach($cardThumbs as $ti => $turl)
                         <div onclick="event.stopPropagation();msLightbox('{{ $turl }}')"
                              style="flex-shrink:0;width:34px;height:34px;border-radius:5px;overflow:hidden;cursor:zoom-in;border:1.5px solid {{ $ti===0 ? '#60a5fa' : 'rgba(255,255,255,0.3)' }};transition:border-color 0.15s;box-sizing:border-box;"
                              onmouseover="this.style.borderColor='#60a5fa'" onmouseout="this.style.borderColor='{{ $ti===0 ? '#60a5fa' : 'rgba(255,255,255,0.3)' }}'">
                             <img src="{{ $turl }}" loading="lazy" decoding="async"
                                  style="width:100%;height:100%;object-fit:cover;" alt="Lampiran {{ $ti+1 }}">
                         </div>
                         @endforeach
                     </div>
                 </div>
             @endif
         @elseif($hasPdfOnly)
             <div style="width:100%;height:220px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0.4rem;background:#f1f5f9;color:#64748b;">
                 <span style="font-size:1.8rem;margin-top:1rem;">📄</span>
                 <span style="font-size:0.68rem;font-weight:800;letter-spacing:0.02em;">LAMPIRAN PDF SAJA</span>
             </div>
         @else
             <div style="width:100%;height:220px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0.3rem;background:#f8fafc;color:#94a3b8;">
                 <span style="font-size:1.5rem;margin-top:0.5rem;">📷</span>
                 <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.02em;text-transform:uppercase;">Tidak Ada Bukti Foto</span>
             </div>
         @endif
     </div>

     {{-- Card Body --}}
     <div style="padding:0.85rem;flex:1;display:flex;flex-direction:column;gap:0.55rem;">

         {{-- Employee Header --}}
         <div style="display:flex;align-items:center;gap:0.6rem;">
             <div style="width:2.25rem;height:2.25rem;border-radius:10px;overflow:hidden;background:linear-gradient(135deg,#e0e7ff,#c7d2fe);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:0.8rem;color:#4338ca;flex-shrink:0;">
                 @if($attendance->employee->user->profile_photo_path)
                     <img src="{{ asset('storage/'.$attendance->employee->user->profile_photo_path) }}" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;">
                 @else
                     {{ strtoupper(substr($attendance->employee->user->name,0,2)) }}
                 @endif
             </div>
              <div style="flex:1;min-width:0;">
                  <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                      <span style="font-weight:900;color:#0f172a;font-size:0.95rem;word-break:break-word;line-height:1.2;">{{ $attendance->employee->user->name }}</span>
                      @if($attendance->employee->employee_code)
                          <span style="background:#334155;color:#f8fafc;font-size:0.58rem;font-weight:900;padding:0.12rem 0.35rem;border-radius:6px;letter-spacing:0.02em;box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                              {{ $attendance->employee->employee_code }}
                          </span>
                      @endif
                  </div>
                  <div style="font-size:0.68rem;color:#64748b;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:0.15rem;">📍 {{ $attendance->outlet->name ?? $attendance->employee->outlet->name ?? '-' }}</div>
              </div>
         </div>

        {{-- Info grid --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.35rem;">
            <div style="background:#f8fafc;border-radius:8px;padding:0.4rem 0.55rem;">
                <div style="font-size:0.57rem;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;">Tanggal Absen</div>
                <div style="font-size:0.75rem;font-weight:800;color:#0f172a;margin-top:0.05rem;">
                    @php
                        $displayDate = $attendance->clock_in 
                            ? \Carbon\Carbon::parse($attendance->clock_in) 
                            : ($attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out) : \Carbon\Carbon::parse($attendance->created_at));
                    @endphp
                    {{ $displayDate->translatedFormat('d M Y') }}
                </div>
            </div>
            <div style="background:#f8fafc;border-radius:8px;padding:0.4rem 0.55rem;">
                <div style="font-size:0.57rem;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;">Shift</div>
                <div style="font-size:0.75rem;font-weight:800;color:#0f172a;margin-top:0.05rem;">{{ $attendance->shift_name ?: '-' }}</div>
            </div>
            <div style="background:#f8fafc;border-radius:8px;padding:0.4rem 0.55rem;">
                <div style="font-size:0.57rem;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;">Jam Masuk</div>
                <div style="font-size:0.75rem;font-weight:800;color:#0f172a;margin-top:0.05rem;display:flex;align-items:center;gap:0.3rem;">
                    {{ $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '-' }}
                    @if($isLate && $attendance->status==='present')
                        <span style="background:#fee2e2;color:#dc2626;font-size:0.55rem;font-weight:900;padding:0.1rem 0.3rem;border-radius:4px;">Telat</span>
                    @endif
                </div>
            </div>
            <div style="background:#f8fafc;border-radius:8px;padding:0.4rem 0.55rem;">
                <div style="font-size:0.57rem;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:0.03em;">Jam Pulang</div>
                <div style="font-size:0.75rem;font-weight:800;color:#0f172a;margin-top:0.05rem;">{{ $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '-' }}</div>
            </div>
        </div>

        {{-- Type & notes row --}}
        <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
            @if(!$hasThumb)
            <span style="background:#f8fafc;border:1px solid #e2e8f0;color:#475569;font-size:0.62rem;font-weight:800;padding:0.18rem 0.5rem;border-radius:6px;">{{ $typeLabel }}</span>
            @endif
            @if($attendance->overtime_hours > 0)
            <span style="background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;font-size:0.62rem;font-weight:800;padding:0.18rem 0.5rem;border-radius:6px;">
                ⚡ Lembur: {{ $attendance->overtime_hours }} Jam
            </span>
            @endif
            @if($attendance->notes)
            <span style="font-size:0.68rem;color:#64748b;font-weight:600;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $attendance->notes }}">
                💬 {{ \Illuminate\Support\Str::limit(strip_tags($attendance->notes), 38) }}
            </span>
            @endif
        </div>

        <div style="flex:1;"></div>

        {{-- Action Buttons --}}
        <div style="display:flex;gap:0.4rem;padding-top:0.55rem;border-top:1px solid #f1f5f9;">
            @if($activeTab === 'history')
                @if($attendance->approval_status === 'rejected')
                    <div style="flex:1;text-align:center;background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;border-radius:9px;padding:0.5rem 0.4rem;font-weight:800;font-size:0.7rem;">
                        ❌ Ditolak
                    </div>
                @else
                    <div style="flex:1;text-align:center;background:#ecfdf5;color:#15803d;border:1px solid #bbf7d0;border-radius:9px;padding:0.5rem 0.4rem;font-weight:800;font-size:0.7rem;">
                        ✅ Telah Disetujui
                    </div>
                @endif
            @elseif($isAuthorized)
                <button wire:click="reject({{ $attendance->id }})"
                        wire:confirm="Tolak absensi ini?"
                        style="flex:1;background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;border-radius:9px;padding:0.5rem 0.4rem;font-weight:800;font-size:0.7rem;cursor:pointer;transition:background 0.15s;"
                        onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                    ❌ Tolak
                </button>
                @if($attendance->overtime_hours > 0)
                    <button wire:click="rejectOvertime({{ $attendance->id }})"
                            wire:confirm="Yakin ingin menyetujui absensi tetapi menolak jam lemburnya?"
                            title="Setujui Hadir, Tolak Lembur"
                            style="flex:1;background:#fffbeb;color:#b45309;border:1px solid #fde68a;border-radius:9px;padding:0.5rem 0.2rem;font-weight:800;font-size:0.65rem;cursor:pointer;transition:background 0.15s;"
                            onmouseover="this.style.background='#fef3c7'" onmouseout="this.style.background='#fffbeb'">
                        Tolak Lembur
                    </button>
                @endif
                <button wire:click="approve({{ $attendance->id }})"
                        wire:confirm="Setujui absensi ini dan teruskan ke Owner?"
                        style="flex:2;background:#0f172a;color:white;border:none;border-radius:9px;padding:0.5rem 0.4rem;font-weight:800;font-size:0.7rem;cursor:pointer;transition:background 0.15s;"
                        onmouseover="this.style.background='#10b981'" onmouseout="this.style.background='#0f172a'">
                    ✅ Setujui (T1)
                </button>
            @endif
            {{-- Detail modal button --}}
            <button wire:click="openDetail({{ $attendance->id }})"
                    title="Lihat Detail"
                    style="background:#f1f5f9;color:#475569;border:none;border-radius:9px;padding:0.5rem 0.65rem;font-size:0.82rem;cursor:pointer;transition:background 0.15s;flex-shrink:0;"
                    onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                🔍
            </button>
        </div>

     </div>{{-- end card body --}}
</div>{{-- end card --}}
