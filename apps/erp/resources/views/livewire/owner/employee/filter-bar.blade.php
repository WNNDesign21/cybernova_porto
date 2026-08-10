    {{-- Filters --}}
    <div class="bg-white border border-slate-100 rounded-2xl shadow-sm p-3 mb-5 flex flex-wrap items-center gap-2">
        {{-- Search Input --}}
        <div class="relative w-full sm:w-56">
            <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <input wire:model.live="search" type="text" placeholder="Cari nama, kode..."
                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 pl-9 pr-3 py-1.5 rounded-xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
        </div>

        {{-- Outlet --}}
        <select wire:model.live="filterOutlet" class="w-full sm:w-36 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="">Semua Outlet</option>
            @foreach($outlets as $outlet)
                <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
            @endforeach
        </select>

        {{-- Status Aktif --}}
        <select wire:model.live="filterStatus" class="w-full sm:w-32 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="">Status Aktif</option>
            <option value="1">Aktif</option>
            <option value="0">Non-Aktif</option>
        </select>

        {{-- Jabatan --}}
        <select wire:model.live="filterPosition" class="w-full sm:w-32 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="">Semua Jabatan</option>
            @foreach($positions as $pos)
                <option value="{{ $pos->id }}">{{ $pos->title }}</option>
            @endforeach
        </select>

        {{-- Status Kontrak --}}
        <select wire:model.live="filterContractStatus" class="w-full sm:w-36 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="">Status Kontrak</option>
            <option value="expired">⛔ Kontrak Habis</option>
            <option value="soon">⚠️ Habis ≤30 Hari</option>
            <option value="active">✅ Kontrak Aktif</option>
            <option value="none">— Tetap</option>
        </select>

        {{-- Status Kepegawaian --}}
        <select wire:model.live="filterEmploymentStatus" class="w-full sm:w-36 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="">Status Kerja</option>
            <option value="permanent">Tetap</option>
            <option value="contract">Kontrak</option>
            <option value="probation">Probasi</option>
        </select>

        {{-- Hari Kerja --}}
        <select wire:model.live="filterWorkingDays" class="w-full sm:w-32 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="">Hari Kerja</option>
            <option value="22">22 Hari</option>
            <option value="26">26 Hari</option>
            <option value="28">28 Hari</option>
        </select>

        {{-- Per Page --}}
        <select wire:model.live="perPage" class="w-full sm:w-32 bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 outline-none cursor-pointer">
            <option value="25">25 Data</option>
            <option value="50">50 Data</option>
            <option value="100">100 Data</option>
            <option value="500">500 Data</option>
        </select>
    </div>
