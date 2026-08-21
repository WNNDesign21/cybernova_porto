<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:800;margin:0;color:#0f172a;">Pengajuan Pembelian Barang</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Form permohonan pengadaan barang/peralatan operasional cabang.</p>
        </div>
        <button wire:click="openCreateModal"
            style="background:#0f172a;color:#fff;border:none;padding:0.65rem 1.25rem;border-radius:12px;font-weight:700;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;box-shadow:0 4px 12px rgba(15,23,42,0.15);">
            <svg style="width:1rem;height:1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Ajukan Pembelian Baru
        </button>
    </div>

    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:1rem;border-radius:12px;margin-bottom:1.5rem;font-weight:600;font-size:0.85rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Alert Banner Pengajuan Perlu Revisi / Rollback --}}
    @if(isset($pendingRevisions) && $pendingRevisions->count() > 0)
        <div style="background:#fffbeb;border:1.5px solid #fde68a;border-radius:16px;padding:1.25rem;margin-bottom:1.5rem;">
            <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.75rem;">
                <span style="font-size:1.2rem;">⚠️</span>
                <div>
                    <h4 style="margin:0;font-size:0.95rem;font-weight:900;color:#92400e;">Ada {{ $pendingRevisions->count() }} Pengajuan Pembelian yang Perlu Direvisi</h4>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#b45309;font-weight:600;">Verifikator/Owner mengembalikan pengajuan berikut untuk diperbaiki sebelum diproses kembali.</p>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:0.6rem;">
                @foreach($pendingRevisions as $pRev)
                    <div style="background:white;padding:0.75rem 1rem;border-radius:12px;border:1px solid #fef3c7;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                        <div>
                            <div style="display:flex;align-items:center;gap:0.5rem;">
                                <strong style="color:#0f172a;font-size:0.85rem;">{{ $pRev->item_name }}</strong>
                                <span style="background:#fef3c7;color:#92400e;padding:0.15rem 0.45rem;border-radius:6px;font-size:0.7rem;font-weight:800;">{{ $pRev->ticket_number }}</span>
                            </div>
                            @if($pRev->rollback_notes)
                                <div style="font-size:0.75rem;color:#dc2626;font-weight:700;margin-top:0.2rem;background:#fef2f2;padding:0.2rem 0.5rem;border-radius:6px;display:inline-block;">
                                    💬 Catatan Revisi: "{{ $pRev->rollback_notes }}"
                                </div>
                            @endif
                        </div>
                        <button type="button" wire:click="editRevision({{ $pRev->id }})"
                            style="background:#0284c7;color:white;border:none;padding:0.45rem 0.9rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:0.35rem;">
                            ✏️ Perbaiki & Kirim Ulang
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- List table --}}
    <div style="background:white;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,0.02);">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid #e2e8f0;font-weight:800;font-size:0.95rem;color:#0f172a;">
            Riwayat Pengajuan Pembelian Saya
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
                <thead>
                    <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                        <th style="padding:0.75rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">No. Tiket</th>
                        <th style="padding:0.75rem 1rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Nama Barang</th>
                        <th style="padding:0.75rem 1rem;text-align:right;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Estimasi Total Anggaran</th>
                        <th style="padding:0.75rem 1rem;text-align:center;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Status Flow</th>
                        <th style="padding:0.75rem 1rem;text-align:center;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:0.75rem 1rem;font-weight:800;color:#0f172a;">{{ $req->ticket_number }}</td>
                            <td style="padding:0.75rem 1rem;font-weight:700;color:#0f172a;">
                                {{ $req->item_name }}
                                @if($req->notes)<div style="font-size:0.7rem;color:#64748b;font-weight:500;">{{ $req->notes }}</div>@endif
                            </td>
                            <td style="padding:0.75rem 1rem;text-align:right;font-weight:800;color:#0f172a;">Rp {{ number_format($req->total_price, 0, ',', '.') }}</td>
                            <td style="padding:0.75rem 1rem;text-align:center;">
                                @if($req->status === 'paid')
                                    <span style="background:#ecfdf5;color:#047857;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:900;">
                                        ✅ LUNAS (PAID)
                                    </span>
                                @elseif($req->status === 'pending_revision' || $req->is_rollback)
                                    <span style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:900;">
                                        ⚠️ PERLU REVISI (DI-ROLLBACK)
                                    </span>
                                @elseif($req->status === 'rejected')
                                    <span style="background:#fef2f2;color:#dc2626;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:800;">
                                        ❌ DITOLAK
                                    </span>
                                @elseif($req->status === 'approved')
                                    <span style="background:#ecfdf5;color:#065f46;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:800;">
                                        DISETUJUI
                                    </span>
                                @else
                                    <span style="background:#e0f2fe;color:#0369a1;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:800;">
                                        MENUNGGU APPROVAL (Step {{ $req->current_step_order }})
                                    </span>
                                @endif
                            </td>
                            <td style="padding:0.75rem 1rem;text-align:center;">
                                @if($req->status === 'pending_revision' || $req->is_rollback || $req->status === 'rejected')
                                    <button type="button" wire:click="editRevision({{ $req->id }})"
                                        style="background:#0284c7;color:white;border:none;padding:0.35rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:0.3rem;">
                                        ✏️ Revisi
                                    </button>
                                @else
                                    <span style="color:#94a3b8;font-size:0.75rem;font-weight:700;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:3rem;text-align:center;color:#94a3b8;font-style:italic;font-size:0.85rem;">
                                Belum ada pengajuan pembelian. Klik "Ajukan Pembelian Baru" untuk membuat pengajuan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
                {{ $requests->links() }}
            </div>
        @endif
    </div>

    {{-- Form Modal (Create / Revisi) --}}
    @if($showModal)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:620px;max-height:92vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.25);border:1px solid #f1f5f9;">
            {{-- Modal Header --}}
            <div style="padding:1.5rem 1.75rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:white;z-index:20;border-radius:24px 24px 0 0;">
                <div>
                    <h3 style="margin:0;font-size:1.15rem;font-weight:900;color:#0f172a;">
                        {{ $isEdit ? '🛒 Revisi Pengajuan Pembelian' : '🛒 Form Pengajuan Pembelian Barang' }}
                    </h3>
                    <p style="margin:0.25rem 0 0;font-size:0.75rem;color:#64748b;font-weight:600;">
                        {{ $isEdit ? 'Perbaiki data pembelian dan kirim ulang ke alur otorisasi' : 'Isi rincian pengadaan barang / suplier operasional cabang' }}
                    </p>
                </div>
                <button wire:click="$set('showModal',false)" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-weight:700;color:#64748b;font-size:1.1rem;">×</button>
            </div>

            <div style="padding:1.75rem;display:flex;flex-direction:column;gap:1.25rem;">
                {{-- Notifikasi Error --}}
                @if($errors->any())
                    <div style="background:#fef2f2;border:1px solid #fca5a5;padding:0.75rem 1rem;border-radius:14px;font-size:0.8rem;color:#991b1b;">
                        @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
                    </div>
                @endif

                {{-- Alert Catatan Revisi jika sedang Edit --}}
                @if($isEdit && $activeRollbackNotes)
                    <div style="background:#fffbeb;border:1.5px solid #fde68a;padding:0.85rem 1rem;border-radius:14px;display:flex;align-items:flex-start;gap:0.5rem;">
                        <span style="font-size:1rem;">⚠️</span>
                        <div>
                            <div style="font-size:0.75rem;font-weight:900;color:#92400e;text-transform:uppercase;">Catatan Revisi dari Verifikator:</div>
                            <div style="font-size:0.82rem;font-weight:700;color:#dc2626;margin-top:0.15rem;">"{{ $activeRollbackNotes }}"</div>
                        </div>
                    </div>
                @endif

                {{-- 1. Baris: Tanggal Pemakaian & No. IPOS --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;margin-bottom:0.4rem;letter-spacing:0.04em;">Tanggal Pemakaian</label>
                        <input type="date" wire:model="date_from"
                            style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.7rem 0.9rem;border-radius:14px;font-size:0.85rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                        @error('date_from') <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;margin-bottom:0.4rem;letter-spacing:0.04em;">No. IPOS</label>
                        <input type="text" wire:model="ipos_transaction_no" placeholder="Contoh: 0079/KASO/MSB02/0626"
                            style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.7rem 0.9rem;border-radius:14px;font-size:0.85rem;font-weight:700;color:#0f172a;outline:none;text-transform:uppercase;box-sizing:border-box;"
                            x-data
                            x-on:paste="setTimeout(() => { $el.value = $el.value.toUpperCase().replace(/\s+/g, '').trim(); $el.dispatchEvent(new Event('input', { bubbles: true })) }, 50)"
                            x-on:input="$el.value = $el.value.toUpperCase().replace(/\s+/g, '')">
                        @error('ipos_transaction_no') <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- 2. Baris: Nominal Pengeluaran --}}
                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;margin-bottom:0.4rem;letter-spacing:0.04em;">Nominal Pengeluaran</label>
                    <div style="position:relative;">
                        <span style="position:absolute;left:1rem;top:50%;transform:translateY(-50%);font-size:0.88rem;font-weight:800;color:#94a3b8;">Rp</span>
                        <input type="text" wire:model.blur="amount_display" placeholder="0"
                            x-data="{
                                formatNumber(val) {
                                    let clean = val.replace(/[^0-9]/g, '');
                                    return clean ? parseInt(clean).toLocaleString('id-ID') : '';
                                }
                            }"
                            x-on:input="$el.value = formatNumber($el.value)"
                            style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 1rem 0.75rem 2.75rem;border-radius:14px;font-size:0.95rem;font-weight:900;color:#0f172a;outline:none;box-sizing:border-box;">
                    </div>
                    @error('amount') <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span> @enderror
                </div>

                {{-- 3. Baris: Nama Suplier Autocomplete Dropdown --}}
                <div x-data="{ open: false, search: @entangle('searchSupplier') }" style="position:relative;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.4rem;">
                        <label style="font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Nama Suplier</label>
                        <span style="font-size:0.68rem;font-weight:700;color:#94a3b8;">Pilih atau ketik nama suplier baru</span>
                    </div>
                    <div style="position:relative;">
                        <input type="text"
                            x-model="search"
                            x-on:click="open = true"
                            x-on:click.away="open = false"
                            x-on:input="open = true; $wire.set('supplier_name', search)"
                            placeholder="Ketik nama suplier..."
                            style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:14px;font-size:0.85rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                        <span style="position:absolute;right:1rem;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none;font-size:0.75rem;" :style="open ? 'transform:translateY(-50%) rotate(180deg)' : ''">▼</span>
                    </div>

                    {{-- Dropdown Card List Suplier --}}
                    <div x-show="open" x-transition
                         style="position:absolute;z-index:50;left:0;right:0;margin-top:0.35rem;max-height:12rem;overflow-y:auto;background:white;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 15px 30px rgba(0,0,0,0.15);padding:0.4rem;display:none;">
                        @forelse($suppliers as $supplier)
                            <button type="button"
                                x-on:click="$wire.set('supplier_name', '{{ $supplier->name }}'); $wire.set('searchSupplier', '{{ $supplier->name }}'); open = false"
                                style="width:100%;text-align:left;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#334155;background:transparent;border:none;cursor:pointer;"
                                onmouseover="this.style.background='#f8fafc';this.style.color='#0284c7'" onmouseout="this.style.background='transparent';this.style.color='#334155'">
                                🏢 {{ $supplier->name }}
                            </button>
                        @empty
                            @if($searchSupplier)
                            <button type="button"
                                x-on:click="$wire.set('supplier_name', search); open = false"
                                style="width:100%;text-align:left;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:800;color:#0284c7;background:#f0f9ff;border:none;cursor:pointer;">
                                ➕ Gunakan: "<span x-text="search"></span>" (Daftar Baru)
                            </button>
                            @endif
                        @endforelse
                    </div>
                    @error('supplier_name') <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span> @enderror
                </div>

                {{-- 4. Baris: Metode Pembayaran (Sumber Kas) --}}
                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;margin-bottom:0.4rem;letter-spacing:0.04em;">Metode Pembayaran(Sumber Kas)</label>
                    <select wire:model="payment_method"
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:14px;font-size:0.85rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                        <option value="">Pilih Metode / Sumber Kas</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm }}">{{ $pm }}</option>
                        @endforeach
                    </select>
                    @error('payment_method') <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span> @enderror
                </div>

                {{-- 5. Baris: Catatan --}}
                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;margin-bottom:0.4rem;letter-spacing:0.04em;">Catatan</label>
                    <textarea wire:model="description" rows="3" placeholder="Tuliskan catatan pengeluaran..."
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:14px;font-size:0.85rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;"></textarea>
                    @error('description') <span style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-top:0.25rem;display:block;">{{ $message }}</span> @enderror
                </div>

                {{-- 6. Baris: Upload Bukti --}}
                <div>
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Upload Bukti</label>
                    <div x-data="{
                        compressAndUpload(event) {
                            const file = event.target.files[0];
                            if (!file) return;

                            if (!file.type.startsWith('image/')) {
                                @this.upload('evidence_img', file);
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
                                            @this.upload('evidence_img', file);
                                            return;
                                        }
                                        const compressedFile = new File([blob], file.name || 'evidence.jpg', {
                                            type: 'image/jpeg',
                                            lastModified: Date.now()
                                        });
                                        @this.upload('evidence_img', compressedFile);
                                        event.target.value = '';
                                    }, 'image/jpeg', 0.85);
                                };
                            };
                        }
                    }" class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-200 border-dashed rounded-3xl bg-slate-50/50 hover:bg-slate-50 transition-colors relative min-h-[140px]">
                        
                        {{-- Default Upload Buttons --}}
                        <div class="space-y-1 text-center">
                            <svg class="mx-auto h-12 w-12 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="flex flex-col sm:flex-row gap-3 justify-center items-center mt-2">
                                {{-- Kamera Button --}}
                                <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 border border-blue-100 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-all cursor-pointer shadow-sm">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span>Ambil Foto (Kamera)</span>
                                    <input type="file" @change="compressAndUpload($event)" accept="image/*" capture="environment" class="sr-only">
                                </label>
                                {{-- Galeri Button --}}
                                <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition-all cursor-pointer shadow-sm">
                                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    <span>Pilih File / Galeri</span>
                                    <input type="file" @change="compressAndUpload($event)" accept="image/*,application/pdf" class="sr-only">
                                </label>
                            </div>
                            <p class="text-xs text-slate-400 font-semibold pt-1">PNG, JPG, JPEG, atau PDF hingga 5MB (Kamera otomatis terkompresi)</p>
                        </div>

                        {{-- Upload Loading state --}}
                        <div wire:loading wire:target="evidence_img" class="absolute inset-0 bg-white/90 rounded-3xl flex flex-col items-center justify-center gap-2 z-20">
                            <div class="w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                            <p class="text-xs font-bold text-slate-600">Mengompresi & Mengunggah...</p>
                        </div>

                        {{-- 1. Preview Berkas BARU yang diunggah --}}
                        @if ($evidence_img)
                            <div class="absolute inset-0 bg-white rounded-3xl p-4 flex items-center justify-between border border-slate-200 z-10">
                                <div class="flex items-center gap-3">
                                    @if(in_array(strtolower($evidence_img->getClientOriginalExtension()), ['png', 'jpg', 'jpeg', 'gif', 'webp']))
                                        <img src="{{ $evidence_img->temporaryUrl() }}" class="w-16 h-16 object-cover rounded-xl border border-slate-100">
                                    @else
                                        <div class="w-16 h-16 bg-slate-100 flex items-center justify-center rounded-xl border border-slate-200 text-slate-400 font-bold text-xs uppercase">{{ $evidence_img->getClientOriginalExtension() }}</div>
                                    @endif
                                    <div class="text-left">
                                        <p class="text-xs font-black text-slate-800 max-w-[200px] truncate">{{ $evidence_img->getClientOriginalName() }}</p>
                                        <p class="text-[10px] text-emerald-600 font-bold mt-0.5">✓ Berkas baru ({{ number_format($evidence_img->getSize() / 1024, 0) }} KB)</p>
                                    </div>
                                </div>
                                <button type="button" wire:click="$set('evidence_img', null)" class="text-red-500 hover:text-red-600 font-black text-xs px-3 py-2 bg-red-50 rounded-xl cursor-pointer">Hapus</button>
                            </div>
                        {{-- 2. Preview Berkas LAMA tersimpan --}}
                        @elseif($existingAttachmentUrl && !$evidence_img)
                            @php
                                $ext = pathinfo($existingAttachmentUrl, PATHINFO_EXTENSION);
                                $isImg = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                $fileUrl = asset('storage/' . $existingAttachmentUrl);
                            @endphp
                            <div class="absolute inset-0 bg-white rounded-3xl p-4 flex items-center justify-between border border-blue-200 z-10">
                                <div class="flex items-center gap-3">
                                    @if($isImg)
                                        <img src="{{ $fileUrl }}" class="w-16 h-16 object-cover rounded-xl border border-slate-100 shadow-sm">
                                    @else
                                        <div class="w-16 h-16 bg-blue-50 flex items-center justify-center rounded-xl border border-blue-200 text-blue-600 font-bold text-xs uppercase">{{ $ext ?: 'FILE' }}</div>
                                    @endif
                                    <div class="text-left">
                                        <p class="text-xs font-black text-slate-800">Lampiran Tersimpan Sebelumnya</p>
                                        <a href="{{ $fileUrl }}" target="_blank" class="text-[11px] text-blue-600 hover:text-blue-800 font-bold underline mt-0.5 inline-block">
                                            Buka Dokumen Lampiran ↗
                                        </a>
                                    </div>
                                </div>
                                <label class="text-blue-600 hover:text-blue-700 font-black text-xs px-3 py-2 bg-blue-50 hover:bg-blue-100 rounded-xl cursor-pointer border border-blue-100 transition-all">
                                    <span>Ganti Berkas</span>
                                    <input type="file" @change="compressAndUpload($event)" accept="image/*,application/pdf" class="sr-only">
                                </label>
                            </div>
                        @endif
                    </div>
                    @error('evidence_img') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- Submit Buttons --}}
                <div style="display:flex;gap:0.75rem;margin-top:0.5rem;">
                    <button type="button" wire:click="$set('showModal',false)"
                        style="flex:1;background:#f1f5f9;color:#475569;border:none;padding:0.85rem;border-radius:14px;font-weight:800;font-size:0.85rem;cursor:pointer;">
                        Batal
                    </button>
                    <button wire:click="submitRequest" wire:loading.attr="disabled"
                        style="flex:2;background:linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);color:white;border:none;padding:0.85rem;border-radius:14px;font-weight:900;font-size:0.88rem;cursor:pointer;box-shadow:0 8px 20px rgba(79,70,229,0.3);display:flex;align-items:center;justify-content:center;gap:0.5rem;">
                        <span>{{ $isEdit ? '✓ Simpan & Kirim Ulang Revisi' : '⏏ Kirim Pengajuan Kas Beban' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>
