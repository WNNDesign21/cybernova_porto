<div class="space-y-6">
    <!-- Top Filter & Upload Card -->
    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Upload Laba Lain Lain</h3>
                <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Unggah data excel laba tambahan di luar operasional utama bulanan.</p>
            </div>
            
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black text-slate-400 uppercase">Periode:</span>
                    <select wire:model.live="selectedMonth" class="bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                    <select wire:model.live="selectedYear" class="bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                        @for($y = now()->year - 2; $y <= now()->year + 1; $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left Side: Dropzone -->
            <div class="lg:col-span-5 flex flex-col justify-center">
                <!-- Download Template Button -->
                <div class="flex justify-end mb-2">
                    <button wire:click="downloadTemplate" class="text-[10px] text-blue-600 hover:text-blue-800 font-extrabold flex items-center gap-1 bg-transparent border-none cursor-pointer outline-none">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Unduh Template Format Standard</span>
                    </button>
                </div>
                <div class="relative border-2 border-dashed border-slate-200 rounded-2xl p-6 hover:border-blue-500 transition-colors bg-slate-50/50 flex flex-col items-center justify-center text-center">
                    <input type="file" wire:model="reportFile" id="reportFile" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" accept=".xlsx,.xls">
                    
                    <div class="space-y-2">
                        <div class="mx-auto w-12 h-12 bg-white rounded-2xl flex items-center justify-center shadow-sm border border-slate-100 text-slate-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        </div>
                        <div class="text-xs font-black text-slate-700">Pilih File Laba Lain-Lain</div>
                        <p class="text-[9px] text-slate-400 font-semibold">Format XLSX / XLS (Maks. 10MB)</p>
                    </div>

                    @if($reportFile)
                        <div class="mt-4 p-2 bg-emerald-50 border border-emerald-100 rounded-xl flex items-center gap-2 text-left">
                            <svg class="w-4 h-4 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="text-[9px] font-black text-emerald-700 truncate max-w-[200px]">{{ $reportFile->getClientOriginalName() }}</span>
                        </div>
                    @endif
                </div>

                @if($previewData)
                    <button wire:click="saveReport" class="mt-4 w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs py-3 rounded-2xl shadow-md shadow-blue-600/10 transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        Simpan Laporan Laba Tambahan
                    </button>
                @endif
            </div>

            <!-- Right Side: Status Alerts & Tips -->
            <div class="lg:col-span-7 space-y-4">
                @if (session()->has('error'))
                    <div class="p-4 bg-rose-50 border border-rose-100 rounded-2xl flex gap-3">
                        <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <h4 class="text-xs font-black text-rose-800">Gagal Mengimpor</h4>
                            <p class="text-[10px] text-rose-600 font-semibold mt-0.5">{{ session('error') }}</p>
                        </div>
                    </div>
                @endif

                @if (session()->has('success'))
                    <div class="p-4 bg-emerald-50 border border-emerald-100 rounded-2xl flex gap-3">
                        <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <h4 class="text-xs font-black text-emerald-800">Berhasil Disimpan</h4>
                            <p class="text-[10px] text-emerald-600 font-semibold mt-0.5">{{ session('success') }}</p>
                        </div>
                    </div>
                @endif

                <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-widest mb-2">Panduan Import Laba Lain-Lain</h4>
                    <ul class="space-y-1.5 text-[10px] font-bold text-slate-500 list-disc list-inside">
                        <li>Gunakan file excel template bulanan (kategori laba di luar IPOS, Otomax, dan Tarik Tunai).</li>
                        <li>Sistem mendeteksi kolom berdasarkan baris pertama (yang berisi tanggal awal bulan serial Excel).</li>
                        <li>Pastikan Anda memilih bulan yang sesuai pada dropdown sebelum mengunggah file.</li>
                        <li>Kolom 1 harus berisi nama jenis tambahan (kategori), dan Kolom 2 berisi departemen / outlet (DEP).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview Table -->
    @if($previewData)
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Pratinjau Data Unggahan</h3>
                <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Tampilan data sementara sebelum disimpan secara permanen.</p>
            </div>
            <span class="bg-blue-50 text-blue-600 px-3 py-1 rounded-xl text-[10px] font-black uppercase">{{ count($previewData) }} Baris Terdeteksi</span>
        </div>
        <div class="overflow-x-auto max-h-[300px]">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 sticky top-0">
                        <th class="py-3 px-6">Jenis Laba Lain-Lain</th>
                        <th class="py-3 px-6">Departemen / DEP</th>
                        <th class="py-3 px-6 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                    @foreach($previewData as $idx => $row)
                    <tr>
                        <td class="py-3 px-6 font-bold text-slate-800">{{ $row['category'] }}</td>
                        <td class="py-3 px-6">
                            <span class="bg-slate-100 text-slate-600 px-2.5 py-0.5 rounded-lg text-[9px] font-black font-mono">{{ $row['department'] }}</span>
                        </td>
                        <td class="py-3 px-6 text-right text-emerald-600 font-black">
                            Rp {{ number_format($row['amount'], 2, ',', '.') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Historical Details Table -->
    @if($selectedHistoryDate)
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Detail Laba Lain: {{ \Carbon\Carbon::parse($selectedHistoryDate)->isoFormat('MMMM YYYY') }}</h3>
                <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Rincian data transaksi untuk periode yang Anda pilih.</p>
            </div>
            <button wire:click="closeDetails" class="bg-slate-100 hover:bg-slate-200 border-none text-slate-600 hover:text-slate-800 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase cursor-pointer transition-colors outline-none flex items-center gap-1">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>Tutup Rincian</span>
            </button>
        </div>
        <div class="overflow-x-auto max-h-[400px]">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 sticky top-0 z-10">
                        <th class="py-3 px-6">Kategori / Jenis Laba</th>
                        <th class="py-3 px-6">Departemen / DEP</th>
                        <th class="py-3 px-6 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                    @forelse($historyDetails as $row)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-3 px-6 font-bold text-slate-800">{{ $row['category'] }}</td>
                        <td class="py-3 px-6">
                            <span class="bg-slate-100 text-slate-600 px-2.5 py-0.5 rounded-lg text-[9px] font-black font-mono">{{ $row['department'] }}</span>
                        </td>
                        <td class="py-3 px-6 text-right text-emerald-600 font-black font-mono">
                            Rp {{ number_format($row['amount'], 2, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="py-12 text-center text-slate-450 font-bold">
                            Tidak ada data untuk periode ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- History Upload Table -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Riwayat Unggahan Bulanan</h3>
            <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Daftar laporan laba lain-lain yang telah aktif di database.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3 px-6">Bulan Laporan</th>
                        <th class="py-3 px-6">Nama File Sumber</th>
                        <th class="py-3 px-6 text-right">Total Transaksi</th>
                        <th class="py-3 px-6 text-right">Total Nominal</th>
                        <th class="py-3 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                    @forelse($historyIncomes as $hist)
                    <tr class="{{ $selectedHistoryDate === $hist->date ? 'bg-blue-50/20' : '' }} hover:bg-slate-55/20 transition-colors">
                        <td class="py-4 px-6">
                            <button type="button" wire:click="showDetails('{{ $hist->date }}')" 
                                    class="bg-transparent border-none text-blue-600 hover:text-blue-800 font-black text-xs text-left cursor-pointer outline-none hover:underline">
                                {{ \Carbon\Carbon::parse($hist->date)->isoFormat('MMMM YYYY') }}
                            </button>
                        </td>
                        <td class="py-4 px-6 font-mono text-[10px] text-slate-500">
                            {{ $hist->import_filename ?? 'Input Manual/Lainnya' }}
                        </td>
                        <td class="py-4 px-6 text-right font-bold text-slate-850">
                            {{ $hist->total_rows }} Kategori
                        </td>
                        <td class="py-4 px-6 text-right font-black text-emerald-600">
                            Rp {{ number_format($hist->total_amount, 2, ',', '.') }}
                        </td>
                        <td class="py-4 px-6 text-center">
                            <button wire:click="deletePeriod('{{ $hist->date }}')" 
                                    wire:confirm="Apakah Anda yakin ingin menghapus data Laba Lain-Lain periode ini?" 
                                    class="bg-transparent border-none text-rose-500 hover:text-rose-700 cursor-pointer font-black text-[10px] uppercase outline-none hover:underline">
                                Hapus
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-12 text-slate-450 font-bold">
                            Belum ada laporan bulanan yang diunggah.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
