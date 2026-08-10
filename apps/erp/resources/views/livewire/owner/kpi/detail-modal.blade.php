{{-- Section 2: Rincian Harian Karyawan Modal --}}
@if($showModal && $selectedEmp)
    <div class="fixed inset-0 z-50 flex items-start sm:items-center justify-center bg-slate-900/40 backdrop-blur-md p-4 overflow-y-auto animate-fade-in">
        <div class="fixed inset-0" wire:click="closeModal"></div>
        
        {{-- Modal Box --}}
        <div class="relative bg-white rounded-[30px] w-full max-w-[1200px] max-h-[90vh] sm:max-h-[85vh] flex flex-col overflow-hidden shadow-2xl border border-slate-100 my-auto animate-scale-up z-10">
            
            {{-- Modal Header --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 sm:p-6 border-b border-slate-100 bg-slate-50 flex-shrink-0">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    @php
                        $selectedPhotoUrl = $selectedEmp->user->profile_photo_path 
                            ? \Storage::url($selectedEmp->user->profile_photo_path) 
                            : 'https://ui-avatars.com/api/?name=' . urlencode($selectedEmp->user->name) . '&background=e0e7ff&color=4338ca&bold=true';
                    @endphp
                    <img src="{{ $selectedPhotoUrl }}" alt="{{ $selectedEmp->user->name }}" style="width: 3.25rem; height: 3.25rem; border-radius: 14px; object-fit: cover; border: 3px solid white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div>
                        <span style="background: #fff7ed; color: #c2410c; font-size: 0.65rem; font-weight: 900; padding: 0.15rem 0.5rem; border-radius: 6px; text-transform: uppercase; border: 1px solid #ffedd5;">Rincian Harian</span>
                        <h3 style="font-size: 1.25rem; font-weight: 900; margin: 0.15rem 0 0 0; color: #0f172a; tracking-tight: -0.02em;">{{ $selectedEmp->user->name }}</h3>
                        <div style="font-size: 0.75rem; color: #64748b; font-weight: 600; margin-top: 0.1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span>ID: <strong>{{ $selectedEmp->employee_code }}</strong></span>
                            <span>•</span>
                            <span>Jabatan: <strong>{{ $selectedEmp->position->title ?? '-' }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                    <div style="text-align: right; background: #faf5ff; border: 1px solid #f3e8ff; padding: 0.4rem 1rem; border-radius: 12px;">
                        <span style="font-size: 0.6rem; font-weight: 800; color: #7c3aed; uppercase; tracking: 0.05em; display: block;">Tipe Evaluasi</span>
                        <strong style="font-size: 0.8rem; color: #0f172a; text-transform: uppercase;">{{ str_replace('_', ' ', $targetType) }}</strong>
                    </div>

                    <button wire:click="closeModal" 
                            style="background: #ef4444; color: white; border: none; width: 2.25rem; height: 2.25rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: 700; cursor: pointer; transition: all 0.2s;"
                            onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'">
                        &times;
                    </button>
                </div>
            </div>

            {{-- Modal Body (Scrollable Table) --}}
            <div style="flex: 1; overflow-y: auto; padding: 2rem;">
                <div style="overflow-x: auto; border-radius: 16px; border: 1px solid #f8fafc;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
                        <thead                            <tr style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                                <th style="padding: 1rem 1.25rem;">Hari, Tanggal</th>
                                <th style="padding: 1rem 1.25rem; width: 200px;">Cabang Jaga (Manual)</th>
                                <th style="padding: 1rem 1.25rem; text-align: center;" class="hidden md:table-cell">Jumlah Penjaga</th>
                                {{-- Qty Columns --}}
                                <th style="padding: 1rem 1.25rem; text-align: right;" class="hidden lg:table-cell">Target Qty</th>
                                <th style="padding: 1rem 1.25rem; text-align: right;" class="hidden lg:table-cell">Realisasi Qty</th>
                                <th style="padding: 1rem 1.25rem; text-align: center;" class="hidden lg:table-cell">Capai Qty (%)</th>
                                {{-- Nominal Columns --}}
                                <th style="padding: 1rem 1.25rem; text-align: right;" class="hidden sm:table-cell">Nominal KPI</th>
                                <th style="padding: 1rem 1.25rem; text-align: right;">Penjualan</th>
                                <th style="padding: 1rem 1.25rem; text-align: center;">Capai (%)</th>
                                <th style="padding: 1rem 1.25rem; text-align: right;" class="hidden sm:table-cell">Hasil</th>
                                <th style="padding: 1rem 1.25rem; text-align: center;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody style="font-weight: 600; color: #475569;">
                            @foreach($dailyData as $row)
                                @php
                                    $isToday = $row['date'] === now()->format('Y-m-d');
                                    $dayOfWeek = \Carbon\Carbon::parse($row['date'])->dayOfWeek;
                                    $isWeekend = ($dayOfWeek === \Carbon\Carbon::SATURDAY || $dayOfWeek === \Carbon\Carbon::SUNDAY);
                                @endphp
                                <tr style="border-bottom: 1px solid #f8fafc; transition: background 0.1s; {{ $isToday ? 'background: #f0fdf4;' : ($isWeekend ? 'background: #fafafa;' : '') }}"
                                    class="hover-row"
                                    wire:key="daily-row-{{ $row['date'] }}">
                                    <td style="padding: 0.85rem 1.25rem;">
                                        <div style="font-weight: 800; color: #0f172a;">{{ $row['day_name'] }}</div>
                                        <div style="font-size: 0.7rem; color: #94a3b8; font-weight: 700; margin-top: 0.15rem;">{{ \Carbon\Carbon::parse($row['date'])->translatedFormat('d M Y') }}</div>
                                    </td>
                                    
                                    {{-- Cabang Jaga (Tampilan Badge Read-Only untuk Semua Jabatan) --}}
                                    <td style="padding: 0.85rem 1.25rem;">
                                        @if(!empty($row['backup_branches']))
                                            {{-- Memiliki multi-cabang / cabang terdeteksi per transaksi --}}
                                            <div style="display: flex; flex-direction: column; gap: 0.3rem;">
                                                @foreach($row['backup_branches'] as $branch)
                                                    <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 0.3rem 0.55rem; width: fit-content;">
                                                        <span style="background: #0284c7; color: white; font-size: 0.6rem; font-weight: 900; padding: 0.15rem 0.4rem; border-radius: 5px; white-space: nowrap;">
                                                            {{ $branch['outlet_code'] }}
                                                        </span>
                                                        @if($branch['show_amount'] ?? false)
                                                            <span style="font-size: 0.68rem; font-weight: 800; color: #0369a1; white-space: nowrap;">
                                                                Rp {{ number_format($branch['total_amount'], 0, ',', '.') }}
                                                            </span>
                                                            <span style="font-size: 0.62rem; color: #64748b; font-weight: 700;">
                                                                ({{ $branch['total_qty'] }} pcs)
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif($row['is_backup_toko'] ?? false)
                                            {{-- Backup Toko tapi tidak ada data Otomax hari itu --}}
                                            <span style="font-size: 0.72rem; font-weight: 700; color: #94a3b8; font-style: italic;">
                                                Tidak ada data backup
                                            </span>
                                        @else
                                            @php
                                                $selectedOt = $outlets->firstWhere('id', $row['outlet_id']);
                                            @endphp
                                            @if($selectedOt)
                                                <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 0.35rem 0.65rem;">
                                                    <span style="background: #0284c7; color: white; font-size: 0.65rem; font-weight: 900; padding: 0.2rem 0.5rem; border-radius: 6px; white-space: nowrap;">
                                                        {{ $selectedOt->code }}
                                                    </span>
                                                </div>
                                            @else
                                                <span style="font-size: 0.72rem; font-weight: 700; color: #94a3b8; font-style: italic;">
                                                    -- Libur / Off --
                                                </span>
                                            @endif
                                        @endif
                                    </td>


                                    {{-- Jumlah Penjaga --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: center; font-weight: 800; color: #0f172a;" class="hidden md:table-cell">
                                        @if($row['outlet_id'] && $row['guards_count'] > 0)
                                            <button type="button" wire:click="showGuardsList('{{ $row['date'] }}', {{ $row['outlet_id'] }})"
                                                    style="background: #f8fafc; padding: 0.35rem 0.6rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.75rem; font-weight: 800; color: #3b82f6; cursor: pointer; transition: all 0.2s;"
                                                    onmouseover="this.style.background='#eff6ff'; this.style.borderColor='#bfdbfe';" 
                                                    onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                                                {{ $row['guards_count'] }} Orang 👁️
                                            </button>
                                        @else
                                            <span style="background: #f1f5f9; padding: 0.25rem 0.5rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                                                {{ $row['guards_count'] }} Orang
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Qty Cells --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #475569;" class="hidden lg:table-cell">
                                        {{ $row['outlet_id'] && $row['kpi_qty'] > 0 ? number_format($row['kpi_qty'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #0f172a;" class="hidden lg:table-cell">
                                        {{ $row['outlet_id'] && $row['sales_qty'] > 0 ? number_format($row['sales_qty'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td style="padding: 0.85rem 1.25rem; text-align: center;" class="hidden lg:table-cell">
                                        @if($row['outlet_id'] && $row['kpi_qty'] > 0)
                                            <span style="font-weight: 800; color: {{ $row['ach_qty_pct'] >= 100 ? '#10b981' : ($row['ach_qty_pct'] >= 75 ? '#f59e0b' : '#ef4444') }}">
                                                {{ number_format($row['ach_qty_pct'], 1, ',', '.') }}%
                                            </span>
                                        @else
                                            <span style="color: #94a3b8;">-</span>
                                        @endif
                                    </td>

                                    {{-- Nominal KPI (Target) --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #475569;" class="hidden sm:table-cell">
                                        @if($row['outlet_id'])
                                            Rp {{ number_format($row['kpi_nominal'], 0, ',', '.') }}
                                        @else
                                            <span style="color: #94a3b8;">Rp 0</span>
                                        @endif
                                    </td>

                                    {{-- Penghasilan Penjualan (Aktual) --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800; color: #0f172a;">
                                        Rp {{ number_format($row['sales_amount'], 0, ',', '.') }}
                                    </td>

                                    {{-- Pencapaian (%) --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: center;">
                                        @if($row['outlet_id'])
                                            <span style="font-weight: 800; color: {{ $row['ach_pct'] >= 100 ? '#10b981' : ($row['ach_pct'] >= 75 ? '#f59e0b' : '#ef4444') }}">
                                                {{ number_format($row['ach_pct'], 1, ',', '.') }}%
                                            </span>
                                        @else
                                            <span style="color: #94a3b8;">-</span>
                                        @endif
                                    </td>

                                    {{-- Hasil --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: right; font-weight: 800;" class="hidden sm:table-cell">
                                        @if($row['outlet_id'])
                                            @if($row['diff'] >= 0)
                                                <span style="color: #059669;">+Rp {{ number_format($row['diff'], 0, ',', '.') }}</span>
                                            @else
                                                <span style="color: #dc2626;">-Rp {{ number_format(abs($row['diff']), 0, ',', '.') }}</span>
                                            @endif
                                        @else
                                            <span style="color: #94a3b8;">-</span>
                                        @endif
                                    </td>

                                    {{-- Keterangan --}}
                                    <td style="padding: 0.85rem 1.25rem; text-align: center;">
                                        @if($row['outlet_id'])
                                            @if($row['diff'] >= 0)
                                                <span style="background: #d1fae5; color: #065f46; font-size: 0.65rem; font-weight: 900; padding: 0.25rem 0.5rem; border-radius: 6px; border: 1px solid #a7f3d0; text-transform: uppercase;">
                                                    Mencapai KPI
                                                </span>
                                            @else
                                                <span style="background: #ffe4e6; color: #991b1b; font-size: 0.65rem; font-weight: 900; padding: 0.25rem 0.5rem; border-radius: 6px; border: 1px solid #fecdd3; text-transform: uppercase;">
                                                    Kurang KPI
                                                </span>
                                            @endif
                                        @else
                                            <span style="background: #f1f5f9; color: #64748b; font-size: 0.65rem; font-weight: 900; padding: 0.25rem 0.5rem; border-radius: 6px; text-transform: uppercase;">
                                                OFF
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="p-4 sm:p-6 border-t border-slate-100 flex justify-end bg-slate-50 flex-shrink-0">
                <button wire:click="closeModal" 
                        style="background: #0f172a; color: white; border: none; padding: 0.6rem 1.5rem; border-radius: 12px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s;"
                        onmouseover="this.style.background='#1e293b'" onmouseout="this.style.background='#0f172a'">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
