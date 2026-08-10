<div class="max-w-4xl mx-auto space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Title & Desc -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between border-b border-slate-100 pb-5">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Riwayat Absensi</h2>
            <p class="text-xs font-semibold text-slate-450 mt-1">Daftar lengkap kehadiran, izin, sakit, dan status persetujuan upah harian Anda.</p>
        </div>
    </div>

    @include('livewire.employee.attendance.filter-card')

    @include('livewire.employee.attendance.history-list')

    @include('livewire.employee.attendance.detail-modal')
</div>
