<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;background:#f8fafc;padding:0.5rem;min-height:85vh;" x-data="{ showLightbox: false, lightboxUrl: '' }">
    
    {{-- Header --}}
    <div style="background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);border-radius:24px;padding:2.5rem;margin-bottom:2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1.5rem;box-shadow:0 10px 25px -5px rgba(15,23,42,0.15);color:white;position:relative;overflow:hidden;">
        <div style="position:absolute;top:-50px;right:-50px;width:200px;height:200px;background:rgba(59,130,246,0.1);border-radius:50%;filter:blur(40px);"></div>
        <div style="z-index:1;">
            <h2 style="font-size:1.8rem;font-weight:900;margin:0;letter-spacing:-0.03em;line-height:1.2;">
                {{ Auth::user()->isSalesManager() ? 'Persetujuan Kunjungan Sales (Manager Sales)' : 'Inbox Verifikasi Kunjungan Sales (Customer Service)' }}
            </h2>
            <p style="color:#94a3b8;font-size:0.85rem;margin-top:0.4rem;font-weight:500;max-width:500px;">
                {{ Auth::user()->isSalesManager() ? 'Memeriksa detail laporan audit kunjungan sales area dan memberikan persetujuan.' : 'Daftar antrean verifikasi laporan setoran saldo dan kecocokan modal kas oleh tim Customer Service.' }}
            </p>
        </div>
        <div style="display:flex;gap:0.75rem;align-items:center;z-index:1;">
            <span style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);padding:0.6rem 1.25rem;border-radius:14px;font-size:0.78rem;font-weight:800;letter-spacing:0.02em;">
                💼 CS & Manager Panel
            </span>
        </div>
    </div>

    {{-- Flash messages --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:1rem 1.5rem;border-radius:16px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.5rem;box-shadow:0 4px 6px rgba(0,0,0,0.02);">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Main Container --}}
    <div style="background:white;border-radius:28px;border:1px solid #f1f5f9;box-shadow:0 10px 15px -3px rgba(0,0,0,0.01);overflow:hidden;margin-bottom:2rem;">
        
        {{-- Tabs Bar --}}
        <div style="display:flex;border-bottom:1px solid #f1f5f9;background:#f8fafc;padding:0 1rem;gap:0.5rem;overflow-x:auto;">
            <button wire:click="$set('activeTab','pending_inbox')"
                style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='pending_inbox' ? '#3b82f6' : 'transparent' }};color:{{ $activeTab==='pending_inbox' ? '#1e293b' : '#94a3b8' }};">
                ⏳ Antrean Validasi
            </button>
            <button wire:click="$set('activeTab','cs_history')"
                style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='cs_history' ? '#059669' : 'transparent' }};color:{{ $activeTab==='cs_history' ? '#1e293b' : '#94a3b8' }};">
                📜 Riwayat Eksekusi CS
            </button>
            <button wire:click="$set('activeTab','approved')"
                style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='approved' ? '#10b981' : 'transparent' }};color:{{ $activeTab==='approved' ? '#1e293b' : '#94a3b8' }};">
                ✅ Disetujui (Approved)
            </button>
            <button wire:click="$set('activeTab','rejected')"
                style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='rejected' ? '#ef4444' : 'transparent' }};color:{{ $activeTab==='rejected' ? '#1e293b' : '#94a3b8' }};">
                ❌ Ditolak (Rejected)
            </button>
            <button wire:click="$set('activeTab','all')"
                style="padding:1.25rem 1.5rem;font-weight:800;font-size:0.85rem;border:none;cursor:pointer;background:transparent;transition:all 0.2s;display:flex;align-items:center;gap:0.5rem;border-bottom:3px solid {{ $activeTab==='all' ? '#64748b' : 'transparent' }};color:{{ $activeTab==='all' ? '#1e293b' : '#94a3b8' }};">
                📂 Semua Data
            </button>
        </div>

        {{-- Dynamic Filter Bar --}}
        <div style="padding:1.25rem 1.5rem;background:#fdfdfe;border-bottom:1px solid #f1f5f9;display:flex;flex-wrap:wrap;align-items:center;justify-content:between;gap:1rem;">
            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center;flex:1;">
                {{-- Filter Tanggal --}}
                <div style="display:flex;flex-direction:column;gap:0.25rem;">
                    <span style="font-size:0.62rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Tanggal Kunjungan</span>
                    <input type="date" wire:model.live="filterDate" style="border:1.5px solid #cbd5e1;border-radius:10px;padding:0.4rem 0.6rem;font-size:0.75rem;font-weight:750;color:#334155;outline:none;background:#f8fafc;">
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

        {{-- Content List (Cards Grid) --}}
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
                                 {{ str_contains($visit->status, 'pending') ? $visit->current_approval_badge : ($statusLabels[$visit->status] ?? $visit->status) }}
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
                                 <h4 style="font-size:0.88rem;font-weight:900;color:#0f172a;margin:0;line-height:1.25;">{{ $visit->employee->user->name ?? 'Sales Area' }}</h4>
                                 <span style="font-size:0.7rem;color:#64748b;font-weight:600;display:block;margin-top:0.2rem;">📍 Toko: {{ $visit->outlet->name ?? '-' }}</span>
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

                             <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:0.25rem;">
                                 <span style="font-size:0.68rem;color:#94a3b8;font-weight:700;">Verif: {{ $visit->csVerifier->name ?? 'Belum CS' }}</span>
                                 <button wire:click="openDetail({{ $visit->id }})" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.4rem 1rem;border-radius:10px;font-size:0.75rem;font-weight:800;cursor:pointer;transition:all 0.15s;" onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                                     Review Detail
                                 </button>
                             </div>
                         </div>
                    </div>
                @empty
                    <div style="grid-column: span 4;text-align:center;padding:5rem 1rem;border:2px dashed #cbd5e1;border-radius:24px;background:#fafafa;margin:1rem 0;">
                        <div style="font-size:3rem;margin-bottom:1rem;">📂</div>
                        <div style="font-weight:900;color:#0f172a;font-size:1.05rem;">Tidak Ada Laporan Kunjungan</div>
                        <div style="color:#64748b;font-size:0.82rem;margin-top:0.35rem;font-weight:500;">
                            Semua data laporan kosong atau tidak ditemukan dengan filter pencarian saat ini.
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Pagination Links --}}
            @if($visits->hasPages())
                <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid #f1f5f9;">
                    {{ $visits->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Detail & Action Modal --}}
    @if($showDetailModal && $selectedVisit)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showDetailModal',false)">
        <div style="background:white;border-radius:20px;width:100%;max-width:750px;max-height:92vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.25);padding:1.5rem;">
            
            {{-- Modal Header --}}
            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #f1f5f9;padding-bottom:1rem;margin-bottom:1rem;">
                <div>
                    <h3 style="margin:0;font-size:1.15rem;font-weight:800;color:#0f172a;">Review Kunjungan #{{ $selectedVisit->visit_no }}</h3>
                    @if($selectedVisit->is_edited_by_cs)
                        <div style="font-size:0.75rem;color:#f59e0b;font-weight:800;margin-top:0.25rem;display:flex;align-items:center;gap:0.25rem;">
                            ⚠️ Telah diubah oleh CS ({{ $selectedVisit->csEditor->name ?? '-' }}) pada {{ $selectedVisit->cs_edited_at->format('d M Y H:i') }}
                        </div>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    @if(!Auth::user()->isSalesManager() && ($selectedVisit->status === 'pending_cs' || $selectedVisit->status === 'rollback'))
                        <button wire:click="toggleEditMode" style="background:{{ $editMode ? '#f1f5f9' : '#eff6ff' }};color:{{ $editMode ? '#475569' : '#3b82f6' }};border:none;padding:0.4rem 0.8rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                            {{ $editMode ? 'Batal Edit' : '📝 Edit Data' }}
                        </button>
                    @endif
                    <button wire:click="$set('showDetailModal',false)" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-size:1.15rem;font-weight:700;color:#64748b;">×</button>
                </div>
            </div>

            @if(session()->has('success_modal'))
                <div style="background:#ecfdf5;color:#065f46;padding:0.75rem;border-radius:10px;margin-bottom:1rem;font-size:0.8rem;font-weight:700;">
                    {{ session('success_modal') }}
                </div>
            @endif

            <div style="display:flex;flex-direction:column;gap:1.25rem;font-size:0.85rem;">
                
                {{-- Form Mode / View Mode --}}
                @if($editMode)
                    {{-- Form Edit Langsung oleh CS --}}
                    <div style="background:#fdfaeb;border:1px solid #fde047;padding:1rem;border-radius:14px;display:flex;flex-direction:column;gap:0.85rem;">
                        <h4 style="margin:0;font-size:0.85rem;font-weight:800;color:#854d0e;">✏️ Ubah Data Audit (Audit Mode)</h4>
                        
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                            <div>
                                <label style="font-size:0.7rem;font-weight:800;color:#854d0e;">Pelayan Toko 1</label>
                                <input type="text" wire:model="edit_shop_attendant_1" style="width:100%;padding:0.4rem;border-radius:6px;border:1px solid #ca8a04;">
                            </div>
                            <div>
                                <label style="font-size:0.7rem;font-weight:800;color:#854d0e;">Pelayan Toko 2</label>
                                <input type="text" wire:model="edit_shop_attendant_2" style="width:100%;padding:0.4rem;border-radius:6px;border:1px solid #ca8a04;">
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.75rem;">
                            <div>
                                <label style="font-size:0.7rem;font-weight:800;color:#854d0e;">Nominal Setoran Saldo</label>
                                <input type="number" wire:model="edit_deposit_amount" style="width:100%;padding:0.4rem;border-radius:6px;border:1px solid #ca8a04;">
                            </div>
                            <div>
                                <label style="font-size:0.7rem;font-weight:800;color:#854d0e;">Uang Modal</label>
                                <input type="number" wire:model="edit_shop_capital_amount" style="width:100%;padding:0.4rem;border-radius:6px;border:1px solid #ca8a04;">
                            </div>
                            <div>
                                <label style="font-size:0.7rem;font-weight:800;color:#854d0e;">Sisa Modal</label>
                                <input type="number" wire:model="edit_capital_remaining" style="width:100%;padding:0.4rem;border-radius:6px;border:1px solid #ca8a04;">
                            </div>
                        </div>



                        <div style="display:flex;justify-content:flex-end;margin-top:0.25rem;">
                            <button type="button" wire:click="saveChanges" style="background:#ca8a04;color:white;border:none;padding:0.5rem 1.25rem;border-radius:8px;font-weight:800;cursor:pointer;font-size:0.75rem;">Simpan Perubahan & Log Audit</button>
                        </div>
                    </div>
                @else
                    {{-- Info Utama --}}
                    <div style="background:#f8fafc;padding:0.75rem 1rem;border-radius:12px;border:1px solid #e2e8f0;display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                        <div><strong>Sales Area:</strong> {{ $selectedVisit->employee->user->name ?? '-' }}</div>
                        <div><strong>Toko Cabang:</strong> {{ $selectedVisit->outlet->name }}</div>
                        <div><strong>Tanggal Audit:</strong> {{ $selectedVisit->date->format('d M Y') }}</div>
                        <div><strong>Pelayan Toko:</strong> {{ $selectedVisit->shop_attendant_1 }} {{ $selectedVisit->shop_attendant_2 ? ' / ' . $selectedVisit->shop_attendant_2 : '' }}</div>
                        <div><strong>Uang Modal:</strong> Rp {{ number_format($selectedVisit->shop_capital_amount, 0, ',', '.') }} (Sisa: Rp {{ number_format($selectedVisit->capital_remaining, 0, ',', '.') }} - {{ $selectedVisit->is_capital_safe }})</div>
                        <div><strong>Status:</strong> <span style="font-weight:800;color:#3b82f6;">{{ $selectedVisit->status }}</span></div>
                    </div>

                    {{-- Data Detail Input Sales Area --}}
                    <div style="border:1px solid #e2e8f0;padding:1rem;border-radius:12px;background:white;display:flex;flex-direction:column;gap:0.75rem;">
                        <strong style="color:#0f172a;font-size:0.85rem;display:block;border-bottom:1px solid #f1f5f9;padding-bottom:0.4rem;">📋 Detail Laporan Lapangan (Sales Area):</strong>
                        
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;font-size:0.8rem;">
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">STATUS PESANAN GUDANG</div>
                                <div style="font-weight:700;color:#334155;">{{ $selectedVisit->is_order_sent === 'ya' ? '✅ Sudah dikirim/disiapkan gudang' : '❌ Belum dikirim/disiapkan gudang' }}</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">KECURIGAAN VOUCHER MINUS</div>
                                <div style="font-weight:700;color:#334155;">{{ $selectedVisit->is_voucher_suspicious }}</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">CEK EXPIRED KARTU</div>
                                <div style="font-weight:700;color:#334155;">{{ $selectedVisit->is_expired_checked }} (Info: {{ $selectedVisit->expired_card_found ?: '-' }})</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">STOK ETALASE AMAN?</div>
                                <div style="font-weight:700;color:#334155;">{{ $selectedVisit->is_stock_safe }} (Mines: {{ $selectedVisit->display_loss_notes ?: '-' }})</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">KEBERSIHAN TOKO & DRUM SAMPAH</div>
                                <div style="font-weight:700;color:#334155;">Toko: {{ $selectedVisit->is_shop_clean }} | Drum: {{ $selectedVisit->is_trash_clean }}</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">PIUTANG KARYAWAN</div>
                                <div style="font-weight:700;color:#334155;">Status: {{ $selectedVisit->is_receivable_checked }} (Catatan: {{ $selectedVisit->receivable_notes ?: '-' }})</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">STANDAR LAYANAN PELAYAN TOKO</div>
                                <div style="font-weight:700;color:#334155;">Rapi: {{ $selectedVisit->is_well_dressed }} | Tawarkan Produk: {{ $selectedVisit->is_offering_products }} | Servis Prima: {{ $selectedVisit->is_prime_service }}</div>
                            </div>
                            <div>
                                <div style="color:#64748b;font-size:0.7rem;font-weight:800;">PEMAHAMAN PRODUK PELAYAN</div>
                                <div style="font-weight:700;color:#334155;">Paham: {{ $selectedVisit->is_product_knowledge_good }} (Produk ditanya: {{ $selectedVisit->questioned_product ?: '-' }})</div>
                            </div>
                        </div>

                        @if($selectedVisit->general_notes)
                            <div style="margin-top:0.75rem;padding-top:0.75rem;border-top:1px dashed #e2e8f0;background:#f8fafc;padding:0.65rem 0.85rem;border-radius:10px;border:1px solid #cbd5e1;">
                                <div style="color:#0f172a;font-size:0.75rem;font-weight:800;margin-bottom:0.25rem;">📝 CATATAN UMUM KUNJUNGAN:</div>
                                <div style="font-weight:600;color:#334155;font-size:0.8rem;white-space:pre-line;line-height:1.45;">{{ $selectedVisit->general_notes }}</div>
                            </div>
                        @endif
                    </div>
                    </div>
                @endif

                {{-- Bukti Setoran (Sales) vs Bukti Transfer (CS) --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    {{-- Foto Kunjungan Etalase --}}
                    <div style="border:1px solid #bbf7d0;padding:0.75rem;border-radius:12px;background:#f0fdf4;">
                        <strong style="display:block;margin-bottom:0.5rem;color:#166534;">Foto Kunjungan (Watermark):</strong>
                        @if($selectedVisit->visit_photo_img && is_array($selectedVisit->visit_photo_img))
                            <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(80px, 1fr));gap:0.5rem;">
                                @foreach($selectedVisit->visit_photo_img as $index => $photo)
                                    <div style="cursor:pointer; display:flex; justify-content:center; align-items:center; background:white; border:1px solid #bbf7d0; border-radius:8px; overflow:hidden; height:80px;" @click="lightboxUrl = '{{ asset('storage/' . $photo) }}'; showLightbox = true">
                                        <img src="{{ asset('storage/' . $photo) }}" alt="Foto Etalase {{ $index+1 }}" style="max-width:100%; height:100%; object-fit:cover;">
                                    </div>
                                @endforeach
                            </div>
                        @elseif($selectedVisit->visit_photo_img && is_string($selectedVisit->visit_photo_img))
                            <div style="cursor:pointer; display:flex; justify-content:center; align-items:center; background:white; border:1px solid #bbf7d0; border-radius:8px; overflow:hidden;" @click="lightboxUrl = '{{ asset('storage/' . $selectedVisit->visit_photo_img) }}'; showLightbox = true">
                                <img src="{{ asset('storage/' . $selectedVisit->visit_photo_img) }}" alt="Foto Kunjungan" style="max-width:100%; height:120px; object-fit:contain;">
                            </div>
                        @else
                            <div style="padding:2rem;text-align:center;color:#94a3b8;font-style:italic;">Tidak melampirkan foto etalase</div>
                        @endif
                    </div>

                    {{-- Bukti Setoran Awal --}}
                    <div style="border:1px solid #cbd5e1;padding:0.75rem;border-radius:12px;background:#f8fafc;display:flex;flex-direction:column;justify-content:space-between;">
                        <div>
                            <strong style="display:block;margin-bottom:0.5rem;color:#475569;">1. Bukti Setoran (Sales Area):</strong>
                            @if($selectedVisit->deposit_proof_img)
                                <div style="cursor:pointer; display:flex; justify-content:center; align-items:center; background:white; border:1px solid #cbd5e1; border-radius:8px; overflow:hidden;" @click="lightboxUrl = '{{ asset('storage/' . $selectedVisit->deposit_proof_img) }}'; showLightbox = true">
                                    <img src="{{ asset('storage/' . $selectedVisit->deposit_proof_img) }}" alt="Bukti Setoran" style="max-width:100%; height:120px; object-fit:contain;">
                                </div>
                            @else
                                <div style="padding:2rem;text-align:center;color:#94a3b8;font-style:italic;">Tidak melampirkan gambar setoran</div>
                            @endif
                        </div>
                        <div style="margin-top:0.5rem;font-size:0.75rem;color:#475569;">
                            Nominal Dilaporkan: <strong style="color:#0f172a;font-size:0.9rem;">Rp {{ number_format($selectedVisit->deposit_amount, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>

                @php
                    $pendingLogForVisit = \App\Models\ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
                        ->where('approvable_id', $selectedVisit->id)
                        ->where('status', 'pending')
                        ->first();
                    $approverPosName = strtolower($pendingLogForVisit?->position?->title ?? '');
                    $isCsStep = str_contains($approverPosName, 'customer service') || Auth::user()->role === 'cs';
                    $canApproveCurrentStep = \App\Services\UniversalApprovalService::canUserApprove(Auth::user(), $selectedVisit, 'sales_visit');
                @endphp

                <div style="display:grid;grid-template-columns:1fr;gap:1rem;">
                    {{-- Bukti Transfer CS --}}
                    <div style="border:1px solid #a7f3d0;padding:0.75rem;border-radius:12px;background:#f0fdf4;display:flex;flex-direction:column;justify-content:space-between;">
                        <div>
                            <strong style="display:block;margin-bottom:0.5rem;color:#047857;">2. Keterangan / Referensi Transfer Saldo (Tugas CS):</strong>
                            @if($selectedVisit->cs_transfer_proof_img)
                                <div style="padding:0.75rem; background:white; border-radius:8px; border:1px solid #a7f3d0; font-weight:700; color:#0f172a; font-family:monospace; font-size:0.9rem; margin-bottom:0.5rem;">
                                    {{ $selectedVisit->cs_transfer_proof_img }}
                                </div>
                            @endif

                            @if($selectedVisit->status === 'pending' && $isCsStep && $canApproveCurrentStep)
                                {{-- Field input teks untuk CS --}}
                                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                                    <textarea wire:model="cs_transfer_proof_img" rows="2" placeholder="Tuliskan nomor referensi transfer, nama bank tujuan, dan nominal transfer..." style="width:100%;padding:0.5rem;border-radius:8px;border:1px solid #cbd5e1;font-size:0.8rem;box-sizing:border-box;"></textarea>
                                    @error('cs_transfer_proof_img') <span style="color:#ef4444;font-size:0.75rem;font-weight:700;">{{ $message }}</span> @enderror
                                    <span style="font-size:0.65rem;color:#64748b;">(Wajib diisi oleh CS pada step verifikasi transfer saldo)</span>
                                </div>
                            @elseif(!$selectedVisit->cs_transfer_proof_img)
                                <div style="padding:1rem;text-align:center;color:#94a3b8;font-style:italic;font-size:0.8rem;">
                                    {{ $isCsStep ? 'Menunggu pengisian keterangan transfer saldo oleh CS' : 'Keterangan transfer saldo akan diisi pada Step CS' }}
                                </div>
                            @endif
                        </div>
                        @if($isCsStep && $canApproveCurrentStep && $selectedVisit->status === 'pending')
                            <div style="margin-top:0.5rem;display:flex;justify-content:flex-end;align-items:center;font-size:0.75rem;">
                                <a href="{{ $selectedVisit->whatsapp_kirim_url }}" target="_blank" style="background:#10b981;color:white;text-decoration:none;padding:0.35rem 0.6rem;border-radius:6px;font-weight:800;font-size:0.7rem;display:inline-flex;align-items:center;gap:0.25rem;">
                                    💬 Kirim Saldo via WA
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Inisialisasi Role & Action State --}}
                @php
                    $canApproveCurrentStep = \App\Services\UniversalApprovalService::canUserApprove(Auth::user(), $selectedVisit, 'sales_visit');
                @endphp

                {{-- Catatan Disposisi Dinamis --}}
                <div style="border-top:1px solid #e2e8f0;padding-top:1rem;">
                    <strong style="display:block;margin-bottom:0.5rem;color:#0f172a;">Catatan Khusus Ditujukan Untuk Departemen:</strong>
                    <div style="display:flex;flex-direction:column;gap:0.5rem;font-size:0.8rem;">
                        @forelse($selectedVisit->dynamicComplaints as $complaint)
                            @php
                                $cDeptName = optional(\App\Models\Department::find($complaint->target_id))->name ?? 'Departemen';
                            @endphp
                            <div style="padding:0.5rem;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0;border-left:4px solid #0f766e;">
                                <div style="display:flex;justify-content:space-between;font-weight:800;color:#0f172a;margin-bottom:0.1rem;">
                                    <span>🎯 {{ $cDeptName }}</span>
                                    <span style="font-size:0.6rem;background:#ccfbf1;color:#0f766e;padding:0.05rem 0.25rem;border-radius:4px;text-transform:uppercase;">{{ $complaint->status }}</span>
                                </div>
                                <p style="margin:0;color:#475569;font-weight:655;line-height:1.45;">{{ $complaint->body }}</p>
                            </div>
                        @empty
                            <div style="padding:0.5rem;background:#f8fafc;border-radius:8px;text-align:center;font-style:italic;color:#64748b;">
                                Tidak ada catatan khusus departemen pada kunjungan ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Kolom Catatan CS / Manager (Wajib Diisi) --}}
                <div style="border-top:1px solid #e2e8f0;padding-top:0.75rem;">
                    <label style="display:block;font-weight:800;color:#0f172a;margin-bottom:0.25rem;">Catatan Review <span style="color:#ef4444;">*Wajib</span></label>
                    @if($canApproveCurrentStep)
                        <textarea wire:model="cs_notes" rows="2" placeholder="Tulis catatan persetujuan atau alasan penolakan/rollback/verifikasi..." style="width:100%;padding:0.5rem;border-radius:8px;border:1px solid #cbd5e1;box-sizing:border-box;font-size:0.8rem;"></textarea>
                        @error('cs_notes') <span style="color:#ef4444;font-size:0.75rem;font-weight:700;">{{ $message }}</span> @enderror
                    @else
                        <div style="padding:0.5rem;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0;font-style:italic;color:#475569;">
                            "{{ $selectedVisit->cs_notes ?: 'Tidak ada catatan' }}"
                        </div>
                    @endif
                </div>

                {{-- Log Riwayat Disposisi Track Catatan Status --}}
                @if($selectedVisit->disposition_history && count($selectedVisit->disposition_history) > 0)
                    <div style="border-top:1px dashed #cbd5e1;padding-top:0.75rem;font-size:0.75rem;">
                        <strong style="color:#0f172a;display:block;margin-bottom:0.25rem;">💬 Log Riwayat Catatan Disposisi:</strong>
                        <div style="max-height:150px;overflow-y:auto;display:flex;flex-direction:column;gap:0.45rem;background:#f0fdf4;padding:0.6rem;border-radius:10px;border:1px solid #bbf7d0;">
                            @foreach($selectedVisit->disposition_history as $disp)
                                <div style="border-bottom:1px solid #dcfce7;padding-bottom:0.3rem;">
                                    <span style="color:#047857;font-weight:800;">[{{ $disp['role'] }}] {{ $disp['user_name'] }}</span> 
                                    <span style="color:#64748b;">({{ \Carbon\Carbon::parse($disp['time'])->format('d M Y H:i') }})</span> - 
                                    <span style="background:#e8f5e9;color:#2e7d32;padding:0.1rem 0.3rem;border-radius:4px;font-size:0.65rem;font-weight:700;">{{ $disp['action'] }}</span> :
                                    <p style="margin:0.2rem 0 0;font-style:italic;color:#334155;padding-left:0.5rem;border-left:2px solid #10b981;">"{{ $disp['notes'] }}"</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Action Buttons --}}
                @if($canApproveCurrentStep)
                    <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #f1f5f9;padding-top:1rem;margin-top:0.5rem;">
                        {{-- Rollback & Reject buttons on left --}}
                        <div style="display:flex;gap:0.5rem;">
                            <button type="button" wire:click="rollbackVisit({{ $selectedVisit->id }})" style="background:#ec4899;color:white;border:none;padding:0.55rem 1.1rem;border-radius:8px;font-weight:700;cursor:pointer;font-size:0.8rem;">
                                ↩️ Rollback (Revisi)
                            </button>
                            <button type="button" wire:click="rejectVisit({{ $selectedVisit->id }})" style="background:#ef4444;color:white;border:none;padding:0.55rem 1.1rem;border-radius:8px;font-weight:700;cursor:pointer;font-size:0.8rem;">
                                ❌ Tolak Laporan
                            </button>
                        </div>
                        {{-- Verify button on right --}}
                        <div style="display:flex;gap:0.5rem;">
                            <button type="button" wire:click="$set('showDetailModal',false)" style="background:#f1f5f9;color:#475569;border:none;padding:0.55rem 1.1rem;border-radius:8px;font-weight:700;cursor:pointer;font-size:0.8rem;">Tutup</button>
                            <button type="button" wire:click="verifyVisit({{ $selectedVisit->id }})" style="background:#10b981;color:white;border:none;padding:0.55rem 1.25rem;border-radius:8px;font-weight:800;cursor:pointer;font-size:0.8rem;box-shadow:0 4px 12px rgba(16,185,129,0.25);">
                                {{ $isCsStep ? '✅ Verifikasi & Transfer Saldo CS' : '✅ Setujui Laporan' }}
                            </button>
                        </div>
                    </div>
                @else
                    <div style="display:flex;justify-content:flex-end;border-top:1px solid #f1f5f9;padding-top:1rem;margin-top:0.5rem;">
                        <button type="button" wire:click="$set('showDetailModal',false)" style="background:#f1f5f9;color:#475569;border:none;padding:0.55rem 1.1rem;border-radius:8px;font-weight:700;cursor:pointer;font-size:0.8rem;">Tutup</button>
                    </div>
                @endif

            </div>
        </div>
    </div>
    @endif

    {{-- ─── Lightbox Modal (Tab yang Sama) ─── --}}
    <div @keydown.escape.window="showLightbox = false"
         x-show="showLightbox" 
         style="position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,0.85);display:flex;align-items:center;justify-content:center;padding:1.5rem;"
         x-cloak>
        <div style="position:relative; display:flex; align-items:center; justify-content:center; max-width:75vw; max-height:75vh;">
            <button @click="showLightbox = false" style="position:absolute;top:-1rem;right:-1rem;background:#ef4444;color:white;border:none;width:2.25rem;height:2.25rem;border-radius:50%;cursor:pointer;font-size:1.25rem;font-weight:900;display:flex;align-items:center;justify-content:center;z-index:10000;box-shadow:0 4px 10px rgba(0,0,0,0.3);">×</button>
            <img :src="lightboxUrl" alt="Zoomed Bukti" style="max-width:75vw; max-height:75vh; border-radius:12px; object-fit:contain; background:#f8fafc; border:4px solid white; box-shadow:0 25px 50px rgba(0,0,0,0.5); display:block; margin:0 auto;">
        </div>
    </div>

</div>
