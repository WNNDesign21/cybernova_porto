<div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); margin-bottom: 2rem;">
    <!-- Title and Action -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9;">
        <div>
            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                <svg style="width: 1.5rem; height: 1.5rem; color: #3b82f6;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                </svg>
                Impor Massal Berkas Excel
            </h3>
            <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #64748b;">
                Mengimpor bertahap untuk menghindari timeout. Anda dapat mengubah tanggal masing-masing file secara manual jika hasil deteksi otomatis kurang tepat.
            </p>
        </div>
        
        <button wire:click="$set('isBulkMode', false)" 
                @if($isBulkProcessing) disabled style="opacity: 0.5; cursor: not-allowed;" @endif
                style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569; padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 0.25rem; transition: all 0.2s;" 
                onmouseover="this.style.background='#e2e8f0'" 
                onmouseout="this.style.background='#f1f5f9'">
            <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Kembali
        </button>
    </div>

    <!-- Progress Indicator -->
    @if($isBulkProcessing)
        @php
            $total = count($importQueue);
            $completed = $currentQueueIndex;
            $percent = $total > 0 ? round(($completed / $total) * 100) : 0;
        @endphp
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; font-size: 0.85rem; font-weight: 700; color: #0f172a;">
                <span>Memproses file ke-{{ $completed + 1 }} dari {{ $total }}</span>
                <span>{{ $percent }}% Selesai</span>
            </div>
            <!-- Progress Bar Outer -->
            <div style="width: 100%; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                <!-- Progress Bar Inner -->
                <div style="width: {{ $percent }}%; height: 100%; background: #3b82f6; border-radius: 4px; transition: width 0.3s ease;"></div>
            </div>
        </div>
    @endif

    <!-- Queue Table -->
    <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: white; margin-bottom: 1.5rem;">
        <div style="max-height: 400px; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                <thead style="position: sticky; top: 0; background: #f8fafc; z-index: 10; box-shadow: 0 1px 0 #e2e8f0;">
                    <tr style="color: #64748b;">
                        <th style="padding: 0.75rem 1rem; font-weight: 800; width: 50px; text-align: center;">No</th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800;">Nama Berkas</th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; width: 160px;">Tanggal Laporan</th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; width: 120px; text-align: center;">Status</th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800;">Keterangan / Error</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($importQueue as $idx => $item)
                        <tr style="border-bottom: 1px solid #f1f5f9; @if($currentQueueIndex === $idx && $isBulkProcessing) background: #eff6ff; @endif">
                            <td style="padding: 0.75rem 1rem; text-align: center; color: #64748b; font-weight: 700;">
                                {{ $idx + 1 }}
                            </td>
                            <td style="padding: 0.75rem 1rem; color: #1e293b; font-family: monospace;">
                                {{ $item['filename'] }}
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                <!-- Manual Date Picker Override -->
                                <input type="date" 
                                       wire:model="importQueue.{{ $idx }}.date" 
                                       @if($isBulkProcessing) disabled @endif
                                       style="width: 100%; padding: 0.35rem 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; outline: none; transition: border-color 0.2s;"
                                       onfocus="this.style.borderColor='#3b82f6'"
                                       onblur="this.style.borderColor='#cbd5e1'">
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: center;">
                                @if($item['status'] === 'pending')
                                    <span style="background: #f1f5f9; color: #475569; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">
                                        Mengantre
                                    </span>
                                @elseif($item['status'] === 'processing')
                                    <span style="background: #eff6ff; color: #2563eb; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;">
                                        <svg class="animate-spin" style="width: 0.75rem; height: 0.75rem;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        Memproses
                                    </span>
                                @elseif($item['status'] === 'success')
                                    <span style="background: #ecfdf5; color: #16a34a; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">
                                        Sukses
                                    </span>
                                @elseif($item['status'] === 'failed')
                                    <span style="background: #fef2f2; color: #dc2626; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">
                                        Gagal
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.8rem;">
                                @if($item['status'] === 'failed')
                                    <span style="color: #dc2626; font-weight: 600;">{{ $item['error'] }}</span>
                                @elseif($item['status'] === 'success')
                                    <span style="color: #16a34a; font-weight: 600;">Berhasil disimpan</span>
                                @else
                                    <span style="color: #94a3b8; font-style: italic;">Menunggu giliran...</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Start Action Button -->
    @if(!$isBulkProcessing)
        <div style="display: flex; justify-content: flex-end;">
            <button wire:click="startBulkImport" 
                    style="background: #10b981; border: 1px solid #059669; color: white; padding: 0.65rem 1.5rem; border-radius: 8px; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; transition: all 0.2s;"
                    onmouseover="this.style.background='#059669'"
                    onmouseout="this.style.background='#10b981'">
                <svg style="width: 1.1rem; height: 1.1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                </svg>
                Mulai Impor Massal ({{ count($importQueue) }} Berkas)
            </button>
        </div>
    @endif
</div>
