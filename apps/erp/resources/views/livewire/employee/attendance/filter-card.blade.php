    <!-- Filters Card -->
    <div class="bg-white rounded-3xl border border-slate-100 p-4 shadow-sm shadow-slate-100/30">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Bulan</label>
                <select wire:model.live="month" class="w-full bg-slate-50 border border-slate-200 focus:border-slate-300 focus:bg-white focus:ring-4 focus:ring-slate-100/50 px-3 py-2 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer transition-all">
                    <option value="1">Januari</option>
                    <option value="2">Februari</option>
                    <option value="3">Maret</option>
                    <option value="4">April</option>
                    <option value="5">Mei</option>
                    <option value="6">Juni</option>
                    <option value="7">Juli</option>
                    <option value="8">Agustus</option>
                    <option value="9">September</option>
                    <option value="10">Oktober</option>
                    <option value="11">November</option>
                    <option value="12">Desember</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Tahun</label>
                <select wire:model.live="year" class="w-full bg-slate-50 border border-slate-200 focus:border-slate-300 focus:bg-white focus:ring-4 focus:ring-slate-100/50 px-3 py-2 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer transition-all">
                    @for($y = \Carbon\Carbon::now()->year; $y >= \Carbon\Carbon::now()->year - 2; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Status Kehadiran</label>
                <select wire:model.live="status" class="w-full bg-slate-50 border border-slate-200 focus:border-slate-300 focus:bg-white focus:ring-4 focus:ring-slate-100/50 px-3 py-2 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer transition-all">
                    <option value="">Semua</option>
                    <option value="present">Hadir</option>
                    <option value="sick">Sakit</option>
                    <option value="leave">Izin / Cuti</option>
                    <option value="forgot">Lupa Absen</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Status Persetujuan</label>
                <select wire:model.live="approvalStatus" class="w-full bg-slate-50 border border-slate-200 focus:border-slate-300 focus:bg-white focus:ring-4 focus:ring-slate-100/50 px-3 py-2 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer transition-all">
                    <option value="">Semua</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>
        </div>
    </div>
