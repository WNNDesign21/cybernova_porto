<div style="font-family:'Plus Jakarta Sans',sans-serif;color:#1e293b;background:#f8fafc;padding:0.5rem;min-height:85vh;" wire:init="loadData">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
    @media (max-width: 768px) {
        .att-header {
            padding: 1.5rem !important;
            border-radius: 16px !important;
            margin-bottom: 1rem !important;
        }
        .att-header h2 {
            font-size: 1.3rem !important;
        }
        .att-header p {
            font-size: 0.78rem !important;
        }
        .att-stats-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 0.75rem !important;
            margin-bottom: 1rem !important;
        }
        .att-stat-card {
            padding: 1rem !important;
            border-radius: 16px !important;
            gap: 0.75rem !important;
            flex-direction: column !important;
            align-items: flex-start !important;
        }
        .att-stat-card .icon {
            width: 2.5rem !important;
            height: 2.5rem !important;
            font-size: 1.2rem !important;
            border-radius: 12px !important;
        }
        .att-stat-card .value {
            font-size: 1.2rem !important;
        }
        .filter-container {
            padding: 1rem !important;
            flex-direction: column !important;
            align-items: stretch !important;
        }
        .search-wrapper {
            max-width: 100% !important;
            width: 100% !important;
        }
        .dropdowns-group {
            justify-content: stretch !important;
            width: 100% !important;
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 0.5rem !important;
        }
        .dropdowns-group > * {
            width: 100% !important;
            max-width: 100% !important;
            flex: 1 !important;
            box-sizing: border-box !important;
        }
        .date-range {
            grid-column: span 2 !important;
            justify-content: space-between !important;
            width: 100% !important;
        }
        .date-range input {
            flex: 1 !important;
            width: 100% !important;
        }
        .month-year-group {
            grid-column: span 2 !important;
            display: flex !important;
            gap: 0.5rem !important;
        }
        .month-year-group select {
            flex: 1 !important;
            width: 100% !important;
        }
        .att-grid {
            grid-template-columns: 1fr !important;
            gap: 0.75rem !important;
            padding: 0.5rem !important;
        }
    }
</style>

{{-- Toast Notification --}}
@if(session()->has('notify'))
<div style="position:fixed;top:1.5rem;right:1.5rem;z-index:99999;padding:1.25rem 1.75rem;border-radius:20px;font-weight:700;font-size:0.85rem;display:flex;align-items:center;gap:0.75rem;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1),0 10px 10px -5px rgba(0,0,0,0.04);{{ session('notify')['type']==='success' ? 'background:#ecfdf5;border:1px solid #10b981;color:#065f46;' : 'background:#fef2f2;border:1px solid #ef4444;color:#991b1b;' }}"
     x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)">
    <span>{{ session('notify')['type']==='success' ? '✨' : '⚠️' }}</span>
    {{ session('notify')['message'] }}
</div>
@endif

{{-- Header --}}
<div class="att-header" style="background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);border-radius:24px;padding:2.5rem;margin-bottom:2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1.5rem;box-shadow:0 10px 25px -5px rgba(15,23,42,0.15);color:white;position:relative;overflow:hidden;">
    <div style="position:absolute;top:-50px;right:-50px;width:200px;height:200px;background:rgba(59,130,246,0.1);border-radius:50%;filter:blur(40px);"></div>
    <div style="z-index:1;">
        <h2 style="font-size:1.8rem;font-weight:900;margin:0;letter-spacing:-0.03em;line-height:1.2;">Persetujuan Absensi Karyawan</h2>
        <p style="color:#94a3b8;font-size:0.85rem;margin-top:0.4rem;font-weight:500;max-width:500px;">Verifikasi kehadiran karyawan harian, pantau persetujuan bertingkat (Tier 1 & Tier 2), dan setujui upah harian secara terpadu.</p>
    </div>
    <div style="display:flex;gap:0.75rem;align-items:center;z-index:1;">
        <span style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);padding:0.6rem 1.25rem;border-radius:14px;font-size:0.78rem;font-weight:800;letter-spacing:0.02em;">
            ⚡ Mode Administrator / Owner
        </span>
    </div>
</div>

{{-- Premium Statistics Cards --}}
<div class="att-stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:1.5rem;margin-bottom:2rem;">
    {{-- Card 1: Pending Owner --}}
    <div class="att-stat-card" style="background:white;border:1px solid #f1f5f9;border-radius:24px;padding:1.5rem;display:flex;align-items:center;gap:1.25rem;box-shadow:0 4px 6px -1px rgba(0,0,0,0.01),0 2px 4px -1px rgba(0,0,0,0.01);">
        <div class="icon" style="width:3.5rem;height:3.5rem;border-radius:18px;background:#fff7ed;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#f97316;flex-shrink:0;">
            ⏳
        </div>
        <div>
            <div class="value" style="font-size:1.6rem;font-weight:900;color:#0f172a;line-height:1.2;">{{ $this->pendingOwnerCount }}</div>
            <div style="font-size:0.78rem;font-weight:700;color:#64748b;margin-top:0.2rem;">Butuh Approval Owner</div>
        </div>
    </div>

    {{-- Card 2: Pending Manager --}}
    <div class="att-stat-card" style="background:white;border:1px solid #f1f5f9;border-radius:24px;padding:1.5rem;display:flex;align-items:center;gap:1.25rem;box-shadow:0 4px 6px -1px rgba(0,0,0,0.01),0 2px 4px -1px rgba(0,0,0,0.01);">
        <div class="icon" style="width:3.5rem;height:3.5rem;border-radius:18px;background:#faf5ff;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#a855f7;flex-shrink:0;">
            👔
        </div>
        <div>
            <div class="value" style="font-size:1.6rem;font-weight:900;color:#0f172a;line-height:1.2;">{{ $this->pendingManagerCount }}</div>
            <div style="font-size:0.78rem;font-weight:700;color:#64748b;margin-top:0.2rem;">Belum Diapprove Manager</div>
        </div>
    </div>

    {{-- Card 3: Approved --}}
    <div class="att-stat-card" style="background:white;border:1px solid #f1f5f9;border-radius:24px;padding:1.5rem;display:flex;align-items:center;gap:1.25rem;box-shadow:0 4px 6px -1px rgba(0,0,0,0.01),0 2px 4px -1px rgba(0,0,0,0.01);">
        <div class="icon" style="width:3.5rem;height:3.5rem;border-radius:18px;background:#ecfdf5;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#10b981;flex-shrink:0;">
            ✅
        </div>
        <div>
            <div class="value" style="font-size:1.6rem;font-weight:900;color:#0f172a;line-height:1.2;">{{ $this->approvedFinalCount }}</div>
            <div style="font-size:0.78rem;font-weight:700;color:#64748b;margin-top:0.2rem;">Disetujui Bulan Ini</div>
        </div>
    </div>

    {{-- Card 4: Late --}}
    <div class="att-stat-card" style="background:white;border:1px solid #f1f5f9;border-radius:24px;padding:1.5rem;display:flex;align-items:center;gap:1.25rem;box-shadow:0 4px 6px -1px rgba(0,0,0,0.01),0 2px 4px -1px rgba(0,0,0,0.01);">
        <div class="icon" style="width:3.5rem;height:3.5rem;border-radius:18px;background:#fef2f2;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#ef4444;flex-shrink:0;">
            🚨
        </div>
        <div>
            <div class="value" style="font-size:1.6rem;font-weight:900;color:#0f172a;line-height:1.2;">{{ $this->lateCount }}</div>
            <div style="font-size:0.78rem;font-weight:700;color:#64748b;margin-top:0.2rem;">Kasus Terlambat</div>
        </div>
    </div>
</div>

{{-- Main Container --}}
<div style="background:white;border-radius:28px;border:1px solid #f1f5f9;box-shadow:0 10px 15px -3px rgba(0,0,0,0.01);overflow:hidden;margin-bottom:2rem;">
    
    {{-- Tabs Bar --}}
    <div style="display:flex;border-bottom:1px solid #f1f5f9;background:#f8fafc;padding:0 1rem;gap:0.5rem;overflow-x:auto;">
        <button wire:click="$set('activeTab','tier2')"
            style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='tier2' ? '#3b82f6' : 'transparent' }};color:{{ $activeTab==='tier2' ? '#1e293b' : '#94a3b8' }};">
            ⏳ Perlu Persetujuan Owner
            <span style="background:{{ $activeTab==='tier2' ? '#3b82f6' : '#f1f5f9' }};color:{{ $activeTab==='tier2' ? 'white' : '#64748b' }};padding:0.15rem 0.5rem;border-radius:8px;font-size:0.7rem;font-weight:800;">
                {{ $this->pendingOwnerCount }}
            </span>
        </button>
        <button wire:click="$set('activeTab','pending')"
            style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='pending' ? '#f59e0b' : 'transparent' }};color:{{ $activeTab==='pending' ? '#1e293b' : '#94a3b8' }};">
            🕐 Belum Disetujui Manager
            <span style="background:{{ $activeTab==='pending' ? '#f59e0b' : '#f1f5f9' }};color:{{ $activeTab==='pending' ? 'white' : '#64748b' }};padding:0.15rem 0.5rem;border-radius:8px;font-size:0.7rem;font-weight:800;">
                {{ $this->pendingManagerCount }}
            </span>
        </button>
        <button wire:click="$set('activeTab','pending_hrd')"
            style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='pending_hrd' ? '#3b82f6' : 'transparent' }};color:{{ $activeTab==='pending_hrd' ? '#1e293b' : '#94a3b8' }};">
            💼 Belum Disetujui HRD
            <span style="background:{{ $activeTab==='pending_hrd' ? '#3b82f6' : '#f1f5f9' }};color:{{ $activeTab==='pending_hrd' ? 'white' : '#64748b' }};padding:0.15rem 0.5rem;border-radius:8px;font-size:0.7rem;font-weight:800;">
                {{ $this->pendingHrdCount }}
            </span>
        </button>
        <button wire:click="$set('activeTab','approved')"
            style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='approved' ? '#10b981' : 'transparent' }};color:{{ $activeTab==='approved' ? '#1e293b' : '#94a3b8' }};">
            ✅ Absensi Disetujui
            <span style="background:{{ $activeTab==='approved' ? '#10b981' : '#f1f5f9' }};color:{{ $activeTab==='approved' ? 'white' : '#64748b' }};padding:0.15rem 0.5rem;border-radius:8px;font-size:0.7rem;font-weight:800;">
                {{ $this->approvedFinalCount }}
            </span>
        </button>
        <button wire:click="$set('activeTab','rejected')"
            style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='rejected' ? '#ef4444' : 'transparent' }};color:{{ $activeTab==='rejected' ? '#1e293b' : '#94a3b8' }};">
            ❌ Absen Ditolak
            <span style="background:{{ $activeTab==='rejected' ? '#ef4444' : '#f1f5f9' }};color:{{ $activeTab==='rejected' ? 'white' : '#64748b' }};padding:0.15rem 0.5rem;border-radius:8px;font-size:0.7rem;font-weight:800;">
                {{ $this->rejectedCount }}
            </span>
        </button>
    </div>

    @include('livewire.owner.attendance.filter-bar')

    {{-- Content List --}}
    <div style="padding:1.5rem;background:#fdfdfe;">
        @if(!$readyToLoad)
            {{-- Loading Skeleton List --}}
            <div style="display:flex;flex-direction:column;gap:0.75rem;">
                @foreach(range(1, 5) as $i)
                <div style="display:flex;align-items:center;gap:1rem;padding:1.25rem 1.5rem;background:white;border-radius:24px;border:1px solid #f1f5f9;animation:pulse 1.5s infinite ease-in-out;">
                    <div style="width:3rem;height:3rem;border-radius:16px;background:#f1f5f9;flex-shrink:0;"></div>
                    <div style="flex:1;">
                        <div style="height:0.85rem;background:#f1f5f9;border-radius:4px;width:35%;margin-bottom:0.4rem;"></div>
                        <div style="height:0.7rem;background:#f1f5f9;border-radius:4px;width:20%;"></div>
                    </div>
                    <div style="height:1.5rem;background:#f1f5f9;border-radius:8px;width:15%;"></div>
                    <div style="height:2rem;background:#f1f5f9;border-radius:12px;width:5rem;"></div>
                </div>
                @endforeach
            </div>
            
            <style>
                @keyframes pulse {
                    0%, 100% { opacity: 1; }
                    50% { opacity: 0.5; }
                }
            </style>
        @else
            @php
                $list = match($activeTab) {
                    'tier2'       => $this->pendingAttendances,
                    'pending'     => $this->pendingManagerAttendances,
                    'pending_hrd' => $this->pendingHrdAttendances,
                    'approved'    => $this->approvedAttendances,
                    'rejected'    => $this->rejectedAttendances,
                    default       => collect(),
                };
            @endphp

            @if(count($list) === 0)
            <div style="text-align:center;padding:5rem 1rem;border:2px dashed #e2e8f0;border-radius:24px;background:#fafafa;margin:1rem 0;">
                <div style="font-size:3rem;margin-bottom:1rem;">📂</div>
                <div style="font-weight:900;color:#0f172a;font-size:1.05rem;">Tidak Ada Data Absensi</div>
                <div style="color:#64748b;font-size:0.82rem;margin-top:0.35rem;font-weight:500;">
                    Semua data telah diproses atau tidak ditemukan pencarian dengan kata kunci tersebut.
                </div>
            </div>
            @else

            @include('livewire.owner.attendance.bulk-action')

            <div class="att-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.25rem;">
                @foreach($list as $att)
                    @include('livewire.owner.attendance.table-row')
                @endforeach
            </div>

            {{-- Render Pagination Links --}}
            <div style="margin-top:1.5rem;">
                {{ $list->links(data: ['scrollTo' => false]) }}
            </div>
            @endif
        @endif

</div>

{{-- ─── Lightbox overlay (injected once, reused by all cards) ─── --}}
<div id="ms-lightbox"
     onclick="this.style.display='none'"
     style="display:none;position:fixed;inset:0;z-index:9999999;background:rgba(0,0,0,0.92);backdrop-filter:blur(6px);align-items:center;justify-content:center;cursor:zoom-out;">
    <button onclick="document.getElementById('ms-lightbox').style.display='none'"
            style="position:absolute;top:1.25rem;right:1.25rem;background:rgba(255,255,255,0.15);border:none;color:white;font-size:1.5rem;width:2.5rem;height:2.5rem;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px);">&times;</button>
    <img id="ms-lightbox-img"
         style="max-width:92vw;max-height:90vh;border-radius:12px;object-fit:contain;box-shadow:0 30px 60px rgba(0,0,0,0.5);user-select:none;"
         onclick="event.stopPropagation()"
         alt="Preview">
</div>
<script>
function msLightbox(src) {
    var lb = document.getElementById('ms-lightbox');
    var img = document.getElementById('ms-lightbox-img');
    img.src = src;
    lb.style.display = 'flex';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var lb = document.getElementById('ms-lightbox');
        if (lb) lb.style.display = 'none';
    }
});
</script>

@include('livewire.owner.attendance.detail-modal')

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- TAKE OVER: MODAL KONFIRMASI (STEP 1)                        --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if($showTakeoverConfirm)
<div style="position:fixed;inset:0;z-index:999999;display:flex;align-items:center;justify-content:center;padding:1rem;">
    <div wire:click="cancelTakeover" style="position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(8px);"></div>
    <div style="position:relative;z-index:1000000;background:white;border-radius:24px;padding:2rem;max-width:420px;width:100%;box-shadow:0 30px 60px -15px rgba(0,0,0,0.3);border:1px solid #f1f5f9;">
        <div style="text-align:center;margin-bottom:1.5rem;">
            <div style="font-size:3rem;margin-bottom:0.75rem;">⚡</div>
            <div style="font-size:1.1rem;font-weight:900;color:#0f172a;letter-spacing:-0.02em;">Konfirmasi Take Over Approval</div>
            <div style="font-size:0.82rem;color:#64748b;font-weight:600;margin-top:0.5rem;line-height:1.5;">
                Apakah Anda yakin akan melakukan <strong>Take Over Approval</strong> ini?<br>
                Proses persetujuan Manager/HRD (Tier 1) akan <strong>dilompati</strong> dan Owner/Direktur akan langsung memberikan keputusan final.
            </div>
        </div>
        <div style="background:#fef9c3;border:1px solid #fde68a;border-radius:14px;padding:0.85rem 1rem;margin-bottom:1.5rem;font-size:0.78rem;color:#78350f;font-weight:700;">
            ⚠️ Tindakan ini tidak dapat dibatalkan setelah keputusan final diberikan.
        </div>
        <div style="display:flex;gap:0.75rem;">
            <button wire:click="cancelTakeover"
                    style="flex:1;background:#f8fafc;color:#64748b;border:1px solid #e2e8f0;border-radius:14px;padding:0.85rem;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.15s;"
                    onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#f8fafc'">
                Tidak, Batalkan
            </button>
            <button wire:click="confirmTakeover"
                    style="flex:2;background:linear-gradient(135deg,#f59e0b,#d97706);color:white;border:none;border-radius:14px;padding:0.85rem;font-weight:800;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 12px -2px rgba(245,158,11,0.45);transition:all 0.15s;"
                    onmouseover="this.style.opacity='0.88'" onmouseout="this.style.opacity='1'">
                ⚡ Ya, Take Over Sekarang
            </button>
        </div>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- TAKE OVER: MODAL AKSI FINAL (STEP 2)                        --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@if($showTakeoverAction)
<div style="position:fixed;inset:0;z-index:999999;display:flex;align-items:center;justify-content:center;padding:1rem;">
    <div style="position:fixed;inset:0;background:rgba(15,23,42,0.65);backdrop-filter:blur(8px);"></div>
    <div style="position:relative;z-index:1000000;background:white;border-radius:24px;padding:2rem;max-width:460px;width:100%;box-shadow:0 30px 60px -15px rgba(0,0,0,0.3);border:1px solid #f1f5f9;">
        {{-- Header --}}
        <div style="display:flex;align-items:center;gap:0.85rem;margin-bottom:1.5rem;padding-bottom:1.25rem;border-bottom:1px solid #f1f5f9;">
            <div style="width:3rem;height:3rem;border-radius:16px;background:linear-gradient(135deg,#fff7ed,#fef3c7);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
                ⚡
            </div>
            <div>
                <div style="font-weight:900;color:#0f172a;font-size:1rem;letter-spacing:-0.02em;">Take Over Approval — Keputusan Final</div>
                <div style="font-size:0.75rem;color:#64748b;font-weight:600;margin-top:0.1rem;">Owner/Direktur melakukan keputusan langsung (bypass Tier 1)</div>
            </div>
        </div>

        {{-- Badge Info --}}
        <div style="background:#fef9c3;border:1px solid #fde68a;border-radius:12px;padding:0.75rem 1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.6rem;">
            <span style="font-size:0.88rem;">🏷️</span>
            <span style="font-size:0.76rem;color:#78350f;font-weight:700;">Keputusan ini akan ditandai sebagai <strong>TAKE OVER DIRECT</strong> pada riwayat audit absensi.</span>
        </div>

        {{-- Reject Reason Input --}}
        <div style="margin-bottom:1.25rem;">
            <label style="display:block;font-size:0.73rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:0.5rem;">Keterangan Penolakan (wajib jika menolak)</label>
            <textarea wire:model="takeoverRejectReason"
                      rows="3"
                      placeholder="Masukkan alasan penolakan di sini... (minimal 5 karakter)"
                      style="width:100%;border:1px solid #e2e8f0;border-radius:14px;padding:0.75rem 1rem;font-size:0.83rem;font-weight:600;color:#334155;outline:none;resize:vertical;font-family:inherit;transition:all 0.15s;box-sizing:border-box;"
                      onfocus="this.style.border='1px solid #f59e0b';this.style.boxShadow='0 0 0 4px rgba(245,158,11,0.12)'"
                      onblur="this.style.border='1px solid #e2e8f0';this.style.boxShadow='none'"></textarea>
            @error('takeoverRejectReason')
                <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span>
            @enderror
        </div>

        {{-- Action Buttons --}}
        <div style="display:flex;flex-direction:column;gap:0.6rem;">
            <div style="display:flex;gap:0.6rem;">
                <button wire:click="takeoverReject"
                        style="flex:1;background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;border-radius:14px;padding:0.85rem;font-weight:800;font-size:0.83rem;cursor:pointer;transition:all 0.15s;"
                        onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                    ❌ Tolak Final (Take Over)
                </button>
                <button wire:click="takeoverApprove"
                        style="flex:2;background:linear-gradient(135deg,#10b981,#059669);color:white;border:none;border-radius:14px;padding:0.85rem;font-weight:800;font-size:0.83rem;cursor:pointer;box-shadow:0 4px 12px -2px rgba(16,185,129,0.4);transition:all 0.15s;"
                        onmouseover="this.style.opacity='0.88'" onmouseout="this.style.opacity='1'">
                    ✅ Setujui Final (Take Over)
                </button>
            </div>
            <button wire:click="cancelTakeover"
                    style="width:100%;background:transparent;color:#94a3b8;border:none;padding:0.6rem;font-weight:700;font-size:0.8rem;cursor:pointer;border-radius:10px;transition:all 0.15s;"
                    onmouseover="this.style.color='#475569';this.style.background='#f8fafc'" onmouseout="this.style.color='#94a3b8';this.style.background='transparent'">
                ← Kembali / Batalkan
            </button>
        </div>
    </div>
</div>
@endif

</div>
