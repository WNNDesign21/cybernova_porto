@if(count($previewData) > 0)
<div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden;">
    <div style="padding: 1rem 1.5rem; border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
        <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;">Data Preview (Top 50 Rows)</h3>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.8rem;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b;">
                    @if(isset($previewData[0][3]) && $previewData[0][3] === 'IPOS_DETAIL')
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Kode Sales</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Nama Sales</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Kode Item</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Nama Item</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Jenis</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Merek</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700; text-align: right;">Qty</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700; text-align: right;">Total Harga (Rp)</th>
                    @else
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Sales</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Cabang</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Item</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700;">Kategori</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700; text-align: right;">Qty</th>
                        <th style="padding: 0.75rem 1.5rem; font-weight: 700; text-align: right;">Nilai (Rp)</th>
                        @if(isset($previewData[0][7]))
                            <th style="padding: 0.75rem 1.5rem; font-weight: 700; text-align: right;">Laba (Rp)</th>
                        @endif
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($previewData as $row)
                    @if(count($row) >= 7 && !empty($row[0]))
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        @if(isset($row[3]) && $row[3] === 'IPOS_DETAIL')
                            <td style="padding: 0.75rem 1.5rem; font-weight: 600; color: #64748b;">{{ $row[0] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; font-weight: 700; color: #1e293b;">{{ $row[1] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; color: #475569;">{{ $row[9] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; color: #475569;">{{ $row[2] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; color: #64748b;">{{ $row[4] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; color: #64748b;">{{ $row[8] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 700;">{{ $row[5] ?? 0 }}</td>
                            <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 700; color: #0f172a;">{{ number_format((float)($row[6] ?? 0), 0, ',', '.') }}</td>
                        @else
                            <td style="padding: 0.75rem 1.5rem;">
                                <div style="font-weight: 700; color: #1e293b;">{{ $row[1] ?? '-' }}</div>
                                <div style="font-size: 0.7rem; color: #94a3b8;">{{ $row[0] ?? '-' }}</div>
                            </td>
                            <td style="padding: 0.75rem 1.5rem; color: #475569; font-weight: 600;">
                                {{ $row[8] ?? '-' }}
                            </td>
                            <td style="padding: 0.75rem 1.5rem; font-weight: 500; color: #475569;">{{ $row[2] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; color: #64748b;">{{ $row[4] ?? '-' }}</td>
                            <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 700;">{{ $row[5] ?? 0 }}</td>
                            <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 700; color: #0f172a;">{{ number_format((float)($row[6] ?? 0), 0, ',', '.') }}</td>
                            @if(isset($row[7]))
                                <td style="padding: 0.75rem 1.5rem; text-align: right; font-weight: 700; color: #10b981;">{{ number_format((float)($row[7] ?? 0), 0, ',', '.') }}</td>
                            @endif
                        @endif
                    </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
