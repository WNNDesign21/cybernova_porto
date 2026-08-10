<div style="font-family:'Plus Jakarta Sans',sans-serif;color:#1e293b;background:#f8fafc;padding:0.5rem;min-height:85vh;">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

{{-- Toast Success --}}
@if(session()->has('success'))
<div style="position:fixed;top:1.5rem;right:1.5rem;z-index:99999;padding:1rem 1.5rem;border-radius:16px;font-weight:700;font-size:0.82rem;display:flex;align-items:center;gap:0.75rem;background:#ecfdf5;border:1px solid #10b981;color:#065f46;box-shadow:0 10px 25px -5px rgba(0,0,0,0.1);"
     x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)">
    <svg style="width:1.2rem;height:1.2rem;color:#10b981;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
    </svg>
    {{ session('success') }}
</div>
@endif

{{-- Toast Error --}}
@if(session()->has('error'))
<div style="position:fixed;top:1.5rem;right:1.5rem;z-index:99999;padding:1rem 1.5rem;border-radius:16px;font-weight:700;font-size:0.82rem;display:flex;align-items:center;gap:0.75rem;background:#fef2f2;border:1px solid #ef4444;color:#991b1b;box-shadow:0 10px 25px -5px rgba(0,0,0,0.1);"
     x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)">
    <svg style="width:1.2rem;height:1.2rem;color:#ef4444;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
    </svg>
    {{ session('error') }}
</div>
@endif

{{-- Header --}}
<div style="background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);border-radius:24px;padding:2rem 2.5rem;margin-bottom:2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;box-shadow:0 10px 25px -5px rgba(15,23,42,0.15);color:white;position:relative;overflow:hidden;">
    <div style="position:absolute;top:-50px;right:-50px;width:200px;height:200px;background:rgba(59,130,246,0.1);border-radius:50%;filter:blur(40px);"></div>
    <div style="z-index:1;">
        <h2 style="font-size:1.6rem;font-weight:900;margin:0;letter-spacing:-0.03em;">Manajemen Outlet</h2>
        <p style="color:#94a3b8;font-size:0.8rem;margin-top:0.3rem;font-weight:500;">Kelola data cabang, koordinat GPS, dan radius absensi karyawan.</p>
    </div>
    @if(auth()->user()->hasAccess('mgmt_outlets', 'edit'))
    <button wire:click="openCreate"
            style="background:linear-gradient(135deg,#3b82f6,#6366f1);color:white;border:none;padding:0.75rem 1.5rem;border-radius:14px;font-size:0.82rem;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:0.5rem;box-shadow:0 4px 15px rgba(59,130,246,0.3);transition:all 0.15s;z-index:1;"
            onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform='translateY(0)'">
        <svg style="width:1rem;height:1rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Outlet
    </button>
    @endif
</div>

{{-- Stats Row --}}
@php
    $totalOutlets = \App\Models\Outlet::count();
    $withGps      = \App\Models\Outlet::whereNotNull('coord_lat')->count();
    $globalGps    = \App\Models\Outlet::whereNull('coord_lat')->count();
    $activeCount  = \App\Models\Outlet::where('status','active')->count();
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1.75rem;">
    <div style="background:white;border-radius:20px;padding:1.25rem;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,0.02);display:flex;align-items:center;gap:1rem;">
        <div style="width:3rem;height:3rem;border-radius:14px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#2563eb;">
            <svg style="width:1.5rem;height:1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
        </div>
        <div><div style="font-size:1.5rem;font-weight:900;color:#0f172a;">{{ $totalOutlets }}</div><div style="font-size:0.72rem;color:#64748b;font-weight:700;">Total Outlet</div></div>
    </div>
    <div style="background:white;border-radius:20px;padding:1.25rem;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,0.02);display:flex;align-items:center;gap:1rem;">
        <div style="width:3rem;height:3rem;border-radius:14px;background:#ecfdf5;display:flex;align-items:center;justify-content:center;color:#059669;">
            <svg style="width:1.5rem;height:1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        <div><div style="font-size:1.5rem;font-weight:900;color:#0f172a;">{{ $withGps }}</div><div style="font-size:0.72rem;color:#64748b;font-weight:700;">Terverifikasi GPS</div></div>
    </div>
    <div style="background:white;border-radius:20px;padding:1.25rem;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,0.02);display:flex;align-items:center;gap:1rem;">
        <div style="width:3rem;height:3rem;border-radius:14px;background:#fef3c7;display:flex;align-items:center;justify-content:center;color:#d97706;">
            <svg style="width:1.5rem;height:1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 002 2h1.5A2.5 2.5 0 0019 9.5V8a2 2 0 00-2-2h-1a2 2 0 01-2-2v-.935M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z" />
            </svg>
        </div>
        <div><div style="font-size:1.5rem;font-weight:900;color:#0f172a;">{{ $globalGps }}</div><div style="font-size:0.72rem;color:#64748b;font-weight:700;">Absen Global</div></div>
    </div>
    <div style="background:white;border-radius:20px;padding:1.25rem;border:1px solid #f1f5f9;box-shadow:0 2px 8px rgba(0,0,0,0.02);display:flex;align-items:center;gap:1rem;">
        <div style="width:3rem;height:3rem;border-radius:14px;background:#dcfce7;display:flex;align-items:center;justify-content:center;color:#16a34a;">
            <svg style="width:1.5rem;height:1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div><div style="font-size:1.5rem;font-weight:900;color:#0f172a;">{{ $activeCount }}</div><div style="font-size:0.72rem;color:#64748b;font-weight:700;">Outlet Aktif</div></div>
    </div>
</div>

{{-- Filters --}}
<div style="background:white;border-radius:20px;padding:1.25rem 1.5rem;margin-bottom:1.5rem;border:1px solid #f1f5f9;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
    <div style="position:relative;flex:1;min-width:260px;">
        <span style="position:absolute;left:0.9rem;top:50%;transform:translateY(-50%);color:#94a3b8;display:flex;align-items:center;">
            <svg style="width:1rem;height:1rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </span>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode atau nama outlet..."
               style="width:100%;border:1px solid #e2e8f0;border-radius:12px;padding:0.6rem 1rem 0.6rem 2.5rem;font-size:0.82rem;font-weight:600;color:#334155;outline:none;background:#f8fafc;box-sizing:border-box;"
               onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'">
    </div>
    <select wire:model.live="filterStatus" style="border:1px solid #e2e8f0;border-radius:12px;padding:0.6rem 1.25rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;">
        <option value="">Semua Status</option>
        <option value="active">Aktif</option>
        <option value="inactive">Non-Aktif</option>
        <option value="under_construction">Konstruksi</option>
    </select>
</div>

{{-- Table --}}
<div style="background:white;border-radius:24px;border:1px solid #f1f5f9;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.02);">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:0.8rem;">
            <thead>
                <tr style="background:#f8fafc;border-bottom:1px solid #f1f5f9;">
                    <th style="padding:0.9rem 1.25rem;text-align:left;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;white-space:nowrap;">Kode</th>
                    <th style="padding:0.9rem 1rem;text-align:left;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Nama Outlet</th>
                    <th style="padding:0.9rem 1rem;text-align:left;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Wilayah</th>
                    <th style="padding:0.9rem 1rem;text-align:left;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Koordinat GPS</th>
                    <th style="padding:0.9rem 1rem;text-align:center;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Radius</th>
                    <th style="padding:0.9rem 1rem;text-align:left;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Status Absensi</th>
                    <th style="padding:0.9rem 1rem;text-align:center;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Status</th>
                    <th style="padding:0.9rem 1rem;text-align:center;font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($outlets as $outlet)
                <tr style="border-bottom:1px solid #f8fafc;transition:background 0.1s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                    <td style="padding:1rem 1.25rem;">
                        <span style="font-family:monospace;font-size:0.72rem;font-weight:900;background:#eff6ff;color:#2563eb;padding:0.2rem 0.6rem;border-radius:8px;border:1px solid #dbeafe;">{{ $outlet->code }}</span>
                    </td>
                    <td style="padding:1rem;">
                        <div style="font-weight:800;color:#0f172a;font-size:0.82rem;">{{ $outlet->name }}</div>
                        @if($outlet->address)
                        <div style="font-size:0.7rem;color:#94a3b8;font-weight:500;margin-top:0.15rem;display:flex;align-items:center;gap:0.25rem;">
                            <svg style="width:0.8rem;height:0.8rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                            {{ Str::limit($outlet->address, 45) }}
                        </div>
                        @endif
                    </td>
                    <td style="padding:1rem;">
                        <span style="font-weight:700;color:#475569;">{{ $outlet->category ?: '-' }}</span>
                    </td>
                    <td style="padding:1rem;">
                        @if($outlet->coord_lat && $outlet->coord_long)
                            <div style="font-size:0.72rem;font-weight:700;color:#0f172a;font-family:monospace;">
                                {{ number_format($outlet->coord_lat, 6) }}, {{ number_format($outlet->coord_long, 6) }}
                            </div>
                            <a href="https://www.google.com/maps?q={{ $outlet->coord_lat }},{{ $outlet->coord_long }}" target="_blank"
                               style="font-size:0.65rem;color:#2563eb;text-decoration:none;font-weight:700;display:inline-flex;align-items:center;gap:0.2rem;margin-top:0.2rem;">
                                🗺️ Buka Maps ↗
                            </a>
                        @else
                            <span style="font-size:0.72rem;color:#94a3b8;font-weight:600;font-style:italic;">Belum diset</span>
                        @endif
                    </td>
                    <td style="padding:1rem;text-align:center;">
                        <span style="font-size:0.78rem;font-weight:900;color:#0f172a;">
                            {{ $outlet->radius_check ?? 100 }} <span style="font-size:0.65rem;color:#64748b;font-weight:600;">meter</span>
                        </span>
                    </td>
                    <td style="padding:1rem;">
                        @if($outlet->coord_lat && $outlet->coord_long)
                            <span style="background:#dcfce7;color:#15803d;font-size:0.65rem;font-weight:800;padding:0.25rem 0.65rem;border-radius:8px;border:1px solid #bbf7d0;white-space:nowrap;display:inline-flex;align-items:center;gap:0.25rem;">
                                <svg style="width:0.7rem;height:0.7rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                </svg>
                                Radius {{ $outlet->radius_check ?? 100 }}m
                            </span>
                        @else
                            <span style="background:#fef3c7;color:#92400e;font-size:0.65rem;font-weight:800;padding:0.25rem 0.65rem;border-radius:8px;border:1px solid #fde68a;white-space:nowrap;display:inline-flex;align-items:center;gap:0.25rem;">
                                <svg style="width:0.7rem;height:0.7rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                </svg>
                                Global (Bebas)
                            </span>
                        @endif
                    </td>
                    <td style="padding:1rem;text-align:center;">
                        @php
                            $sc = match($outlet->status) {
                                'active' => ['background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;', 'Aktif'],
                                'inactive' => ['background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;', 'Non-Aktif'],
                                default => ['background:#fef3c7;color:#92400e;border:1px solid #fde68a;', 'Konstruksi'],
                            };
                        @endphp
                        <span style="font-size:0.65rem;font-weight:800;padding:0.25rem 0.65rem;border-radius:8px;white-space:nowrap;{{ $sc[0] }}">{{ $sc[1] }}</span>
                    </td>
                    <td style="padding:1rem;text-align:center;">
                        <div style="display:inline-flex;gap:0.35rem;justify-content:center;align-items:center;">
                            <button wire:click="openDetail({{ $outlet->id }})"
                                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.4rem 0.75rem;border-radius:10px;font-size:0.72rem;font-weight:800;cursor:pointer;transition:all 0.15s;"
                                    onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                                Lihat
                            </button>
                            @if(auth()->user()->hasAccess('mgmt_outlets', 'edit'))
                            <button wire:click="openEdit({{ $outlet->id }})"
                                    style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;padding:0.4rem 0.75rem;border-radius:10px;font-size:0.72rem;font-weight:800;cursor:pointer;transition:all 0.15s;"
                                    onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='#eff6ff'">
                                Edit
                            </button>
                            @endif
                            @if(auth()->user()->hasAccess('mgmt_outlets', 'full'))
                            <button wire:click="confirmDelete({{ $outlet->id }})"
                                    style="background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;padding:0.4rem 0.75rem;border-radius:10px;font-size:0.72rem;font-weight:800;cursor:pointer;transition:all 0.15s;"
                                    onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
                                Hapus
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center;padding:4rem;color:#94a3b8;">
                        <div style="font-size:1.5rem;font-weight:700;color:#cbd5e1;margin-bottom:0.5rem;">🏪</div>
                        <div style="font-weight:800;margin-top:0.5rem;">Tidak ada outlet ditemukan</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:1rem 1.5rem;border-top:1px solid #f1f5f9;">
        {{ $outlets->links() }}
    </div>
</div>

{{-- ===== MODAL TAMBAH / EDIT ===== --}}
@if($showModal)
<div style="position:fixed;inset:0;z-index:99998;display:flex;align-items:center;justify-content:center;padding:1.5rem 1rem;overflow-y:auto;">
    <div wire:click="closeModal" style="position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(6px);"></div>

    <div style="position:relative;background:white;border-radius:24px;box-shadow:0 20px 40px rgba(0,0,0,0.2);z-index:99999;width:100%;max-width:580px;max-height:calc(100vh - 3rem);overflow-y:auto;margin:auto;">

        {{-- Header --}}
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:{{ $editMode ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'linear-gradient(135deg,#3b82f6,#6366f1)' }};border-radius:24px 24px 0 0;z-index:10;">
            <div>
                <div style="font-size:1rem;font-weight:900;color:white;">{{ $editMode ? 'Edit Outlet' : 'Tambah Outlet Baru' }}</div>
                <div style="font-size:0.72rem;color:rgba(255,255,255,0.75);font-weight:600;margin-top:0.1rem;">{{ $editMode ? 'Perbarui informasi dan koordinat GPS outlet' : 'Isi data lengkap outlet baru' }}</div>
            </div>
            <button wire:click="closeModal" style="background:rgba(255,255,255,0.2);border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-size:0.9rem;color:white;display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0;">✕</button>
        </div>

        <div style="padding:1.5rem;display:flex;flex-direction:column;gap:1.25rem;">

            {{-- Info Dasar --}}
            <div>
                <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Informasi Dasar</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Kode Outlet *</label>
                        <input wire:model="code" type="text" placeholder="TKCAB01" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:#f8fafc;font-family:monospace;"
                               onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'">
                        @error('code') <span style="color:#ef4444;font-size:0.65rem;font-weight:700;display:block;margin-top:0.25rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Wilayah (Kategori)</label>
                        <select wire:model="category" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:#f8fafc;cursor:pointer;">
                            <option value="">-- Pilih --</option>
                            <option value="MS-A">MS-A</option>
                            <option value="MS-B">MS-B</option>
                            <option value="MS-C">MS-C</option>
                        </select>
                    </div>
                    <div style="grid-column:span 2;">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Nama Outlet *</label>
                        <input wire:model="name" type="text" placeholder="MS - Nama Cabang" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:#f8fafc;"
                               onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'">
                        @error('name') <span style="color:#ef4444;font-size:0.65rem;font-weight:700;display:block;margin-top:0.25rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">PIC / Penanggung Jawab</label>
                        <input wire:model="pic_name" type="text" placeholder="Nama Manager" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;background:#f8fafc;"
                               onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">No. Telepon</label>
                        <input wire:model="phone_number" type="text" placeholder="08xxxxxxxxxx" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;background:#f8fafc;"
                               onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'">
                    </div>
                    <div style="grid-column:span 2;">
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Alamat Lengkap</label>
                        <textarea wire:model="address" rows="2" placeholder="Jl. Contoh No. 1, Desa, Kecamatan..." style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;background:#f8fafc;resize:vertical;"
                                  onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'"></textarea>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Status</label>
                        <select wire:model="status" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:#f8fafc;cursor:pointer;">
                            <option value="active">Aktif</option>
                            <option value="inactive">Non-Aktif</option>
                            <option value="under_construction">Dalam Konstruksi</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Target Bulanan (Rp)</label>
                        <input wire:model="target_monthly" type="number" placeholder="0" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;background:#f8fafc;"
                               onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#e2e8f0'">
                    </div>
                </div>
            </div>

            {{-- GPS Section --}}
            <div style="background:linear-gradient(135deg,#f0fdf4,#ecfdf5);border:1px solid #bbf7d0;border-radius:16px;padding:1.25rem;">
                <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.85rem;">
                    <svg style="width:1.1rem;height:1.1rem;color:#15803d;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <div style="font-size:0.72rem;font-weight:900;color:#14532d;text-transform:uppercase;letter-spacing:0.05em;">Koordinat GPS & Radius Absensi</div>
                </div>
                <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:0.65rem 0.9rem;margin-bottom:0.85rem;font-size:0.72rem;font-weight:600;color:#78350f;line-height:1.5;">
                    Penting: Jika diisi, karyawan hanya bisa absen dalam radius yang ditentukan dari titik ini. Jika dibiarkan kosong, absensi bebas dari lokasi mana saja (global).
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:0.75rem;">
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#14532d;margin-bottom:0.35rem;text-transform:uppercase;">Latitude (Lintang)</label>
                        <input wire:model="coord_lat" type="number" step="0.000001" placeholder="Contoh: -6.333851" style="width:100%;box-sizing:border-box;border:1px solid #6ee7b7;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:white;font-family:monospace;"
                               onfocus="this.style.borderColor='#10b981'" onblur="this.style.borderColor='#6ee7b7'">
                        @error('coord_lat') <span style="color:#ef4444;font-size:0.65rem;font-weight:700;display:block;margin-top:0.25rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#14532d;margin-bottom:0.35rem;text-transform:uppercase;">Longitude (Bujur)</label>
                        <input wire:model="coord_long" type="number" step="0.000001" placeholder="Contoh: 107.346695" style="width:100%;box-sizing:border-box;border:1px solid #6ee7b7;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:white;font-family:monospace;"
                               onfocus="this.style.borderColor='#10b981'" onblur="this.style.borderColor='#6ee7b7'">
                        @error('coord_long') <span style="color:#ef4444;font-size:0.65rem;font-weight:700;display:block;margin-top:0.25rem;">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#14532d;margin-bottom:0.35rem;text-transform:uppercase;">Radius Toleransi Absensi (Meter)</label>
                    <div style="display:flex;align-items:center;gap:0.75rem;">
                        <input wire:model="radius_check" type="number" min="10" max="2000" placeholder="100" style="width:120px;border:1px solid #6ee7b7;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:800;color:#0f172a;outline:none;background:white;font-family:monospace;"
                               onfocus="this.style.borderColor='#10b981'" onblur="this.style.borderColor='#6ee7b7'">
                        <span style="font-size:0.75rem;font-weight:700;color:#15803d;">meter dari titik koordinat outlet</span>
                    </div>
                    @error('radius_check') <span style="color:#ef4444;font-size:0.65rem;font-weight:700;display:block;margin-top:0.25rem;">{{ $message }}</span> @enderror
                </div>

                @if($coord_lat && $coord_long)
                <div style="margin-top:0.75rem;padding:0.65rem 0.9rem;background:white;border:1px solid #6ee7b7;border-radius:10px;font-size:0.72rem;color:#047857;font-weight:700;display:flex;align-items:center;gap:0.5rem;">
                    Preview koordinat:
                    <a href="https://www.google.com/maps?q={{ $coord_lat }},{{ $coord_long }}" target="_blank" style="color:#2563eb;text-decoration:none;font-weight:800;display:flex;align-items:center;gap:0.2rem;">
                        {{ $coord_lat }}, {{ $coord_long }} ↗ Buka Maps
                    </a>
                </div>
                @endif
            </div>

            {{-- Jam Operasional --}}
            <div>
                <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.75rem;">Jam Operasional</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Jam Buka</label>
                        <input wire:model="opening_time" type="time" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:#f8fafc;">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#64748b;margin-bottom:0.35rem;text-transform:uppercase;">Jam Tutup</label>
                        <input wire:model="closing_time" type="time" style="width:100%;box-sizing:border-box;border:1px solid #e2e8f0;border-radius:10px;padding:0.6rem 0.9rem;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;background:#f8fafc;">
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div style="display:flex;gap:0.75rem;padding-top:0.5rem;border-top:1px solid #f1f5f9;">
                <button wire:click="closeModal" style="flex:1;background:#f1f5f9;color:#64748b;border:none;border-radius:12px;padding:0.8rem;font-size:0.82rem;font-weight:800;cursor:pointer;transition:all 0.15s;"
                        onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">Batal</button>
                <button wire:click="save" wire:loading.attr="disabled"
                        style="flex:2;background:{{ $editMode ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'linear-gradient(135deg,#3b82f6,#6366f1)' }};color:white;border:none;border-radius:12px;padding:0.8rem;font-size:0.82rem;font-weight:900;cursor:pointer;transition:all 0.15s;box-shadow:0 4px 12px rgba(59,130,246,0.25);">
                    <span wire:loading.remove wire:target="save">{{ $editMode ? 'Simpan Perubahan' : 'Tambah Outlet' }}</span>
                    <span wire:loading wire:target="save">
                        <span style="display:flex;align-items:center;justify-content:center;gap:0.5rem;">
                            <span style="width:14px;height:14px;border:2px solid white;border-top-color:transparent;border-radius:50%;animation:spin 0.6s linear infinite;display:inline-block;"></span>
                            Menyimpan...
                        </span>
                    </span>
                </button>
            </div>

        </div>
    </div>
</div>
@endif

{{-- ===== MODAL DETAIL / LIHAT ===== --}}
@if($showDetailModal && $detailOutlet)
<div style="position:fixed;inset:0;z-index:99998;display:flex;align-items:center;justify-content:center;padding:1.5rem 1rem;overflow-y:auto;">
    <div wire:click="closeDetail" style="position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(6px);"></div>

    <div style="position:relative;background:white;border-radius:24px;box-shadow:0 20px 40px rgba(0,0,0,0.2);z-index:99999;width:100%;max-width:500px;overflow:hidden;margin:auto;">

        {{-- Header --}}
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,#1e293b,#334155);color:white;">
            <div>
                <div style="font-size:1rem;font-weight:900;">Detail Outlet</div>
                <div style="font-size:0.72rem;color:rgba(255,255,255,0.75);font-weight:600;margin-top:0.1rem;">Informasi lengkap kode {{ $detailOutlet->code }}</div>
            </div>
            <button wire:click="closeDetail" style="background:rgba(255,255,255,0.2);border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-size:0.9rem;color:white;display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0;">✕</button>
        </div>

        <div style="padding:1.5rem;display:flex;flex-direction:column;gap:1rem;">
            <div style="display:grid;grid-template-columns:1fr;gap:0.75rem;">
                <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                    <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Nama Outlet</div>
                    <div style="font-size:0.9rem;font-weight:900;color:#0f172a;margin-top:0.15rem;">{{ $detailOutlet->name }}</div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Kode Outlet</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;font-family:monospace;">{{ $detailOutlet->code }}</div>
                    </div>
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Wilayah (Kategori)</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detailOutlet->category ?: '-' }}</div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">PIC (Manager)</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detailOutlet->pic_name ?: '-' }}</div>
                    </div>
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">No. Telepon</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detailOutlet->phone_number ?: '-' }}</div>
                    </div>
                </div>

                <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                    <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Alamat Lengkap</div>
                    <div style="font-size:0.82rem;font-weight:600;color:#334155;margin-top:0.15rem;line-height:1.4;">{{ $detailOutlet->address ?: 'Tidak ada alamat lengkap' }}</div>
                </div>

                <div style="padding:0.75rem;background:#f0fdf4;border-radius:12px;border:1px solid #bbf7d0;">
                    <div style="font-size:0.65rem;font-weight:800;color:#15803d;text-transform:uppercase;">Koordinat GPS & Radius</div>
                    @if($detailOutlet->coord_lat && $detailOutlet->coord_long)
                        <div style="font-size:0.82rem;font-weight:800;color:#14532d;margin-top:0.15rem;font-family:monospace;">
                            {{ $detailOutlet->coord_lat }}, {{ $detailOutlet->coord_long }}
                        </div>
                        <div style="font-size:0.75rem;font-weight:700;color:#16a34a;margin-top:0.25rem;">
                            Radius: {{ $detailOutlet->radius_check ?? 100 }} meter
                        </div>
                        <div style="margin-top:0.5rem;">
                            <a href="https://www.google.com/maps?q={{ $detailOutlet->coord_lat }},{{ $detailOutlet->coord_long }}" target="_blank"
                               style="background:#16a34a;color:white;text-decoration:none;padding:0.35rem 0.75rem;border-radius:8px;font-size:0.7rem;font-weight:800;display:inline-flex;align-items:center;gap:0.25rem;">
                                Buka di Google Maps ↗
                            </a>
                        </div>
                    @else
                        <div style="font-size:0.82rem;font-weight:700;color:#78350f;margin-top:0.15rem;font-style:italic;">
                            Tidak dikonfigurasi (Karyawan bisa absen dari mana saja / Global)
                        </div>
                    @endif
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Jam Operasional</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">
                            {{ $detailOutlet->opening_time ?: '08:00' }} - {{ $detailOutlet->closing_time ?: '22:00' }}
                        </div>
                    </div>
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Target Bulanan</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">
                            Rp {{ number_format($detailOutlet->target_monthly ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Status Outlet</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">
                            {{ strtoupper($detailOutlet->status) }}
                        </div>
                    </div>
                    <div style="padding:0.75rem;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
                        <div style="font-size:0.65rem;font-weight:800;color:#94a3b8;text-transform:uppercase;">Jumlah Karyawan</div>
                        <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">
                            {{ $detailOutlet->employees()->count() }} Karyawan
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:flex;padding-top:0.5rem;border-top:1px solid #f1f5f9;">
                <button wire:click="closeDetail" style="flex:1;background:#f1f5f9;color:#64748b;border:none;border-radius:12px;padding:0.8rem;font-size:0.82rem;font-weight:800;cursor:pointer;transition:all 0.15s;"
                        onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endif

{{-- ===== MODAL KONFIRMASI HAPUS ===== --}}
@if($showDeleteModal)
<div style="position:fixed;inset:0;z-index:99998;display:flex;align-items:center;justify-content:center;padding:1.5rem 1rem;overflow-y:auto;">
    <div wire:click="$set('showDeleteModal', false)" style="position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(6px);"></div>

    <div style="position:relative;background:white;border-radius:24px;box-shadow:0 20px 40px rgba(0,0,0,0.2);z-index:99999;width:100%;max-width:400px;overflow:hidden;margin:auto;">
        <div style="padding:1.5rem;text-align:center;">
            <div style="width:3rem;height:3rem;border-radius:50%;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                <svg style="width:1.5rem;height:1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-4v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 0.5rem;">Hapus Outlet?</h3>
            <p style="font-size:0.8rem;color:#64748b;line-height:1.5;margin:0 0 1.5rem;">Apakah Anda yakin ingin menghapus outlet <strong>{{ $deletingName }}</strong>? Tindakan ini tidak dapat dibatalkan.</p>

            <div style="display:flex;gap:0.75rem;">
                <button wire:click="$set('showDeleteModal', false)"
                        style="flex:1;background:#f1f5f9;color:#64748b;border:none;border-radius:12px;padding:0.75rem;font-size:0.82rem;font-weight:800;cursor:pointer;transition:all 0.15s;"
                        onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">Batal</button>
                <button wire:click="delete"
                        style="flex:1;background:#dc2626;color:white;border:none;border-radius:12px;padding:0.75rem;font-size:0.82rem;font-weight:800;cursor:pointer;transition:all 0.15s;box-shadow:0 4px 12px rgba(220,38,38,0.2);"
                        onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">Hapus</button>
            </div>
        </div>
    </div>
</div>
@endif

<style>
@keyframes spin{to{transform:rotate(360deg)}}
</style>
</div>
