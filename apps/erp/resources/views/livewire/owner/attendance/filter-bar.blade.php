{{-- Filters & Search Section --}}
<div class="filter-container" style="padding:1.5rem;border-bottom:1px solid #f1f5f9;background:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
    {{-- Search Input --}}
    <div class="search-wrapper" style="position:relative;flex:1;min-width:280px;max-width:350px;">
        <span style="position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:1.1rem;">🔍</span>
        <input type="text" wire:model.live.debounce.300ms="searchTerm" placeholder="Cari nama karyawan..."
               style="width:100%;border:1px solid #e2e8f0;border-radius:14px;padding:0.65rem 1rem 0.65rem 2.75rem;font-size:0.82rem;font-weight:600;color:#334155;outline:none;background:#f8fafc;transition:all 0.15s;"
               onfocus="this.style.border='1px solid #3b82f6';this.style.background='white';this.style.boxShadow='0 0 0 4px rgba(59,130,246,0.1)'"
               onblur="this.style.border='1px solid #e2e8f0';this.style.background='#f8fafc';this.style.boxShadow='none'">
    </div>

    {{-- Dropdowns Group --}}
    <div class="dropdowns-group" style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;justify-content:flex-end;flex:1;">
        {{-- Month/Year Filter --}}
        <div class="month-year-group" style="display:flex;gap:0.25rem;align-items:center;flex-shrink:0;">
            <select wire:model.live="filterMonth" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.6rem 1rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;">
                @foreach(range(1,12) as $m)
                    <option value="{{ $m }}">{{ \Carbon\Carbon::create(null,$m,1)->translatedFormat('F') }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterYear" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.6rem 1rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;">
                @foreach(range(\Carbon\Carbon::now()->year-2,\Carbon\Carbon::now()->year+1) as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>

        {{-- Department Filter --}}
        <select wire:model.live="filterDepartment" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.6rem 1rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;flex-shrink:0;">
            <option value="">All Departments</option>
            @foreach($departments as $dept)
                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
            @endforeach
        </select>

        {{-- Dropdown Jenis Pengajuan Absen --}}
        <select wire:model.live="filterStatus" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.6rem 1rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;flex-shrink:0;">
            <option value="">Semua Jenis Pengajuan</option>
            <option value="present">👔 Hadir</option>
            <option value="forgot">⚠️ Lupa Absen</option>
            <option value="sick">🤒 Sakit</option>
            <option value="leave">✈️ Izin/Cuti</option>
            <option value="dayoff">🏖️ Libur</option>
        </select>

        {{-- Dropdown Jenis Shift --}}
        <select wire:model.live="filterShift" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.6rem 1rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;flex-shrink:0;max-width:200px;">
            <option value="">Semua Shift</option>
            @foreach($shifts as $sh)
                <option value="{{ $sh->shift_name }}">{{ $sh->shift_name }}</option>
            @endforeach
        </select>

        {{-- Date Range Filter --}}
        <div class="date-range" style="display:flex;gap:0.25rem;align-items:center;flex-shrink:0;">
            <input type="date" wire:model.live="filterFromDate" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.5rem 0.75rem;font-size:0.82rem;color:#334155;outline:none;background:#f8fafc;font-weight:600;">
            <span style="font-size:0.75rem;font-weight:700;color:#64748b;">s/d</span>
            <input type="date" wire:model.live="filterToDate" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.5rem 0.75rem;font-size:0.82rem;color:#334155;outline:none;background:#f8fafc;font-weight:600;">
        </div>

        {{-- Dropdown Data Per Halaman --}}
        <select wire:model.live="perPage" style="border:1px solid #e2e8f0;border-radius:14px;padding:0.6rem 1rem;font-size:0.82rem;font-weight:700;color:#334155;outline:none;background:#f8fafc;cursor:pointer;flex-shrink:0;">
            <option value="50">50 Data</option>
            <option value="100">100 Data</option>
            <option value="200">200 Data</option>
            <option value="500">500 Data</option>
            <option value="1000">1000 Data</option>
        </select>
    </div>
</div>
