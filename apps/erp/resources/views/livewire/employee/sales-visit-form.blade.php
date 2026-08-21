<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    <style>
        .sv-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:2rem; gap:1rem; flex-wrap:wrap; }
        .sv-btn-new { background:#10b981;color:#fff;border:none;padding:0.65rem 1.25rem;border-radius:12px;font-weight:700;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;white-space:nowrap;flex-shrink:0; }
        .sv-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        .sv-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.75rem; }
        .sv-modal-wrap { position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);display:flex;align-items:flex-end;justify-content:center;padding:0; }
        .sv-modal-box { background:white;border-radius:20px 20px 0 0;width:100%;max-width:700px;max-height:95vh;overflow-y:auto;box-shadow:0 -10px 40px rgba(0,0,0,0.2); }
        .sv-field label { display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:0.4rem; }
        .sv-field select, .sv-field input[type=text], .sv-field input[type=date], .sv-field textarea {
            width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.65rem 0.75rem;border-radius:10px;font-size:0.85rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;
        }
        .sv-table-wrap { overflow-x:auto;-webkit-overflow-scrolling:touch; }
        .sv-table { width:100%;border-collapse:collapse;font-size:0.82rem;min-width:560px; }
        .sv-actions-top { display:flex; justify-content:flex-end; gap:0.75rem; border-top:1px solid #f1f5f9; padding-top:1.25rem; flex-wrap:wrap; }
        @media (min-width: 640px) {
            .sv-modal-wrap { align-items:center; padding:1rem; }
            .sv-modal-box { border-radius:20px; max-height:90vh; }
        }
        @media (max-width: 600px) {
            .sv-grid-2 { grid-template-columns:1fr; }
            .sv-grid-3 { grid-template-columns:1fr; }
        }
        @keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }
    </style>

    {{-- ─── Header ─────────────────────────────────────────────────── --}}
    <div class="sv-header">
        <div>
            <h2 style="font-size:1.5rem;font-weight:800;margin:0;color:#0f172a;">Laporan Kunjungan Sales</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Kelola dan input laporan kunjungan sales area toko.</p>
        </div>
        <button wire:click="$set('showForm', true)" class="sv-btn-new">
            <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Laporan Baru
        </button>
    </div>

    {{-- ─── Flash messages ─────────────────────────────────────────── --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- ─── Visit Reports List ─────────────────────────────────────────── --}}
    <div style="background:white;border-radius:28px;border:1px solid #f1f5f9;box-shadow:0 10px 15px -3px rgba(0,0,0,0.01);overflow:hidden;margin-bottom:2rem;">
        
        {{-- Dynamic Filter Bar --}}
        <div style="padding:1.25rem 1.5rem;background:#fdfdfe;border-bottom:1px solid #f1f5f9;display:flex;flex-wrap:wrap;align-items:center;justify-content:between;gap:1rem;">
            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center;flex:1;">
                {{-- Filter Tanggal --}}
                <div style="display:flex;flex-direction:column;gap:0.25rem;">
                    <span style="font-size:0.62rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Tanggal Kunjungan</span>
                    <input type="date" wire:model.live="filterDate" style="border:1.5px solid #cbd5e1;border-radius:10px;padding:0.4rem 0.6rem;font-size:0.75rem;font-weight:750;color:#334155;outline:none;background:#f8fafc;width:auto;">
                </div>
                
                {{-- Filter Bulan --}}
                <div style="display:flex;flex-direction:column;gap:0.25rem;">
                    <span style="font-size:0.62rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Bulan</span>
                    <select wire:model.live="filterMonth" style="border:1.5px solid #cbd5e1;border-radius:10px;padding:0.4rem 0.6rem;font-size:0.75rem;font-weight:750;color:#334155;outline:none;background:#f8fafc;min-width:120px;">
                        <option value="">Semua Bulan</option>
                        @foreach(range(1,12) as $m)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Cabang/Outlet --}}
                <div style="display:flex;flex-direction:column;gap:0.25rem;">
                    <span style="font-size:0.62rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Cabang / Outlet</span>
                    <select wire:model.live="filterOutletId" style="border:1.5px solid #cbd5e1;border-radius:10px;padding:0.4rem 0.6rem;font-size:0.75rem;font-weight:750;color:#334155;outline:none;background:#f8fafc;min-width:165px;">
                        <option value="">Semua Cabang</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}">[{{ $o->code }}] {{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Export Excel Button --}}
            <div style="align-self:flex-end;">
                <button wire:click="exportExcel" style="background:#15803d;color:white;border:none;padding:0.5rem 1.15rem;border-radius:12px;font-weight:850;font-size:0.78rem;cursor:pointer;box-shadow:0 4px 12px rgba(21,128,61,0.15);display:inline-flex;align-items:center;gap:0.35rem;transition:all 0.15s;" onmouseover="this.style.background='#166534'" onmouseout="this.style.background='#15803d'">
                    📥 Export Excel Laporan
                </button>
            </div>
        </div>

        {{-- Cards Grid --}}
        <div style="padding:1.5rem;background:#fdfdfe;">
            <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));gap:1.25rem;">
                @forelse($visits as $visit)
                    @php
                        $statusColors = ['pending_cs' => '#f59e0b', 'pending_manager' => '#ec4899', 'pending_owner' => '#3b82f6', 'approved' => '#10b981', 'rejected' => '#ef4444', 'rollback' => '#d946ef', 'rollback_sales' => '#64748b'];
                        $statusBgs = ['pending_cs' => '#fffbeb', 'pending_manager' => '#fdf2f8', 'pending_owner' => '#eff6ff', 'approved' => '#ecfdf5', 'rejected' => '#fef2f2', 'rollback' => '#fdf4ff', 'rollback_sales' => '#f1f5f9'];
                        $statusLabels = ['pending_cs' => 'PENDING CS', 'pending_manager' => 'PENDING MGR', 'pending_owner' => 'PENDING OWNER', 'approved' => 'APPROVED', 'rejected' => 'DITOLAK', 'rollback' => 'ROLLBACK CS', 'rollback_sales' => 'ROLLBACK SALES'];
                        
                        // Kumpulan foto/gambar bukti kunjungan
                        $photos = is_array($visit->visit_photo_img) ? $visit->visit_photo_img : [$visit->visit_photo_img];
                        $photos = array_filter($photos);
                        $hasPhotos = count($photos) > 0;
                    @endphp

                    <div wire:key="visit-card-{{ $visit->id }}"
                         style="background:white;border-radius:20px;border:1.5px solid #cbd5e1;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 4px 16px rgba(0,0,0,0.06);transition:all 0.15s;position:relative;"
                         onmouseover="this.style.boxShadow='0 10px 30px rgba(0,0,0,0.12)';this.style.borderColor='#94a3b8'"
                         onmouseout="this.style.boxShadow='0 4px 16px rgba(0,0,0,0.06)';this.style.borderColor='#cbd5e1'">
                         
                         {{-- Preview Image Cover --}}
                         <div style="position:relative;height:165px;background:#f1f5f9;flex-shrink:0;overflow:hidden;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:center;">
                             {{-- Overlay Status --}}
                             <span style="position:absolute;top:0.5rem;right:0.5rem;z-index:10;background:{{ $statusBgs[$visit->status] ?? '#f1f5f9' }};color:{{ $statusColors[$visit->status] ?? '#64748b' }};font-size:0.62rem;font-weight:900;padding:0.25rem 0.55rem;border-radius:6px;box-shadow:0 2px 4px rgba(0,0,0,0.04);border:1px solid rgba(0,0,0,0.05);">
                                 {{ $statusLabels[$visit->status] ?? $visit->status }}
                             </span>

                             @if($hasPhotos)
                                 @php $firstPhoto = asset('storage/' . reset($photos)); @endphp
                                 <img src="{{ $firstPhoto }}" alt="Kunjungan" style="width:100%;height:100%;object-fit:cover;cursor:zoom-in;transition:transform 0.25s;" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'" onclick="lightboxUrl='{{ $firstPhoto }}'; showLightbox=true;">
                                 @if(count($photos) > 1)
                                     <span style="position:absolute;bottom:0.5rem;right:0.5rem;background:rgba(15,23,42,0.7);color:white;font-size:0.58rem;font-weight:800;padding:0.15rem 0.35rem;border-radius:4px;">📎 {{ count($photos) }} Foto</span>
                                 @endif
                             @else
                                 <div style="display:flex;flex-direction:column;align-items:center;gap:0.25rem;color:#94a3b8;">
                                     <span style="font-size:1.5rem;">📸</span>
                                     <span style="font-size:0.65rem;font-weight:800;">TANPA DOKUMENTASI</span>
                                 </div>
                             @endif
                         </div>

                         {{-- Card Body --}}
                         <div style="padding:1.25rem;display:flex;flex-direction:column;flex:1;gap:0.75rem;">
                             <div>
                                 <div style="font-size:0.65rem;font-family:monospace;font-weight:850;color:#94a3b8;text-transform:uppercase;margin-bottom:0.15rem;">{{ $visit->visit_no }}</div>
                                 <span style="font-size:0.78rem;color:#0f172a;font-weight:900;display:block;">📍 Toko: {{ $visit->outlet->name ?? '-' }}</span>
                             </div>

                             <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;border-top:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9;padding:0.6rem 0;font-size:0.72rem;">
                                 <div>
                                     <span style="color:#94a3b8;font-weight:750;display:block;font-size:0.58rem;text-transform:uppercase;">Tanggal</span>
                                     <strong style="color:#334155;">{{ $visit->date ? $visit->date->translatedFormat('d M Y') : '-' }}</strong>
                                 </div>
                                 <div>
                                     <span style="color:#94a3b8;font-weight:750;display:block;font-size:0.58rem;text-transform:uppercase;">Uang Setoran</span>
                                     <strong style="color:#10b981;">Rp {{ number_format($visit->deposit_amount, 0, ',', '.') }}</strong>
                                 </div>
                             </div>

                             @if(($visit->status === 'rollback' || $visit->status === 'rollback_sales') && $visit->cs_notes)
                                 <div style="font-size:0.7rem;color:#ef4444;font-style:italic;background:#fef2f2;padding:0.4rem 0.6rem;border-radius:8px;border:1px solid #fca5a5;">
                                     <strong>Alasan Rollback:</strong> "{{ $visit->cs_notes }}"
                                 </div>
                             @endif

                             <div style="display:flex;justify-content:flex-end;align-items:center;margin-top:auto;padding-top:0.25rem;">
                                 @if($visit->status === 'rollback' || $visit->status === 'rollback_sales')
                                     <button wire:click="editVisit({{ $visit->id }})" style="background:#fdf2f8;color:#ec4899;border:1px solid #fbcfe8;padding:0.4rem 1.1rem;border-radius:10px;font-size:0.75rem;font-weight:800;cursor:pointer;transition:all 0.15s;" onmouseover="this.style.background='#fbcfe8'" onmouseout="this.style.background='#fdf2f8'">
                                         Revisi Laporan
                                     </button>
                                 @else
                                     <span style="color:#94a3b8;font-size:0.7rem;font-weight:750;text-transform:uppercase;letter-spacing:0.02em;">🔒 Terkunci</span>
                                 @endif
                             </div>
                         </div>
                    </div>
                @empty
                    <div style="grid-column: span 4;text-align:center;padding:5rem 1rem;border:2px dashed #cbd5e1;border-radius:24px;background:#fafafa;margin:1rem 0;">
                        <div style="font-size:3rem;margin-bottom:1rem;">📂</div>
                        <div style="font-weight:900;color:#0f172a;font-size:1.05rem;">Tidak Ada Data Laporan Kunjungan</div>
                        <div style="color:#64748b;font-size:0.82rem;margin-top:0.35rem;font-weight:500;">
                            Semua data laporan kosong atau tidak ditemukan dengan filter pencarian saat ini.
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Pagination Links --}}
            @if($visits && method_exists($visits, 'hasPages') && $visits->hasPages())
                <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid #f1f5f9;">
                    {{ $visits->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- ─── Form Modal ─────────────────────────────────────────────── --}}
    @if($showForm)
    <div class="sv-modal-wrap" wire:click.self="$set('showForm',false)">
        <div class="sv-modal-box">
            {{-- Modal Header --}}
            <div style="padding:1.25rem 1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:white;z-index:10;border-radius:20px 20px 0 0;">
                <div>
                    <h3 style="margin:0;font-size:1.05rem;font-weight:800;color:#0f172a;">📋 Laporan Kunjungan Baru</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#64748b;">Masukkan data audit dan setoran saldo kunjungan.</p>
                </div>
                <button wire:click="$set('showForm',false)" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-size:1.1rem;font-weight:700;color:#64748b;flex-shrink:0;">×</button>
            </div>

            {{-- Form Body --}}
            <div style="padding:1.25rem 1.5rem;display:flex;flex-direction:column;gap:1.1rem;">
                @if($errors->any())
                    <div style="background:#fef2f2;border:1px solid #fca5a5;padding:0.75rem 1rem;border-radius:10px;font-size:0.8rem;color:#991b1b;">
                        @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
                    </div>
                @endif

                {{-- Toko & Tanggal --}}
                <div class="sv-grid-2">
                    <div class="sv-field">
                        <label>Pilih Toko Cabang</label>
                        <select wire:model.live="outlet_id">
                            <option value="">-- Pilih Toko --</option>
                            @foreach($outlets as $outlet)
                                <option value="{{ $outlet->id }}">{{ $outlet->code }} - {{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sv-field">
                        <label>Tanggal Kunjungan</label>
                        <input type="date" wire:model="date" max="{{ date('Y-m-d') }}">
                    </div>
                </div>

                {{-- Pelayan Toko --}}
                <div class="sv-grid-2">
                    <div class="sv-field">
                        <label>Nama Pelayan Toko 1</label>
                        <select wire:model="shop_attendant_1">
                            <option value="">-- Pilih Pelayan 1 --</option>
                            @foreach($this->shopAttendants as $att)
                                <option value="{{ $att['name'] }}">{{ $att['name'] }}</option>
                            @endforeach
                        </select>
                        @error('shop_attendant_1') <span style="color:#ef4444;font-size:0.75rem;font-weight:600;">{{ $message }}</span> @enderror
                    </div>
                    <div class="sv-field">
                        <label>Nama Pelayan Toko 2 <span style="font-weight:400;text-transform:none;font-size:0.68rem;">(Opsional)</span></label>
                        <select wire:model="shop_attendant_2">
                            <option value="">-- Pilih Pelayan 2 --</option>
                            @foreach($this->shopAttendants as $att)
                                <option value="{{ $att['name'] }}">{{ $att['name'] }}</option>
                            @endforeach
                        </select>
                        @error('shop_attendant_2') <span style="color:#ef4444;font-size:0.75rem;font-weight:600;">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Setoran Saldo --}}
                <div style="background:#f8fafc;padding:1rem;border-radius:12px;border:1px dashed #cbd5e1;">
                    <div class="sv-grid-2">
                        <div class="sv-field">
                            <label>Nominal Saldo Disetorkan</label>
                            <div style="position:relative;">
                                <span style="position:absolute;left:0.75rem;top:50%;transform:translateY(-50%);font-size:0.75rem;color:#94a3b8;font-weight:700;pointer-events:none;">Rp</span>
                                <input type="text" wire:model.live.debounce.800ms="deposit_amount_display" placeholder="0" style="width:100%;background:white;border:1px solid #e2e8f0;padding:0.65rem 0.75rem 0.65rem 2.25rem;border-radius:10px;font-size:0.85rem;font-weight:700;color:#10b981;outline:none;box-sizing:border-box;">
                            </div>
                        </div>
                        <div class="sv-field" x-data="{
                            compressingProof: false,
                            proofStatus: '',
                            showWebcam: false,
                            stream: null,
                            isMobile: /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent),
                            
                            triggerCamera() {
                                if (this.isMobile) {
                                    this.$refs.nativeCameraProof.click();
                                } else {
                                    this.startWebcam();
                                }
                            },
                            
                            processNativeProof(e) {
                                const file = e.target.files[0];
                                if (!file) return;
                                
                                this.compressingProof = true;
                                this.proofStatus = 'Mengambil koordinat GPS...';
                                
                                navigator.geolocation.getCurrentPosition(
                                    (position) => {
                                        const lat = position.coords.latitude.toFixed(6);
                                        const lng = position.coords.longitude.toFixed(6);
                                        this.proofStatus = `GPS OK (Lat: ${lat}, Lng: ${lng})`;
                                        this.applyWatermarkAndUploadProof(file, lat, lng);
                                    },
                                    (error) => {
                                        this.proofStatus = 'GPS Gagal (Watermark Tanpa GPS)';
                                        this.applyWatermarkAndUploadProof(file, null, null);
                                    },
                                    { enableHighAccuracy: true, timeout: 5000 }
                                );
                            },
                            
                            applyWatermarkAndUploadProof(file, lat, lng) {
                                const reader = new FileReader();
                                reader.onload = (event) => {
                                    const img = new Image();
                                    img.onload = () => {
                                        const canvas = document.createElement('canvas');
                                        const ctx = canvas.getContext('2d');
                                        const maxWidth = 1200;
                                        let width = img.width;
                                        let height = img.height;
                                        
                                        if (width > maxWidth) {
                                            height = Math.round((height * maxWidth) / width);
                                            width = maxWidth;
                                        }
                                        canvas.width = width;
                                        canvas.height = height;
                                        ctx.drawImage(img, 0, 0, width, height);
                                        
                                        // Watermark
                                        const rectHeight = Math.max(50, height * 0.08);
                                        ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
                                        ctx.fillRect(0, height - rectHeight, width, rectHeight);
                                        
                                        const fontSize = Math.max(12, Math.round(width * 0.022));
                                        ctx.font = `bold ${fontSize}px sans-serif`;
                                        ctx.fillStyle = '#ffffff';
                                        ctx.textBaseline = 'middle';
                                        
                                        const now = new Date();
                                        const timeStr = now.getFullYear() + '-' +
                                            String(now.getMonth() + 1).padStart(2, '0') + '-' +
                                            String(now.getDate()).padStart(2, '0') + ' ' +
                                            String(now.getHours()).padStart(2, '0') + ':' +
                                            String(now.getMinutes()).padStart(2, '0') + ':' +
                                            String(now.getSeconds()).padStart(2, '0');
                                            
                                        const line1 = `BUKTI TRANSFER - TANGGAL: ${timeStr}`;
                                        const line2 = lat && lng ? `KOORDINAT: Lat ${lat}, Lng ${lng}` : 'KOORDINAT: GPS Tidak Aktif';
                                        const paddingX = width * 0.03;
                                        
                                        ctx.fillText(line1, paddingX, height - (rectHeight * 0.65));
                                        ctx.fillText(line2, paddingX, height - (rectHeight * 0.3));
                                        
                                        canvas.toBlob((blob) => {
                                            const capturedFile = new File([blob], 'deposit_proof_captured.jpg', { type: 'image/jpeg' });
                                            
                                            $wire.upload('deposit_proof_img', capturedFile,
                                                () => {
                                                    this.compressingProof = false;
                                                    this.proofStatus = 'Bukti setoran berhasil diunggah!';
                                                },
                                                () => {
                                                    this.compressingProof = false;
                                                    this.proofStatus = 'Gagal mengunggah bukti.';
                                                }
                                            );
                                        }, 'image/jpeg', 0.85);
                                    };
                                    img.src = event.target.result;
                                };
                                reader.readAsDataURL(file);
                            },
                            
                            async startWebcam() {
                                this.compressingProof = true;
                                this.proofStatus = 'Mengaktifkan kamera...';
                                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                                    this.compressingProof = false;
                                    this.proofStatus = 'Membuka kamera native...';
                                    this.$refs.nativeCameraProof.click();
                                    return;
                                }
                                try {
                                    this.stream = await navigator.mediaDevices.getUserMedia({
                                        video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
                                        audio: false
                                    });
                                    this.$refs.videoElementProof.srcObject = this.stream;
                                    this.$refs.videoElementProof.play();
                                    this.showWebcam = true;
                                    this.proofStatus = 'Kamera Aktif';
                                } catch (err) {
                                    this.compressingProof = false;
                                    this.proofStatus = 'Membuka kamera native...';
                                    this.$refs.nativeCameraProof.click();
                                } finally {
                                    this.compressingProof = false;
                                }
                            },
                            
                            stopWebcam() {
                                if (this.stream) {
                                    this.stream.getTracks().forEach(track => track.stop());
                                    this.stream = null;
                                }
                                this.showWebcam = false;
                            },
                            
                            captureProof() {
                                this.compressingProof = true;
                                this.proofStatus = 'Mengambil koordinat GPS...';
                                
                                navigator.geolocation.getCurrentPosition(
                                    (position) => {
                                        const lat = position.coords.latitude.toFixed(6);
                                        const lng = position.coords.longitude.toFixed(6);
                                        this.proofStatus = `GPS OK (Lat: ${lat}, Lng: ${lng})`;
                                        this.processCaptureProof(lat, lng);
                                    },
                                    (error) => {
                                        this.proofStatus = 'GPS Gagal (Watermark Tanpa GPS)';
                                        this.processCaptureProof(null, null);
                                    },
                                    { enableHighAccuracy: true, timeout: 5000 }
                                );
                            },
                            
                            processCaptureProof(lat, lng) {
                                const video = this.$refs.videoElementProof;
                                const canvas = document.createElement('canvas');
                                const ctx = canvas.getContext('2d');
                                
                                const width = video.videoWidth || 1200;
                                const height = video.videoHeight || 900;
                                canvas.width = width;
                                canvas.height = height;
                                
                                ctx.drawImage(video, 0, 0, width, height);
                                
                                // Watermark
                                const rectHeight = Math.max(50, height * 0.08);
                                ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
                                ctx.fillRect(0, height - rectHeight, width, rectHeight);
                                
                                const fontSize = Math.max(12, Math.round(width * 0.022));
                                ctx.font = `bold ${fontSize}px sans-serif`;
                                ctx.fillStyle = '#ffffff';
                                ctx.textBaseline = 'middle';
                                
                                const now = new Date();
                                const timeStr = now.getFullYear() + '-' +
                                    String(now.getMonth() + 1).padStart(2, '0') + '-' +
                                    String(now.getDate()).padStart(2, '0') + ' ' +
                                    String(now.getHours()).padStart(2, '0') + ':' +
                                    String(now.getMinutes()).padStart(2, '0') + ':' +
                                    String(now.getSeconds()).padStart(2, '0');
                                    
                                const line1 = `BUKTI TRANSFER - TANGGAL: ${timeStr}`;
                                const line2 = lat && lng ? `KOORDINAT: Lat ${lat}, Lng ${lng}` : 'KOORDINAT: GPS Tidak Aktif';
                                const paddingX = width * 0.03;
                                
                                ctx.fillText(line1, paddingX, height - (rectHeight * 0.65));
                                ctx.fillText(line2, paddingX, height - (rectHeight * 0.3));
                                
                                canvas.toBlob((blob) => {
                                    const capturedFile = new File([blob], 'deposit_proof_captured.jpg', { type: 'image/jpeg' });
                                    
                                    $wire.upload('deposit_proof_img', capturedFile,
                                        () => {
                                            this.compressingProof = false;
                                            this.proofStatus = 'Bukti setoran berhasil ditangkap!';
                                            this.stopWebcam();
                                        },
                                        () => {
                                            this.compressingProof = false;
                                            this.proofStatus = 'Gagal mengunggah bukti.';
                                        }
                                    );
                                }, 'image/jpeg', 0.85);
                            }
                        }">
                            <label>Bukti Setoran Saldo (Wajib Kamera)</label>
                            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-top:0.25rem;">
                                <button type="button" @click="triggerCamera()" style="background:#3b82f6;color:white;border:none;padding:0.55rem 1rem;border-radius:8px;font-size:0.78rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:0.35rem;" onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                                    📸 Ambil Bukti Setoran
                                </button>
                                <span style="font-size:0.75rem;font-weight:700;color:#059669;" x-text="proofStatus || 'Belum ada bukti setoran'"></span>
                            </div>
                            
                            {{-- Preview Bukti Setoran --}}
                            @if($deposit_proof_img)
                                <div style="margin-top:0.6rem;display:flex;align-items:center;gap:0.6rem;">
                                    <div style="position:relative;width:72px;height:72px;border-radius:8px;overflow:hidden;border:1px solid #cbd5e1;box-shadow:0 2px 4px rgba(0,0,0,0.1);flex-shrink:0;">
                                        <img src="{{ $deposit_proof_img->temporaryUrl() }}" style="width:100%;height:100%;object-fit:cover;">
                                        <button type="button" wire:click="$set('deposit_proof_img', null)" style="position:absolute;top:2px;right:2px;background:rgba(239,68,68,0.9);color:white;border:none;border-radius:50%;width:18px;height:18px;font-size:10px;font-weight:bold;cursor:pointer;display:flex;align-items:center;justify-content:center;">×</button>
                                    </div>
                                    <span style="font-size:0.72rem;font-weight:700;color:#334155;">Bukti Setoran Terlampir</span>
                                </div>
                            @endif
                            
                            {{-- Input kamera native khusus perangkat Mobile --}}
                            <input type="file" x-ref="nativeCameraProof" accept="image/*" capture="environment" @change="processNativeProof" style="display:none;">
                            
                            {{-- Modal Webcam Viewfinder untuk Bukti (Laptop/PC) --}}
                            <div x-show="showWebcam" style="position:fixed;inset:0;z-index:100;background:rgba(15,23,42,0.9);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:1rem;" x-cloak>
                                <div style="background:white;border-radius:20px;padding:1rem;width:100%;max-width:640px;display:flex;flex-direction:column;gap:1rem;box-shadow:0 20px 50px rgba(0,0,0,0.3);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:0.5rem;">
                                        <span style="font-weight:800;color:#0f172a;font-size:0.9rem;">Foto Bukti Setoran / Transfer</span>
                                        <button type="button" @click="stopWebcam()" style="background:#f1f5f9;border:none;width:1.8rem;height:1.8rem;border-radius:50%;cursor:pointer;font-weight:700;color:#64748b;">×</button>
                                    </div>
                                    <div style="background:black;border-radius:12px;overflow:hidden;position:relative;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;">
                                        <video x-ref="videoElementProof" autoplay playsinline style="width:100%;height:100%;object-fit:cover;"></video>
                                    </div>
                                    <div style="display:flex;justify-content:center;gap:1rem;margin-top:0.5rem;">
                                        <button type="button" @click="stopWebcam()" style="background:#f1f5f9;color:#475569;border:none;padding:0.6rem 1.5rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">Batal</button>
                                        <button type="button" @click="captureProof()" style="background:#3b82f6;color:white;border:none;padding:0.6rem 2rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">📸 Ambil Foto Bukti</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div style="background:#f0fdf4;padding:1rem;border-radius:12px;border:1px dashed #bbf7d0;" x-data="{
                    processing: false,
                    gpsStatus: '',
                    showWebcam: false,
                    stream: null,
                    isMobile: /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent),
                    
                    triggerCamera() {
                        if (this.isMobile) {
                            this.$refs.nativeCameraPhoto.click();
                        } else {
                            this.startWebcam();
                        }
                    },
                    
                    processNativePhoto(e) {
                        const file = e.target.files[0];
                        if (!file) return;
                        
                        this.processing = true;
                        this.gpsStatus = 'Mengambil koordinat GPS...';
                        
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                const lat = position.coords.latitude.toFixed(6);
                                const lng = position.coords.longitude.toFixed(6);
                                this.gpsStatus = `GPS OK (Lat: ${lat}, Lng: ${lng})`;
                                this.applyWatermarkAndUpload(file, lat, lng);
                            },
                            (error) => {
                                this.gpsStatus = 'GPS Gagal (Watermark Tanpa GPS)';
                                this.applyWatermarkAndUpload(file, null, null);
                            },
                            { enableHighAccuracy: true, timeout: 5000 }
                        );
                    },
                    
                    applyWatermarkAndUpload(file, lat, lng) {
                        const reader = new FileReader();
                        reader.onload = (event) => {
                            const img = new Image();
                            img.onload = () => {
                                const canvas = document.createElement('canvas');
                                const ctx = canvas.getContext('2d');
                                const maxWidth = 1000;
                                let width = img.width;
                                let height = img.height;
                                if (width > maxWidth) {
                                    height = Math.round((height * maxWidth) / width);
                                    width = maxWidth;
                                }
                                canvas.width = width;
                                canvas.height = height;
                                ctx.drawImage(img, 0, 0, width, height);
                                
                                const rectHeight = Math.max(50, height * 0.08);
                                ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
                                ctx.fillRect(0, height - rectHeight, width, rectHeight);
                                
                                const fontSize = Math.max(12, Math.round(width * 0.022));
                                ctx.font = `bold ${fontSize}px sans-serif`;
                                ctx.fillStyle = '#ffffff';
                                ctx.textBaseline = 'middle';
                                
                                const now = new Date();
                                const timeStr = now.getFullYear() + '-' +
                                    String(now.getMonth() + 1).padStart(2, '0') + '-' +
                                    String(now.getDate()).padStart(2, '0') + ' ' +
                                    String(now.getHours()).padStart(2, '0') + ':' +
                                    String(now.getMinutes()).padStart(2, '0') + ':' +
                                    String(now.getSeconds()).padStart(2, '0');
                                    
                                const line1 = `TANGGAL & WAKTU: ${timeStr}`;
                                const line2 = lat && lng ? `KOORDINAT: Lat ${lat}, Lng ${lng}` : 'KOORDINAT: GPS Tidak Aktif';
                                const paddingX = width * 0.03;
                                
                                ctx.fillText(line1, paddingX, height - (rectHeight * 0.65));
                                ctx.fillText(line2, paddingX, height - (rectHeight * 0.3));
                                
                                canvas.toBlob((blob) => {
                                    const watermarkedFile = new File([blob], 'visit_photo_captured.jpg', { type: 'image/jpeg' });
                                    $wire.upload('new_visit_photo', watermarkedFile,
                                        (uploadedFilename) => {
                                            this.processing = false;
                                            this.gpsStatus = 'Foto berhasil ditangkap!';
                                            $wire.addPhoto(uploadedFilename);
                                        },
                                        () => {
                                            this.processing = false;
                                            this.gpsStatus = 'Gagal mengunggah foto.';
                                        }
                                    );
                                }, 'image/jpeg', 0.85);
                            };
                            img.src = event.target.result;
                        };
                        reader.readAsDataURL(file);
                    },
                    
                    async startWebcam() {
                        this.processing = true;
                        this.gpsStatus = 'Mengaktifkan kamera...';
                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            this.processing = false;
                            this.gpsStatus = 'Membuka kamera native...';
                            this.$refs.nativeCameraPhoto.click();
                            return;
                        }
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({
                                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
                                audio: false
                            });
                            this.$refs.videoElement.srcObject = this.stream;
                            this.$refs.videoElement.play();
                            this.showWebcam = true;
                            this.gpsStatus = 'Kamera Aktif';
                        } catch (err) {
                            this.processing = false;
                            this.gpsStatus = 'Membuka kamera native...';
                            this.$refs.nativeCameraPhoto.click();
                        } finally {
                            this.processing = false;
                        }
                    },
                    
                    stopWebcam() {
                        if (this.stream) {
                            this.stream.getTracks().forEach(track => track.stop());
                            this.stream = null;
                        }
                        this.showWebcam = false;
                    },
                    
                    capturePhoto() {
                        this.processing = true;
                        this.gpsStatus = 'Mengambil koordinat GPS...';
                        
                        navigator.geolocation.getCurrentPosition(
                            (position) => {
                                const lat = position.coords.latitude.toFixed(6);
                                const lng = position.coords.longitude.toFixed(6);
                                this.gpsStatus = `GPS OK (Lat: ${lat}, Lng: ${lng})`;
                                this.processCapture(lat, lng);
                            },
                            (error) => {
                                this.gpsStatus = 'GPS Gagal (Watermark Tanpa GPS)';
                                this.processCapture(null, null);
                            },
                            { enableHighAccuracy: true, timeout: 5000 }
                        );
                    },
                    
                    processCapture(lat, lng) {
                        const video = this.$refs.videoElement;
                        const canvas = document.createElement('canvas');
                        const ctx = canvas.getContext('2d');
                        
                        const width = video.videoWidth || 1000;
                        const height = video.videoHeight || 750;
                        canvas.width = width;
                        canvas.height = height;
                        
                        ctx.drawImage(video, 0, 0, width, height);
                        
                        const rectHeight = Math.max(50, height * 0.08);
                        ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
                        ctx.fillRect(0, height - rectHeight, width, rectHeight);
                        
                        const fontSize = Math.max(12, Math.round(width * 0.022));
                        ctx.font = `bold ${fontSize}px sans-serif`;
                        ctx.fillStyle = '#ffffff';
                        ctx.textBaseline = 'middle';
                        
                        const now = new Date();
                        const timeStr = now.getFullYear() + '-' +
                            String(now.getMonth() + 1).padStart(2, '0') + '-' +
                            String(now.getDate()).padStart(2, '0') + ' ' +
                            String(now.getHours()).padStart(2, '0') + ':' +
                            String(now.getMinutes()).padStart(2, '0') + ':' +
                            String(now.getSeconds()).padStart(2, '0');
                        
                        const line1 = `TANGGAL & WAKTU: ${timeStr}`;
                        const line2 = lat && lng ? `KOORDINAT: Lat ${lat}, Lng ${lng}` : 'KOORDINAT: GPS Tidak Aktif';
                        const paddingX = width * 0.03;
                        
                        ctx.fillText(line1, paddingX, height - (rectHeight * 0.65));
                        ctx.fillText(line2, paddingX, height - (rectHeight * 0.3));
                        
                        canvas.toBlob((blob) => {
                            const watermarkedFile = new File([blob], 'visit_photo_captured.jpg', { type: 'image/jpeg' });
                            
                            $wire.upload('new_visit_photo', watermarkedFile,
                                (uploadedFilename) => {
                                    this.processing = false;
                                    this.gpsStatus = 'Foto berhasil ditangkap!';
                                    $wire.addPhoto(uploadedFilename);
                                    this.stopWebcam();
                                },
                                () => {
                                    this.processing = false;
                                    this.gpsStatus = 'Gagal mengunggah foto.';
                                }
                            );
                        }, 'image/jpeg', 0.85);
                    }
                }">
                    <label style="display:block;font-size:0.72rem;font-weight:800;color:#166534;text-transform:uppercase;letter-spacing:.05em;margin-bottom:0.5rem;">
                        Foto Kunjungan (Wajib — Kamera Saja, Bisa Lebih dari 1 Foto)
                    </label>
                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; padding:0.75rem 1rem; border-radius:10px; margin-bottom:0.75rem; font-size:0.75rem; color:#166534; font-weight:600; line-height:1.4;">
                        <span style="font-weight:800; text-transform:uppercase; display:block; margin-bottom:0.25rem; font-size:0.7rem; letter-spacing:0.02em;">📸 Keterangan Foto Wajib:</span>
                        <ul style="margin:0; padding-left:1.1rem; list-style-type:decimal; display:flex; flex-direction:column; gap:0.15rem;">
                            <li>Foto laci berisi voucher</li>
                            <li>Foto kondisi softcase</li>
                            <li>Foto kondisi anti gores</li>
                            <li>Foto kondisi rak robot / display robot</li>
                            <li>Foto etalase robot (semua)</li>
                            <li>Foto etalase perdana (semua)</li>
                        </ul>
                    </div>
                    
                    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <button type="button" @click="triggerCamera()" style="background:#10b981;color:white;border:none;padding:0.6rem 1.2rem;border-radius:8px;font-size:0.8rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:0.4rem;transition:background 0.2s;white-space:nowrap;" onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:1.1rem;height:1.1rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                            </svg>
                            Ambil / Tambah Foto Kunjungan
                        </button>
                        
                        {{-- Input kamera native khusus perangkat Mobile --}}
                        <input type="file" x-ref="nativeCameraPhoto" accept="image/*" capture="environment" @change="processNativePhoto" style="display:none;">
                        
                        <div style="font-size:0.8rem;font-weight:600;color:#374151;min-width:0;flex:1;">
                            <template x-if="processing">
                                <span style="color:#059669;display:flex;align-items:center;gap:0.4rem;">
                                    <span style="display:inline-block;width:1rem;height:1rem;border:2px solid #059669;border-top-color:transparent;border-radius:50%;animation:spin 1s linear infinite;flex-shrink:0;"></span>
                                    <span x-text="gpsStatus" style="font-size:0.78rem;"></span>
                                </span>
                            </template>
                            <template x-if="!processing">
                                <span x-text="gpsStatus || 'Menunggu input foto...'" style="font-size:0.78rem;color:#64748b;"></span>
                            </template>
                        </div>
                    </div>
                    
                    {{-- Modal Webcam Viewfinder --}}
                    <div x-show="showWebcam" style="position:fixed;inset:0;z-index:100;background:rgba(15,23,42,0.9);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:1rem;" x-cloak>
                        <div style="background:white;border-radius:20px;padding:1rem;width:100%;max-width:640px;display:flex;flex-direction:column;gap:1rem;box-shadow:0 20px 50px rgba(0,0,0,0.3);">
                            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:0.5rem;">
                                <span style="font-weight:800;color:#0f172a;font-size:0.9rem;">Kamera Aktif (Ambil Gambar Langsung)</span>
                                <button type="button" @click="stopWebcam()" style="background:#f1f5f9;border:none;width:1.8rem;height:1.8rem;border-radius:50%;cursor:pointer;font-weight:700;color:#64748b;">×</button>
                            </div>
                            <div style="background:black;border-radius:12px;overflow:hidden;position:relative;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;">
                                <video x-ref="videoElement" autoplay playsinline style="width:100%;height:100%;object-fit:cover;"></video>
                            </div>
                            <div style="display:flex;justify-content:center;gap:1rem;margin-top:0.5rem;">
                                <button type="button" @click="stopWebcam()" style="background:#f1f5f9;color:#475569;border:none;padding:0.6rem 1.5rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">Batal</button>
                                <button type="button" @click="capturePhoto()" style="background:#10b981;color:white;border:none;padding:0.6rem 2rem;border-radius:10px;font-weight:700;font-size:0.8rem;cursor:pointer;">📸 Ambil Foto</button>
                            </div>
                        </div>
                    </div>
                    
                    @error('new_visit_photo') <div style="color:#ef4444;font-size:0.75rem;font-weight:600;margin-top:0.4rem;">{{ $message }}</div> @enderror

                    @if(!empty($visit_photos))
                        <div style="margin-top:0.75rem;">
                            <div style="font-size:0.7rem;font-weight:800;color:#15803d;text-transform:uppercase;margin-bottom:0.4rem;">Foto Terlampir ({{ count($visit_photos) }} Foto):</div>
                            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                                @foreach($visit_photos as $index => $photo)
                                    <div style="position:relative;width:72px;height:72px;border-radius:8px;overflow:hidden;border:1px solid #bbf7d0;box-shadow:0 2px 4px rgba(0,0,0,0.1);flex-shrink:0;">
                                        <img src="{{ asset('storage/' . $photo) }}" style="width:100%;height:100%;object-fit:cover;">
                                        <button type="button" wire:click="removePhoto({{ $index }})" style="position:absolute;top:2px;right:2px;background:rgba(239,68,68,0.9);color:white;border:none;border-radius:50%;width:18px;height:18px;font-size:10px;font-weight:bold;cursor:pointer;display:flex;align-items:center;justify-content:center;">×</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Ceklis Operasional --}}
                <div style="border-top:1px solid #e2e8f0;padding-top:1rem;">
                    <h4 style="margin:0 0 0.85rem;font-size:0.9rem;font-weight:800;color:#0f172a;">📋 Hasil Audit Operasional</h4>
                    <div class="sv-grid-2" style="font-size:0.8rem;">
                        <div class="sv-field">
                            <label>Barang pesanan sudah dikirim gudang?</label>
                            <select wire:model="is_order_sent">
                                <option value="ya">Ya</option>
                                <option value="tidak">Tidak</option>
                            </select>
                        </div>
                        <div class="sv-field">
                            <label>Ada kecurigaan barang voucher minus?</label>
                            <select wire:model="is_voucher_suspicious">
                                <option value="Tidak">Tidak</option>
                                <option value="Ya">Ya</option>
                            </select>
                        <div class="sv-field">
                            <label>Cek etalase perdana (expired kartu)?</label>
                            <select wire:model="is_expired_checked">
                                <option value="YA">Ya</option>
                                <option value="TIDAK">Tidak</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Keuangan Toko --}}
                <div style="background:#f8fafc;padding:0.85rem 1rem;border-radius:10px;">
                    <div class="sv-grid-3" style="font-size:0.8rem;">
                        <div class="sv-field">
                            <label>Uang Modal</label>
                            <input type="text" wire:model.live.debounce.800ms="shop_capital_amount_display" placeholder="0">
                        </div>
                        <div class="sv-field">
                            <label>Status Modal</label>
                            <select wire:model="is_capital_safe">
                                <option value="Aman">Aman</option>
                                <option value="Tidak Aman">Tidak Aman</option>
                            </select>
                        </div>
                        <div class="sv-field">
                            <label>Sisa Modal</label>
                            <input type="text" wire:model.live.debounce.800ms="capital_remaining_display" placeholder="0">
                        </div>
                    </div>
                </div>

                {{-- Evaluasi Pelayanan --}}
                <div style="border-top:1px solid #e2e8f0;padding-top:1rem;">
                    <h4 style="margin:0 0 0.85rem;font-size:0.9rem;font-weight:800;color:#0f172a;">💼 Evaluasi Pelayanan & Kebersihan</h4>
                    <div class="sv-grid-2" style="font-size:0.8rem;">
                        <div class="sv-field">
                            <label>Kondisi Toko Bersih?</label>
                            <select wire:model="is_shop_clean">
                                <option value="Aman">Aman / Bersih</option>
                                <option value="Kotor">Kotor</option>
                            </select>
                        </div>
                        <div class="sv-field">
                            <label>Drum Sampah Bersih?</label>
                            <select wire:model="is_trash_clean">
                                <option value="Aman">Aman / Bersih</option>
                                <option value="Kotor">Kotor</option>
                            </select>
                        </div>
                        <div class="sv-field">
                            <label>Pakaian Pelayan Rapi?</label>
                            <select wire:model="is_well_dressed">
                                <option value="Ya! Tapi Tidak Memakai Seragam Kerja">Ya! Tapi Tidak Memakai Seragam Kerja</option>
                                <option value="Ya! Memakai Seragam Kerja">Ya! Memakai Seragam Kerja</option>
                                <option value="Tidak, Tidak Mempunyai Seragam Kerja">Tidak, Tidak Mempunyai Seragam Kerja</option>
                                <option value="Tidak, Pakaian Kucal/Kotor">Tidak, Pakaian Kucal/Kotor</option>
                            </select>
                        </div>
                        <div class="sv-field">
                            <label>Menawarkan Produk?</label>
                            <select wire:model="is_offering_products">
                                <option value="Ya">Ya</option>
                                <option value="Tidak">Tidak</option>
                            </select>
                        </div>
                        <div class="sv-field">
                            <label>Apakah pelayan toko menjalankan service prima?</label>
                            <select wire:model="is_prime_service">
                                <option value="Ya">Ya</option>
                                <option value="Tidak">Tidak</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Catatan Umum --}}
                <div style="background:#f8fafc;padding:1rem;border-radius:14px;border:1.5px solid #cbd5e1;">
                    <div class="sv-field">
                        <label style="font-weight:900;color:#0f172a;margin-bottom:0.35rem;display:block;">📝 Catatan Umum Kunjungan <span style="font-weight:500;text-transform:none;color:#64748b;font-size:0.7rem;">(Hanya untuk internal proses kunjungan dari awal sampai final approval)</span></label>
                        <textarea wire:model="general_notes" rows="3" placeholder="Tuliskan catatan umum mengenai kunjungan ini..."
                                  style="width:100%;padding:0.6rem5;border-radius:8px;border:1.5px solid #cbd5e1;font-family:inherit;font-size:0.8rem;font-weight:600;box-sizing:border-box;resize:vertical;background:white;"></textarea>
                    </div>
                </div>

                {{-- Catatan Departemen Dinamis --}}
                <div style="border-top:1px solid #e2e8f0;padding-top:1.25rem;margin-top:1rem;">
                    <div style="display:flex;align-items:center;justify-content:between;margin-bottom:0.85rem;flex-wrap:wrap;gap:0.5rem;">
                        <h4 style="margin:0;font-size:0.9rem;font-weight:900;color:#0f172a;">📝 Catatan Khusus Departemen</h4>
                        <button type="button" wire:click="addDeptNote"
                                style="background:#e0f2fe;color:#0369a1;border:none;padding:0.4rem 0.85rem;border-radius:8px;font-weight:800;font-size:0.72rem;cursor:pointer;display:inline-flex;align-items:center;gap:0.25rem;">
                            <span>➕</span> Tambah Catatan Departemen
                        </button>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:0.75rem;">
                        @foreach($deptNotes as $index => $item)
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:1rem;position:relative;">
                            <button type="button" wire:click="removeDeptNote({{ $index }})"
                                    style="position:absolute;top:0.75rem;right:0.75rem;background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;width:1.6rem;height:1.6rem;border-radius:50%;cursor:pointer;font-size:0.75rem;display:flex;align-items:center;justify-content:center;"
                                    title="Hapus Catatan">
                                🗑️
                            </button>
                            <div class="sv-grid-1" style="font-size:0.8rem;gap:0.75rem;">
                                <div class="sv-field" style="max-width:280px;">
                                    <label style="font-weight:800;color:#334155;margin-bottom:0.25rem;display:block;">Tujuan Departemen</label>
                                    <select wire:model="deptNotes.{{ $index }}.department_id" style="width:100%;padding:0.5rem;border-radius:8px;border:1.5px solid #cbd5e1;font-weight:700;">
                                        <option value="">-- Pilih Departemen --</option>
                                        @foreach(\App\Models\Department::orderBy('name')->get() as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sv-field">
                                    <label style="font-weight:800;color:#334155;margin-bottom:0.25rem;display:block;">Isi Catatan / Masukan</label>
                                    <textarea wire:model="deptNotes.{{ $index }}.notes" rows="2" placeholder="Tuliskan keluhan atau masukan departemen di sini..."
                                              style="width:100%;padding:0.6rem;border-radius:8px;border:1.5px solid #cbd5e1;font-family:inherit;font-size:0.78rem;font-weight:600;box-sizing:border-box;resize:vertical;"></textarea>
                                </div>
                            </div>
                        </div>
                        @endforeach

                        @if(count($deptNotes) === 0)
                        <div style="background:#f1f5f9;color:#64748b;border-radius:12px;padding:1rem;text-align:center;font-size:0.75rem;font-weight:700;">
                            💡 Tidak ada catatan khusus untuk departemen kunjungan kali ini.
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="sv-actions-top">
                    <button type="button" wire:click="$set('showForm',false)" style="background:#f1f5f9;color:#475569;border:none;padding:0.65rem 1.25rem;border-radius:10px;font-weight:700;font-size:0.85rem;cursor:pointer;">Batal</button>
                    <button type="button" wire:click="submitVisit" style="background:#10b981;color:white;border:none;padding:0.65rem 1.5rem;border-radius:10px;font-weight:700;font-size:0.85rem;cursor:pointer;">Kirim Laporan</button>
                </div>

            </div>
        </div>
    </div>
    @endif

</div>
