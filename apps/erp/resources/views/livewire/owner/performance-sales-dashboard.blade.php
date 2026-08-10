<div style="background-color: #f8fafc; min-height: 100vh; padding: 1.5rem; color: #1e293b;">
    <!-- Header Section -->
    <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.25rem;">
                <div style="background: #eff6ff; padding: 0.5rem; border-radius: 10px; color: #2563eb; display: flex; align-items: center;">
                    <svg style="width: 1.5rem; height: 1.5rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
                <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.025em;">Performance Sales Karyawan</h1>
            </div>
            <p style="margin: 0; font-size: 0.875rem; color: #64748b;">Pantau pencapaian omset & kuantitas penjualan harian/bulanan seluruh karyawan (IPOS & Otomax).</p>
        </div>

        <button wire:click="resetFilters" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #475569; padding: 0.5rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 0.4rem; transition: background 0.2s;" onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
            <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Reset Filter
        </button>
    </div>

    <!-- Filter Bar -->
    <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: end;">
            <!-- Periode Bulan -->
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Bulan</label>
                <select wire:model.live="month" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none; background: white;">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Periode Tahun -->
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Tahun</label>
                <select wire:model.live="year" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none; background: white;">
                    @foreach(range(date('Y') - 2, date('Y')) as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Cabang Penjualan -->
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Cabang Penjualan</label>
                <select wire:model.live="outlet_id" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none; background: white;">
                    <option value="all">-- Semua Cabang Penjualan --</option>
                    @foreach($outlets as $ot)
                        <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Cabang Penempatan Utama -->
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Cabang Penempatan</label>
                <select wire:model.live="placement_outlet_id" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none; background: white;">
                    <option value="all">-- Semua Penempatan --</option>
                    @foreach($outlets as $ot)
                        <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Jabatan -->
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Jabatan Karyawan</label>
                <select wire:model.live="position_id" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none; background: white;">
                    <option value="all">-- Semua Jabatan --</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Sumber Transaksi -->
            <div>
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Sumber Data</label>
                <select wire:model.live="source_type" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none; background: white;">
                    <option value="all">Semua (IPOS + Otomax)</option>
                    <option value="ipos">Hanya IPOS</option>
                    <option value="otomax">Hanya Otomax</option>
                </select>
            </div>

            <!-- Search -->
            <div style="grid-column: span 2;">
                <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 0.4rem;">Cari Karyawan</label>
                <div style="position: relative;">
                    <span style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #64748b;">
                        <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </span>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama karyawan atau kode sales..." style="width: 100%; padding: 0.55rem 0.75rem 0.55rem 2.2rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; color: #0f172a; outline: none;">
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
            <!-- Card 1: Total Omset -->
        <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">Total Omset Sales</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: #2563eb; letter-spacing: -0.02em;">
                Rp {{ number_format($summary['total_omset'], 0, ',', '.') }}
            </div>
            <span style="font-size: 0.75rem; color: #94a3b8; display: block; margin-top: 0.25rem;">Periode {{ \Carbon\Carbon::create()->month((int) $month)->translatedFormat('F') }} {{ $year }}</span>
        </div>

        <!-- Card 2: Total Qty -->
        <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">Total Barang Terjual (Qty)</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
                {{ number_format($summary['total_qty'], 0, ',', '.') }} <span style="font-size: 0.875rem; font-weight: 600; color: #64748b;">Pcs/Trx</span>
            </div>
            <span style="font-size: 0.75rem; color: #94a3b8; display: block; margin-top: 0.25rem;">IPOS & Otomax Combined</span>
        </div>

        <!-- Card 3: Active Employees -->
        <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">Karyawan Aktif Penjualan</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: #10b981; letter-spacing: -0.02em;">
                {{ $summary['active_employees'] }} <span style="font-size: 0.875rem; font-weight: 600; color: #64748b;">Orang</span>
            </div>
            <span style="font-size: 0.75rem; color: #94a3b8; display: block; margin-top: 0.25rem;">Memiliki minimal 1 transaksi</span>
        </div>

        <!-- Card 4: Avg Omset per Karyawan -->
        <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
            <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.4rem;">Rata-rata Omset / Karyawan</span>
            <div style="font-size: 1.5rem; font-weight: 800; color: #6366f1; letter-spacing: -0.02em;">
                Rp {{ number_format($summary['avg_omset'], 0, ',', '.') }}
            </div>
            <span style="font-size: 0.75rem; color: #94a3b8; display: block; margin-top: 0.25rem;">Per Karyawan Aktif</span>
        </div>
    </div>

    <!-- Leaderboard / Top 3 Sales -->
    @if(count($topPerformers) > 0)
    <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
        <h3 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.5rem;">
            <svg style="width: 1.25rem; height: 1.25rem; color: #eab308;" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
            </svg>
            Top 3 Performance Sales Bulanan
        </h3>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            @foreach($topPerformers as $idx => $performer)
                @php
                    $rankColor = $idx == 0 ? '#fef3c7' : ($idx == 1 ? '#f1f5f9' : '#ffedd5');
                    $rankBadgeColor = $idx == 0 ? '#d97706' : ($idx == 1 ? '#64748b' : '#c2410c');
                    $rankTitle = $idx == 0 ? 'JUARA 1' : ($idx == 1 ? 'JUARA 2' : 'JUARA 3');
                    $emp = $performer['employee'];
                    $empName = $emp->user ? $emp->user->name : ($emp->employee_code ?: 'Karyawan');
                    $photoPath = $emp->user && $emp->user->profile_photo_path ? asset('storage/' . $emp->user->profile_photo_path) : null;
                @endphp
                <div style="background: #fafafa; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.25rem; display: flex; align-items: center; gap: 1rem; position: relative;">
                    <div style="position: absolute; top: 0.75rem; right: 0.75rem; background: {{ $rankColor }}; color: {{ $rankBadgeColor }}; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 800;">
                        {{ $rankTitle }}
                    </div>

                    <div style="width: 52px; height: 52px; border-radius: 50%; overflow: hidden; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #475569; font-size: 1.1rem; flex-shrink: 0; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.08);">
                        @if($photoPath)
                            <img src="{{ $photoPath }}" alt="{{ $empName }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            {{ strtoupper(substr($empName, 0, 2)) }}
                        @endif
                    </div>

                    <div>
                        <h4 style="margin: 0; font-size: 1rem; font-weight: 800; color: #0f172a;">{{ $empName }}</h4>
                        <span style="font-size: 0.75rem; color: #64748b; font-weight: 600; display: block;">
                            {{ $emp->employee_code ?: '-' }} &bull; {{ $emp->position ? $emp->position->title : '-' }}
                        </span>
                        <div style="margin-top: 0.5rem; display: flex; gap: 1rem;">
                            <div>
                                <span style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; display: block;">Omset</span>
                                <span style="font-size: 0.9rem; font-weight: 800; color: #2563eb;">Rp {{ number_format($performer['total_omset'], 0, ',', '.') }}</span>
                            </div>
                            <div style="border-left: 1px solid #e2e8f0; padding-left: 0.75rem;">
                                <span style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; display: block;">Total Qty</span>
                                <span style="font-size: 0.9rem; font-weight: 800; color: #0f172a;">{{ number_format($performer['total_qty'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Data Table -->
    <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); overflow: hidden;">
        <div style="padding: 1.25rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <h3 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">Rincian Performance Seluruh Karyawan</h3>
            
            <!-- Sort dropdown -->
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span style="font-size: 0.8rem; font-weight: 600; color: #64748b;">Urutkan:</span>
                <select wire:model.live="sort_by" style="padding: 0.4rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.8rem; color: #0f172a; outline: none; background: white;">
                    <option value="omset_desc">Omset Tertinggi</option>
                    <option value="omset_asc">Omset Terendah</option>
                    <option value="qty_desc">Qty Tertinggi</option>
                    <option value="qty_asc">Qty Terendah</option>
                    <option value="name_asc">Nama A - Z</option>
                </select>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                <thead>
                    <tr style="background: #f8fafc; color: #475569; font-weight: 800; border-bottom: 1px solid #e2e8f0;">
                        <th style="padding: 0.9rem 1rem;">Kode / Karyawan</th>
                        <th style="padding: 0.9rem 1rem;">Jabatan</th>
                        <th style="padding: 0.9rem 1rem;">Penempatan Utama</th>
                        <th style="padding: 0.9rem 1rem;">Cabang Penjualan (Kontribusi)</th>
                        <th style="padding: 0.9rem 1rem; text-align: right;">Penjualan IPOS</th>
                        <th style="padding: 0.9rem 1rem; text-align: right;">Penjualan Otomax</th>
                        <th style="padding: 0.9rem 1rem; text-align: right;">Total Qty</th>
                        <th style="padding: 0.9rem 1rem; text-align: right;">Total Omset</th>
                        <th style="padding: 0.9rem 1rem; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($performanceData as $row)
                        @php 
                            $emp = $row['employee'];
                            $empName = $emp->user ? $emp->user->name : ($emp->employee_code ?: 'Karyawan');
                            $photoPath = $emp->user && $emp->user->profile_photo_path ? asset('storage/' . $emp->user->profile_photo_path) : null;
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f5f9;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                            <td style="padding: 0.9rem 1rem;">
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; overflow: hidden; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #475569; font-size: 0.85rem; flex-shrink: 0; border: 1px solid #cbd5e1;">
                                        @if($photoPath)
                                            <img src="{{ $photoPath }}" alt="{{ $empName }}" style="width: 100%; height: 100%; object-fit: cover;">
                                        @else
                                            {{ strtoupper(substr($empName, 0, 2)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <span style="font-weight: 800; color: #0f172a; display: block;">{{ $empName }}</span>
                                        <span style="font-size: 0.75rem; color: #64748b; font-family: monospace; font-weight: 600;">Kode: {{ $emp->employee_code ?: '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 0.9rem 1rem; color: #475569; font-weight: 600;">
                                {{ $emp->position ? $emp->position->title : '-' }}
                            </td>
                            <td style="padding: 0.9rem 1rem; color: #64748b;">
                                <span style="background: #f1f5f9; color: #334155; padding: 0.25rem 0.6rem; border-radius: 6px; font-weight: 700; font-size: 0.75rem;">
                                    {{ $emp->outlet ? $emp->outlet->name : 'OFFICE' }}
                                </span>
                            </td>
                            <td style="padding: 0.9rem 1rem;">
                                @if(!empty($row['sales_outlets']))
                                    @foreach($row['sales_outlets'] as $soLabel)
                                        <span style="background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-size: 0.72rem; font-weight: 700; border-radius: 6px; padding: 0.2rem 0.55rem; display: inline-block; margin: 0.1rem;">
                                            {{ $soLabel }}
                                        </span>
                                    @endforeach
                                @else
                                    <span style="color: #94a3b8; font-style: italic; font-size: 0.75rem;">Tidak ada transaksi</span>
                                @endif
                            </td>
                            <td style="padding: 0.9rem 1rem; text-align: right;">
                                <span style="font-weight: 700; color: #0f172a; display: block;">Rp {{ number_format($row['ipos_omset'], 0, ',', '.') }}</span>
                                <span style="font-size: 0.75rem; color: #64748b;">{{ number_format($row['ipos_qty'], 0, ',', '.') }} Pcs</span>
                            </td>
                            <td style="padding: 0.9rem 1rem; text-align: right;">
                                <span style="font-weight: 700; color: #0f172a; display: block;">Rp {{ number_format($row['otomax_omset'], 0, ',', '.') }}</span>
                                <span style="font-size: 0.75rem; color: #64748b;">{{ number_format($row['otomax_qty'], 0, ',', '.') }} Trx</span>
                            </td>
                            <td style="padding: 0.9rem 1rem; text-align: right; font-weight: 800; color: #0f172a;">
                                {{ number_format($row['total_qty'], 0, ',', '.') }}
                            </td>
                            <td style="padding: 0.9rem 1rem; text-align: right; font-weight: 800; color: #2563eb; font-size: 0.95rem;">
                                Rp {{ number_format($row['total_omset'], 0, ',', '.') }}
                            </td>
                            <td style="padding: 0.9rem 1rem; text-align: center;">
                                <button wire:click="openDetailModal({{ $emp->id }})" style="background: #eff6ff; border: 1px solid #bfdbfe; color: #2563eb; padding: 0.35rem 0.75rem; border-radius: 6px; font-weight: 700; font-size: 0.75rem; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='#dbeafe'" onmouseout="this.style.background='#eff6ff'">
                                    Detail Rincian
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding: 3rem; text-align: center; color: #94a3b8; font-style: italic;">
                                Tidak ada data performance sales karyawan untuk filter periode / kriteria ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($performanceData->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid #f1f5f9;">
                {{ $performanceData->links() }}
            </div>
        @endif
    </div>

    <!-- DETAIL MODAL -->
    @if($showDetailModal && $selectedEmployee)
    @php
        $modalEmpName = $selectedEmployee->user ? $selectedEmployee->user->name : ($selectedEmployee->employee_code ?: 'Karyawan');
        $modalPhotoPath = $selectedEmployee->user && $selectedEmployee->user->profile_photo_path ? asset('storage/' . $selectedEmployee->user->profile_photo_path) : null;
    @endphp
    <div style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1.5rem;">
        <div style="background: white; border-radius: 20px; width: 100%; max-width: 900px; max-height: 90vh; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
            
            <!-- Modal Header -->
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 46px; height: 46px; border-radius: 50%; overflow: hidden; background: #2563eb; color: white; font-weight: 800; display: flex; align-items: center; justify-content: center; font-size: 1rem; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        @if($modalPhotoPath)
                            <img src="{{ $modalPhotoPath }}" alt="{{ $modalEmpName }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            {{ strtoupper(substr($modalEmpName, 0, 2)) }}
                        @endif
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">{{ $modalEmpName }}</h3>
                        <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">
                            Kode: {{ $selectedEmployee->employee_code ?: '-' }} &bull; {{ $selectedEmployee->position ? $selectedEmployee->position->title : '-' }}
                        </span>
                    </div>
                </div>

                <button wire:click="closeDetailModal" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #64748b; padding: 0.4rem 0.75rem; border-radius: 8px; font-weight: 700; font-size: 0.8rem; cursor: pointer;">
                    Tutup &#215;
                </button>
            </div>

            <!-- Modal Tab Navigation -->
            <div style="padding: 0 1.5rem; border-bottom: 1px solid #e2e8f0; background: white; display: flex; gap: 1.5rem;">
                <button wire:click="$set('detailActiveTab', 'daily')" style="padding: 0.8rem 0; border: none; background: transparent; font-weight: 700; font-size: 0.85rem; cursor: pointer; border-bottom: 2px solid {{ $detailActiveTab === 'daily' ? '#2563eb' : 'transparent' }}; color: {{ $detailActiveTab === 'daily' ? '#2563eb' : '#64748b' }};">
                    Rincian Harian & Cabang
                </button>
                <button wire:click="$set('detailActiveTab', 'category')" style="padding: 0.8rem 0; border: none; background: transparent; font-weight: 700; font-size: 0.85rem; cursor: pointer; border-bottom: 2px solid {{ $detailActiveTab === 'category' ? '#2563eb' : 'transparent' }}; color: {{ $detailActiveTab === 'category' ? '#2563eb' : '#64748b' }};">
                    Breakdown Kategori Produk
                </button>
            </div>

            <!-- Modal Content Body -->
            <div style="padding: 1.5rem; overflow-y: auto; flex: 1;">
                @if($detailActiveTab === 'daily')
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                        <thead>
                            <tr style="background: #f8fafc; color: #475569; font-weight: 800; border-bottom: 1px solid #e2e8f0;">
                                <th style="padding: 0.75rem 1rem;">Tanggal</th>
                                <th style="padding: 0.75rem 1rem;">Cabang Penjualan</th>
                                <th style="padding: 0.75rem 1rem; text-align: right;">Qty IPOS</th>
                                <th style="padding: 0.75rem 1rem; text-align: right;">Omset IPOS</th>
                                <th style="padding: 0.75rem 1rem; text-align: right;">Trx Otomax</th>
                                <th style="padding: 0.75rem 1rem; text-align: right;">Omset Otomax</th>
                                <th style="padding: 0.75rem 1rem; text-align: right;">Total Omset</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($selectedEmployeeDailyStats as $stat)
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0f172a;">
                                        {{ \Carbon\Carbon::parse($stat['date'])->translatedFormat('d M Y') }}
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        @foreach($stat['outlets'] as $otName)
                                            <span style="background: #eff6ff; color: #1e40af; padding: 0.15rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 700; display: inline-block; margin: 0.1rem;">
                                                {{ $otName }}
                                            </span>
                                        @endforeach
                                    </td>
                                    <td style="padding: 0.75rem 1rem; text-align: right; color: #475569;">{{ number_format($stat['ipos_qty'], 0, ',', '.') }}</td>
                                    <td style="padding: 0.75rem 1rem; text-align: right; color: #475569;">Rp {{ number_format($stat['ipos_omset'], 0, ',', '.') }}</td>
                                    <td style="padding: 0.75rem 1rem; text-align: right; color: #475569;">{{ number_format($stat['otomax_qty'], 0, ',', '.') }}</td>
                                    <td style="padding: 0.75rem 1rem; text-align: right; color: #475569;">Rp {{ number_format($stat['otomax_omset'], 0, ',', '.') }}</td>
                                    <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 800; color: #2563eb;">
                                        Rp {{ number_format($stat['total_omset'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="padding: 2rem; text-align: center; color: #94a3b8; font-style: italic;">
                                        Tidak ada catatan rincian transaksi harian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                @elseif($detailActiveTab === 'category')
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                        @forelse($selectedEmployeeCategories as $cat)
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem;">
                                <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.25rem;">
                                    {{ $cat['category'] }}
                                </span>
                                <div style="font-size: 1.15rem; font-weight: 800; color: #2563eb;">
                                    Rp {{ number_format($cat['omset'], 0, ',', '.') }}
                                </div>
                                <span style="font-size: 0.8rem; color: #475569; font-weight: 600; display: block; margin-top: 0.2rem;">
                                    Total {{ number_format($cat['qty'], 0, ',', '.') }} Pcs/Item
                                </span>
                            </div>
                        @empty
                            <div style="grid-column: span 3; text-align: center; color: #94a3b8; padding: 2rem;">
                                Tidak ada data rincian kategori produk.
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>

            <!-- Modal Footer -->
            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #f1f5f9; text-align: right;">
                <button wire:click="closeDetailModal" style="background: #2563eb; color: white; border: none; padding: 0.5rem 1.25rem; border-radius: 8px; font-weight: 700; font-size: 0.85rem; cursor: pointer;">
                    Selesai
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
