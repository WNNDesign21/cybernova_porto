<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    {{-- Top Header Section --}}
    <div style="background:linear-gradient(135deg, #0f172a 0%, #1e293b 100%);color:white;padding:2rem;border-radius:20px;margin-bottom:2rem;box-shadow:0 10px 25px -5px rgba(15,23,42,0.15);position:relative;overflow:hidden;">
        <div style="position:relative;z-index:2;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1.5rem;">
            <div>
                <div style="display:inline-flex;align-items:center;gap:0.5rem;background:rgba(255,255,255,0.1);padding:0.35rem 0.85rem;border-radius:20px;font-size:0.75rem;font-weight:700;letter-spacing:0.05em;text-transform:uppercase;margin-bottom:0.75rem;border:1px solid rgba(255,255,255,0.15);">
                    <svg style="width:0.9rem;height:0.9rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    Universal Approval Engine V2.0
                </div>
                <h1 style="font-size:1.75rem;font-weight:900;margin:0;letter-spacing:-0.02em;">Pusat Pengaturan Alur Approval</h1>
                <p style="color:#94a3b8;font-size:0.9rem;margin-top:0.4rem;max-width:650px;line-height:1.5;">
                    Konfigurasi hirarki alur persetujuan berjenjang untuk 5 modul operasional. Hak akses menu sidebar dan isolasi data akan otomatis disinkronkan secara presisi.
                </p>
            </div>

            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                <button wire:click="autoSeed"
                    style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);padding:0.75rem 1.25rem;border-radius:12px;font-weight:700;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;transition:all 0.2s;">
                    <svg style="width:1.1rem;height:1.1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Inisialisasi Flow Standar
                </button>
                <button wire:click="openCreateModal"
                    style="background:#10b981;color:#fff;border:none;padding:0.75rem 1.5rem;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;display:flex;align-items:center;gap:0.5rem;box-shadow:0 4px 14px rgba(16,185,129,0.35);">
                    <svg style="width:1.1rem;height:1.1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    + Buat Alur Baru
                </button>
            </div>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:1rem 1.25rem;border-radius:14px;margin-bottom:1.5rem;font-weight:700;font-size:0.88rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.6rem;box-shadow:0 2px 8px rgba(16,185,129,0.1);">
            <svg style="width:1.35rem;height:1.35rem;flex-shrink:0;color:#10b981;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter Module Tabs --}}
    <div style="display:flex;gap:0.6rem;margin-bottom:1.75rem;overflow-x:auto;padding-bottom:0.4rem;">
        @foreach([
            ['expense', 'Beban & Operasional', 'wallet'],
            ['purchase', 'Pembelian Barang', 'shopping-bag'],
            ['recruitment', 'Penambahan Karyawan', 'user-plus'],
            ['stock_opname', 'Stok Opname Harian', 'clipboard-check'],
            ['sales_visit', 'Kunjungan Sales', 'compass'],
        ] as [$modKey, $modLabel, $icon])
            @php
                $countActive = \App\Models\ApprovalFlow::where('module', $modKey)->where('is_active', true)->count();
            @endphp
            <button wire:click="setActiveModule('{{ $modKey }}')"
                style="padding:0.75rem 1.25rem;border:none;border-radius:14px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all .2s;display:flex;align-items:center;gap:0.6rem;white-space:nowrap;{{ $activeModule === $modKey ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.2);' : 'background:#ffffff;color:#64748b;border:1px solid #e2e8f0;' }}">
                <span>{{ $modLabel }}</span>
                <span style="font-size:0.7rem;padding:0.15rem 0.5rem;border-radius:20px;font-weight:900;{{ $activeModule === $modKey ? 'background:rgba(255,255,255,0.2);color:#ffffff;' : 'background:#f1f5f9;color:#475569;' }}">
                    {{ $countActive }}
                </span>
            </button>
        @endforeach
    </div>

    {{-- Cards Grid --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(360px, 1fr));gap:1.5rem;">
        @forelse($flows as $flow)
            <div style="background:white;border-radius:20px;border:1px solid #e2e8f0;padding:1.5rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 2px 10px rgba(0,0,0,0.03);transition:transform 0.2s, box-shadow 0.2s;">
                <div>
                    {{-- Flow Header --}}
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;">
                        <div>
                            <span style="font-size:0.7rem;font-weight:800;color:#0369a1;background:#e0f2fe;padding:0.2rem 0.55rem;border-radius:6px;text-transform:uppercase;letter-spacing:0.05em;">
                                {{ $flow->outlet ? $flow->outlet->name : 'Global (Semua Cabang)' }}
                            </span>
                            <h3 style="margin:0.5rem 0 0.2rem;font-size:1.1rem;font-weight:900;color:#0f172a;line-height:1.3;">{{ $flow->name }}</h3>
                            @if($flow->description)
                                <p style="margin:0;font-size:0.78rem;color:#64748b;">{{ $flow->description }}</p>
                            @endif
                        </div>
                        <span wire:click="toggleActive({{ $flow->id }})" title="Klik untuk mengubah status"
                            style="cursor:pointer;padding:0.3rem 0.75rem;border-radius:20px;font-size:0.72rem;font-weight:800;display:inline-flex;align-items:center;gap:0.3rem;{{ $flow->is_active ? 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;' : 'background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;' }}">
                            <span style="width:0.45rem;height:0.45rem;border-radius:50%;{{ $flow->is_active ? 'background:#10b981;' : 'background:#94a3b8;' }}"></span>
                            {{ $flow->is_active ? 'Aktif' : 'Non-Aktif' }}
                        </span>
                    </div>

                    @if($flow->min_amount || $flow->max_amount)
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:0.6rem 0.85rem;border-radius:10px;font-size:0.78rem;color:#334155;margin-bottom:1.25rem;font-weight:700;display:flex;align-items:center;gap:0.4rem;">
                        <svg style="width:0.9rem;height:0.9rem;color:#64748b;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Threshold: Rp {{ number_format($flow->min_amount ?? 0, 0, ',', '.') }}
                        @if($flow->max_amount) s/d Rp {{ number_format($flow->max_amount, 0, ',', '.') }} @else ke atas @endif
                    </div>
                    @endif

                    {{-- Timeline Diagram of Steps --}}
                    <div style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Hirarki Urutan Approver:</div>
                    <div style="display:flex;flex-direction:column;gap:0.5rem;margin-bottom:1.25rem;position:relative;">
                        @foreach($flow->steps->sortBy('step_order') as $st)
                            <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:0.65rem 0.85rem;border-radius:12px;display:flex;justify-content:space-between;align-items:center;">
                                <div style="display:flex;align-items:center;gap:0.6rem;">
                                    <div style="width:1.75rem;height:1.75rem;border-radius:50%;background:#0f172a;color:#fff;font-weight:900;font-size:0.75rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        {{ $st->step_order }}
                                    </div>
                                    <div>
                                        @if($st->step_label)
                                            <div style="font-size:0.7rem;font-weight:900;color:#0369a1;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:0.1rem;">
                                                {{ $st->step_label }}
                                            </div>
                                        @endif
                                        <div style="font-weight:800;font-size:0.82rem;color:#0f172a;">
                                            @if($st->approver_type === 'position')
                                                {{ $st->position?->title ?? 'Jabatan Tidak Ditemukan' }}
                                            @else
                                                {{ $st->user?->name ?? 'User Tidak Ditemukan' }}
                                            @endif
                                        </div>
                                        <div style="font-size:0.7rem;color:#64748b;font-weight:600;display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                                            <span>{{ $st->approver_type === 'position' ? 'Tingkat Jabatan' : 'Spesifik User' }}</span>
                                            @if($st->delegatePosition || $st->delegateUser)
                                                <span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;font-size:0.62rem;font-weight:800;padding:0.1rem 0.4rem;border-radius:6px;">
                                                    👤 Delegasi: {{ $st->delegatePosition?->title ?? $st->delegateUser?->name }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if($st->is_final_step)
                                    <span style="font-size:0.65rem;background:#059669;color:#ffffff;padding:0.2rem 0.55rem;border-radius:6px;font-weight:900;letter-spacing:0.03em;">FINAL APPROVER</span>
                                @else
                                    <svg style="width:1rem;height:1rem;color:#94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Action Card Buttons --}}
                <div style="display:flex;gap:0.6rem;border-top:1px solid #f1f5f9;padding-top:1rem;margin-top:0.5rem;">
                    <button wire:click="editFlow({{ $flow->id }})"
                        style="flex:1;background:#f8fafc;color:#0f172a;border:1px solid #cbd5e1;padding:0.6rem;border-radius:10px;font-size:0.8rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.4rem;transition:all 0.2s;">
                        <svg style="width:0.9rem;height:0.9rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit Alur
                    </button>
                    <button wire:click="deleteFlow({{ $flow->id }})" wire:confirm="Yakin ingin menghapus alur persetujuan ini?"
                        style="background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;padding:0.6rem 0.9rem;border-radius:10px;font-size:0.8rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.4rem;">
                        <svg style="width:0.9rem;height:0.9rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        Hapus
                    </button>
                </div>
            </div>
        @empty
            <div style="grid-column:1/-1;background:white;border-radius:20px;border:1px solid #e2e8f0;padding:3.5rem 2rem;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,0.02);">
                <div style="width:3.5rem;height:3.5rem;border-radius:50%;background:#f1f5f9;color:#64748b;display:flex;align-items:center;justify-content:center;margin:0 auto 1.25rem;">
                    <svg style="width:1.75rem;height:1.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                </div>
                <h3 style="margin:0 0 0.5rem;font-size:1.15rem;font-weight:800;color:#0f172a;">Belum Ada Alur Dikonfigurasi</h3>
                <p style="margin:0 0 1.5rem;font-size:0.85rem;color:#64748b;max-width:450px;margin-left:auto;margin-right:auto;">
                    Klik tombol di bawah ini untuk membuat alur persetujuan standar secara otomatis, atau klik "+ Buat Alur Baru".
                </p>
                <div style="display:flex;gap:0.75rem;justify-content:center;">
                    <button wire:click="autoSeed"
                        style="background:#0f172a;color:#ffffff;border:none;padding:0.75rem 1.5rem;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;display:inline-flex;align-items:center;gap:0.5rem;">
                        ⚡ Inisialisasi Alur Standar Otomatis
                    </button>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Form Modal --}}
    @if($showModal)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:620px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.3);">
            <div style="padding:1.5rem 1.75rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:white;z-index:10;border-radius:24px 24px 0 0;">
                <div>
                    <h3 style="margin:0;font-size:1.15rem;font-weight:900;color:#0f172a;">
                        {{ $editingFlowId ? 'Edit Alur Approval' : 'Buat Alur Approval Baru' }}
                    </h3>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#64748b;">Pengaturan hirarki persetujuan modul {{ ucfirst($activeModule) }}</p>
                </div>
                <button wire:click="$set('showModal',false)" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;font-size:1rem;">×</button>
            </div>

            <div style="padding:1.75rem;display:flex;flex-direction:column;gap:1.1rem;">
                @if($errors->any())
                    <div style="background:#fef2f2;border:1px solid #fca5a5;padding:0.85rem 1.1rem;border-radius:12px;font-size:0.82rem;color:#991b1b;font-weight:600;">
                        @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
                    </div>
                @endif

                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.4rem;">Nama Alur Persetujuan</label>
                    <input type="text" wire:model="name" placeholder="Misal: Alur Persetujuan Pembelian Cabang"
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.7rem 1rem;border-radius:12px;font-size:0.88rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                </div>

                <div>
                    <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.4rem;">Cakupan Cabang / Outlet (Opsional)</label>
                    <select wire:model="outlet_id"
                        style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.7rem 1rem;border-radius:12px;font-size:0.88rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                        <option value="">Semua Cabang / Global</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}">{{ $o->code }} — {{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>

                @if(in_array($activeModule, ['expense', 'purchase']))
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.85rem;">
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.4rem;">Nominal Minimal (Rp)</label>
                        <input type="number" wire:model="min_amount" placeholder="0"
                            style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.7rem 1rem;border-radius:12px;font-size:0.88rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.4rem;">Nominal Maksimal (Rp)</label>
                        <input type="number" wire:model="max_amount" placeholder="Tanpa Batas"
                            style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.7rem 1rem;border-radius:12px;font-size:0.88rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                    </div>
                </div>
                @endif

                {{-- Steps Builder --}}
                <div style="border-top:1px dashed #cbd5e1;padding-top:1.25rem;margin-top:0.5rem;">
                    @if($activeModule === 'sales_visit')
                        @php
                            $csPosId = \App\Models\Position::where('title', 'like', '%Customer Service%')->value('id');
                        @endphp
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;flex-wrap:wrap;gap:0.5rem;">
                            <span style="font-size:0.82rem;font-weight:900;color:#0f172a;text-transform:uppercase;letter-spacing:0.05em;">Hirarki Step Persetujuan</span>
                            <div style="display:flex;gap:0.5rem;">
                                <button type="button" wire:click="addStepBeforeCS" style="background:#e0f2fe;color:#0369a1;border:none;padding:0.4rem 0.75rem;border-radius:10px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                    + Step Sebelum CS (Jika ada)
                                </button>
                                <button type="button" wire:click="addStepAfterCS" style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:0.4rem 0.75rem;border-radius:10px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                    + Step Setelah CS (Jika ada)
                                </button>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:0.85rem;">
                            @foreach($steps as $idx => $st)
                                @php
                                    $isCsItem = ($st['approver_type'] === 'position' && $st['approver_position_id'] == $csPosId);
                                @endphp

                                @if($isCsItem)
                                    {{-- CS Step with Step-Level Emergency Delegate Config --}}
                                    <div style="background:#f0fdf4;border:2px solid #10b981;padding:1rem;border-radius:14px;position:relative;box-shadow:0 4px 12px rgba(16,185,129,0.15);">
                                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                                            <span style="font-weight:900;font-size:0.8rem;color:#ffffff;background:#10b981;padding:0.25rem 0.75rem;border-radius:8px;display:inline-flex;align-items:center;gap:0.35rem;">
                                                ⭐ Step {{ $st['step_order'] }} — PILAR UTAMA CUSTOMER SERVICE (TRANSFER SALDO)
                                            </span>
                                            <span style="font-size:0.65rem;background:#dcfce7;color:#15803d;padding:0.2rem 0.5rem;border-radius:6px;font-weight:800;">🔒 STEP TERKUNCI</span>
                                        </div>
                                        <div style="font-size:0.75rem;color:#166534;font-weight:700;margin-top:0.35rem;margin-bottom:0.75rem;">
                                            Tugas Eksekusi: Memeriksa setoran toko, menginput bukti transfer saldo, & kirim WA di /cs/sales-visit.
                                        </div>

                                        {{-- Box Delegasi Darurat Khusus Step CS Ini --}}
                                        <div style="background:white;border:1px dashed #86efac;padding:0.75rem 1rem;border-radius:12px;margin-top:0.5rem;">
                                            <div style="display:flex;align-items:center;gap:0.35rem;margin-bottom:0.4rem;">
                                                <span style="font-size:0.72rem;font-weight:800;color:#15803d;">👤 Delegasi / Pengganti Step CS (Saat Cuti / Darurat)</span>
                                            </div>
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;">
                                                <div>
                                                    <label style="display:block;font-size:0.65rem;font-weight:700;color:#94a3b8;margin-bottom:0.2rem;">Jabatan Pengganti</label>
                                                    <select wire:model="steps.{{ $idx }}.delegate_position_id" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.45rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:700;color:#0f172a;">
                                                        <option value="">Tanpa Delegasi Jabatan</option>
                                                        @foreach($positions as $p)
                                                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label style="display:block;font-size:0.65rem;font-weight:700;color:#94a3b8;margin-bottom:0.2rem;">User Pengganti</label>
                                                    <select wire:model="steps.{{ $idx }}.delegate_user_id" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.45rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:700;color:#0f172a;">
                                                        <option value="">Tanpa Delegasi User</option>
                                                        @foreach($users as $u)
                                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    {{-- Standard Dynamic Step X or Y --}}
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:1rem;border-radius:14px;position:relative;">
                                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
                                            <span style="font-weight:900;font-size:0.8rem;color:#0f172a;background:#cbd5e1;padding:0.2rem 0.6rem;border-radius:8px;">
                                                Step {{ $st['step_order'] }} {{ $idx === count($steps) - 1 ? '(Final Approver)' : '' }}
                                            </span>
                                            @if(count($steps) > 1)
                                                <button type="button" wire:click="removeStep({{ $idx }})" style="background:none;border:none;color:#ef4444;font-weight:800;font-size:0.78rem;cursor:pointer;">Hapus</button>
                                            @endif
                                        </div>

                                        <div style="margin-bottom:0.75rem;">
                                            <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Label Fungsi Step (Opsional)</label>
                                            <input type="text" wire:model="steps.{{ $idx }}.step_label" placeholder="Misal: Review Manager Sales, Audit Owner"
                                                style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.45rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                                        </div>

                                        <div style="display:grid;grid-template-columns:1fr 2fr;gap:0.75rem;margin-bottom:0.75rem;">
                                            <div>
                                                <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Penetapan Via</label>
                                                <select wire:model.live="steps.{{ $idx }}.approver_type" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem;border-radius:10px;font-size:0.8rem;font-weight:700;">
                                                    <option value="position">Jabatan (Position)</option>
                                                    <option value="user">User Spesifik</option>
                                                </select>
                                            </div>
                                            <div>
                                                @if($st['approver_type'] === 'position')
                                                    <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Pilih Jabatan Approver</label>
                                                    <select wire:model="steps.{{ $idx }}.approver_position_id" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem;border-radius:10px;font-size:0.8rem;font-weight:700;">
                                                        <option value="">-- Pilih Jabatan --</option>
                                                        @foreach($positions as $p)
                                                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Pilih User Approver</label>
                                                    <select wire:model="steps.{{ $idx }}.approver_user_id" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem;border-radius:10px;font-size:0.8rem;font-weight:700;">
                                                        <option value="">-- Pilih User --</option>
                                                        @foreach($users as $u)
                                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Box Delegasi Darurat Khusus Step Ini --}}
                                        <div style="background:white;border:1px dashed #cbd5e1;padding:0.75rem 1rem;border-radius:12px;margin-top:0.5rem;">
                                            <div style="display:flex;align-items:center;gap:0.35rem;margin-bottom:0.4rem;">
                                                <span style="font-size:0.72rem;font-weight:800;color:#475569;">👤 Delegasi / Pengganti Step {{ $st['step_order'] }} (Saat Cuti / Darurat)</span>
                                            </div>
                                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;">
                                                <div>
                                                    <label style="display:block;font-size:0.65rem;font-weight:700;color:#94a3b8;margin-bottom:0.2rem;">Jabatan Pengganti</label>
                                                    <select wire:model="steps.{{ $idx }}.delegate_position_id" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.45rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:700;color:#0f172a;">
                                                        <option value="">Tanpa Delegasi Jabatan</option>
                                                        @foreach($positions as $p)
                                                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label style="display:block;font-size:0.65rem;font-weight:700;color:#94a3b8;margin-bottom:0.2rem;">User Pengganti</label>
                                                    <select wire:model="steps.{{ $idx }}.delegate_user_id" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.45rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:700;color:#0f172a;">
                                                        <option value="">Tanpa Delegasi User</option>
                                                        @foreach($users as $u)
                                                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
                            <span style="font-size:0.82rem;font-weight:900;color:#0f172a;text-transform:uppercase;letter-spacing:0.05em;">Hirarki Step Persetujuan</span>
                            <button type="button" wire:click="addStep" style="background:#e0f2fe;color:#0369a1;border:none;padding:0.4rem 0.85rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;">
                                + Tambah Step
                            </button>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:0.85rem;">
                            @foreach($steps as $idx => $st)
                                @php
                                    $posTitle = '';
                                    if ($st['approver_type'] === 'position' && $st['approver_position_id']) {
                                        $posObj = collect($positions)->firstWhere('id', $st['approver_position_id']);
                                        $posTitle = $posObj ? strtoupper($posObj->title) : '';
                                    }
                                    $isPaymentRole = str_contains($posTitle, 'PAYMENT') || str_contains($posTitle, 'KASIR');
                                @endphp

                                <div style="background:{{ $isPaymentRole ? '#f0fdf4' : '#f8fafc' }};border:{{ $isPaymentRole ? '1.5px solid #86efac' : '1px solid #e2e8f0' }};padding:1.15rem;border-radius:16px;position:relative;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
                                    
                                    {{-- Step Header & Controls --}}
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;flex-wrap:wrap;gap:0.5rem;">
                                        <div style="display:flex;align-items:center;gap:0.5rem;">
                                            <span style="font-weight:900;font-size:0.8rem;color:{{ $isPaymentRole ? '#065f46' : '#0f172a' }};background:{{ $isPaymentRole ? '#bbf7d0' : '#cbd5e1' }};padding:0.2rem 0.6rem;border-radius:8px;">
                                                Step {{ $st['step_order'] }} {{ $idx === count($steps) - 1 ? '(Final Approver)' : '' }}
                                            </span>

                                            {{-- Reorder Step Up / Down --}}
                                            <div style="display:inline-flex;gap:0.2rem;">
                                                @if($idx > 0)
                                                    <button type="button" wire:click="moveStepUp({{ $idx }})" title="Geser Urutan Naik"
                                                        style="background:white;border:1px solid #cbd5e1;border-radius:6px;padding:0.15rem 0.4rem;font-size:0.7rem;font-weight:800;cursor:pointer;">
                                                        ▲
                                                    </button>
                                                @endif
                                                @if($idx < count($steps) - 1)
                                                    <button type="button" wire:click="moveStepDown({{ $idx }})" title="Geser Urutan Turun"
                                                        style="background:white;border:1px solid #cbd5e1;border-radius:6px;padding:0.15rem 0.4rem;font-size:0.7rem;font-weight:800;cursor:pointer;">
                                                        ▼
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <div style="display:flex;align-items:center;gap:0.5rem;">
                                            @if(in_array($activeModule, ['purchase', 'expense']) && !$isPaymentRole)
                                                <button type="button" wire:click="setStepAsPayment({{ $idx }})"
                                                    style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;padding:0.2rem 0.6rem;border-radius:8px;font-size:0.72rem;font-weight:800;cursor:pointer;">
                                                    💳 Jadikan Step Payment
                                                </button>
                                            @endif
                                            @if(count($steps) > 1)
                                                <button type="button" wire:click="removeStep({{ $idx }})" style="background:none;border:none;color:#ef4444;font-weight:800;font-size:0.78rem;cursor:pointer;">Hapus</button>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Banner Rekomendasi Payment --}}
                                    @if(in_array($activeModule, ['purchase', 'expense']))
                                        @if($isPaymentRole)
                                            <div style="background:#ecfdf5;border:1px solid #a7f3d0;padding:0.45rem 0.75rem;border-radius:10px;font-size:0.73rem;color:#065f46;font-weight:800;margin-bottom:0.75rem;display:flex;align-items:center;gap:0.35rem;">
                                                <span>💳</span>
                                                <span>Fungsi Pencairan Kas: Step ini ditugaskan ke Jabatan Payment untuk mentransfer dana & mengunggah bukti transfer.</span>
                                            </div>
                                        @else
                                            <div style="background:#f8fafc;border:1px dashed #cbd5e1;padding:0.4rem 0.65rem;border-radius:8px;font-size:0.7rem;color:#64748b;font-weight:700;margin-bottom:0.75rem;">
                                                💡 <em>Proses ini direkomendasikan diisi oleh jabatan Payment jika bertindak sebagai pencairan dana (bisa diatur di step berapapun).</em>
                                            </div>
                                        @endif
                                    @endif

                                    <div style="margin-bottom:0.75rem;">
                                        <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Label Fungsi Step (Opsional)</label>
                                        <input type="text" wire:model="steps.{{ $idx }}.step_label" placeholder="Misal: Verifikasi Anggaran Manager, Otorisasi Kas Owner, Pencairan Payment"
                                            style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.45rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                                    </div>

                                    <div style="display:grid;grid-template-columns:1fr 2fr;gap:0.75rem;margin-bottom:0.75rem;">
                                        <div>
                                            <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Penetapan Via</label>
                                            <select wire:model.live="steps.{{ $idx }}.approver_type" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem;border-radius:10px;font-size:0.8rem;font-weight:700;">
                                                <option value="position">Jabatan (Position)</option>
                                                <option value="user">User Spesifik</option>
                                            </select>
                                        </div>
                                        <div>
                                            @if($st['approver_type'] === 'position')
                                                <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Pilih Jabatan Approver</label>
                                                <select wire:model.live="steps.{{ $idx }}.approver_position_id" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem;border-radius:10px;font-size:0.8rem;font-weight:700;">
                                                    <option value="">-- Pilih Jabatan --</option>
                                                    @foreach($positions as $p)
                                                        <option value="{{ $p->id }}">{{ $p->title }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.25rem;">Pilih User Approver</label>
                                                <select wire:model="steps.{{ $idx }}.approver_user_id" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem;border-radius:10px;font-size:0.8rem;font-weight:700;">
                                                    <option value="">-- Pilih User --</option>
                                                    @foreach($users as $u)
                                                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Box Delegasi Darurat Khusus Step Ini --}}
                                    <div style="background:white;border:1px dashed #cbd5e1;padding:0.75rem 1rem;border-radius:12px;margin-top:0.5rem;">
                                        <div style="display:flex;align-items:center;gap:0.35rem;margin-bottom:0.4rem;">
                                            <span style="font-size:0.72rem;font-weight:800;color:#475569;">👤 Delegasi / Pengganti Step {{ $st['step_order'] }} (Saat Cuti / Darurat)</span>
                                        </div>
                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;">
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#94a3b8;margin-bottom:0.2rem;">Jabatan Pengganti</label>
                                                <select wire:model="steps.{{ $idx }}.delegate_position_id" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.45rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:700;color:#0f172a;">
                                                    <option value="">Tanpa Delegasi Jabatan</option>
                                                    @foreach($positions as $p)
                                                        <option value="{{ $p->id }}">{{ $p->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label style="display:block;font-size:0.65rem;font-weight:700;color:#94a3b8;margin-bottom:0.2rem;">User Pengganti</label>
                                                <select wire:model="steps.{{ $idx }}.delegate_user_id" style="width:100%;background:#f8fafc;border:1px solid #e2e8f0;padding:0.45rem 0.65rem;border-radius:8px;font-size:0.75rem;font-weight:700;color:#0f172a;">
                                                    <option value="">Tanpa Delegasi User</option>
                                                    @foreach($users as $u)
                                                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div style="padding:1.25rem 1.75rem;border-top:1px solid #f1f5f9;display:flex;gap:0.85rem;justify-content:flex-end;">
                <button wire:click="$set('showModal',false)" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.7rem 1.35rem;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;">Batal</button>
                <button wire:click="saveFlow" style="background:#0f172a;color:#fff;border:none;padding:0.7rem 1.75rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 14px rgba(15,23,42,0.25);">
                    Simpan Alur & Sinkronkan Akses
                </button>
            </div>
        </div>
    </div>
    @endif

</div>
