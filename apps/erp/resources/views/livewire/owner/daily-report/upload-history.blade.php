<div style="margin-top: 3rem; background: white; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; padding: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
            <svg style="width: 1.5rem; height: 1.5rem; color: #3b82f6;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            Riwayat Upload
        </h3>

        @if(!empty($selectedReports))
            <button wire:click="deleteSelected" 
                    wire:confirm="PERINGATAN: Anda yakin ingin membatalkan (rollback) {{ count($selectedReports) }} laporan terpilih?\n\nSemua data rincian sales dan grafik akumulasi untuk tanggal-tanggal tersebut akan dihapus secara permanen!" 
                    style="background: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; padding: 0.5rem 1rem; border-radius: 8px; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 0.25rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#fecaca'; this.style.borderColor='#f87171'" 
                    onmouseout="this.style.background='#fee2e2'; this.style.borderColor='#fca5a5'">
                <svg style="width: 1.05rem; height: 1.05rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                Rollback Terpilih ({{ count($selectedReports) }})
            </button>
        @endif
    </div>

    @php
        $groupedHistory = $this->uploadHistory->groupBy(function($history) {
            return \Carbon\Carbon::parse($history->date)->format('Y-m');
        });
    @endphp

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        @forelse($groupedHistory as $monthKey => $historyList)
            @php
                $isExpanded = in_array($monthKey, $this->expandedMonths);
                $totalMonthQty = $historyList->sum('total_qty');
                $totalMonthLaba = $historyList->sum('total_laba');
                $totalMonthOmset = $historyList->sum('total_amount');
                $totalFiles = $historyList->count();
                $monthName = \Carbon\Carbon::parse($monthKey . '-01')->translatedFormat('F Y');
            @endphp
 
            <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <!-- Month Header (Click to Toggle) -->
                <div wire:click="toggleMonth('{{ $monthKey }}')" 
                     style="background: #f8fafc; padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center; cursor: pointer; transition: all 0.2s;" 
                     onmouseover="this.style.background='#f1f5f9'" 
                     onmouseout="this.style.background='#f8fafc'">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <!-- Chevron Icon -->
                        <svg style="width: 1.25rem; height: 1.25rem; color: #64748b; transform: {{ $isExpanded ? 'rotate(90deg)' : 'rotate(0deg)' }}; transition: transform 0.2s;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path>
                        </svg>
                        <div>
                            <span style="font-weight: 800; font-size: 1rem; color: #0f172a;">{{ $monthName }}</span>
                            <span style="margin-left: 0.75rem; background: #e2e8f0; color: #475569; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">
                                {{ $totalFiles }} Upload
                            </span>
                        </div>
                    </div>
                    <div style="display: flex; gap: 1.5rem; font-size: 0.85rem; font-weight: 700;">
                        <div style="text-align: right;">
                            <span style="color: #64748b; font-size: 0.75rem; display: block; font-weight: 600; text-transform: uppercase;">Total Qty</span>
                            <span style="color: #0f172a;">{{ number_format($totalMonthQty, 0, ',', '.') }}</span>
                        </div>
                        <div style="text-align: right;">
                            <span style="color: #64748b; font-size: 0.75rem; display: block; font-weight: 600; text-transform: uppercase;">Total Omset</span>
                            <span style="color: #3b82f6;">Rp {{ number_format($totalMonthOmset, 0, ',', '.') }}</span>
                        </div>
                        <div style="text-align: right;">
                            <span style="color: #64748b; font-size: 0.75rem; display: block; font-weight: 600; text-transform: uppercase;">Total Laba</span>
                            <span style="color: #10b981;">Rp {{ number_format($totalMonthLaba, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
 
                <!-- Collapsible Content -->
                @if($isExpanded)
                    <div style="border-top: 1px solid #e2e8f0; overflow-x: auto; background: white;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                            <thead>
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b;">
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800; text-align: center; width: 45px;">
                                        <input type="checkbox" onchange="
                                            let ids = [@foreach($historyList as $h)'{{ $h->id }}',@endforeach];
                                            let checked = this.checked;
                                            ids.forEach(id => {
                                                let el = document.getElementById('report-check-' + id);
                                                if (el) el.checked = checked;
                                            });
                                            @this.set('selectedReports', checked ? ids : []);
                                        " style="width: 1rem; height: 1rem; cursor: pointer; border-radius: 4px; border: 1px solid #cbd5e1;">
                                    </th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800;">Tanggal Laporan</th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800;">File Excel</th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800; text-align: right;">Total Qty</th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800; text-align: right;">Total Omset</th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800; text-align: right;">Total Laba</th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800;">Waktu Upload</th>
                                    <th style="padding: 0.75rem 1.5rem; font-weight: 800; text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($historyList as $history)
                                    <tr style="border-bottom: 1px solid #f1f5f9; @if($this->selectedReportId === $history->id) background: #f8fafc; @endif">
                                        <td style="padding: 0.75rem 1.5rem; text-align: center;">
                                            <input type="checkbox" 
                                                   id="report-check-{{ $history->id }}"
                                                   wire:model.live="selectedReports" 
                                                   value="{{ $history->id }}" 
                                                   style="width: 1rem; height: 1rem; cursor: pointer; border-radius: 4px; border: 1px solid #cbd5e1;">
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; font-weight: 800; color: #1e293b;">
                                            <button wire:click="selectReport({{ $history->id }})" 
                                                    type="button"
                                                    style="background: none; border: none; padding: 0; color: #3b82f6; font-weight: 800; text-decoration: underline; cursor: pointer; text-align: left; transition: color 0.2s;"
                                                    onmouseover="this.style.color='#1d4ed8'"
                                                    onmouseout="this.style.color='#3b82f6'">
                                                {{ \Carbon\Carbon::parse($history->date)->format('d F Y') }}
                                            </button>
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; color: #64748b; font-family: monospace;">
                                            {{ $history->filename }}
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 800; color: #3b82f6;">
                                            {{ number_format($history->total_qty, 0, ',', '.') }}
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 800; color: #0f172a;">
                                            {{ number_format($history->total_amount ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 800; color: #10b981;">
                                            {{ number_format($history->total_laba ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; color: #64748b; font-size: 0.75rem; font-weight: 600;">
                                            {{ $history->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td style="padding: 0.75rem 1.5rem; text-align: center;">
                                            <button wire:click="deleteReport({{ $history->id }})" 
                                                    wire:confirm="AWAS: Anda yakin ingin membatalkan (rollback) laporan POS tanggal {{ \Carbon\Carbon::parse($history->date)->format('d F Y') }}?\n\nSemua data rincian sales dan grafik akumulasi untuk tanggal tersebut akan dihapus secara permanen!" 
                                                    style="background: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; padding: 0.35rem 0.75rem; border-radius: 6px; font-weight: 800; font-size: 0.75rem; cursor: pointer; transition: all 0.2s;" 
                                                    onmouseover="this.style.background='#fecaca'; this.style.borderColor='#f87171'" 
                                                    onmouseout="this.style.background='#fee2e2'; this.style.borderColor='#fca5a5'">
                                                Rollback
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @empty
            <div style="padding: 2.5rem; border: 1px dashed #cbd5e1; border-radius: 12px; text-align: center; color: #94a3b8; font-style: italic; font-weight: 600;">
                Belum ada riwayat upload laporan dari POS.
            </div>
        @endforelse
    </div>
</div>
